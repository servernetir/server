<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Support\CustomerDashboardLanguage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * پنل مشتری — داده از دیتابیس می‌آید و پشت guard «customer» است.
 *
 * ⚠️ روزی یک `PanelPreviewController` هم بود که همین ظاهر را با دادهٔ ساختگی و
 * **بی‌احراز هویت** سرو می‌کرد. حذف شد؛ دلیلش بالای مسیرِ ۴۱۰ در `routes/web.php`
 * نوشته شده. اگر روزی دوباره به «صفحهٔ نمونه برای نشان‌دادن پنل» نیاز شد،
 * پشتِ همین guard بسازیدش، نه کنارش.
 *
 * فعلاً سرویس و فاکتور نداریم (فاز بعد)، پس داشبورد روی چیزی تمرکز می‌کند که
 * واقعاً هست: وضعیت احراز هویت و کارهایی که کاربر باید تمام کند.
 */
class AccountController extends Controller
{
    public function home(Request $request): View|Response
    {
        $dashboardLanguage = CustomerDashboardLanguage::forRequest($request);
        $customer = Auth::guard('customer')->user();
        $identity = $customer->identityVerification;
        $bank     = $customer->bankAccounts()->where('status', 'verified')->first();

        $openInvoices = $customer->invoices()
            ->whereIn('status', ['unpaid', 'draft'])
            ->orderBy('due_at')
            ->get();

        /*
         * «کارهای باقی‌مانده» عمداً از وضعیت واقعی ساخته می‌شود، نه از یک
         * فهرست ثابت. داشبوردی که همیشه همان سه کارت را نشان می‌دهد، بعد از
         * دو بار دیدن نامرئی می‌شود.
         */
        $checkoutRecovery = app(\App\Services\Marketing\CheckoutRecovery::class)->forCustomer((int) $customer->id);
        $recoveryIds = $checkoutRecovery->pluck('invoice_id')->all();
        $todo = [];

        if ($customer->locale === 'fa' && $identity?->status !== 'verified') {
            $todo[] = [
                'icon' => 'user', 'tone' => 'd',
                'title' => $dashboardLanguage->text('ui.auth_kyc_title'),
                'note'  => $dashboardLanguage->text('ui.auth_kyc_sub'),
                'url'   => lroute('account.profile'),
                'btn'   => $dashboardLanguage->text('ui.pnl_act_verify'),
            ];
        }

        if ($identity?->status === 'verified' && $bank === null) {
            $todo[] = [
                'icon' => 'db', 'tone' => 'w',
                'title' => $dashboardLanguage->text('ui.pnl_bank_add'),
                'note'  => $dashboardLanguage->text('ui.pnl_bank_why'),
                'url'   => lroute('account.bank'),
                'btn'   => $dashboardLanguage->text('ui.pnl_act_bank'),
            ];
        }

        foreach ($openInvoices as $inv) {
            if (in_array((int) $inv->id, $recoveryIds, true)) {
                continue;
            }
            $todo[] = [
                'icon' => 'coins', 'tone' => 'w',
                'title' => $dashboardLanguage->text('ui.pnl_invoice_due', ['number' => $inv->number]),
                // ارزِ خودِ فاکتور — «تومانِ» سخت‌کد برای فاکتورِ یورویی غلط بود
                'note'  => invoice_money($inv->due(), $inv->currency_code),
                'url'   => lroute('account.invoice', $inv),
                'btn'   => $dashboardLanguage->text('ui.pnl_act_pay'),
            ];
        }

        $data = $this->shell('dash', $dashboardLanguage) + [
            'dashboardLanguage' => $dashboardLanguage,
            'customer'     => $customer,
            'identity'     => $identity,
            'bank'         => $bank,
            'todo'         => $todo,
            'checkoutRecovery' => $checkoutRecovery,
            'openInvoices' => $openInvoices,
            'credit'       => $customer->creditBalance(),
            'recent'       => $customer->payments()->latest('id')->limit(5)->get(),
            // لاگ فعالیت و IP — حس پویایی و امنیت
            'activity'     => \Illuminate\Support\Facades\Schema::hasTable('activity_logs')
                ? \App\Models\ActivityLog::where('customer_id', $customer->id)
                    // ⚠️ ورودِ مدیر به پنل عمداً دیده نمی‌شود — رویدادِ ماست نه او
                    ->visibleToCustomer()
                    ->latest('id')->limit(8)->get()
                : collect(),
            'currentIp'    => request()->ip(),
            // شمارش واقعی به‌جای صفرِ ثابت — فقط پرداخت‌شده‌ها (Service::ACTIVE_STATUSES):
            // پیش‌فاکتورِ پرداخت‌نشده «سرویسِ فعال» نیست (خواستِ کارفرما، ۶ شهریور)
            'serviceCount' => \Illuminate\Support\Facades\Schema::hasTable('services')
                ? $customer->services()->countsAsActive()->count() : 0,
            'ticketOpen'   => \Illuminate\Support\Facades\Schema::hasTable('tickets')
                ? $customer->tickets()->whereIn('status', ['open', 'answered'])->count() : 0,
        ];

        if ($dashboardLanguage->isPreview()) {
            return response()->view('account.home', $data)->header('Cache-Control', 'private, no-store')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return view('account.home', $data);
    }

    /**
     * پروفایل + احراز هویت در **یک** صفحه.
     *
     * قبلاً /account/profile و /account/verify دو صفحهٔ جدا بودند و کاربر
     * نمی‌فهمید تفاوتشان چیست. حالا این صفحه هم وضعیتِ هویتِ شخصی را نشان
     * می‌دهد و هم فرمِ مدارکِ شرکت (برای مشتریِ حقوقی) را در خودش دارد.
     */
    public function profile(): View
    {
        if (request()->query('tab') === 'security') {
            return app(SecurityController::class)->index(request());
        }
        $customer = Auth::guard('customer')->user();
        $profile = app(VerificationController::class)->profileFor($customer);

        return view('account.profile', $this->shell('profile') + [
            'customer'   => $customer,
            'identity'   => $customer->identityVerification,
            'profile'    => $profile,
            'nameLocked' => $customer->isNameLocked(),
            'docs'       => \App\Models\CustomerDocument::where('customer_profile_id', $profile->id)
                ->where('status', '!=', 'superseded')->latest('id')->get()->keyBy('kind'),
        ]);
    }

    /** پوستهٔ پنل — همان ساختار پیش‌نمایش، ولی با دادهٔ واقعی */
    public static function shell(string $active, ?CustomerDashboardLanguage $dashboardLanguage = null): array
    {
        $customer = Auth::guard('customer')->user();
        $t = static fn (string $key, ?string $previewKey = null) => $dashboardLanguage?->navText($key, $previewKey) ?? __($key);

        return [
            'pnlActive' => $active,
            'pnlUser'   => [
                'name'   => $customer?->displayName() ?? '',
                'code'   => $customer?->code ?? '',
                'email'  => $customer?->email,
                'avatar' => avatar_url($customer?->email),
            ],
            'pnlNav' => [
                ['label' => null, 'items' => [
                    ['key' => 'dash', 'icon' => 'gauge', 'label' => $t('ui.nav_dash'),
                        'url' => $dashboardLanguage?->links[$dashboardLanguage->locale] ?? lroute('account.home')],
                ]],
                /*
                | «دارایی‌های من» — چهار نوعِ سرویس، چهار در.
                |
                | کارفرما: «بخش هاست و سرور و دامنه رو تو منو عوض کن، یه قسمت هم
                | خدمات باشه.» یک فهرستِ تخت، چهار محصولِ بی‌هم‌پوشانی را در یک
                | شکلِ ردیف می‌ریخت و نتیجه‌اش «همه چی توهم» بود.
                |
                | نمای تجمیعی و فروشگاه نشانی‌های قبلی خود را حفظ می‌کنند؛
                | بنا به چیدمان جدید، ورودی جدا در سایدبار ندارند. خرید هر
                | محصول از فضای همان محصول شروع می‌شود.
                |
                | ⚠️ همه `<a>` می‌مانند: کشوی موبایل (≤۱۰۰۰px) فقط با کلیک روی
                | `a` بسته می‌شود (panel/layout.blade.php)، پس یک `<button>` یا
                | `<details>` کشو را باز روی محتوا جا می‌گذاشت.
                |
                | ⚠️ هیچ badgeای این‌جا نیست: `shell()` روی **هر** صفحهٔ پنل اجرا
                | می‌شود، پس شمارشِ هر نوع یعنی سه پرس‌وجوی اضافه روی تیکت‌ها و
                | فاکتورها هم — بهای سراسری برای سودی تزئینی. شمارش‌ها روی
                | سوییچرِ خودِ صفحه‌اند که مجموعه‌اش از قبل در حافظه است.
                */
                ['label' => $t('ui.nav_my_services'), 'items' => [
                    ['key' => 'hosting', 'icon' => 'hdd', 'label' => $t('ui.nav_hosting'), 'url' => lroute('account.hosting')],
                    ['key' => 'servers', 'icon' => 'cloud', 'label' => $t('ui.nav_servers'), 'url' => lroute('account.servers')],
                    // ⚠️ تا امروز این آیتم `url` نداشت و ویو به `'#'` برمی‌گرداند:
                    // یک لینکِ مرده در منوی اصلی که هیچ خطایی هم نمی‌داد.
                    ['key' => 'domains', 'icon' => 'globe', 'label' => $t('ui.nav_domains'), 'url' => lroute('account.domains')],
                    // [managed-dns:start]
                    // فقط وقتی سرویس واقعاً باز است (پرچمِ عرضه + primary + دو نیم‌سرور).
                    // `Route::has` چون این فایل روی سرور ممکن است پیش از
                    // routes/web.php برسد (opcache).
                    ...(\Illuminate\Support\Facades\Route::has('account.dns') && \App\Services\Dns\DnsConfig::serviceOpen()
                        ? [['key' => 'dns', 'icon' => 'link', 'label' => $t('dns.nav', 'customer-dashboard.dns'), 'url' => lroute('account.dns')]]
                        : []),
                    // [managed-dns:end]
                    ['key' => 'other', 'icon' => 'wrench', 'label' => $t('ui.nav_other_services'), 'url' => lroute('account.other')],
                ]],
                /*
                | نمایندگیِ دامنه — فقط برای نماینده.
                |
                | ⚠️ شرط روی ستونی است که از قبل روی همین مدلِ بارگذاری‌شده
                | هست، پس هیچ پرس‌وجوی اضافه‌ای به `shell()` اضافه نمی‌کند —
                | همان قیدی که کامنتِ بالا دربارهٔ badgeها می‌گذارد.
                |
                | ⚠️ `array_filter` روی آرایهٔ گروه‌ها: گروهِ خالی نباید یک
                | عنوانِ بی‌آیتم در منو بگذارد.
                */
                ...($customer?->is_reseller ? [[
                    'label' => $t('activity.reseller_heading'), 'items' => [
                        ['key' => 'reseller', 'icon' => 'globe', 'label' => $t('activity.reseller_domains'), 'url' => lroute('account.reseller')],
                    ],
                ]] : []),
                ['label' => $t('ui.nav_finance'), 'items' => [
                    ['key' => 'invoices', 'icon' => 'coins', 'label' => $t('ui.nav_invoices'), 'url' => lroute('account.invoices')],
                    ['key' => 'bank', 'icon' => 'db', 'label' => $t('ui.nav_bank'), 'url' => lroute('account.bank')],
                    ...(\Illuminate\Support\Facades\Route::has('account.wallet-refunds') && $customer
                        && app(\App\Services\Finance\WalletRefunds::class)->visible($customer->id)
                        ? [['key' => 'wallet-refunds', 'icon' => 'coins', 'label' => $t('refund.title', 'customer-dashboard.wallet_refunds'), 'url' => lroute('account.wallet-refunds')]] : []),
                ]],
                ['label' => $t('ui.tk_title'), 'items' => [
                    ['key' => 'tickets', 'icon' => 'lifebuoy', 'label' => $t('ui.tk_title'), 'url' => lroute('account.tickets')],
                ]],
                ['label' => $t('ui.nav_account'), 'items' => [
                    ...(\Illuminate\Support\Facades\Route::has('account.madar')
                        ? [['key' => 'madar', 'icon' => 'sparkles', 'label' => $t('madar.nav', 'customer-dashboard.madar'), 'url' => lroute('account.madar')]] : []),
                    // «پروفایل و احراز هویت» یک صفحه است؛ آیتمِ جدای verify حذف شد
                    // چون کاربر نمی‌فهمید تفاوتش با پروفایل چیست.
                    ['key' => 'profile', 'icon' => 'user', 'label' => $t('ui.nav_profile'), 'url' => lroute('account.profile')],
                    ['key' => 'ai', 'icon' => 'code', 'label' => $t('ai.usage', 'customer-dashboard.ai_usage'), 'url' => lroute('account.ai')],
                    ['key' => 'identity', 'icon' => 'shield', 'label' => $t('identity.menu', 'customer-dashboard.identity'), 'url' => lroute('account.identity')],
                    ...(\Illuminate\Support\Facades\Route::has('account.api') ? [['key' => 'api', 'icon' => 'code', 'label' => $t('customer-api.title', 'customer-dashboard.api'), 'url' => lroute('account.api')]] : []),
                ]],
            ],
        ];
    }
}
