<?php

namespace App\Services\Domain\Reseller;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\Customer;
use App\Models\Domain;
use App\Models\DomainQuote;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ResellerApiLog;
use App\Services\Domain\DomainRegistrar;
use App\Services\Domain\DomainRenewalInvoicer;
use App\Services\Domain\DomainSearch;
use App\Services\Domain\LiveDomainPricing;
use App\Services\Domain\TldGate;
use App\Services\Finance\BusinessLedger;
use App\Services\Finance\Wallet;
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * سفارشِ دامنه از راهِ APIِ نمایندگی — تنها جایی که پولِ نماینده خرج می‌شود.
 *
 * ═══ سه قاعده‌ای که این فایل را شکل داده‌اند ═══
 *
 * **۱) هر چیزی که ثبت را قطعاً شکست می‌دهد، پیش از گرفتنِ پول بررسی می‌شود.**
 * درسِ `zhina.shop`: پسوندی که قراردادش امضا نشده، پروفایلی که ناقص است،
 * دامنه‌ای که از قبل زنده است — همه‌شان اگر بعد از کسرِ اعتبار کشف شوند،
 * نماینده پولش رفته و دامنه‌ای ندارد و ما باید دستی برش گردانیم.
 *
 * **۲) کسرِ اعتبار اتمی است.** `credit_ledger` افزایشی است و موجودی
 * `SUM(amount)` است؛ بدونِ قفلِ ردیفِ مشتری، دو درخواستِ هم‌زمانِ WHMCS یک
 * موجودی را دو بار خرج می‌کنند و اعتبار منفی می‌شود.
 *
 * **۳) تلاشِ دوبارهٔ نماینده نباید دامنهٔ دوم بخرد.** قفلِ اتمیِ
 * `DomainRegistrar::register()` فقط از **همان ردیف** محافظت می‌کند؛ اگر
 * درخواستِ دوم یک ردیفِ `Domain` تازه بسازد، قفل بی‌اثر است و `findDomain()`
 * چون خودمان مالکیم «found» می‌دهد و ثبتِ دوم **موفق** اعلام می‌شود — دو
 * فاکتور، دو کسر، کدِ ۲۰۰، خرابیِ کاملاً خاموش. پس `Idempotency-Key` روی
 * ایندکسِ **یکتای دیتابیس** می‌نشیند، نه روی یک `if` کوئری‌محور که بینِ
 * خواندن و نوشتن پنجرهٔ رقابت دارد.
 */
class ResellerOrderService
{
    public function __construct(
        private DomainSearch $search,
        private DomainRegistrar $registrar,
        private ResellerPricing $pricing,
        private ResellerProgram $program,
        private Wallet $wallet,
    ) {}

    /** نتیجهٔ استاندارد — هر سه حالت ماشین‌خوان‌اند */
    private function fail(string $code, string $message, int $status = 422): array
    {
        return ['ok' => false, 'error' => $code, 'message' => $message, 'status' => $status];
    }

    // ═══════════════════════ ثبت ═══════════════════════

    /**
     * @param  array<int,string>  $nameServers
     * @return array<string,mixed>
     */
    public function register(Customer $customer, string $fqdn, int $years, array $nameServers = []): array
    {
        $ascii = idn_to_ascii(strtolower(trim($fqdn, '. ')), IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        if (! is_string($ascii) || strlen($ascii) > 253) {
            return $this->fail('invalid_domain', __('domain-pricing.unavailable'), 422);
        }
        $fqdn = strtolower($ascii);
        try {
            return \Illuminate\Support\Facades\Cache::lock(
                \App\Services\Domain\DomainSupplierLifecycle::domainLockKey($fqdn), 180
            )->block(5, fn () => $this->registerLocked($customer, $fqdn, $years, $nameServers));
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return $this->fail('operation_busy', __('domain-pricing.unavailable'), 409);
        } catch (\App\Services\Domain\Pricing\DomainProcurementException) {
            return $this->fail('quote_changed', __('domain-pricing.changed'), 409);
        }
    }

    private function registerLocked(Customer $customer, string $fqdn, int $years, array $nameServers): array
    {
        $fqdn = strtolower(trim($fqdn, ". \t\n\r"));
        [$sld, $tld] = Domain::splitFqdn($fqdn);

        if ($sld === '' || $tld === '') {
            return $this->fail('invalid_domain', 'نامِ دامنه معتبر نیست.');
        }

        $years = max(1, min($years, (int) config('domain_reseller.limits.max_years', 10)));

        // ── گیت ۱: پسوندی که می‌دانیم ثبت نمی‌شود را نفروش ──
        if (! DomainSearch::sells($tld)) {
            return $this->fail('tld_not_sold',
                'پسوندِ «.'.$tld.'» از این مسیر فروخته نمی‌شود.');
        }

        if (TldGate::isBlocked($tld)) {
            return $this->fail('tld_blocked',
                'ثبتِ پسوندِ «.'.$tld.'» موقتاً از سمتِ ما مقدور نیست. پولی کسر نشد.');
        }

        /*
        | ── گیت ۲: دامنهٔ زنده را دوباره نفروش ──
        |
        | 🔴 این فقط «تکراری نباشد» نیست. `scopeAwaitingRegistration` روی
        | `status='pending'` و `scopeAwaitingRenewal` روی `status='active'`
        | می‌نشینند و هر دو همان ستونِ `provision_status` را می‌خوانند. اگر
        | برای دامنه‌ای که از قبل `active` است ردیفِ ثبت بسازیم، **یک تمدید
        | به‌جای ثبت پردازش می‌شود** — همان فاجعه‌ای که `Domain::scopeAwaitingRenewal`
        | صریح دربارهٔ آن هشدار می‌دهد.
        */
        $existing = Domain::where('domain', $fqdn)->first();

        if ($existing !== null && ! $existing->isDead()) {
            return $this->fail(
                (int) $existing->customer_id === (int) $customer->id ? 'already_yours' : 'already_registered',
                'این دامنه در سامانهٔ ما فعال است.',
                409
            );
        }

        // ── گیت ۳: مشخصاتِ مالک، پیش از پول ──
        $companyRegistrant = $this->registrar->companyRegistrantConfigured();
        if ($companyRegistrant && $this->registrar->companyRegistrant() === null) {
            return $this->fail('registration_contact_unavailable', __('hosting-domains.registration_contact'));
        }

        $profile = $customer->defaultProfile();

        if (! $companyRegistrant
            && ($profile === null || $this->registrar->profileToCustomer($profile) === null)) {
            return $this->fail('registrant_incomplete',
                'مشخصاتِ مالک در حسابِ نمایندگی کامل نیست (نام، نشانی، شهر، کدپستی، تلفن). '
                .'از پنل تکمیلش کنید؛ تا آن‌وقت هیچ ثبتی ممکن نیست.');
        }

        // ── قیمت: استعلامِ تازه، نه عددِ ورودی ──
        $quote = $this->freshQuote($fqdn, $tld, $customer->id);

        if (! $quote['ok']) {
            return $this->fail($quote['error'], $quote['message'], $quote['status'] ?? 422);
        }

        /** @var DomainQuote $q */
        $q = $quote['quote'];

        /*
        | سالِ اول قیمتِ خودش، سال‌های بعد قیمتِ تمدید.
        |
        | ⚠️ همان فرمولِ `Account\DomainController::order()` و نه یک محاسبهٔ
        | موازی. `sell_toman * $years` روی `.shop` (ثبت ۱۹۰ هزار، تمدید ۱٫۴۹
        | میلیون) یک ثبتِ سه‌ساله را با ~۲٫۶ میلیون تومان ضرر می‌فروخت.
        */
        $livePricing = app(LiveDomainPricing::class);
        try {
            if ($q->supplier_account_id) {
                $procurement = app(\App\Services\Domain\DomainProcurement::class);
                $q = $years * 12 === (int) $q->period_months ? $procurement->revalidate($q)
                    : $procurement->quote($fqdn, 'create', $years * 12);
                if (! $q->claimFor($customer->id)) {
                    return $this->fail('quote_unavailable', __('domain-pricing.unavailable'), 409);
                }
                if (! app(\App\Services\Domain\DomainRegistrationReadiness::class)->ready($customer, (int) $q->supplier_account_id, $q->tld)) {
                    if ($companyRegistrant) {
                        return $this->fail('registration_contact_unavailable', __('hosting-domains.registration_contact'), 422);
                    }
                    return $this->fail('profile_review_required', __('domain-management.profile_review_required'), 422);
                }
                $snapshot = $procurement->snapshot($q);
                $liveQuote = $snapshot + ['supplier_quote' => $snapshot];
            } else {
                $liveQuote = $livePricing->quote($sld, $tld, 'create', $years);
            }
        } catch (ValidationException) {
            return $this->fail('no_price', __('domain-pricing.unavailable'), 503);
        }
        $first = $this->pricing->price($liveQuote['sell_toman'], null, $customer, $fqdn);
        $first['price'] = max($first['price'], $liveQuote['floor_toman']);
        $first['floor'] = $liveQuote['floor_toman'];
        $first['applied_pct'] = round((1 - $first['price'] / $first['retail']) * 100, 2);
        $first['floored'] = $first['price'] > (int) floor($first['retail'] * (1 - $first['discount_pct'] / 100));
        $renew = ['price' => 0];
        $unit = $first['price'];

        return $this->charge(
            customer: $customer,
            fqdn: $fqdn,
            amount: $unit,
            title: 'ثبتِ دامنهٔ '.$fqdn,
            description: $years.' سال',
            build: function () use ($customer, $q, $fqdn, $sld, $tld, $years, $nameServers, $first, $renew, $existing, $liveQuote, $livePricing) {
                $ns = $this->normalizeNs($nameServers);

                $domain = $existing ?? new Domain;

                static $hasRenewCost = null;
                $hasRenewCost ??= Schema::hasColumn('domains', 'cost_renew_amount');

                $domain->forceFill([
                    'customer_id' => $customer->id,
                    'domain' => $fqdn,
                    'sld' => $sld,
                    'tld' => $tld,
                    'registrar' => (string) ($liveQuote['supplier_provider'] ?? 'openprovider'),
                    'status' => 'pending',
                    /*
                    | 🔴 بازمصرفِ ردیفِ مرده باید کامل باشد — اگر ردیفِ قبلی
                    | انتقالِ ردشده بود و `order_type` ریست نمی‌شد، خریدِ تازه
                    | در هیچ صفی نمی‌افتاد: پرداخت‌شده و نامرئی (ممیزی ۱۴۰۵).
                    */
                    'order_type' => 'register',
                    'transfer_status' => null,
                    'provision_tries' => 0,
                    'provision_error' => null,
                    // پرداخت همین حالا از اعتبار انجام شد ⇒ مستقیم به صفِ ثبت.
                    // (مسیرِ وب `none` می‌گذارد چون آن‌جا فاکتور هنوز پرداخت نشده.)
                    'provision_status' => 'pending',
                    'period_years' => $years,
                    'price_toman' => $first['price'],
                    'renew_toman' => $renew['price'],
                    'cost_amount' => (int) $q->cost_amount,
                    'cost_currency' => (string) $q->cost_currency,
                    'quote_id' => $q->id,
                    'name_servers' => $ns,
                ] + ($hasRenewCost ? ['cost_renew_amount' => $q->cost_renew_amount] : []))->save();

                if (isset($liveQuote['supplier_account_id'])) {
                    $domain->forceFill(['supplier_account_id' => $liveQuote['supplier_account_id'],
                        'supplier_object_id' => null, 'op_id' => null, 'owner_handle' => null,
                        'registrar' => (string) ($liveQuote['supplier_provider'] ?? $q->registrar),
                        'quote_id' => $liveQuote['quote_id'] ?? $q->id])->save();
                }
                $livePricing->remember($domain, $liveQuote);
                $domain->putMeta([
                    'source' => 'reseller_api',
                    'reseller_level' => $customer->reseller_level,
                    'retail_toman' => $first['retail'],
                    'floored' => $first['floored'],
                ]);

                return $domain;
            },
            pricing: $first,
        );
    }

    // ═══════════════════════ تمدید ═══════════════════════

    /**
     * @return array<string,mixed>
     */
    public function renew(Customer $customer, Domain $domain, int $years): array
    {
        $years = max(1, min($years, (int) config('domain_reseller.limits.max_years', 10)));

        if ((int) $domain->customer_id !== (int) $customer->id) {
            return $this->fail('not_found', 'دامنه پیدا نشد.', 404);
        }

        if (! $domain->isActive()) {
            return $this->fail('not_active', 'فقط دامنهٔ فعال تمدید می‌شود.', 409);
        }

        /*
        | 🔴 تمدیدِ در جریان را دوباره نفروش.
        |
        | ⚠️ این‌جا جدی‌تر از ثبت است: رجیستری ثبتِ تکراری را **رد** می‌کند
        | (دامنه از قبل مالِ ماست)، ولی تمدیدِ تکراری را **می‌پذیرد** و یک سالِ
        | دیگر پول می‌گیرد. یعنی تنها محافظِ تمدیدِ دوباره همین شرط و
        | `Idempotency-Key` است، نه هیچ رفتارِ طبیعیِ رجیستری.
        */
        if (in_array($domain->provision_status, ['pending', 'running', 'manual'], true)) {
            return $this->fail('renewal_in_progress',
                'یک تمدید برای این دامنه در جریان است.', 409);
        }

        $livePricing = app(LiveDomainPricing::class);
        try {
            $liveQuote = $livePricing->quote($domain->sld, $domain->tld, 'renew', $years, $domain);
        } catch (ValidationException) {
            return $this->fail('no_price', __('domain-pricing.unavailable'), 503);
        }
        $renewPricing = $this->pricing->price($liveQuote['sell_toman'], null, $customer, $domain->domain);
        $renewPricing['price'] = max($renewPricing['price'], $liveQuote['floor_toman']);
        $renewPricing['floor'] = $liveQuote['floor_toman'];
        $renewPricing['applied_pct'] = round((1 - $renewPricing['price'] / $renewPricing['retail']) * 100, 2);
        $renewPricing['floored'] = $renewPricing['price'] > (int) floor($renewPricing['retail'] * (1 - $renewPricing['discount_pct'] / 100));
        $amount = $renewPricing['price'];

        return $this->charge(
            customer: $customer,
            fqdn: (string) $domain->domain,
            amount: $amount,
            title: 'تمدیدِ دامنهٔ '.$domain->domain,
            description: $years.' سال',
            build: function () use ($domain, $years, $livePricing, $liveQuote) {
                $domain = Domain::whereKey($domain->id)->lockForUpdate()->firstOrFail();
                if (! $domain->isActive() || in_array($domain->provision_status, ['pending', 'running', 'manual'], true)
                    || app(DomainRenewalInvoicer::class)->open($domain)) {
                    throw new \RuntimeException('renewal_in_progress');
                }
                $domain->putMeta(['renew_years' => $years]);
                $livePricing->remember($domain, $liveQuote);
                $domain->forceFill(['provision_status' => 'pending'])->save();

                return $domain;
            },
            pricing: $renewPricing,
            kind: 'renew',
        );
    }

    // ═══════════════════════ پول ═══════════════════════

    /**
     * کسرِ اعتبار + فاکتورِ پرداخت‌شده + ردیفِ دامنه — همه در یک تراکنش.
     *
     * @param  callable():Domain  $build
     * @param  array<string,mixed>  $pricing
     * @return array<string,mixed>
     */
    private function charge(
        Customer $customer,
        string $fqdn,
        int $amount,
        string $title,
        string $description,
        callable $build,
        array $pricing,
        string $kind = 'register',
    ): array {
        $taxPct = (float) CloudStoreController::taxPercent();
        $tax = (int) round($amount * $taxPct / 100);
        $total = $amount + $tax;

        $result = null;

        try {
            DB::transaction(function () use (
                $customer, $amount, $tax, $total, $title, $description,
                $build, $taxPct, $kind, $pricing, &$result
            ) {
                /*
                | 🔴 قفلِ ردیفِ مشتری — بدونِ آن، دو درخواستِ هم‌زمان یک موجودی
                | را دو بار خرج می‌کنند. WHMCS خودش روی timeout درخواست را
                | دوباره می‌فرستد، پس این حالت فرضی نیست.
                */
                $fresh = Customer::whereKey($customer->id)->lockForUpdate()->first();

                if ($fresh === null) {
                    $result = $this->fail('account_inactive', 'حساب در دسترس نیست.', 403);

                    return;
                }

                /*
                | 🔴 از M3-correct گارد روی «در دسترس» است (منهایِ رزروهایِ
                | زندهٔ AI)، نه روی جمعِ خام — پولِ رزروشده متعلق به
                | درخواستِ صاحبش است. کسرِ نهایی هم از `Wallet` می‌گذرد؛
                | همین چکِ صریح فقط برایِ پیامِ ۴۰۲ِ ماشین‌خوان است.
                */
                $available = $this->wallet->availableOf($fresh->id);

                if ($available < $total) {
                    $result = [
                        'ok' => false,
                        'error' => 'insufficient_credit',
                        'message' => 'اعتبارِ حساب کافی نیست.',
                        'status' => 402,
                        'data' => ['required' => $total, 'balance' => $available, 'currency' => 'IRT'],
                    ];

                    return;
                }

                // سقفِ روزانه — محافظِ «توکن لو رفت»
                $cap = (int) ($fresh->reseller_daily_cap_irt ?: config('domain_reseller.limits.daily_spend_irt', 0));

                if ($cap > 0 && (ResellerApiLog::spentToday($fresh->id) + $total) > $cap) {
                    $result = [
                        'ok' => false,
                        'error' => 'daily_cap_reached',
                        'message' => 'سقفِ خرجِ روزانهٔ API پر شده است. فردا یا از پنل ادامه دهید.',
                        'status' => 429,
                        'data' => ['cap' => $cap, 'spent' => ResellerApiLog::spentToday($fresh->id)],
                    ];

                    return;
                }

                /** @var Domain $domain */
                $domain = $build();

                $invoice = Invoice::create([
                    'customer_id' => $fresh->id,
                    'domain_id' => $domain->id,
                    'kind' => 'domain',
                    'currency_code' => 'IRT',
                    'subtotal' => $amount,
                    'tax' => $tax,
                    'total' => $total,
                    'paid' => $total,
                    // پرداخت‌شده از همان لحظه: پول واقعاً از اعتبار رفت. فاکتورِ
                    // «پرداخت‌نشده» این‌جا یعنی `services:lifecycle` روزی آن را
                    // معوق ببیند و سرویسِ سالم را تعلیق کند.
                    'status' => 'paid',
                    'issued_at' => now(),
                    'note' => $title.' — API نمایندگی',
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'title' => $title,
                    'description' => $description,
                    'quantity' => 1,
                    'unit_price' => $amount,
                    'line_total' => $amount,
                    'tax_rate_bp' => (int) ($taxPct * 100),
                    'tax_amount' => $tax,
                ]);

                /*
                | ⚠️ کلیدِ منبع `Domain` است نه `Customer` — همان درسِ سرورِ
                | ساعتی: مسیرِ برگشتِ وجه (`domains:resolve-stuck`) ردیف‌های
                | برگشتی را با `source_type`/`source_id` جمع می‌زند، و کلیدِ
                | اشتباه یعنی پولی که هرگز برنمی‌گردد.
                | کسر از `Wallet` — گاردِ در دسترس (رزرو-آگاه) داخلِ همان
                | قفلِ مشتریِ همین تراکنش.
                */
                if ($kind === 'renew') {
                    $domain->putMeta(['renew_invoice_id' => $invoice->id]);
                } else {
                    $domain->forceFill(['invoice_id' => $invoice->id])->save();
                }
                $entry = $this->wallet->debit($fresh->id, 'IRT', $total, 'domain_'.$kind.'_api', $domain, $title);
                if ($domain->supplier_account_id && $domain->supplier_quote) {
                    $invoice->forceFill(['supplier_account_id' => $domain->supplier_account_id,
                        'supplier_quote' => $domain->supplier_quote,
                        'supplier_payment_ledger_id' => $entry->id])->save();
                    app(\App\Services\Domain\DomainSaleAuthorization::class)->record($invoice, $fresh, 'reseller_api');
                }

                /*
                | 🔴 درآمدِ این فروش باید به دفترِ کسب‌وکار برسد. این مسیر
                | Payment نمی‌سازد (پرداخت از اعتبار است)، پس recordPayment
                | هرگز صدایش نمی‌زد و ۱۰۰٪ درآمدِ نمایندگی + مالیاتش از
                | /admin/finance غایب بود (ممیزیِ شهریور ۱۴۰۵).
                */
                try {
                    app(BusinessLedger::class)->recordCreditSale($invoice);
                } catch (\Throwable $e) {
                    ErrorTracker::note('finance', $e, ['area' => 'reseller-ledger', 'invoice' => $invoice->id]);
                }

                $result = [
                    'ok' => true,
                    'domain' => $domain,
                    'invoice' => $invoice,
                    'charged' => $total,
                    'pricing' => $pricing,
                ];
            });
        } catch (\Throwable $e) {
            Log::error('reseller order failed', ['domain' => $fqdn, 'err' => $e->getMessage()]);
            ErrorTracker::note('domain', $e, ['area' => 'reseller-api', 'domain' => $fqdn]);

            return $this->fail('order_failed', 'سفارش انجام نشد. اعتبارِ شما کسر نشده است.', 500);
        }

        /*
        | ارتقای فوری — همان لحظه که تراکنش نشست، نه فردا صبح.
        |
        | نماینده‌ای که با همین خرید به پلهٔ بعد رسیده باید در **همین پاسخ**
        | قیمتِ بهتر را ببیند، وگرنه رابطهٔ علت و معلول را حس نمی‌کند و برنامه
        | فقط یک جدول روی کاغذ می‌مانَد.
        |
        | ⚠️ بیرونِ تراکنش و در `try`: بازبینیِ سطح یک کارِ **جانبی** است و
        | خطایش نباید سفارشِ پرداخت‌شده را برگردانَد. تنزل هم این‌جا رخ نمی‌دهد
        | (`review()` مهلت را رعایت می‌کند)، پس بدترین حالتش این است که ارتقا
        | تا اجرای کرونِ فردا صبح عقب بیفتد.
        */
        if (($result['ok'] ?? false) && config('domain_reseller.promote_instantly', true)) {
            try {
                $this->program->review($customer->refresh());
            } catch (\Throwable $e) {
                Log::info('reseller tier review skipped', ['err' => $e->getMessage()]);
            }
        }

        return $result ?? $this->fail('order_failed', 'سفارش انجام نشد.', 500);
    }

    // ═══════════════════════ تحویل ═══════════════════════

    /**
     * تلاشِ همزمان برای ثبت، با تورِ ایمنیِ کرون.
     *
     * ═══ چرا هم inline و هم صف، نه یکی از دو ═══
     *
     * WHMCS انتظار دارد `RegisterDomain` همان‌جا جواب بدهد؛ اگر همیشه
     * «pending» بگیریم، نماینده هر بار باید منتظرِ Sync بماند و تجربه‌اش
     * بدتر از رقباست. ولی تکیهٔ کامل به inline هم غلط است: تماس با رجیسترار
     * می‌تواند از بودجهٔ درخواست بلندتر شود.
     *
     * 🔴 و مهم‌ترین نکته: **شکستِ قفل «شکست» نیست.**
     * `DomainRegistrar::register()` وقتی اجرای دیگری (کرونِ هر-دقیقه) دامنه را
     * برداشته باشد `ok:false` می‌دهد — دقیقاً همان شکلی که شکستِ واقعی دارد.
     * اگر ماژولِ WHMCS آن را «ثبت ناموفق» بخواند، به نماینده می‌گوییم نشد در
     * حالی که ثبت **همان لحظه دارد موفق انجام می‌شود**، و او سفارش را لغو
     * می‌کند یا دوباره می‌فرستد. پس این حالت صریح `pending` است.
     */
    public function deliver(Domain $domain): string
    {
        try {
            $res = $this->registrar->register($domain);

            if ($res['ok'] ?? false) {
                return 'registered';
            }

            // قفل دستِ اجرای دیگری است ⇒ در جریان، نه شکست
            if (($res['manual'] ?? false) === false && str_contains((string) ($res['message'] ?? ''), 'اجرای دیگری')) {
                return 'pending';
            }

            return ($res['manual'] ?? false) ? 'manual' : 'failed';
        } catch (\Throwable $e) {
            /*
            | ⚠️ استثنا **هرگز** «شکست» خوانده نمی‌شود. تایم‌اوتِ وسطِ تماس
            | یعنی «نشنیدیم»، نه «رجیسترار نه گفت» — همان تمایزی که یک بار
            | حسابِ `zhina.shop` را روی WHM ساخت و ما به مشتری گفتیم نشد.
            | کرون با `findDomain()` واقعیت را کشف می‌کند.
            */
            Log::warning('reseller inline register did not finish', [
                'domain_id' => $domain->id, 'exception_type' => get_class($e),
            ]);

            return 'pending';
        }
    }

    // ═══════════════════════ کمکی ═══════════════════════

    /**
     * استعلامِ تازه برای یک دامنه.
     *
     * 🔴 قیمت هرگز از ورودیِ نماینده نمی‌آید. اگر مبلغ را از بدنهٔ درخواست
     * بگیریم، هر نماینده‌ای می‌تواند دامنهٔ ده‌میلیونی را به هزار تومان سفارش
     * دهد — و برخلافِ مسیرِ وب، این‌جا هیچ انسانی صفحه را نمی‌بیند.
     *
     * @return array<string,mixed>
     */
    private function freshQuote(string $fqdn, string $tld, int $customerId): array
    {
        $rows = $this->search->search($fqdn, [$tld], $customerId);
        $row = null;

        foreach ($rows as $r) {
            if (strtolower((string) ($r['domain'] ?? '')) === $fqdn) {
                $row = $r;
                break;
            }
        }

        if ($row === null) {
            return ['ok' => false, 'error' => 'lookup_failed', 'message' => 'استعلامِ این دامنه ممکن نشد.', 'status' => 503];
        }

        $state = (string) ($row['state'] ?? DomainSearch::STATE_UNCHECKED);

        // ⚠️ «نمی‌دانم» هرگز «آزاد» خوانده نمی‌شود: فروشِ دامنهٔ گرفته‌شده یعنی
        // پولِ گرفته‌شده و ثبتِ شکست‌خورده.
        $mapped = match ($state) {
            DomainSearch::STATE_TAKEN => ['taken', 'این دامنه ثبت شده است.', 409],
            DomainSearch::STATE_UNCHECKED => ['lookup_failed', 'استعلامِ این دامنه ممکن نشد.', 503],
            DomainSearch::STATE_UNSUPPORTED => ['tld_not_sold', 'این پسوند فروخته نمی‌شود.', 422],
            DomainSearch::STATE_NO_PRICE => ['no_price', 'قیمتِ قابلِ اتکایی برای این دامنه نداریم.', 422],
            default => null,
        };

        if ($mapped !== null) {
            return ['ok' => false, 'error' => $mapped[0], 'message' => $mapped[1], 'status' => $mapped[2]];
        }

        $quote = DomainQuote::find($row['quote_id'] ?? 0);

        if ($quote === null) {
            return ['ok' => false, 'error' => 'no_price', 'message' => 'استعلام ساخته نشد.', 'status' => 422];
        }

        return ['ok' => true, 'quote' => $quote, 'row' => $row];
    }

    /**
     * ⚠️ کمتر از دو نام‌سرور **جایگزین** می‌شود، نه رد.
     *
     * ثبت با یک نام‌سرور یعنی دامنه‌ای که به هیچ‌جا اشاره نمی‌کند: نماینده پول
     * داده، دامنه «فعال» است، و سایتِ مشتریِ او بالا نمی‌آید — و علتش هیچ‌جا
     * نوشته نشده.
     *
     * @param  array<int,string>  $ns
     * @return array<int,string>
     */
    private function normalizeNs(array $ns): array
    {
        $clean = array_values(array_filter(array_map(
            fn ($v) => strtolower(trim((string) $v, " \t.")),
            $ns
        ), fn ($v) => $v !== '' && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $v) === 1));

        return count($clean) >= 2 ? array_slice($clean, 0, 5) : Domain::defaultNameServers();
    }
}
