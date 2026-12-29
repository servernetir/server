<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Support\Funnel;
use App\Support\OrderHandoff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * تسویهٔ خریدِ یک پکیج — نه یک فروشگاهِ لیستی.
 *
 * قاعدهٔ کارفرما: مشتری در سایتِ اصلی پکیج را می‌بیند و انتخاب می‌کند؛ دکمهٔ
 * «خرید» او را مستقیم به صفحهٔ تسویهٔ همان پکیج در پنل می‌آورد تا فرایندِ خرید
 * را کامل کند (دامنه دارم/می‌خرم → پیش‌فاکتور → پرداخت → تحویلِ خودکار).
 */
class StoreController extends Controller
{
    /**
     * ورودیِ «خرید سرویس» در منوی پنل.
     *
     * ═══ 🔴 حلقهٔ بسته‌ای که این‌جا بود ═══
     *
     * قبلاً به `lroute('home').'#hosting'` می‌رفت. ولی صفحاتِ `account/*` را
     * `ConsoleHost` به `console.servernet.cloud` می‌فرستد، پس `lroute('home')`
     * میزبانِ **کنسول** را می‌گیرد ⇒ `https://console.servernet.cloud#hosting`.
     * و `ConsoleHost` برای مسیرِ `/` روی کنسول، مشتریِ واردشده را به داشبورد
     * برمی‌گرداند.
     *
     * نتیجه: مشتری روی «خرید سرویس» می‌زد و بعد از دو ریدایرکت **دقیقاً همان
     * داشبوردی** را می‌دید که از آن آمده بود — بی‌هیچ پیام و خطایی. هر دو
     * ورودیِ خرید در پنل همین‌طور بودند. (لنگرِ `#hosting` هم اصلاً وجود ندارد.)
     *
     * حالا به **سرورسازِ واقعی** می‌رود که همان‌جا در پنل است و کار می‌کند.
     */
    public function index(): RedirectResponse
    {
        return redirect(lroute('account.cloud.store'));
    }

    /** صفحهٔ تسویهٔ یک پکیج (از دکمهٔ خریدِ سایت اصلی) */
    public function checkout(Product $product): View|RedirectResponse
    {
        if (! $product->is_active) {
            /*
            | ⚠️ به `home` نه — روی کنسول، `/` مشتریِ واردشده را به داشبورد
            | می‌برد و پیامِ خطا در آن پرش گم می‌شود. همان دامی که ورودیِ
            | «خرید سرویس» را هم به حلقهٔ بسته تبدیل کرده بود.
            */
            return redirect(lroute('account.services'))
                ->with('err', __('ui.stf_pkg_gone'));
        }

        if ($why = $product->storageConfigurationError()) {
            \App\Support\ErrorTracker::noteOnce('pricing', 'فروش «'.$product->name.'» بسته شد: '.$why, 3600);

            return redirect(lroute('account.services'))->with('err', __('customer-flow.plan'));
        }

        $countries = $product->isLicense() ? [] : $product->availableCountries();
        $visibleCountries = array_values(array_filter($countries, fn ($c) => \App\Services\Customer\IranSalesVisibility::allowsCountry($c)));
        // Manual packages may carry a fixed delivery server rather than a
        // country selector. Hide an Iran-only package on foreign locales too.
        if (! $product->isLicense() && \App\Services\Customer\IranSalesVisibility::restricted()) {
            abort_if(($countries !== [] && $visibleCountries === [])
                || ($countries === [] && \App\Services\Customer\IranSalesGate::isIranTarget($product->server?->country)), 404);
        }

        /*
        | تحویلِ امضاشده از /order/{sku} (ممیزی ۶ — SN-ORDER-001): دوره‌ای که کاربر
        | روی سایت انتخاب کرده همین‌جا از پیش انتخاب می‌شود. امضای نامعتبر/منقضی
        | خرید را نمی‌بندد — فقط نادیده گرفته و شمرده می‌شود. هیچ قیمتی از URL.
        */
        $reason = null;
        $handoff = OrderHandoff::verify(request()->query(), $product->slug, $product->orderCycles(), $reason);

        if ($handoff !== null) {
            session(['order_handoff' => $handoff]);
            Funnel::log('handoff_landed', $handoff + ['lang' => app()->getLocale()]);
        } elseif (request()->query('sig') !== null) {
            // دلیل برای تفکیکِ «لینکِ کهنه» از «دستکاری» (شورا/امنیت) — بدونِ خودِ امضا
            Funnel::log('handoff_invalid', [
                'sku'           => $product->slug,
                'reason'        => (string) $reason,
                'sid'           => OrderHandoff::clean(request()->query('sid'), OrderHandoff::SID_RE),
                'ref'           => OrderHandoff::clean(request()->query('ref'), OrderHandoff::REF_RE),
                'default_cycle' => (string) config('billing.default_cycle', 'monthly'),
                'lang'          => app()->getLocale(),
            ]);
        }

        return view('account.checkout', AccountController::shell('') + [
            'product'   => $product,
            // دورهٔ منتقل‌شده از سایت — null یعنی پیش‌فرضِ config
            'handoffCycle' => $handoff['cycle'] ?? null,
            // لایسنس نه سرور می‌خواهد نه مکان — فهرستِ خالی یعنی ویو بخشِ
            // «محلِ سرور» را اصلاً رندر نمی‌کند (و با پرچمِ isLicense، هشدارِ
            // «سرور نداریم» و غیرفعال‌شدنِ دکمه هم نمی‌آید).
            // مشتریِ احرازنشده «ایران» را اصلاً نمی‌بیند (لایهٔ نمایش؛ گیتِ
            // سختِ سفارش پایین‌تر است — نمایش قابلِ دورزدن است، سفارش نه)
            'countries' => $product->isLicense() ? [] : array_values(array_filter(
                $visibleCountries,
                fn ($c) => ! \App\Services\Customer\IranSalesGate::blocks(Auth::guard('customer')->user(), $c),
            )),
            'cycles'    => $product->orderCycles(),
            'isLicense' => $product->isLicense(),
            'isStorageProduct' => $product->isStorageCatalogProduct(),
            'storageMeta' => match ($product->group) {
                'storage-box' => app(\App\Services\Provisioning\HetznerStorageCosts::class)->metadataForPlan((string) $product->plan),
                'object-storage' => app(\App\Services\ObjectStorage\HetznerObjectCosts::class)->metadataForPlan((string) $product->plan),
                'block-storage' => app(\App\Services\Provisioning\HetznerVolumeCosts::class)->metadataForPlan((string) $product->plan),
                default => null,
            },
            'requiresDomain' => (bool) $product->requires_domain,
        ]);
    }

    /** ثبتِ سفارش: سرویس + پیش‌فاکتور می‌سازد و به پرداخت می‌برد */
    public function order(Request $request, Product $product): RedirectResponse
    {
        if ($product->requires_domain && $request->input('domain_mode') === 'buy' && is_string($request->input('domain_buy'))) {
            try {
                return \Illuminate\Support\Facades\Cache::lock(
                    \App\Services\Domain\DomainSupplierLifecycle::domainLockKey($request->input('domain_buy')), 180
                )->block(5, fn () => $this->orderLocked($request, $product));
            } catch (\Illuminate\Contracts\Cache\LockTimeoutException|\App\Services\Domain\Pricing\DomainProcurementException) {
                return back()->withInput()->withErrors(['domain_buy' => __('hosting-domains.recheck')]);
            }
        }
        return $this->orderLocked($request, $product);
    }

    private function orderLocked(Request $request, Product $product): RedirectResponse
    {
        if (! $product->is_active) {
            return back()->withErrors(__('ui.stf_pkg_na'));
        }

        if ($why = $product->storageConfigurationError()) {
            \App\Support\ErrorTracker::noteOnce('pricing', 'سفارش «'.$product->name.'» پیش از دریافت پول بسته شد: '.$why, 3600);

            return back()->withErrors(__('customer-flow.plan'));
        }

        if ($product->isLicense()) {
            return $this->orderLicense($request, $product);
        }

        // مکان‌های واقعاً موجود در همین لحظه — مشتری نباید مکانی را بخرد که
        // سرورِ آماده ندارد، وگرنه پول داده و سرویسش روی هوا می‌ماند.
        $countries = $product->availableCountries();
        $cycles = $product->orderCycles();

        // A stale or crafted form must not bypass panel/capacity matching by
        // omitting country and falling back to an unrelated product server.
        if ($product->hostingServerType() !== null && $countries === []) {
            return back()->withInput()->withErrors(['country' => __('ui.stf_cap_full')]);
        }

        $data = $request->validate([
            'country'     => [$countries === [] ? 'nullable' : 'required', \Illuminate\Validation\Rule::in($countries)],
            'cycle'       => ['required', \Illuminate\Validation\Rule::in($cycles)],
            'domain_mode' => [$product->requires_domain ? 'required' : 'nullable', 'in:have,buy,subdomain'],
            'domain'      => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i'],
            'domain_buy'  => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i'],
            'domain_quote_id' => ['nullable', 'integer', 'min:1'],
            // زیردامنه: فقط حروف/رقم/خط‌تیره، نه در ابتدا/انتها، و نه از فهرستِ
            // ممنوعه. بدونِ این، مشتری می‌توانست console/mail/pay را بگیرد و
            // زیردامنهٔ حساسِ ما به هاستِ او می‌نشست (راهِ فیشینگ).
            'subdomain'   => [
                'nullable', 'string', 'min:3', 'max:40',
                'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/i',
                function ($attr, $value, $fail) {
                    $label = strtolower(trim((string) $value));

                    if (in_array($label, array_map('strtolower', (array) config('servernet.subdomain_reserved', [])), true)) {
                        $fail(__('panel.subdomain_reserved'));

                        return;
                    }

                    // دو مشتری نباید یک زیردامنه بگیرند
                    $fqdn = $label.'.'.config('servernet.subdomain_zone', 'servernet.cloud');
                    if (Service::where('domain', $fqdn)->whereNotIn('status', Service::DEAD_STATUSES)->exists()) {
                        $fail(__('panel.subdomain_taken'));
                    }
                },
            ],
        ], [], [
            'country' => __('panel.field_country'), 'cycle' => __('panel.field_cycle'),
            'domain' => __('panel.field_domain'), 'domain_buy' => __('panel.field_domain'), 'subdomain' => __('panel.field_subdomain'),
        ]);

        // دامنهٔ نهایی بر اساس انتخابِ کاربر
        [$domain, $note] = $product->requires_domain ? $this->resolveDomain($data) : [null, null];
        if ($product->requires_domain && $domain === null) {
            return back()->withInput()->withErrors(['domain' => __('ui.stf_domain_full')]);
        }

        $customer = Auth::guard('customer')->user();
        $country = $data['country'] ?? null;

        // 🔴 دروازهٔ فروشِ ایران — محصولِ مستقر در ایران فقط به مشتریِ
        // احرازشده (تصمیمِ کارفرما، ۶ شهریور ۱۴۰۵؛ تنظیمات → عمومی)
        if (\App\Services\Customer\IranSalesGate::blocks($customer, $country)) {
            return back()->withInput()->withErrors(['country' => \App\Services\Customer\IranSalesGate::message()]);
        }
        $cycle = $data['cycle'];

        // مکان → سرورِ مقصد. اگر مکانی انتخاب نشده (پکیجِ دستی)، سرورِ خودِ پکیج.
        $server = $country ? $product->pickOrderServer($country) : null;
        if ($country && $server === null) {
            return back()->withInput()->withErrors(['country' => __('ui.stf_cap_full')]);
        }

        // Check the actual delivery destination as well as the submitted
        // selector. With manual packages the effective server can come from
        // product.server_id even when no country was part of the form.
        $effectiveCountry = $server === null ? $product->server?->country : $server->country;
        if (\App\Services\Customer\IranSalesGate::blocks($customer, $effectiveCountry)) {
            return back()->withInput()->withErrors(['country' => \App\Services\Customer\IranSalesGate::message()]);
        }
        if (! \App\Services\Customer\IranSalesVisibility::allowsCountry($country)
            || ! \App\Services\Customer\IranSalesVisibility::allowsCountry($effectiveCountry)) {
            return back()->withInput()->withErrors(['country' => __('ui.stf_pkg_na')]);
        }

        // مبلغِ دوره در لحظهٔ سفارش قفل می‌شود؛ تغییرِ بعدیِ تخفیف‌ها یا نرخِ ارز
        // این سرویس و تمدیدهایش را عوض نمی‌کند.
        $cyclePrice = $product->priceForCycle($cycle, $country);
        if (\App\Support\HostingCheckout::managed($product)
            && ($cyclePrice <= 0 || blank($product->plan) || ! $server?->isAutoProvisioned()
                || ! $server->canAcceptNew() || $server->type !== $product->hostingServerType())) {
            return back()->withInput()->withErrors(['country' => __('ui.stf_cap_full')]);
        }
        if ($product->isStorageCatalogProduct() && ($cyclePrice <= 0 || $server === null)) {
            return back()->withErrors(__('customer-flow.setup'));
        }
        $locNote = $country ? 'محلِ سرور: '.trim((config('billing.locations.'.$country.'.flag') ?? '').' '.(config('billing.locations.'.$country.'.label.fa') ?? $country)) : '';

        $domainQuote = $product->requires_domain && ($data['domain_mode'] ?? null) === 'buy'
            ? app(\App\Services\Domain\HostingDomainPurchase::class)->prepare(
                $customer, $domain, (int) ($data['domain_quote_id'] ?? 0), $product->currency_code)
            : null;

        $invoice = DB::transaction(function () use ($customer, $product, $domain, $note, $server, $country, $cycle, $cyclePrice, $locNote, $domainQuote) {
            $service = Service::create([
                'customer_id'   => $customer->id,
                'name'          => $product->name,
                'description'   => trim(implode("\n", array_filter([$product->description, $locNote, $note]))),
                'currency_code' => $product->currency_code,
                'price'         => $cyclePrice,
                'tax_percent'   => $product->tax_percent,
                'cycle'         => $cycle,
                'status'        => 'pending',
                'server_id'     => $server?->id ?? $product->server_id,
                'plan'          => $product->plan,
                'provision_meta' => match ($product->group) {
                    'storage-box' => ['storage_box_offer' => app(\App\Services\Provisioning\HetznerStorageCosts::class)
                        ->metadataForPlan((string) $product->plan)],
                    'object-storage' => ['object_storage_offer' => app(\App\Services\ObjectStorage\HetznerObjectCosts::class)
                        ->metadataForPlan((string) $product->plan)],
                    'block-storage' => ['volume_offer' => app(\App\Services\Provisioning\HetznerVolumeCosts::class)
                        ->metadataForPlan((string) $product->plan)],
                    default => null,
                },
                // نیتِ «نمایندگی» همین‌جا قفل می‌شود و در لحظهٔ تحویل دوباره
                // حدس زده نمی‌شود — دلیلش روی `Product::isReseller()`.
                'is_reseller'   => $product->isReseller(),
                'domain'        => $domain,
            ]);

            return $this->issueOrderInvoice($service, $product, $domainQuote);
        });

        \App\Models\ActivityLog::record($customer->id, 'purchase',
            __('ui.act_order_pkg', [
                'name'   => $product->name,
                'domain' => $domain,
                'tail'   => Service::labelFor($cycle).($country ? ' · '.$country : ''),
            ]),
            $request, 'customer', $invoice->service_id);

        // اعلانِ سفارشِ تازه به مدیر (هنوز پرداخت نشده — پرداختش اعلانِ جدا دارد)
        app(\App\Services\Notify\AdminNotifier::class)->event('سفارشِ جدید (در انتظارِ پرداخت)', [
            'مشتری' => $customer->displayName().' ('.$customer->code.')',
            'پکیج'  => $product->name,
            __('panel.field_domain') => $domain,
            'دوره'  => Service::labelFor($cycle),
            'مکان'  => $country,
            'مبلغ'  => fa_num(number_format((int) $invoice->total)).' تومان',
        ], null, '🛒', [[
            ['text' => '👤 پروفایلِ مشتری', 'data' => \App\Services\Bale\Admin\AdminBaleRouter::CB_PREFIX.'c:'.$customer->id],
            ['text' => '🧾 فاکتور', 'data' => \App\Services\Bale\Admin\AdminBaleRouter::CB_PREFIX.'i:'.$invoice->id],
        ]]);

        /*
        | رویدادِ پشتِ مرزِ console (ممیزی ۶ — رشد): با همان sid که از /order آمد،
        | تا «نرخِ بقای مرز» و «سهمِ دوره‌ها در سفارشِ نهایی» شمردنی شود.
        */
        $ho = (array) session('order_handoff', []);
        Funnel::log('order_placed', ['sku' => $product->slug, 'cycle' => $cycle, 'sid' => $ho['sid'] ?? '', 'ref' => $ho['ref'] ?? '', 'handoff_cycle' => $ho['cycle'] ?? '']);

        return redirect()->route($this->rp().'account.invoice', $invoice)
            ->with('ok', __('ui.stf_order_ok'));
    }

    /**
     * سفارشِ لایسنس نرم‌افزار — شناسه‌ی سرویس IP مشتری است، نه دامنه.
     *
     * 🔴 IP در ستونِ `domain` می‌نشیند و این عمدی است: applyPaid «دامنه‌ی
     * پرشده + بی‌سرور» را تحویلِ دستیِ ادمین می‌داند (provision_status=manual)
     * — دقیقاً مسیرِ درستِ لایسنس (فعال‌سازی نزدِ تأمین‌کننده، بعد «تحویل شد»).
     * ستونِ جدا یعنی مسیرِ تحویلِ تازه، و آن یعنی هر سه‌جای فهرست‌شده در
     * PaymentService باید هم‌زمان عوض شود؛ این‌جا هیچ‌کدام لازم نیست.
     */
    private function orderLicense(Request $request, Product $product): RedirectResponse
    {
        $cycles = array_keys((array) config('billing.cycles', []));

        $data = $request->validate([
            'cycle'      => ['required', \Illuminate\Validation\Rule::in($cycles)],
            'license_ip' => [
                /*
                | ⚠️ `ipv4` عمدی است و **نباید** به `ip` باز شود.
                |
                | یک بار همین کار را کردم به این گمان که «سرور اروپایی شاید
                | فقط IPv6 داشته باشد» — ولی خودِ لایسنسِ cPanel و DirectAdmin
                | به IPv4ِ اصلیِ سرور گره می‌خورد. پذیرفتنِ IPv6 یعنی سفارشی
                | ثبت شود که **قابلِ فعال‌سازی نیست**، و مشتری تازه چند روز
                | بعد بفهمد. ضمناً `isPublicIp` رنجِ مستندسازیِ IPv6
                | (`2001:db8::/32`) را رد نمی‌کند، پس گارد هم شل‌تر می‌شد.
                */
                'required', 'ipv4',
                function ($attr, $value, $fail) {
                    // لایسنس روی IP خصوصی/رزرو فعال‌شدنی نیست؛ همان قاعده‌ی SafeUrl
                    if (! \App\Services\SafeUrl::isPublicIp((string) $value)) {
                        $fail(__('panel.public_ip'));
                    }
                },
            ],
        ], [], ['cycle' => __('panel.field_cycle'), 'license_ip' => __('panel.field_ip')]);

        $customer = Auth::guard('customer')->user();
        $ip = trim($data['license_ip']);
        $cycle = $data['cycle'];

        // مبلغ در لحظه‌ی سفارش قفل می‌شود — بدون ضریبِ مکان (لایسنس مکان ندارد)
        $cyclePrice = $product->priceForCycle($cycle);

        $invoice = DB::transaction(function () use ($customer, $product, $ip, $cycle, $cyclePrice) {
            $service = Service::create([
                'customer_id'   => $customer->id,
                'name'          => $product->name,
                'description'   => trim(implode("\n", array_filter([
                    $product->description,
                    '🔑 فعال‌سازی لایسنس روی IP: '.$ip,
                ]))),
                'currency_code' => $product->currency_code,
                'price'         => $cyclePrice,
                'tax_percent'   => $product->tax_percent,
                'cycle'         => $cycle,
                'status'        => 'pending',
                'server_id'     => null,
                'plan'          => $product->plan,
                'domain'        => $ip,
            ]);

            return $this->issueOrderInvoice($service, $product);
        });

        \App\Models\ActivityLog::record($customer->id, 'purchase',
            __('ui.act_order_lic', ['name' => $product->name, 'ip' => $ip, 'cycle' => Service::labelFor($cycle)]),
            $request, 'customer', $invoice->service_id);

        app(\App\Services\Notify\AdminNotifier::class)->event('سفارشِ لایسنس (در انتظارِ پرداخت)', [
            'مشتری'  => $customer->displayName().' ('.$customer->code.')',
            'لایسنس' => $product->name,
            'IP'     => $ip,
            'دوره'   => Service::labelFor($cycle),
            'مبلغ'   => fa_num(number_format((int) $invoice->total)).' تومان',
        ], null, '🔑', [[
            ['text' => '👤 پروفایلِ مشتری', 'data' => \App\Services\Bale\Admin\AdminBaleRouter::CB_PREFIX.'c:'.$customer->id],
            ['text' => '🧾 فاکتور', 'data' => \App\Services\Bale\Admin\AdminBaleRouter::CB_PREFIX.'i:'.$invoice->id],
        ]]);

        return redirect()->route($this->rp().'account.invoice', $invoice)
            ->with('ok', __('ui.stf_order_ok_lic'));
    }

    /** دامنهٔ نهایی + یادداشت بر اساس حالت (دارم/می‌خرم/زیردامنه) */
    private function resolveDomain(array $data): array
    {
        return match ($data['domain_mode']) {
            'have' => [
                filled($data['domain'] ?? null) ? strtolower(trim($data['domain'])) : null,
                '',
            ],
            'buy' => [
                filled($data['domain_buy'] ?? null) ? strtolower(trim($data['domain_buy'])) : null,
                '',
            ],
            'subdomain' => [
                filled($data['subdomain'] ?? null) ? strtolower(trim($data['subdomain'])).'.servernet.cloud' : null,
                'زیردامنهٔ رایگانِ سرورنت',
            ],
            default => [null, ''],
        };
    }

    /**
     * پیش‌فاکتورِ اولین دوره — شاملِ هزینهٔ راه‌اندازی (اگر باشد).
     *
     * ⚠️ خودِ ساختِ فاکتور در `ProductInvoiceIssuer` است، چون فروشِ تلفنی از
     * رباتِ بله هم دقیقاً همان فاکتور را می‌خواهد. اعلانِ زیر مالِ همین مسیر
     * است (مشتری خودش سفارش داده) و عمداً منتقل نشد.
     */
    private function issueOrderInvoice(Service $service, Product $product, ?\App\Models\DomainQuote $domainQuote = null): Invoice
    {
        $invoice = app(\App\Services\Billing\ProductInvoiceIssuer::class)->issue($service, $product);
        if ($domainQuote !== null) app(\App\Services\Domain\HostingDomainPurchase::class)->attach($service, $invoice, $domainQuote);

        /*
        | دو رویداد که تا امروز هیچ‌کدام وجود نداشتند: «ثبتِ سفارش» و «صدورِ
        | پیش‌فاکتور».
        |
        | ⚠️ الگوی `invoice` سال‌ها در پنلِ الگوها بود و مدیر می‌توانست متنش را
        | ویرایش کند و «ذخیره شد» بگیرد — و **هیچ کدی صدایش نمی‌زد**. این‌جا
        | اولین فراخوانش است.
        */
        try {
            $notifier = app(\App\Services\Notify\Notifier::class);
            $link = console_lroute('account.invoice', $invoice);
            $amount = fa_num(number_format((int) $invoice->total)).' تومان';

            $notifier->fire('service_ordered', $service->customer,
                ['service' => $service->name, 'amount' => $amount],
                '🧾 سفارشِ «'.$service->name.'» ثبت شد.',
                [], url('/admin/customers/'.$service->customer_id), '🧾');

            $notifier->fire('invoice', $service->customer,
                ['number' => (string) $invoice->number, 'amount' => $amount, 'link' => $link],
                'پیش‌فاکتورِ '.fa_num((string) $invoice->number).' به مبلغِ '.$amount
                .' صادر شد. پس از پرداخت، سرویس **خودکار** تحویل می‌شود: '.$link,
                [], url('/admin/customers/'.$service->customer_id), '🧾');
        } catch (\Throwable $e) {
            // اعلان هرگز نباید سفارشِ ثبت‌شده را بشکند
            \App\Support\ErrorTracker::note('notify', $e, ['invoice' => $invoice->id]);
        }

        return $invoice;
    }

    private function rp(): string
    {
        return \App\Providers\AppServiceProvider::LOCALES[app()->getLocale()] ?? '';
    }
}
