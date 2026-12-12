<?php

namespace App\Services\Finance;

use App\Models\AiUsage;
use App\Models\BusinessEntry;
use App\Models\CreditEntry;
use App\Models\Domain;
use App\Models\FinanceVoucher;
use App\Models\IdentityRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCost;
use App\Models\SnappPayOrderEvent;
use App\Services\Domain\DomainCostFloor;
use App\Support\ErrorTracker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * دفتر مالی کسب‌وکار — ثبت و محاسبه در یک جا.
 *
 * هر عددی که داشبورد نشان می‌دهد از همین کلاس می‌آید، و هر عدد جمعِ ردیف‌های
 * واقعی است. هیچ‌جای دیگر برنامه حق ندارد مستقیم در جدول بنویسد؛ همه از این
 * درگاه رد می‌شوند تا قاعده‌ها (idempotency، جهت درست، ارز پایه) یک‌جا باشند.
 */
class BusinessLedger
{
    /** جهتِ هر نوع — تا کنترلر مجبور نباشد یادش باشد */
    private const DIRECTION = [
        'capital' => 'in',
        'revenue' => 'in',
        'tax_collected' => 'in',
        'expense' => 'out',
        'expense_reversal' => 'in',
        'ai_rev_adjust' => 'out', 'ai_tax_adjust' => 'out', 'ai_cost_adjust' => 'out', 'hourly_refund' => 'out', 'fx_gain' => 'in', 'fx_loss' => 'out', 'fx_gain_rev' => 'out', 'fx_loss_rev' => 'in',
        'tax_paid' => 'out',
        'withdrawal' => 'out',
        'refund' => 'out',
        'identity_refund' => 'out',
        'id_tax_refund' => 'out',
    ];

    /** دسته‌های هزینه — کلید ثابت، برچسب در زبان */
    public const EXPENSE_CATEGORIES = [
        'server', 'api_kyc', 'api_sms', 'domain_wholesale',
        'payment_fee', 'salary', 'marketing', 'other',
    ];

    /**
     * برچسبِ فارسیِ دسته‌ها — **تنها منبع**.
     *
     * ⚠️ تا امروز فقط داخلِ `finance.blade.php` بود. حالا رباتِ بله هم همین
     * دسته‌ها را نشان می‌دهد؛ کپی‌کردنِ نگاشت یعنی روزی یکی‌شان دسته‌ای را
     * عوض کند و پنل و ربات دو نام برای یک چیز بگویند.
     */
    public const CATEGORY_LABELS = [
        'server' => 'سرور و زیرساخت',
        'api_kyc' => 'احراز هویت (زحل)',
        'api_sms' => 'پیامک',
        'domain_wholesale' => 'خرید عمده دامنه',
        'payment_fee' => 'کارمزد درگاه',
        'salary' => 'حقوق',
        'marketing' => 'بازاریابی',
        'other' => 'سایر',
    ];

    /** برچسبِ یک دسته، یا خودِ کلید اگر ناشناخته بود. */
    public static function categoryLabel(?string $key): string
    {
        return self::CATEGORY_LABELS[$key] ?? (string) $key;
    }

    /**
     * تا وقتی جدول ساخته نشده (مثلاً روی سروری که هنوز مهاجرت نکرده)، هیچ
     * چیز نباید بشکند. این نگهبان همه‌جا مقدم است.
     */
    public function ready(): bool
    {
        return Schema::hasTable('business_ledger');
    }

    // ─────────────────────────────── ثبت ───────────────────────────────

    /**
     * ثبت خودکار درآمد از یک پرداختِ موفق.
     *
     * مبنا دار: از فاکتور واقعی خوانده می‌شود. بخش خدمت (subtotal) درآمد است
     * و بخش مالیات جدا، چون مالیات پول ما نیست.
     *
     * idempotent: unique روی (source, kind) در دیتابیس جلوی ثبت دوباره را
     * می‌گیرد، پس اگر پرداخت دو بار settle شود، درآمد دو بار ثبت نمی‌شود.
     */
    public function recordPayment(Payment $payment): void
    {
        if (! $this->ready() || ! $payment->isPaid()) {
            return;
        }

        $invoice = $payment->invoice;

        if ($invoice === null) {
            return;
        }

        // ⚠️ کارمزد **قبل** از شاخهٔ topup ثبت می‌شود: شارژِ کیفِ پول درآمد
        // نیست، ولی درگاه کارمزدش را گرفته و آن پول واقعاً از ما رفته. اگر
        // این خط پایین‌تر می‌بود، کارمزدِ همهٔ شارژها بی‌صدا گم می‌شد.
        $this->recordGatewayFee($payment);

        // افزایش اعتبار درآمد نیست — بدهی است تا وقتی مشتری خرجش کند. درآمد
        // موقع مصرف اعتبار روی فاکتور خدمت شناسایی می‌شود، نه اینجا.
        if ($invoice->kind === 'topup' || (Schema::hasTable('marketing_payment_reconciliations') &&
            DB::table('marketing_payment_reconciliations')->where('payment_id', $payment->id)->exists())) {
            return;
        }

        // سهم این پرداخت از فاکتور (ممکن است پرداخت جزئی باشد)
        $paid = $payment->amount;
        $total = max(1, $invoice->total);

        // نسبت مالیات همان نسبت فاکتور است
        $taxPortion = intdiv($invoice->tax * $paid, $total);
        $revenuePortion = $paid - $taxPortion;

        if ($revenuePortion > 0) {
            $this->post('revenue', $revenuePortion, occurredAt: $payment->paid_at, source: $payment,
                note: 'درآمد فاکتور '.$invoice->number, currency: $invoice->currency_code);
        }

        if ($taxPortion > 0) {
            // نوعِ متفاوت (tax_collected) خودش این ردیف را از revenue جدا
            // می‌کند، پس هر دو می‌توانند به یک پرداخت وصل شوند
            $this->post('tax_collected', $taxPortion, occurredAt: $payment->paid_at, source: $payment,
                note: 'مالیات فاکتور '.$invoice->number, currency: $invoice->currency_code);
        }
    }

    /**
     * کارمزدِ درگاه، به‌عنوان هزینهٔ واقعی.
     *
     * ═══ حفره‌ای که ممیزیِ شهریور ۱۴۰۵ پیدا کرد ═══
     *
     * 🔴 `payments.fee` و `fee_type` از پاسخِ verify پر می‌شدند و **هیچ‌جای
     * برنامه خوانده نمی‌شدند**. دستهٔ `payment_fee` تعریف شده بود و هیچ
     * نویسنده‌ای نداشت. نتیجه: سودِ گزارش‌شده به اندازهٔ کلِ کارمزدِ سالانه
     * بیش‌برآورد بود — و چون کارمزد هزینهٔ قابلِ قبول است، مالیاتِ بیشتری هم
     * بابتش داده می‌شد. دادهٔ درست از قبل موجود بود، فقط کسی جمعش نمی‌کرد.
     *
     * ⚠️ **فقط وقتی کارمزد را ما داده باشیم.** زرین‌پال `fee_type` را
     * `Merchant` یا `Payer` برمی‌گرداند؛ اگر `Payer` باشد کارمزد را مشتری
     * روی مبلغ پرداخته و هزینهٔ ما نیست. حالتِ نامعلوم هم ثبت نمی‌شود —
     * همان قاعدهٔ `recordApiCost`: حدس وارد دفتر نمی‌شود. ولی بی‌صدا هم رد
     * نمی‌شود، تا «هزینهٔ گمشده» دیده شود.
     *
     * نوعِ ردیف (`expense`) با `revenue` و `tax_collected` فرق دارد، پس روی
     * همان پرداخت می‌نشیند بی‌آنکه کلیدِ یکتای (منبع، نوع) را بشکند.
     */
    private function recordGatewayFee(Payment $payment): void
    {
        $fee = (int) $payment->fee;

        if ($fee <= 0) {
            return;
        }

        $bearer = mb_strtolower(trim((string) $payment->fee_type));

        if ($bearer !== 'merchant') {
            if ($bearer !== 'payer') {
                ErrorTracker::noteOnce('finance',
                    'کارمزد درگاه ثبت نشد — معلوم نیست پرداخت‌کننده‌اش کیست', 3600,
                    ['payment' => $payment->id, 'fee_type' => $payment->fee_type ?: '(خالی)']);
            }

            return;
        }

        $this->post('expense', $fee, category: 'payment_fee',
            occurredAt: $payment->paid_at, source: $payment,
            note: 'کارمزد درگاه '.$payment->gateway.' — پرداخت '.$payment->id,
            currency: $payment->currency_code);
    }

    /**
     * ثبت خودکار هزینهٔ یک تماس API (زحل، پیامک، درگاه).
     *
     * این همان چیزی است که هزینه‌ها را «مبنا دار» می‌کند: هر استعلام زحل که
     * پول واقعی خرج می‌کند، همان لحظه به‌عنوان هزینه ثبت می‌شود، نه اینکه
     * صاحب کسب‌وکار آخر ماه حدس بزند چقدر خرج کرده.
     *
     * مبلغِ هر تماس را صاحب کسب‌وکار در «هزینه‌های سرویس‌ها»ی پنل می‌نویسد
     * (جدول service_costs)؛ اگر ننوشته باشد به config برمی‌گردد. تا وقتی عددی
     * وارد نشده و صفر است، هیچ ردیفی ثبت نمی‌شود — یعنی حدسِ اشتباه وارد گزارش
     * نمی‌شود، نه اینکه عددِ ساختگی جا بگیرد.
     *
     * @param  string  $ref  توضیح این تماس برای ردِ بازرسی (نه idempotency —
     *                       هر تماس یک خرج واقعی است، حتی تلاش دوباره)
     */
    public function recordApiCost(string $category, string $service, string $ref): void
    {
        if (! $this->ready()) {
            return;
        }

        $amount = ServiceCost::amountFor($service);

        if ($amount <= 0) {
            return;
        }

        // هر تماس API یک خرج واقعی است — حتی تلاش دوباره پول جدا می‌گیرد. پس
        // بدون dedup، یک ردیف به ازای هر تماس. سوءاستفاده را rate-limit بالادست
        // می‌گیرد، نه این‌جا.
        $this->post('expense', $amount, category: $category, occurredAt: now(),
            note: 'هزینهٔ '.$service.' — '.$ref);
    }

    /**
     * ثبتِ اجارهٔ **یک ماهِ** یک سرور.
     *
     * ═══ چرا این متد لازم بود ═══
     *
     * تا امروز درآمد خودکار ثبت می‌شد و هزینه فقط دستی، پس «سودِ خالص» عملاً
     * درآمد منهای چیزی بود که صاحبِ کسب‌وکار یادش مانده وارد کند — و همیشه به
     * نفعِ خوش‌بینی خطا می‌داد. اجارهٔ سرور بزرگ‌ترین قلمِ همان هزینهٔ فراموش‌شده
     * است.
     *
     * 🔴 **idempotency از دیتابیس می‌آید، نه از حافظهٔ کرون.** کلیدِ طبیعی
     * (kind, category, period, ref_id) در ایندکسِ یکتا نشسته، پس حتی اگر کرون
     * ده بار در روز بدود یا دو نفر هم‌زمان دستی اجرا کنند، ماهِ تکراری ثبت
     * نمی‌شود. تکیه بر «قبلاً چک کردم» در کدِ مالی کافی نیست.
     *
     * ⚠️ `source` عمداً ست نمی‌شود. ایندکسِ یکتای قدیمیِ
     * (source_type, source_id, kind) فقط **یک** ردیف به‌ازای هر منبع اجازه
     * می‌دهد؛ با آن، ماهِ دوم هر سرور بی‌صدا رد می‌شد. شناسهٔ سرور در `ref_id`
     * می‌نشیند که کلیدِ خارجی ندارد — سابقهٔ مالی نباید با حذفِ ماشین از تاریخ
     * پاک شود.
     *
     * ⚠️ مبلغ **تومان** است و تبدیلش بیرون از این متد انجام شده. دلیلش این
     * است که نرخِ تاریخی در این پروژه ذخیره نمی‌شود؛ فراخوان باید بداند با
     * نرخِ چه روزی حساب کرده و در `note` بنویسد.
     *
     * @return BusinessEntry|null ردیفِ تازه یا موجود؛ null اگر ثبت‌شدنی نبود
     */
    public function recordServerRent(int $serverId, string $period, int $amountToman, Carbon $occurredAt, string $note): ?BusinessEntry
    {
        if (! $this->ready() || $amountToman <= 0 || $serverId <= 0) {
            return null;
        }

        if (! $this->supportsPeriods()) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}$/', $period) !== 1) {
            return null;
        }

        try {
            return BusinessEntry::firstOrCreate(
                ['kind' => 'expense', 'category' => 'server', 'period' => $period, 'ref_id' => $serverId],
                [
                    'currency_code' => 'IRT',
                    'direction' => self::DIRECTION['expense'],
                    'amount' => $amountToman,
                    'occurred_at' => $occurredAt->toDateString(),
                    'note' => mb_substr($note, 0, 255),
                    'created_by' => null,          // خودکار، نه دستی
                ],
            );
        } catch (\Throwable $e) {
            /*
            | 🔴 «از قبل بود» و «نشد» دو چیزِ کاملاً متفاوت‌اند و نباید هر دو
            | `null` برگردانند.
            |
            | نسخهٔ اول هر خطا را به null تبدیل می‌کرد و فراخوان آن را «از قبل
            | ثبت شده» می‌شمرد. یعنی یک ستونِ جامانده یا قفلِ دیتابیس، خروجیِ
            | **بایت‌به‌بایت یکسان** با یک ماهِ سالم می‌داد: «ثبت‌شده: ۰ · از
            | قبل بود: ۵» با کدِ خروجیِ موفق — و هزینهٔ آن ماه بی‌صدا از دفتر
            | غایب می‌مانْد.
            |
            | پس برخوردِ یکتایی دوباره پرس‌وجو می‌شود و **خودِ ردیف** برمی‌گردد؛
            | فقط شکستِ واقعی `null` می‌دهد.
            */
            $msg = mb_strtolower($e->getMessage());

            if (str_contains($msg, 'unique') || str_contains($msg, 'duplicate')) {
                return BusinessEntry::where('kind', 'expense')->where('category', 'server')
                    ->where('period', $period)->where('ref_id', $serverId)->first();
            }

            ErrorTracker::note('finance', $e, ['step' => 'server-rent', 'server' => $serverId]);

            return null;
        }
    }

    /**
     * آیا این نصب ستون‌های دوره‌ای را دارد؟
     *
     * ⚠️ مهاجرت‌های پروداکشن دستی اجرا می‌شوند، پس کد همیشه مدتی جلوتر از
     * دیتابیس است. بی‌این گارد، کرونِ ماهانه در آن پنجره هر بار استثنا
     * می‌داد — و یک استثنا در `schedule:run` کلِ آن دقیقه را می‌کشد.
     */
    public function supportsPeriods(): bool
    {
        return $this->ready() && Schema::hasColumn('business_ledger', 'period');
    }

    /** ثبت خودکار بازگشت وجه به مشتری */
    public function recordRefund(Payment $payment, int $amount, ?string $note = null): void
    {
        if (! $this->ready() || $amount <= 0) {
            return;
        }

        $this->post('refund', $amount, occurredAt: now(), source: $payment,
            note: $note ?? ('بازگشت وجه پرداخت '.$payment->id),
            currency: $payment->currency_code);
    }

    /**
     * درآمدِ فاکتوری که با **اعتبار** تسویه شده — نه از درگاه.
     *
     * ═══ حفره‌ای که ممیزیِ شهریور ۱۴۰۵ پیدا کرد ═══
     *
     * 🔴 `recordPayment()` به ردیفِ `Payment` بند است؛ ولی API نمایندگیِ
     * دامنه از اعتبارِ داخلی کم می‌کند و هیچ `Payment`ی نمی‌سازد. نتیجه:
     * **۱۰۰٪ درآمدِ دامنهٔ نمایندگی و مالیاتش از /admin/finance غایب بود** —
     * پول واقعی می‌آمد و دفتر چیزی نمی‌دید.
     *
     * idempotent روی (فاکتور، نوع) — دو بار صدازدن یک ردیف می‌سازد.
     */
    public function recordCreditSale(Invoice $invoice): void
    {
        if (! $this->ready() || (int) $invoice->paid <= 0) {
            return;
        }

        $paid = (int) $invoice->paid;
        $total = max(1, (int) $invoice->total);

        $taxPortion = intdiv((int) $invoice->tax * $paid, $total);
        $revenuePortion = $paid - $taxPortion;

        if ($revenuePortion > 0) {
            $this->post('revenue', $revenuePortion, occurredAt: now(), source: $invoice,
                note: 'درآمد فاکتور '.$invoice->number.' (تسویه از اعتبار)', currency: $invoice->currency_code);
        }

        if ($taxPortion > 0) {
            $this->post('tax_collected', $taxPortion, occurredAt: now(), source: $invoice,
                note: 'مالیات فاکتور '.$invoice->number, currency: $invoice->currency_code);
        }
    }

    /**
     * مصرفِ اعتبار **بدونِ فاکتور** — سرورِ ابریِ ساعتی.
     *
     * ═══ آخرین حفرهٔ درآمدیِ ممیزیِ شهریور ۱۴۰۵ ═══
     *
     * 🔴 مترِ ساعتی نه فاکتور می‌سازد نه `Payment`؛ مستقیم از `credit_ledger`
     * کم می‌کند. `recordPayment` به پرداختِ متصل‌به‌فاکتور نیاز دارد و
     * `recordCreditSale` به فاکتور — پس هیچ‌کدام این مسیر را نمی‌گرفتند و
     * **کلِ درآمدِ خطِ ساعتی** از /admin/finance غایب بود، در حالی که هزینهٔ
     * همان سرورها ثبت می‌شد. یعنی دفتر آن خط را زیان‌ده نشان می‌داد.
     *
     * ═══ چرا منبع، خودِ ردیفِ اعتبار است ═══
     *
     * کلیدِ یکتای دفتر (منبع، نوع) است. اگر منبع را `Service` بگذاریم، کسرِ
     * ساعتِ دوم روی همان سرویس با ردیفِ اولی برخورد می‌کند و `firstOrCreate`
     * **بی‌صدا** چیزی نمی‌نویسد — یعنی فقط ساعتِ اول درآمد می‌شد. هر ردیفِ
     * `CreditEntry` یک رویدادِ مالیِ مستقل است، پس منبعِ درست خودِ اوست و
     * اجرای دوبارهٔ کرون هم چیزی را دو بار ثبت نمی‌کند.
     *
     * ⚠️ مالیات تفکیک نمی‌شود، چون این کسرها اصلاً مالیات ندارند: مسیرِ خریدِ
     * ساعتی `tax_percent = 0` را هاردکد کرده. پس کلِ مبلغ درآمد است — همان
     * چیزی که واقعاً اتفاق افتاده. اگر روزی برای ساعتی فاکتورِ مالیات‌دار
     * صادر شود، تفکیک هم باید همان‌جا اضافه شود.
     *
     * ⚠️ فقط دلیل‌های سفیدشده. `invoice_payment` از مسیرِ رسمیِ `Payment` رد
     * می‌شود و اگر این‌جا هم ثبت شود، درآمد **دو برابر** می‌شود.
     */
    public const CREDIT_SPEND_REASONS = ['verify_success', 'cloud_hourly', 'cloud_hourly_hold', 'cloud_hourly_convert'];

    /** Same outer transaction as wallet capture. Source/kind uniqueness supplies dedup. */
    public function recordIdentitySale(IdentityRequest $request): void
    {
        if (! $this->ready()) {
            throw new \RuntimeException('Business ledger unavailable');
        }
        $q = $request->quote;
        // Supplier tax is already in the cost basis; no unapproved tax-recovery credit.
        foreach (['revenue' => $q['sell_irt'], 'tax_collected' => $q['tax_irt'], 'expense' => $q['cost_irt']] as $kind => $amount) {
            if ($amount > 0) {
                $this->post($kind, $amount, category: 'identity_api', source: $request, note: 'Identity API '.$request->public_id);
            }
        }
    }

    public function recordIdentityRefund(IdentityRequest $request): void
    {
        if (! $this->ready()) {
            throw new \RuntimeException('Business ledger unavailable');
        }
        foreach (['identity_refund' => $request->quote['sell_irt'], 'id_tax_refund' => $request->quote['tax_irt']] as $kind => $amount) {
            if ($amount > 0) {
                $this->post($kind, $amount, category: 'identity_api', source: $request, note: 'Identity correction '.$request->public_id);
            }
        }
    }

    public const CREDIT_REFUND_REASONS = ['cloud_hourly_refund', 'ln_price_adjustment', 'refund'];

    public function recordCreditSpend(CreditEntry $entry): void
    {
        if ((int) $entry->amount > 0) {
            $this->recordHourlyRefund($entry);

            return;
        }
        if (! $this->ready()) {
            return;
        }

        // کسر است که درآمد می‌سازد، نه شارژ — علامت را همین‌جا می‌سنجیم
        $amount = -1 * (int) $entry->amount;

        if ($amount <= 0 || ! in_array($entry->reason, self::CREDIT_SPEND_REASONS, true)) {
            return;
        }

        $this->post('revenue', $amount, occurredAt: $entry->created_at, source: $entry,
            note: 'درآمد مصرفِ اعتبار — '.$entry->reason,
            currency: $entry->currency_code ?: 'IRT');
    }

    public function isHourlyRefund(CreditEntry $entry): bool
    {
        if ((int) $entry->amount <= 0 || ! in_array($entry->reason, self::CREDIT_REFUND_REASONS, true)
            || $entry->source_type !== (new Service)->getMorphClass()) {
            return false;
        }
        $service = Service::find($entry->source_id);
        if (! $service) {
            return false;
        }
        if ($entry->reason === 'cloud_hourly_refund') {
            return true;
        }
        if (Invoice::where('service_id', $service->id)->where('paid', '>', 0)->exists()) {
            return false;
        }

        return CreditEntry::where('source_type', $entry->source_type)->where('source_id', $entry->source_id)
            ->where('amount', '<', 0)->whereIn('reason', self::CREDIT_SPEND_REASONS)->exists();
    }

    private function recordHourlyRefund(CreditEntry $entry): void
    {
        if (! $this->ready() || ! $this->isHourlyRefund($entry)) {
            return;
        }
        $this->post('hourly_refund', (int) $entry->amount, occurredAt: $entry->created_at, source: $entry,
            note: 'Hourly refund / '.$entry->reason, currency: $entry->currency_code ?: 'IRT');
    }

    /**
     * بازگشتِ وجه بر مبنای **فاکتور** — برای مسیرهایی که Payment ندارند.
     *
     * 🔴 `recordRefund()` صفر فراخوان داشت: هر سه مسیرِ بازگشتِ وجهِ دامنه
     * (ثبتِ ناموفق، تمدیدِ ناموفق، انتقالِ ردشده) به `credit_ledger` واریز
     * می‌کنند نه به درگاه، پس Payment در دست ندارند — و دفترِ کسب‌وکار
     * رفاندها را نمی‌دید: ستونِ `refund` در /admin/finance همیشه صفر بود و
     * سودِ گزارش‌شده به همان اندازه دروغ می‌گفت.
     *
     * idempotent روی (فاکتور، refund) — کرونِ ساعتی دو بار ثبت نمی‌کند.
     */
    /**
     * بازگشتِ وجه با منبعِ دلخواه — برای بازگشت‌هایی که روی یک فاکتور **تکرار** می‌شوند.
     *
     * 🔴 `recordInvoiceRefund` روی (فاکتور، refund) یکتاست. برای بازگشتِ
     * یک‌باره درست است، ولی اسنپ‌پی صریحاً خواسته یک سفارش بتواند **چند بار**
     * کاهش بخورد و بعد هم لغو شود. با منبعِ فاکتور، دومین بازگشت با اولی
     * برخورد می‌کرد و `firstOrCreate` بی‌صدا چیزی نمی‌نوشت — پولی که واقعاً
     * برگشته، در دفتر همچنان درآمد می‌ماند.
     *
     * منبع باید خودِ رویداد باشد (مثلاً ردیفِ snapppay_order_events): هر عملِ
     * ادمین یک ردیفِ مستقل است، پس هر بازگشت ردیفِ دفتریِ خودش را می‌گیرد.
     */
    public function recordRefundFor(Model $source, int $amount, string $currency, string $note): void
    {
        if (! $this->ready() || $amount <= 0) {
            return;
        }

        $this->post('refund', $amount, occurredAt: now(), source: $source,
            note: $note, currency: $currency);
    }

    public function recordInvoiceRefund(Invoice $invoice, int $amount, ?string $note = null): void
    {
        if (! $this->ready() || $amount <= 0) {
            return;
        }

        $this->post('refund', $amount, occurredAt: now(), source: $invoice,
            note: $note ?? ('بازگشت وجه فاکتور '.$invoice->number),
            currency: $invoice->currency_code);
    }

    /**
     * هزینهٔ **خریدِ عمدهٔ دامنه** — دستهٔ `domain_wholesale` که تا ممیزیِ
     * شهریور ۱۴۰۵ تعریف شده بود ولی هیچ نویسنده‌ای نداشت: بهای واقعیِ
     * رجیسترار هیچ‌جا ثبت نمی‌شد و مارجینِ دامنه در گزارش‌ها ~۱۰۰٪ نمایش
     * داده می‌شد.
     *
     * در لحظهٔ **موفقیتِ واقعی** (ثبت/تمدید/انتقال نزدِ رجیسترار) صدا زده
     * می‌شود — همان لحظه‌ای که پول واقعاً از حسابِ ما نزدِ رجیسترار رفت.
     * منبعِ idempotency فاکتورِ همان رویداد است، پس تمدیدِ سالِ بعد ردیفِ
     * تازهٔ خودش را می‌گیرد.
     *
     * ⚠️ اگر بهای تمام‌شده یا نرخِ ارز در دست نباشد، هیچ ردیفی ثبت نمی‌شود
     * — حدسِ ساختگی وارد دفتر نمی‌شود (همان قاعدهٔ `recordApiCost`) ولی در
     * ردیاب دیده می‌شود تا «هزینهٔ گمشده» بی‌صدا نماند.
     */
    public function recordDomainWholesale(Domain $domain, string $stage, int $years = 1, ?Invoice $invoice = null): void
    {
        if (! $this->ready()) {
            return;
        }

        try {
            $invoice ??= Invoice::where('domain_id', $domain->id)
                ->where('kind', 'domain')->where('paid', '>', 0)->orderByDesc('id')->first();
            if ($invoice === null || (int) $invoice->domain_id !== (int) $domain->id
                || (int) $invoice->customer_id !== (int) $domain->customer_id || $invoice->status !== 'paid') {
                return;
            }
            if ($invoice->supplier_account_id && ! $invoice->supplier_quote
                && ! \App\Services\Domain\DomainSupplierLifecycle::legacyCompatible($domain)) {
                ErrorTracker::noteOnce('finance', 'Domain wholesale cost awaits supplier debit reconciliation.', 3600,
                    ['invoice_id' => $invoice->id, 'stage' => $stage]);
                return;
            }
            if ($invoice->supplier_account_id && $invoice->supplier_quote) {
                $snapshot = (array) $invoice->supplier_quote;
                $receipt = (array) ($snapshot['purchase_evidence'] ?? []);
                $operation = $stage === 'register' ? 'create' : $stage;
                // A spending ceiling is not an expense receipt. Keep missing proof in the manual queue.
                if ((int) $invoice->supplier_account_id !== (int) $domain->supplier_account_id
                    || (int) ($snapshot['supplier_account_id'] ?? 0) !== (int) $invoice->supplier_account_id
                    || ($snapshot['operation'] ?? null) !== $operation || (int) ($snapshot['period_months'] ?? 0) !== $years * 12
                    || ($receipt['cost_status'] ?? null) !== 'provider_reported'
                    || ! is_int($receipt['purchase_minor'] ?? null) || $receipt['purchase_minor'] <= 0
                    || ($receipt['currency'] ?? null) !== ($snapshot['currency'] ?? null)) {
                    ErrorTracker::noteOnce('finance', 'Domain wholesale cost awaits supplier debit reconciliation.', 3600,
                        ['invoice_id' => $invoice->id, 'stage' => $stage]);
                    return;
                }
                $fx = (array) ($snapshot['fx_snapshot'] ?? []);
                $amount = \App\Services\Domain\Pricing\DomainMoney::ceilRatio(
                    \App\Services\Domain\Pricing\DomainMoney::multiply($receipt['purchase_minor'], (int) ($fx['numerator'] ?? 0)),
                    (int) ($fx['denominator'] ?? 0));
            } else {
                $amount = app(DomainCostFloor::class)->wholesaleToman($domain, $stage, $years);
            }

            if ($amount <= 0) {
                if ((int) $domain->cost_amount > 0) {
                    ErrorTracker::noteOnce('domain',
                        'هزینهٔ عمدهٔ دامنه ثبت نشد — نرخِ ارز در دسترس نیست', 3600,
                        ['domain' => $domain->domain, 'stage' => $stage]);
                }

                return;
            }

            $labels = ['register' => 'ثبت', 'renew' => 'تمدید', 'transfer' => 'انتقال'];

            $this->post('expense', $amount, category: 'domain_wholesale',
                occurredAt: now(), source: $invoice,
                note: 'خرید عمده — '.($labels[$stage] ?? $stage).' '.$domain->domain);
        } catch (\Throwable $e) {
            // دفتر هرگز مسیرِ ثبت/تمدید را نمی‌شکند
            ErrorTracker::note('finance', $e, ['area' => 'domain-wholesale', 'domain' => $domain->domain]);
        }
    }

    /**
     * ثبت دستی توسط صاحب کسب‌وکار — سرمایه، هزینه، برداشت، پرداخت مالیات.
     */
    public function manual(string $kind, int $amount, ?string $category, ?Carbon $occurredAt, ?string $note, ?int $userId): ?BusinessEntry
    {
        if (! $this->ready() || $amount <= 0 || ! isset(self::DIRECTION[$kind])) {
            return null;
        }

        return $this->post($kind, $amount, category: $category, occurredAt: $occurredAt,
            note: $note, userId: $userId);
    }

    /** Called inside the existing customer/reservation/usage transaction; never touches the wallet. */
    public function recordAiUsage(AiUsage $usage, bool $correction = false): void
    {
        if (! $this->ready() || ! in_array($usage->status, AiUsage::CHARGED, true)) {
            return;
        }
        $gross = max(0, (int) $usage->charged_irt - (int) $usage->refunded_irt - (int) $usage->uncollected_irt);
        $quotedGross = max(1, (int) $usage->sell_irt + (int) $usage->tax_irt);
        $tax = (int) bcdiv(bcmul((string) $gross, (string) $usage->tax_irt, 0), (string) $quotedGross, 0);
        $net = $gross - $tax;
        $cost = max(0, (int) $usage->cost_irt);
        $when = $correction ? now() : ($usage->settled_at ?? now());
        $before = BusinessEntry::where('source_type', $usage->getMorphClass())->where('source_id', $usage->id)
            ->get()->keyBy('kind');
        if (! $correction) {
            foreach (['revenue' => $net, 'tax_collected' => $tax, 'expense' => $cost] as $kind => $amount) {
                if ($amount > 0) {
                    $this->post($kind, $amount, category: 'ai', occurredAt: $when, source: $usage, note: 'AI '.$usage->public_id);
                }
            }

            return;
        }
        // A historical row without the original snapshot cannot be corrected retrospectively at today's date.
        if (! $before->has('revenue') && ! $before->has('expense')) {
            ErrorTracker::noteOnce('finance', 'AI correction needs dated ledger reconciliation', 3600, ['usage' => $usage->public_id]);

            return;
        }
        $revenueBefore = (int) ($before['revenue']->amount ?? 0);
        $taxBefore = (int) ($before['tax_collected']->amount ?? 0);
        $costBefore = (int) ($before['expense']->amount ?? 0);
        foreach (['ai_rev_adjust' => max(0, $revenueBefore - $net), 'ai_tax_adjust' => max(0, $taxBefore - $tax),
            'expense_reversal' => max(0, $costBefore - $cost), 'ai_cost_adjust' => max(0, $cost - $costBefore)] as $kind => $amount) {
            if ($amount > 0) {
                $this->post($kind, $amount, category: 'ai', occurredAt: $when, source: $usage, note: 'AI correction '.$usage->public_id);
            }
        }
    }

    public function recordForex(FinanceVoucher $voucher, int $gain, bool $reversing = false): void
    {
        if ($gain === 0 || ! $this->ready()) {
            return;
        }
        $kind = $reversing ? ($gain > 0 ? 'fx_loss_rev' : 'fx_gain_rev') : ($gain > 0 ? 'fx_gain' : 'fx_loss');
        $this->post($kind, abs($gain), category: 'fx', occurredAt: Carbon::parse($voucher->occurred_at->toDateString(), 'Asia/Tehran'),
            source: $voucher, note: 'Realized FX / voucher '.$voucher->id, userId: $voucher->created_by);
    }

    public function recordDocumentedCost(FinanceVoucher $voucher, int $amount, bool $reversal = false): ?BusinessEntry
    {
        if (! $this->ready() || $amount <= 0) {
            return null;
        }

        return $this->post($reversal ? 'expense_reversal' : 'expense', $amount, category: $voucher->category,
            occurredAt: Carbon::parse($voucher->occurred_at->toDateString(), 'Asia/Tehran'), source: $voucher,
            note: 'Voucher #'.$voucher->id.' '.$voucher->note, userId: (int) $voucher->created_by);
    }

    private function post(
        string $kind,
        int $amount,
        ?string $category = null,
        ?Carbon $occurredAt = null,
        $source = null,
        ?string $note = null,
        ?int $userId = null,
        string $currency = 'IRT',
    ): ?BusinessEntry {
        /*
        | ⚠️ تاریخ باید به وقتِ **تهران** بیفتد، نه UTC.
        |
        | `config/app.timezone` عمداً UTC است و `now()` هم UTC می‌دهد. با
        | `toDateString()` خام، هر رویدادِ بینِ ۰۰:۰۰ تا ۰۳:۳۰ به وقتِ تهران
        | یک روز **عقب** ثبت می‌شد. برای یک روزِ معمولی بی‌اثر است؛ برای
        | تراکنشِ شبِ ۲۹ اسفند یعنی درآمد در سالِ مالیِ اشتباه نشسته — و قطعِ
        | زمانی دقیقاً همان چیزی است که در رسیدگی سؤال می‌شود.
        |
        | `copy()` لازم است: `setTimezone` نمونه را جابه‌جا می‌کند و بدونِ آن،
        | `$payment->paid_at` صداکننده هم عوض می‌شد.
        */
        $when = ($occurredAt ?? now())->copy()
            ->setTimezone(config('calendar.display_timezone', 'Asia/Tehran'));

        $values = [
            'currency_code' => $currency,
            'direction' => self::DIRECTION[$kind],
            'category' => $category,
            'amount' => $amount,
            'occurred_at' => $when->toDateString(),
            'note' => $note,
            'created_by' => $userId,
        ];

        // ردیفِ وصل به یک منبع (پرداخت) باید idempotent باشد: settle دوباره
        // نباید درآمد را دو بار ثبت کند. firstOrCreate روی کلید طبیعی
        // (منبع + نوع) این را تضمین می‌کند. ردیف دستی منبع ندارد، پس هر بار
        // یک ردیف تازه است — درست، چون سرمایه‌گذاری دوباره واقعاً رویداد نو است.
        if ($source !== null) {
            return BusinessEntry::firstOrCreate(
                ['source_type' => $source->getMorphClass(), 'source_id' => $source->getKey(), 'kind' => $kind],
                $values,
            );
        }

        return BusinessEntry::create($values + ['kind' => $kind]);
    }

    // ────────────────────────────── محاسبه ──────────────────────────────

    /**
     * همهٔ اعداد داشبورد، از دفتر واقعی. یک بار پرس‌وجو، بقیه در PHP — تا
     * هر عدد از همان مجموعه ردیف بیاید و ناسازگاری پیش نیاید.
     *
     * @return array<string,int|float|array>
     */
    public function summary(?Carbon $from = null, ?Carbon $to = null, ?FinanceFilter $filter = null): array
    {
        if (! $this->ready()) {
            return $this->empty();
        }

        // بازهٔ زمانی یک بار تعریف می‌شود و روی هر دو پرس‌وجو (پایه و ارزی)
        // می‌نشیند — وگرنه روزی یکی‌شان فیلتر می‌گیرد و دیگری نه.
        $window = function ($query) use ($from, $to, $filter) {
            if ($filter) {
                return $filter->apply($query);
            }
            if ($from) {
                $query->whereDate('occurred_at', '>=', $from->toDateString());
            }
            if ($to) {
                $query->whereDate('occurred_at', '<=', $to->toDateString());
            }

            return $query;
        };

        $q = $window(BusinessEntry::query()->where('currency_code', 'IRT'));

        // جمع به تفکیک نوع — یک پرس‌وجو
        $byKind = (clone $q)->selectRaw('kind, sum(amount) as s, count(*) as n')
            ->groupBy('kind')->get()->keyBy('kind');

        $sum = fn (string $k) => (int) ($byKind[$k]->s ?? 0);
        $cnt = fn (string $k) => (int) ($byKind[$k]->n ?? 0);

        $capital = $sum('capital');
        $withdrawal = $sum('withdrawal');
        $revenue = $sum('revenue') - $sum('identity_refund') - $sum('ai_rev_adjust');
        $taxCollected = $sum('tax_collected') - $sum('id_tax_refund') - $sum('ai_tax_adjust');
        $taxPaid = $sum('tax_paid');
        $expense = $sum('expense') + $sum('ai_cost_adjust') + $sum('fx_loss') - $sum('expense_reversal') - $sum('fx_loss_rev');
        $otherIncome = $sum('fx_gain') - $sum('fx_gain_rev');
        $refund = $sum('refund') + $sum('hourly_refund');

        $netCapital = $capital - $withdrawal;
        $capitalQuery = BusinessEntry::where('currency_code', 'IRT')->where('kind', 'capital');
        if ($to ?? $filter?->to) {
            $capitalQuery->whereDate('occurred_at', '<=', ($to ?? $filter->to)->toDateString());
        }
        $roiBasis = (int) $capitalQuery->sum('amount');
        $isSubset = $filter && collect($filter->values)->only(['q', 'kind', 'category', 'currency', 'origin'])->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'all')->isNotEmpty();
        $refundTax = $this->refundTax((clone $q)->where('kind', 'refund')->get());
        $revenue -= $refund - $refundTax;
        $taxCollected -= $refundTax;
        $netProfit = $revenue + $otherIncome - $expense;              // مالیات پاس‌ترو است، در سود نمی‌آید
        $taxLiability = $taxCollected - $taxPaid;          // بدهی مالیاتی به دولت
        // نقدینگی = هر چه وارد شد منهای هر چه خارج شد
        $cash = $capital + $revenue + $otherIncome + $taxCollected - $expense - $taxPaid - $withdrawal;

        // هزینه به تفکیک دسته
        $byCategory = (clone $q)->whereIn('kind', ['expense', 'expense_reversal', 'ai_cost_adjust', 'fx_loss', 'fx_loss_rev'])
            ->selectRaw("category, sum(case when kind in ('expense_reversal','fx_loss_rev') then -amount else amount end) as s")
            ->groupBy('category')->pluck('s', 'category')
            ->map(fn ($v) => (int) $v)->toArray();

        /*
        | ارزهای غیرِ پایه — تا دیگر بی‌صدا نیفتند.
        |
        | 🔴 همهٔ عددهای بالا عمداً فقط تومان‌اند، و این درست است: جدولِ
        | `exchange_rates` هیچ نویسنده‌ای ندارد، پس تاریخچهٔ نرخ وجود ندارد و
        | هر تبدیلی حدس است. حدس در گزارشِ مالی از نبودِ عدد بدتر است.
        |
        | ولی «فقط تومان» تا امروز یعنی ردیفِ یورویی در **هیچ‌کجای** داشبورد
        | دیده نمی‌شد — نه در درآمد، نه در مالیات، نه در نقدینگی. جمعش با
        | تومان غلط است، ولی ندیدنش هم غلط است. پس جدا شمرده و جدا نشان داده
        | می‌شود: عدد واقعی، با واحدِ خودش، بی‌هیچ تبدیلِ ساختگی.
        */
        $byCurrency = [];

        foreach ($window(BusinessEntry::query()->where('currency_code', '!=', 'IRT'))
            ->selectRaw('currency_code, kind, sum(amount) as s')
            ->groupBy('currency_code', 'kind')->get() as $row) {
            $byCurrency[$row->currency_code][$row->kind] = (int) $row->s;
        }

        return [
            'capital' => $capital,
            'withdrawal' => $withdrawal,
            'net_capital' => $netCapital,
            'revenue' => $revenue,
            'other_income' => $otherIncome,
            'revenue_count' => $cnt('revenue'),
            'expense' => $expense,
            'expense_count' => $cnt('expense'),
            'net_profit' => $netProfit,
            'margin' => $revenue > 0 ? round($netProfit / $revenue * 100, 1) : 0.0,
            'roi' => ! $isSubset && $roiBasis > 0 ? round($netProfit / $roiBasis * 100, 1) : null,
            'roi_capital_basis' => $roiBasis,
            'tax_collected' => $taxCollected,
            'tax_paid' => $taxPaid,
            'tax_liability' => $taxLiability,
            'refund' => $refund,
            'cash' => $cash,
            'by_category' => $byCategory,
            'by_currency' => $byCurrency,
        ];
    }

    /**
     * روند ماهانه — درآمد و هزینه و سود هر ماه، برای نمودار.
     *
     * @return array<int,array{label:string,revenue:int,expense:int,profit:int}>
     */
    public function monthlyTrend(int $months = 6, ?FinanceFilter $filter = null): array
    {
        if (! $this->ready()) {
            return [];
        }

        // تابع استخراج ماه در SQLite و MariaDB فرق دارد — درایور را از قبل
        // تشخیص می‌دهیم، نه با تلاش‌وخطا (که روی MySQL خطا می‌دهد نه خالی)
        $ymExpr = $this->isMysql()
            ? "date_format(occurred_at, '%Y-%m')"
            : "strftime('%Y-%m', occurred_at)";

        $trendQuery = $filter ? $filter->apply(BusinessEntry::query()) : BusinessEntry::query();
        $anchor = $filter?->to?->copy() ?? now('Asia/Tehran');
        $rows = $trendQuery
            ->where('currency_code', 'IRT')
            ->whereIn('kind', ['revenue', 'expense', 'expense_reversal', 'ai_cost_adjust', 'ai_rev_adjust', 'identity_refund', 'refund', 'hourly_refund', 'fx_gain', 'fx_gain_rev', 'fx_loss', 'fx_loss_rev'])
            ->whereDate('occurred_at', '>=', $anchor->copy()->subMonthsNoOverflow($months - 1)->startOfMonth()->toDateString())
            ->selectRaw("{$ymExpr} as ym, kind, sum(amount) as s")
            ->groupBy('ym', 'kind')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $map[$r->ym][$r->kind] = (int) $r->s;
        }

        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = $anchor->copy()->subMonthsNoOverflow($i);
            $ym = $m->format('Y-m');
            $rev = ($map[$ym]['revenue'] ?? 0) - ($map[$ym]['identity_refund'] ?? 0) - ($map[$ym]['ai_rev_adjust'] ?? 0);
            $refundRows = ($filter ? $filter->apply(BusinessEntry::query()) : BusinessEntry::query())
                ->where('currency_code', 'IRT')->where('kind', 'refund')
                ->whereBetween('occurred_at', [$m->copy()->startOfMonth()->toDateString(), $m->copy()->endOfMonth()->toDateString()])->get();
            $rev -= ($map[$ym]['refund'] ?? 0) + ($map[$ym]['hourly_refund'] ?? 0) - $this->refundTax($refundRows);
            $exp = ($map[$ym]['expense'] ?? 0) + ($map[$ym]['ai_cost_adjust'] ?? 0) - ($map[$ym]['expense_reversal'] ?? 0) + ($map[$ym]['fx_loss'] ?? 0) - ($map[$ym]['fx_loss_rev'] ?? 0);
            $out[] = [
                'label' => $m->format('Y/m'),
                'revenue' => $rev,
                'expense' => $exp,
                'profit' => $rev + ($map[$ym]['fx_gain'] ?? 0) - ($map[$ym]['fx_gain_rev'] ?? 0) - $exp,
            ];
        }

        return $out;
    }

    /** Existing refund rows contain gross refunds. Resolve only known, allowlisted sources. */
    public function refundTax(Collection $rows): int
    {
        $tax = 0;
        foreach ($rows as $row) {
            $invoice = match ($row->source_type) {
                (new Invoice)->getMorphClass() => Invoice::find($row->source_id),
                (new Payment)->getMorphClass() => Payment::find($row->source_id)?->invoice,
                (new SnappPayOrderEvent)->getMorphClass() => SnappPayOrderEvent::find($row->source_id)?->order?->invoice,
                default => null,
            };
            if ($invoice && $invoice->total > 0) {
                $tax += (int) bcdiv(bcmul((string) $row->amount, (string) $invoice->tax, 0), (string) $invoice->total, 0);
            }
        }

        return $tax;
    }

    private function isMysql(): bool
    {
        return in_array(BusinessEntry::query()->getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    private function empty(): array
    {
        return [
            'capital' => 0, 'withdrawal' => 0, 'net_capital' => 0,
            'revenue' => 0, 'revenue_count' => 0, 'expense' => 0, 'expense_count' => 0,
            'net_profit' => 0, 'margin' => 0.0, 'roi' => null, 'roi_capital_basis' => 0,
            'tax_collected' => 0, 'tax_paid' => 0, 'tax_liability' => 0,
            'refund' => 0, 'cash' => 0, 'other_income' => 0, 'by_category' => [], 'by_currency' => [],
        ];
    }
}
