<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CryptoPayment;
use App\Models\CryptoWallet;
use App\Models\NotificationTemplate;
use App\Models\PaymentAccount;
use App\Models\ServiceCost;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * تنظیمات — یک صفحه با **تب**، به‌جای فهرستِ بلندِ قبلی.
 *
 * ═══ چرا تب، و چرا سمتِ سرور ═══
 *
 * تا امروز همهٔ تنظیمات در **یک فرمِ واحد** بودند: حسابِ بانکی، مهر، نرخِ یورو،
 * توکنِ پنج زیرساخت، Cloudflare، Proxmox، گوگل‌کلندر و درصدهای سود، همه پشتِ سرِ
 * هم در یک صفحهٔ ۵۰۰ خطی. پیدا کردنِ یک عدد یعنی اسکرولِ کور، و بدتر: هر بار
 * ذخیره، **همهٔ** آن کلیدها دوباره نوشته می‌شدند.
 *
 * تب‌ها سمتِ سرور انتخاب می‌شوند (`?tab=`)، نه با جاوااسکریپت. سه دلیل:
 *   ۱) فقط فیلدهای همان تب در DOM هستند ⇒ فرمِ سنگین و تودرتو نمی‌شود.
 *      (صفحهٔ قبلی یک بار به‌خاطرِ `<form>`ِ تودرتو **هیچ تنظیمی را ذخیره
 *      نمی‌کرد** — دکمهٔ ذخیره به هیچ فرمی وصل نبود.)
 *   ۲) `back()` بعد از ذخیره به همان تب برمی‌گردد، چون تب در URL است.
 *   ۳) بی‌جاوااسکریپت هم کار می‌کند.
 *
 * 🔴 ═══ خطرِ اصلیِ تب‌بندی، و قفلی که برایش گذاشته شد ═══
 *
 * وقتی فرم به تب‌ها شکسته شود، فیلدهای تب‌های دیگر در درخواست **نیستند**. الگوی
 * قبلیِ نوشتن (`filled($data[$k] ?? null) ? … : null`) آن‌ها را «خالی» می‌دید و
 * `null` می‌نوشت — یعنی ذخیرهٔ تبِ «حساب‌ها» بی‌صدا نرخِ یورو و توکنِ زیرساخت را
 * پاک می‌کرد. بی‌هیچ خطایی.
 *
 * برای همین `FIELDS` **به تفکیکِ تب** تعریف شده و `update()` فقط کلیدهای همان
 * تبی را می‌نویسد که فرستاده شده. تبِ ناشناخته یعنی خطا، نه «همه‌چیز».
 *
 * ═══ راهنمای الگو: تنظیمِ تازه کجا می‌رود ═══
 *
 * ۱) کلید را زیرِ **یک** تب در `FIELDS` بگذار (فقط یکی — تستِ
 *    `AdminSettingsTabsTest` تکراری را رد می‌کند).
 * ۲) نوشتنش را در متدِ `save<Tab>()` همان تب اضافه کن.
 * ۳) فیلدش را در `resources/views/admin/settings/<tab>.blade.php` رندر کن.
 *
 * هر سه لازم است و تست هر سه را می‌سنجد: فیلدی که در ویو باشد و در `FIELDS`
 * نه، **بی‌صدا ذخیره نمی‌شود** — همان دسته باگی که این صفحه یک بار خورد.
 */
class SettingsController extends Controller
{
    /** تب‌ها به همان ترتیبی که در نوار دیده می‌شوند. */
    public const TABS = [
        'general'  => ['t' => 'عمومی',          'icon' => 'i-wrench'],
        'accounts' => ['t' => 'حساب‌ها و پرداخت', 'icon' => 'i-coins'],
        'pricing'  => ['t' => 'نرخ‌گذاری و سود', 'icon' => 'i-trend'],
        'infra'    => ['t' => 'زیرساخت و CDN',   'icon' => 'i-cloud'],
        'costs'    => ['t' => 'هزینه‌ها',         'icon' => 'i-tag'],
        'messages' => ['t' => 'الگوی پیام‌ها',    'icon' => 'i-mail'],
        'menus'    => ['t' => 'منوی سایت',       'icon' => 'i-layout'],
        'bale'     => ['t' => 'رباتِ بله',         'icon' => 'i-bot'],
        'guide'    => ['t' => 'راهنما',           'icon' => 'i-info'],
    ];

    /**
     * فیلدهای فرمِ اصلیِ تنظیمات، **به تفکیکِ تب**.
     *
     * این آرایه هم‌زمان سه کار می‌کند: قواعدِ اعتبارسنجی، تعیینِ اینکه هر ذخیره
     * چه کلیدهایی را لمس کند، و نقشهٔ «هر تنظیم کجاست». یکی‌بودنشان عمدی است —
     * سه فهرستِ موازی همان چیزی است که «دورهٔ شش‌ماهه در ۷ جا» را ساخت.
     *
     * ⚠️ تب‌های `costs` و `messages` این‌جا فیلدی ندارند: جدولِ خودشان را دارند
     * و به مسیرِ خودشان POST می‌کنند. `guide` هم فقط متن است.
     */
    private const FIELDS = [
        'general' => [
            'stamp'                => ['nullable', 'file', 'mimetypes:image/png,image/jpeg', 'max:2048'],
            'remove_stamp'         => ['nullable', 'boolean'],
            /*
            | نمادِ اعتماد الکترونیکی — کنارِ مهرِ شرکت، چون هر دو «هویتِ رسمیِ
            | شرکت»اند و مدیر هر دو را یک‌جا می‌خواهد.
            |
            | ⚠️ عمداً `putSecret()` **نیست**: این دو مقدار روی هر صفحهٔ سایت
            | داخلِ آدرسِ تصویرِ مهر چاپ می‌شوند. رمزنگاری‌شان فقط توهمِ «راز
            | است» می‌ساخت و بعد کسی با همان فرض جای دیگری هم لوشان می‌داد.
            |
            | ⚠️ الگوی حروف‌وعدد عمدی است: کدِ نماد فقط همین است، و ورودیِ
            | حاوی `<` یا `"` مستقیم داخلِ `href` می‌نشیند.
            */
            'enamad_id'            => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9]*$/'],
            'enamad_code'          => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9]*$/'],
            /*
            | هویتِ حقوقی — نامِ ثبتی، شناسه‌ها و نشانی.
            |
            | 🔴 تا امروز فقط از `.env` خوانده می‌شدند و این غلط بود: برداشتنشان
            | از روزنامهٔ رسمی کارِ **اداری** است نه دیپلوی، و کسی که آن‌ها را
            | دارد لزوماً به `.env` سرور دسترسی ندارد. `.env` راهِ دوم می‌مانَد.
            |
            | ⚠️ برخلافِ نماد، الگوی حروف‌وعدد **ندارند** و این عمدی است: هیچ‌کدام
            | داخلِ `href` یا `src` نمی‌نشیند — فقط متنِ صفحه و مقدارِ JSON-LD
            | می‌شوند و هر دو مسیر خودشان escape می‌کنند. الگوی سخت‌گیرانه فقط
            | نامِ شرکتی با پرانتز یا نشانیِ واقعی با خط‌تیره را رد می‌کرد.
            */
            'company_legal_name'    => ['nullable', 'string', 'max:150'],
            'company_reg_no'        => ['nullable', 'string', 'max:40'],
            'company_national_id'   => ['nullable', 'string', 'max:40'],
            'company_economic_code' => ['nullable', 'string', 'max:40'],
            'company_address'       => ['nullable', 'string', 'max:250'],
            'company_city'          => ['nullable', 'string', 'max:60'],
            'company_province'      => ['nullable', 'string', 'max:60'],
            'company_postcode'      => ['nullable', 'string', 'max:20'],
            'google_client_id'     => ['nullable', 'string', 'max:200'],
            'google_client_secret' => ['nullable', 'string', 'max:200'],
            'google_forget'        => ['nullable', 'boolean'],
            // پیامکِ بین‌المللی (Amazon SNS) — کدِ تأییدِ مشتریِ خارجی
            'aws_sns_key'          => ['nullable', 'string', 'max:128', 'regex:/^[A-Z0-9]*$/'],
            'aws_sns_secret'       => ['nullable', 'string', 'max:128'],
            'aws_sns_region'       => ['nullable', 'string', 'max:32', 'regex:/^[a-z0-9-]*$/'],
            'aws_sns_forget'       => ['nullable', 'boolean'],
            'aws_sns_sandbox'      => ['nullable', 'boolean'],
            // خاموشیِ موقتِ مرحلهٔ تأییدِ شمارهٔ مشتریِ خارجی (تا خروج از سندباکس)
            'foreign_phone_stage_off' => ['nullable', 'boolean'],
        ],
        'accounts' => [
            'bank_holder'  => ['nullable', 'string', 'max:120'],
            'bank_name'    => ['nullable', 'string', 'max:80'],
            'bank_account' => ['nullable', 'string', 'max:40'],
            'bank_sheba'   => ['nullable', 'string', 'max:34'],
            'bank_card'    => ['nullable', 'string', 'max:20'],
            'bank_note'    => ['nullable', 'string', 'max:300'],
            'crypto_cooldown_hours' => ['nullable', 'integer', 'min:0', 'max:48'],
            // هدیهٔ تولد — سقف‌ها عمدی‌اند: عددِ اشتباهِ یک صفرِ اضافه
            // یعنی توزیعِ میلیون‌ها تومان بی‌آنکه کسی متوجه شود.
            'birthday_enabled'     => ['nullable', 'boolean'],
            'birthday_amount_irt'  => ['nullable', 'integer', 'min:0', 'max:50000000'],
            'birthday_valid_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'birthday_min_invoice' => ['nullable', 'integer', 'min:0', 'max:500000000'],
        ],
        'pricing' => [
            // Live exchange rates and the internal price anchor are not editable form fields.
            'pricing_fx_fee_pct'        => ['nullable', 'numeric', 'min:0', 'max:25'],
            'pricing_fx_fee_pct_hetzner' => ['nullable', 'numeric', 'min:0', 'max:25'],
            'pricing_fx_fee_pct_aeza'    => ['nullable', 'numeric', 'min:0', 'max:25'],
            'pricing_fx_fee_pct_salad'   => ['nullable', 'numeric', 'min:0', 'max:25'],
            'pricing_fx_fee_pct_lightnode' => ['nullable', 'numeric', 'min:0', 'max:25'],
            'price_margin_pct'      => ['nullable', 'numeric', 'min:-50', 'max:500'],
            'cloud_margin_pct'      => ['nullable', 'numeric', 'min:0', 'max:500'],
            'cloud_storage_margin_pct' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'cloud_margin_pct_salad' => ['nullable', 'numeric', 'min:0', 'max:500'],
            // صفر مجاز است: فروشِ دامنه به بهای تمام‌شده یک استراتژیِ جذب است
            'domain_margin_pct'     => ['nullable', 'numeric', 'min:0', 'max:500'],
            // کفِ همان سود. خالی = ثابتِ کد در پیکربندیِ نمایندگیِ دامنه.
            // صفر مجاز است ولی یعنی هیچ محافظی در برابر نوسانِ ارز بینِ
            // استعلام و پرداخت نمانده؛ فرم همان‌جا هشدار می‌دهد.
            'domain_min_margin_pct' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'cloud_ipv4_eur_cents'  => ['nullable', 'integer', 'min:-1', 'max:10000'],
            /*
            | دروازهٔ AI (M5). حاشیه **کفِ صفر ندارد و پیش‌فرض هم ندارد**: خالی یعنی
            | فروش بسته (`pricing_incomplete`)، نه فروش به بها. بیش از دو رقمِ
            | اعشار رد می‌شود چون به bp تبدیل می‌شود و گرد کردنش یعنی عددی جز
            | آنچه مالک تایپ کرد.
            */
            'ai_margin_pct'          => ['nullable', 'numeric', 'gt:0', 'max:500', 'regex:/^\d{1,3}(\.\d{1,2})?$/'],
            'ai_sales_open'          => ['nullable', 'boolean'],
            'ai_canary_customer_ids' => ['nullable', 'string', 'max:500', 'regex:/^[0-9,\s]*$/'],
        ],
        'infra' => [
            'cloudflare_token'   => ['nullable', 'string', 'max:200'],
            'cloudflare_zone_id' => ['nullable', 'string', 'max:64', 'regex:/^[a-f0-9]*$/i'],
            'cloudflare_forget'  => ['nullable', 'boolean'],
            'hetzner_api_token'  => ['nullable', 'string', 'max:300'],
            'hetzner_forget'     => ['nullable', 'boolean'],
            'aeza_api_token'     => ['nullable', 'string', 'max:300'],
            'aeza_forget'        => ['nullable', 'boolean'],
            'arvan_api_token'    => ['nullable', 'string', 'max:400'],
            'arvan_forget'       => ['nullable', 'boolean'],
            'lightnode_api_token' => ['nullable', 'string', 'max:1000'],
            'lightnode_forget' => ['nullable', 'boolean'],
            'lightnode_manifest' => ['nullable', 'json', 'max:200000'],
            'ovh_app_key'        => ['nullable', 'string', 'max:200'],
            'ovh_app_secret'     => ['nullable', 'string', 'max:200'],
            'ovh_consumer_key'   => ['nullable', 'string', 'max:200'],
            'ovh_region'         => ['nullable', 'string', 'in:eu,ca,us'],
            'ovh_forget'         => ['nullable', 'boolean'],
            'hetzner_robot_user'   => ['nullable', 'string', 'max:120'],
            'hetzner_robot_pass'   => ['nullable', 'string', 'max:200'],
            'hetzner_robot_forget' => ['nullable', 'boolean'],
            'robot_gpu_config_present' => ['nullable', 'boolean'],
            'robot_gpu_sales_enabled' => ['nullable', 'boolean'],
            'robot_gpu_allowed_countries' => ['nullable', 'string', 'max:240', 'regex:/^[A-Za-z]{2}(?:\s*,\s*[A-Za-z]{2})*$/'],
            'robot_gpu_eligibility_approval' => ['nullable', 'string', 'max:200'],
            'robot_gpu_profile_ids' => ['nullable', 'string', 'max:12000', 'regex:/^[0-9]+(?:\s*,\s*[0-9]+)*$/'],
            'robot_gpu_direct_check' => ['nullable', 'boolean'],
            'robot_gpu_review_confirmed' => ['nullable', 'boolean'],
            'robot_gpu_expiry_mode' => ['nullable', 'in:terminate'],
            'salad_api_key'      => ['nullable', 'string', 'max:300'],
            'salad_gateway_secret' => ['nullable', 'string', 'max:200'],
            'salad_forget'       => ['nullable', 'boolean'],
            'salad_org'          => ['nullable', 'string', 'max:120'],
            'salad_project'      => ['nullable', 'string', 'max:120'],
            'salad_image'        => ['nullable', 'string', 'max:200'],
            // فقط دامنهٔ پایه (مثلِ servernet.cloud) — نه اسکیم، نه اسلش
            'salad_branded_domain' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9.-]*$/'],
            'salad_priority'     => ['nullable', 'string', 'in:high,medium,low,batch'],
            'salad_jupyter_sales_paused' => ['nullable', 'boolean'],
            'salad_ollama_sales_paused' => ['nullable', 'boolean'],
            'salad_comfyui_sales_paused' => ['nullable', 'boolean'],
            'salad_vcpu_usd_hour'   => ['nullable', 'numeric', 'min:0', 'max:10'],
            'salad_ram_gb_usd_hour' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'proxmox_token_secret'   => ['nullable', 'string', 'max:200'],
            'proxmox_forget'         => ['nullable', 'boolean'],
            'proxmox_api_url'        => ['nullable', 'string', 'max:200'],
            'proxmox_node'           => ['nullable', 'string', 'max:64'],
            'proxmox_token_id'       => ['nullable', 'string', 'max:120'],
            'proxmox_template_vmid'  => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'proxmox_storage'        => ['nullable', 'string', 'max:64'],
            'proxmox_bridge'         => ['nullable', 'string', 'max:32'],
            'proxmox_gateway'        => ['nullable', 'string', 'max:45'],
            'proxmox_ip_start'       => ['nullable', 'string', 'max:45'],
            'proxmox_exit_countries' => ['nullable', 'string', 'max:200'],
            /*
            | 🔴 آدرسِ عمومیِ میزبانِ ایران — تا امروز **هیچ فرمی نداشت**.
            |
            | `PullController` و `ExitInfraController` و `CloudInstance::address()`
            | هر سه از `Setting::get('public_ip')` می‌خوانند، و پشتوانه‌اش
            | `config('servernet.exit.public_ip')` است که آن کلید در
            | config/servernet.php **اصلاً وجود ندارد**. یعنی مقدار همیشه خالی
            | بود و راهی هم برای پرکردنش نبود: صفحهٔ اکسیت فقط شمارهٔ پورت را
            | نشان می‌داد و پرتالِ مشتری هیچ آدرسی.
            */
            'public_ip'              => ['nullable', 'string', 'max:45'],
            // اختیاری: نامِ دامنه به‌جای IP در آدرسی که به مشتری می‌دهیم.
            // پورت را حذف نمی‌کند؛ فقط ظاهر را بهتر می‌کند.
            'public_host'            => ['nullable', 'string', 'max:120'],
            // دروازهٔ وبِ ماشین‌های پشتِ NAT (Nginx Proxy Manager)
            'npm_base_url'           => ['nullable', 'string', 'max:200'],
            'npm_base_domain'        => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9.-]*$/'],
            'npm_email'              => ['nullable', 'string', 'max:190'],
            'npm_password'           => ['nullable', 'string', 'max:200'],
            'npm_forget'             => ['nullable', 'boolean'],
            'agent_pull_token'       => ['nullable', 'string', 'max:200'],
            'agent_forget'           => ['nullable', 'boolean'],
            /*
            | سقفِ روزانهٔ محافظِ سوءاستفاده.
            |
            | 🔴 کفِ ۱ عمدی است: صفر یعنی «همه‌چیز را نگه دار» (فروش می‌خوابد) و
            | خالی یعنی «به پیش‌فرضِ کد برگرد». هیچ‌کدام نباید بی‌صدا محافظ را
            | خاموش کند. سقفِ ۱۰۰ هم عمدی است — بزرگ‌تر عملاً یعنی بی‌محافظ، و
            | آن باید تصمیمِ کدی باشد نه یک تایپ در فرم.
            */
            'cloud_guard_daily_max'   => ['nullable', 'integer', 'min:1', 'max:100'],
            'cloud_traffic_unlimited' => ['nullable', 'boolean'],
            'aeza_include_promo'      => ['nullable', 'boolean'],
            'domain_nameservers'      => ['nullable', 'string', 'max:500'],
        ],
        'costs'    => [],
        'messages' => [],
        'guide'    => [],
    ];

    /** کلیدهای سادهٔ حسابِ بانکی — هم خوانده می‌شوند هم نوشته. */
    private const BANK_KEYS = ['bank_holder', 'bank_name', 'bank_account', 'bank_sheba', 'bank_card', 'bank_note'];

    /** توکنِ تک‌کلیدیِ زیرساخت‌ها: همه یک الگو دارند (`{p}_api_token` + `{p}_forget`). */
    private const CLOUD_PROVIDERS = ['hetzner', 'aeza', 'arvan', 'lightnode'];

    /** کلیدهای سادهٔ Proxmox — خالی یعنی «به پیش‌فرضِ درایور برگرد». */
    private const PROXMOX_PLAIN = [
        'proxmox_api_url', 'proxmox_node', 'proxmox_token_id', 'proxmox_template_vmid',
        'proxmox_storage', 'proxmox_bridge', 'proxmox_gateway', 'proxmox_ip_start',
        'proxmox_exit_countries', 'public_ip', 'public_host',
        'npm_base_url', 'npm_base_domain',
    ];

    /**
     * پیکربندیِ سادهٔ زیرساختِ GPU — سرّی نیست، پس رمزنگاری نمی‌شود.
     *
     * ⚠️ دو نرخِ آخر عمداً تنظیماتی‌اند نه سخت‌کد: بهایِ تمام‌شدهٔ آن زیرساخت
     * «قیمتِ GPU + vCPU + رم» است و دو تکهٔ دوم **در API نیستند**. اگر روزی
     * عوض شوند و ما عددِ کهنه را نگه داریم، روی هر ساعت زیرِ قیمتِ خرید
     * می‌فروشیم — بی‌هیچ خطایی. همان تلهٔ `aeza_price_divisor`.
     */
    private const SALAD_PLAIN = [
        'salad_org', 'salad_project', 'salad_image', 'salad_priority', 'salad_branded_domain',
        'salad_vcpu_usd_hour', 'salad_ram_gb_usd_hour',
        'salad_jupyter_sales_paused',
        'salad_ollama_sales_paused', 'salad_comfyui_sales_paused',
    ];

    /** فیلدهای اعتبارسنجیِ یک تب — برای تست هم استفاده می‌شود. */
    public static function fieldsFor(string $tab): array
    {
        return self::FIELDS[$tab] ?? [];
    }

    public function edit(Request $request): View
    {
        $ready = Schema::hasTable('settings');
        $tab = (string) $request->query('tab', 'general');
        if (! isset(self::TABS[$tab])) {
            $tab = 'general';
        }

        return view('admin.settings', [
            'tab'      => $tab,
            'tabs'     => self::TABS,
            'notReady' => ! $ready,
        ] + $this->dataFor($tab, $ready));
    }

    /**
     * دادهٔ همان تب — نه بیشتر.
     *
     * ⚠️ عمداً per-tab است: تبِ «حساب‌ها» نباید کاتالوگِ پرداخت‌های رمزارز و
     * جدولِ الگوی پیام‌ها را هم کوئری کند. صفحهٔ قبلی همه‌چیز را همیشه می‌خواند.
     */
    private function dataFor(string $tab, bool $ready): array
    {
        return match ($tab) {
            'general'  => $this->generalData($ready),
            'accounts' => $this->accountsData($ready),
            'pricing'  => $this->pricingData($ready),
            'infra'    => $this->infraData($ready),
            'costs'    => $this->costsData(),
            'bale'     => $this->baleData(),
            'messages' => $this->messagesData(),
            'menus'    => $this->menusData(),
            default    => [],
        };
    }

    private function generalData(bool $ready): array
    {
        // پیش‌نمایشِ مهر به‌صورت data-uri — فایل بیرونِ webroot است، پس لینکِ
        // عمومی و symlink لازم نیست.
        $stampData = null;
        if ($ready && ($p = Setting::get('stamp_path')) && Storage::disk('local')->exists($p)) {
            $mime = Setting::get('stamp_mime') ?: 'image/png';
            $stampData = 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($p));
        }

        /*
         * گوگل‌کلندر — اعتبارنامهٔ **اپ**، نه حسابِ کسی.
         *
         * ⚠️ Client ID عمداً به فرم برمی‌گردد و Secret نه: اولی عمومی است (در
         * URLِ ورودِ گوگل دیده می‌شود) و مدیر باید ببیند کدام client ثبت شده،
         * ولی دومی مثلِ بقیهٔ رازها یک‌طرفه است.
         */
        $token = $ready ? \App\Models\GoogleCalendarToken::forUser(request()->user()?->id) : null;

        return [
            'stampData' => $stampData,
            /*
             * ⚠️ برخلافِ رازها، هر دو مقدار به فرم **برمی‌گردند**: نمادِ اعتماد
             * روی هر صفحهٔ سایت داخلِ آدرسِ تصویر چاپ می‌شود، پس راز نیست — و
             * مدیر باید ببیند چه چیزی ثبت شده تا با پنلِ enamad مقایسه کند.
             */
            'enamad' => [
                'id'   => $ready ? (string) Setting::get('enamad_id', '') : '',
                'code' => $ready ? (string) Setting::get('enamad_code', '') : '',
            ],
            /*
             * هویتِ حقوقی.
             *
             * ⚠️ `company_value()` و نه `Setting::get()`: اگر مقداری از قبل در
             * `.env` باشد باید در فرم **دیده شود**، وگرنه مدیر فیلد را خالی
             * می‌بیند، پُرش می‌کند و بی‌آنکه بداند یک مقدارِ دوم جای دیگری
             * می‌مانَد که تشخیصِ منبعش بعداً کابوس است.
             */
            'company' => [
                'legal_name'    => $ready ? company_value('legal_name') : '',
                'reg_no'        => $ready ? company_value('registration_no') : '',
                'national_id'   => $ready ? company_value('national_id') : '',
                'economic_code' => $ready ? company_value('economic_code') : '',
                'address'       => $ready ? company_value('address.street') : '',
                'city'          => $ready ? company_value('address.city') : '',
                'province'      => $ready ? company_value('address.province') : '',
                'postcode'      => $ready ? company_value('address.postcode') : '',
            ],
            'google'    => [
                'client_id' => $ready ? (string) Setting::get('google_client_id') : '',
                'ready'     => $ready && filled(Setting::get('google_client_id'))
                    && filled(Setting::getSecret('google_client_secret')),
                'connected'  => $token !== null,
                'email'      => $token?->google_email,
                'last_error' => $token?->last_error,
                'synced_at'  => $token?->synced_at?->diffForHumans(),
            ],
        ];
    }

    private function accountsData(bool $ready): array
    {
        $bank = [];
        foreach (self::BANK_KEYS as $k) {
            $bank[$k] = $ready ? Setting::get($k) : null;
        }

        $paReady = Schema::hasTable('payment_accounts');
        $cwReady = Schema::hasTable('crypto_wallets');
        $hasPayments = $cwReady && Schema::hasTable('crypto_payments');

        return [
            'paymentVisibility' => app(\App\Services\Payment\PaymentVisibility::class)->matrix(),
            'bank'         => $bank,
            'accounts'     => $paReady ? PaymentAccount::ordered()->get() : collect(),
            'paNotReady'   => ! $paReady,
            'wallets'      => $cwReady ? CryptoWallet::orderBy('chain')->orderBy('id')->get() : collect(),
            // پرداختِ گرفتارکنندهٔ هر ولتِ مشغول — تا مدیر ببیند «چرا» و «تا کی»
            'walletPayments' => $cwReady && Schema::hasTable('crypto_payments')
                ? \App\Models\CryptoPayment::whereIn('id',
                        CryptoWallet::whereNotNull('busy_payment_id')->pluck('busy_payment_id'))
                    ->get()->keyBy('id')
                : collect(),
            'cryptoCooldownHours' => CryptoWallet::cooldownHours(),
            'cwNotReady'   => ! $cwReady,
            // پرداخت‌هایی که خودکار تسویه نشدند و منتظرِ چشمِ آدم‌اند
            'review' => $hasPayments
                ? CryptoPayment::whereIn('status', ['manual', 'unmatched'])->latest('id')->limit(50)->get()
                : collect(),
            /*
            | پرداخت‌های **در جریان**.
            |
            | ⚠️ بی‌این فهرست، مدیر هیچ راهی نداشت بفهمد چرا یک آدرس «مشغول»
            | است یا چرا گزینهٔ رمزارز به مشتریِ بعدی نشان داده نمی‌شود. همان
            | سکوتی که یک بار به «قابلیت اصلاً کار نمی‌کند» تعبیر شد.
            |
            | منقضی‌های ۲۴ ساعتِ اخیر هم می‌آیند: پرداختی که نیمه‌کاره رها شده
            | خودش یک خبر است، و آدرسش تا پایانِ دورهٔ خنک‌شدن برنمی‌گردد.
            */
            'inflight' => $hasPayments
                ? CryptoPayment::where(fn ($q) => $q
                    ->whereIn('status', ['pending', 'seen'])
                    ->orWhere(fn ($e) => $e->where('status', 'expired')->where('updated_at', '>=', now()->subDay())))
                    ->latest('id')->limit(50)->get()
                : collect(),
        ];
    }

    private function pricingData(bool $ready): array
    {
        $fx = app(\App\Services\ExchangeRate::class);
        $liveRates = [];
        foreach (['USD', 'EUR', 'USDT', 'TRY'] as $currency) {
            $liveRates[$currency] = $fx->current($currency);
        }

        /*
        | سودِ مؤثرِ دامنه برای خطِ راهنمای فرم.
        |
        | ⚠️ عمداً اینجا و نه در Blade: این فایل از فرمِ تک‌خطیِ `@php(...)`
        | استفاده می‌کند، و افزودنِ یک بلوکِ `@php`/`@endphp` به همان فایل،
        | الگوی رابلاکِ لاراول (`/(?<!@)@php(.*?)@endphp/s`) را وادار می‌کند
        | اولین `@php` را به آن `@endphp` جفت کند و هرچه بینشان است —
        | ده‌ها خط HTML — داخلِ یک بلوکِ PHP ببلعد. نتیجه، یک صفحهٔ ۵۰۰ با
        | «unexpected end of file» است. محاسبه در کنترلر این تله را ندارد.
        */
        $domainMarginRaw = $ready ? Setting::get('domain_margin_pct') : null;
        $domainMargin = ($domainMarginRaw !== null && $domainMarginRaw !== '') ? max(0, (float) $domainMarginRaw) : 0.0;
        $domainFloor = \App\Services\Domain\DomainSearch::floorMarginPct();

        return [
            'pricing' => [
                'pricing_fx_fee_pct'        => $ready ? Setting::get('pricing_fx_fee_pct') : null,
                'pricing_fx_fee_pct_hetzner' => $ready ? Setting::get('pricing_fx_fee_pct_hetzner') : null,
                'pricing_fx_fee_pct_aeza'    => $ready ? Setting::get('pricing_fx_fee_pct_aeza') : null,
                'pricing_fx_fee_pct_salad'   => $ready ? Setting::get('pricing_fx_fee_pct_salad') : null,
                'pricing_fx_fee_pct_lightnode' => $ready ? Setting::get('pricing_fx_fee_pct_lightnode') : null,
                'price_margin_pct'      => $ready ? Setting::get('price_margin_pct') : null,
                'cloud_margin_pct'      => $ready ? Setting::get('cloud_margin_pct') : null,
                'cloud_storage_margin_pct' => $ready ? Setting::get('cloud_storage_margin_pct') : null,
                'cloud_margin_pct_salad' => $ready ? Setting::get('cloud_margin_pct_salad') : null,
                'domain_margin_pct'     => $ready ? Setting::get('domain_margin_pct') : null,
                'domain_min_margin_pct' => $ready ? Setting::get('domain_min_margin_pct') : null,
                // The form states the percentage that actually reaches the price,
                // and which of the two fields above it came from.
                'domain_margin_floor_default' => \App\Services\Domain\DomainSearch::floorMarginDefaultPct(),
                'domain_margin_effective_pct' => max($domainMargin, $domainFloor),
                'domain_margin_from_floor'    => $domainFloor > $domainMargin,
                'domain_margin_entered_pct'   => $domainMargin,
                'cloud_ipv4_eur_cents'  => $ready ? Setting::get('cloud_ipv4_eur_cents') : null,
                'ai_margin_pct'          => $ready ? Setting::get('ai_margin_pct') : null,
                'ai_sales_open'          => $ready ? Setting::get('ai_sales_open') : null,
                'ai_canary_customer_ids' => $ready ? Setting::get('ai_canary_customer_ids') : null,
            ],
            'liveRates'   => $liveRates,
        ];
    }

    private function infraData(bool $ready): array
    {
        return [
            'infraStatuses' => $ready ? app(\App\Services\Cloud\InfrastructureSettingsStatus::class)->rows() : [],
            'vpstcPanel' => $ready ? app(VpsTcController::class)->viewData() + ['vpstcInline' => true] : [],
            'cloud' => [
                'cloudflare' => $ready && filled(Setting::getSecret('cloudflare_token')),
                'cf_zone'    => $ready ? Setting::get('cloudflare_zone_id') : null,
                'hetzner'    => $ready && filled(Setting::getSecret('hetzner_api_token')),
                'aeza'       => $ready && filled(Setting::getSecret('aeza_api_token')),
                'arvan'      => $ready && filled(Setting::getSecret('arvan_api_token')),
                'lightnode' => $ready && filled(Setting::getSecret('lightnode_api_token')),
                'lightnode_manifest' => $ready ? Setting::get('lightnode_manifest') : null,
                // OVH سه‌کلیدی است؛ «تنظیم‌شده» یعنی هر سه هستند، وگرنه امضا
                // ساخته نمی‌شود و هر تماس ۴۰۳ می‌گیرد.
                'ovh' => $ready && filled(Setting::getSecret('ovh_app_key'))
                    && filled(Setting::getSecret('ovh_app_secret'))
                    && filled(Setting::getSecret('ovh_consumer_key')),
                // منطقه سرّی نیست ولی به اندازهٔ کلید تعیین‌کننده است: کلیدِ
                // درستِ منطقهٔ اشتباه همان ۴۰۳ را می‌دهد. پیش‌فرضِ نمایش با
                // پیش‌فرضِ `OvhClient::region()` یکی است.
                'ovh_region' => $ready ? (Setting::get('ovh_region', 'eu') ?: 'eu') : 'eu',
                'proxmox'        => $ready && filled(Setting::getSecret('proxmox_token_secret')),
                // Robot دو تکه است: کاربر و رمزِ webservice — هر دو لازم‌اند.
                'hetzner_robot' => $ready && filled(Setting::getSecret('hetzner_robot_user'))
                    && filled(Setting::getSecret('hetzner_robot_pass')),
                'robot_gpu' => [
                    'contract_installed' => $ready && \App\Services\Cloud\RobotGpuSales::paidContractInstalled(),
                    'enabled' => $ready && app(\App\Services\Cloud\RobotGpuSales::class)->enabled(),
                    'direct' => $ready && app(\App\Services\Cloud\RobotGpuSales::class)->directEnabled(),
                    'countries' => $ready ? Setting::get('robot_gpu_allowed_countries', '') : '',
                    'approval' => $ready ? Setting::get('robot_gpu_eligibility_approval', '') : '',
                    'profiles' => $ready ? implode(',', array_keys(app(\App\Services\Cloud\RobotGpuSales::class)->reviewedProfiles())) : '',
                    'expiry' => $ready ? Setting::get('robot_gpu_expiry_mode', '') : '',
                ],
                // ⚠️ «تنظیم‌شده» یعنی کلید **و** نامِ سازمان — هر مسیرِ آن API
                // نامِ سازمان را در خودش دارد، پس کلیدِ تنها هیچ کاری نمی‌کند.
                'salad' => $ready && filled(Setting::getSecret('salad_api_key'))
                    && filled(Setting::get('salad_org')),
                'sl' => [
                    'org'      => $ready ? Setting::get('salad_org') : null,
                    'project'  => $ready ? Setting::get('salad_project') : null,
                    'image'    => $ready ? Setting::get('salad_image') : null,
                    'priority' => $ready ? Setting::get('salad_priority') : null,
                    'jupyter_sales_paused' => $ready && Setting::get('salad_jupyter_sales_paused', '0') === '1',
                    'ollama_sales_paused' => $ready && Setting::get('salad_ollama_sales_paused', '0') === '1',
                    'comfyui_sales_paused' => $ready && Setting::get('salad_comfyui_sales_paused', '0') === '1',
                    'branded'  => $ready ? Setting::get('salad_branded_domain') : null,
                    'vcpu'     => $ready ? Setting::get('salad_vcpu_usd_hour') : null,
                    'ram'      => $ready ? Setting::get('salad_ram_gb_usd_hour') : null,
                ],
                'agent'          => $ready && filled(Setting::getSecret('agent_pull_token')),
                'exit_countries' => $ready ? Setting::get('proxmox_exit_countries') : null,
                'public_ip'      => $ready ? Setting::get('public_ip') : null,
                'public_host'    => $ready ? Setting::get('public_host') : null,
                'npm'            => $ready && filled(Setting::getSecret('npm_password')),
                'npm_url'        => $ready ? Setting::get('npm_base_url') : null,
                'npm_domain'     => $ready ? Setting::get('npm_base_domain') : null,
                'guard'          => $ready ? Setting::get('cloud_guard_daily_max') : null,
                'promo'          => $ready && Setting::get('aeza_include_promo') === '1',
                'unlimited'      => $ready && Setting::get('cloud_traffic_unlimited') === '1',
                'dns'            => $ready ? Setting::get('domain_nameservers') : null,
                'plans'          => $ready && Schema::hasTable('cloud_plans')
                    ? \App\Models\CloudPlan::where('is_active', true)->count() : 0,
                'px' => [
                    'api_url'  => $ready ? Setting::get('proxmox_api_url') : null,
                    'node'     => $ready ? Setting::get('proxmox_node') : null,
                    'token_id' => $ready ? Setting::get('proxmox_token_id') : null,
                    'template' => $ready ? Setting::get('proxmox_template_vmid') : null,
                    'storage'  => $ready ? Setting::get('proxmox_storage') : null,
                    'bridge'   => $ready ? Setting::get('proxmox_bridge') : null,
                    'gateway'  => $ready ? Setting::get('proxmox_gateway') : null,
                    'ip_start' => $ready ? Setting::get('proxmox_ip_start') : null,
                ],
            ],
        ];
    }

    /**
     * تبِ رباتِ بله — اتصال، کلیدِ روشن/خاموش، و وضعیتِ وب‌هوک.
     *
     * ⚠️ خودِ کارِ نوشتن (اتصال/قطع/روشن) هنوز به `/admin/bale/*` می‌رود، نه به
     * فرمِ عمومیِ تنظیمات: آن مسیرها throttle و گاردِ `admin` مخصوصِ خودشان را
     * دارند و کدِ اتصال ایمیل می‌فرستد. این تب فقط رابطِ همان‌هاست.
     */
    private function baleData(): array
    {
        $gate = app(\App\Services\Bale\Admin\AdminBaleGate::class);

        return [
            'baleEnabled' => $gate->enabled(),
            'baleUser'    => $gate->boundUser(),
            'baleBind'    => $gate->binding(),
            'balePending' => $gate->pendingHuman(),
            'baleWebhook' => app(\App\Http\Controllers\Admin\BaleAdminController::class)->webhookState(),
        ];
    }

    private function costsData(): array
    {
        $ready = Schema::hasTable('service_costs');

        return [
            'costs'         => $ready ? ServiceCost::orderByDesc('is_system')->orderBy('label')->get() : collect(),
            'costsNotReady' => ! $ready,
        ];
    }

    private function messagesData(): array
    {
        $ready = Schema::hasTable('notification_templates');
        $rows = $ready ? NotificationTemplate::query()->orderBy('group')->orderBy('id')->get() : collect();

        /*
        | 🔴 دو مخاطبِ کاملاً متفاوت، دو فهرستِ جدا.
        |
        | «پیامی که به مشتری می‌رود» و «اعلانی که به خودِ من می‌رسد» دو
        | تصمیمِ متفاوت‌اند: اولی متنِ برند است، دومی صدای آژیر. یک‌کاسه‌کردنشان
        | یعنی مدیر برای خاموش‌کردنِ یک اعلانِ پرتکرار، لای متن‌های مشتری
        | بگردد — و آن‌قدر نگردد که بی‌خیال شود.
        |
        | ⚠️ ستونِ `audience` روی نصبِ مهاجرت‌نخورده وجود ندارد. بی‌این گارد،
        | کلِ تبِ پیام‌ها ۵۰۰ می‌داد — یعنی یک ستونِ نبود، صفحهٔ سالم را
        | می‌خواباند.
        */
        $hasAudience = $ready && Schema::hasColumn('notification_templates', 'audience');

        $admin = $hasAudience ? $rows->where('audience', 'admin') : collect();
        $customer = $hasAudience ? $rows->where('audience', '!=', 'admin') : $rows;

        return [
            'groups'      => $customer->groupBy('group'),
            'adminGroups' => $admin->groupBy('group'),
            'labels'      => NotificationTemplate::GROUPS + \App\Support\AdminAlerts::GROUP_LABELS,
            'tplNotReady' => ! $ready,
        ];
    }

    private function menusData(): array
    {
        /*
        | ⚠️ اگر جدول نباشد (مهاجرتِ نزده روی سرور)، صفحه باید **باز شود** و
        | بگوید چرا — نه اینکه ۵۰۰ بدهد. تبِ پیام‌ها همین درس را داده بود.
        */
        if (! Schema::hasTable('menu_overrides')) {
            return ['menuTree' => [], 'menusNotReady' => true, 'footerColumns' => []];
        }

        return [
            'menuTree'      => app(\App\Services\MenuTree::class)->all(),
            'menusNotReady' => false,
            'footerColumns' => array_keys((array) config('servernet.footer_menu', [])),
        ];
    }

    // ══════════════════════════ ذخیره ══════════════════════════

    /** Separate form: saving the language checklist must not clear bank credentials. */
    public function paymentVisibility(Request $request): RedirectResponse
    {
        $policy = \App\Services\Payment\PaymentVisibility::class;
        $rules = ['visibility' => ['required', 'array:'.implode(',', array_keys($policy::LOCALES))]];
        foreach ($policy::LOCALES as $locale => $_) {
            $rules['visibility.'.$locale] = ['required', 'array:'.implode(',', array_keys($policy::METHODS))];
            foreach ($policy::METHODS as $method => $label) {
                $rules['visibility.'.$locale.'.'.$method] = ['required', 'boolean'];
            }
        }
        $data = $request->validate($rules);
        $matrix = [];
        foreach ($policy::LOCALES as $locale => $_) {
            foreach ($policy::METHODS as $method => $label) {
                $matrix[$locale][$method] = (bool) $data['visibility'][$locale][$method];
            }
        }
        Setting::put($policy::SETTING, json_encode($matrix, JSON_THROW_ON_ERROR));
        return redirect('/admin/settings?tab=accounts#payment-languages')
            ->with('ok', 'نمایش روش‌های پرداخت برای هر زبان ذخیره شد.');
    }

    public function update(Request $request): RedirectResponse
    {
        /*
         * 🔴 تب اول اعتبارسنجی می‌شود و بعد **فقط** فیلدهای همان تب.
         *
         * بی‌این، ذخیرهٔ هر تب کلیدهای تب‌های دیگر را — که در درخواست نیستند —
         * `null` می‌نوشت. یعنی ذخیرهٔ شمارهٔ کارت، توکنِ زیرساخت و نرخِ یورو را
         * بی‌صدا پاک می‌کرد. تبِ ناشناخته هم به «همه» تعبیر نمی‌شود.
         */
        $tab = (string) $request->input('tab', '');
        abort_unless(isset(self::TABS[$tab]), 422, 'تبِ ناشناخته');

        $data = $request->validate(self::FIELDS[$tab]);

        match ($tab) {
            'general'  => $this->saveGeneral($request, $data),
            'accounts' => $this->saveAccounts($data),
            'pricing'  => $this->savePricing($data),
            'infra'    => $this->saveInfra($request, $data),
            default    => null,                        // costs/messages/guide فرمِ خودشان را دارند
        };

        return back()->with('ok', 'تنظیمات ذخیره شد.');
    }

    private function saveGeneral(Request $request, array $data): void
    {
        // مهر: بیرونِ webroot در storage؛ روی فاکتور به‌صورت data-uri جاسازی می‌شود.
        if ($request->boolean('remove_stamp')) {
            $this->deleteStamp();
        } elseif ($request->hasFile('stamp') && $request->file('stamp')->isValid()) {
            $this->deleteStamp();
            $file = $request->file('stamp');
            $path = $file->storeAs('company', 'stamp.'.$file->extension(), 'local');
            Setting::put('stamp_path', $path);
            Setting::put('stamp_mime', $file->getClientMimeType());
        }

        /*
         * ⚠️ «فراموش کن» توکنِ **همهٔ کاربران** را هم پاک می‌کند: با رفتنِ
         * اعتبارنامهٔ اپ، آن refresh tokenها دیگر قابلِ تبدیل نیستند و ماندنشان
         * فقط یک ردیفِ مرده است که وانمود می‌کند حساب هنوز وصل است.
         */
        // پیامکِ بین‌المللی — همان الگوی گوگل: شناسه ساده، راز رمزنگاری‌شده
        if ($request->boolean('aws_sns_forget')) {
            Setting::put('aws_sns_key', null);
            Setting::put('aws_sns_region', null);
            Setting::putSecret('aws_sns_secret', null);
        } else {
            foreach (['aws_sns_key', 'aws_sns_region'] as $k) {
                if (filled($data[$k] ?? null)) {
                    Setting::put($k, trim((string) $data[$k]));
                }
            }

            if (filled($data['aws_sns_secret'] ?? null)) {
                Setting::putSecret('aws_sns_secret', trim((string) $data['aws_sns_secret']));
            }
        }

        /*
        | حالتِ SMS Sandbox — تا AWS کیسِ «SMS Production Access» را تأیید کند،
        | کدِ تأییدِ خارجی‌ها از راهِ CreateSMSSandboxPhoneNumber می‌رود (خودِ
        | AWS پیامک می‌کند). بعد از تأیید، مدیر تیک را برمی‌دارد.
        */
        Setting::put('aws_sns_sandbox', $request->boolean('aws_sns_sandbox') ? '1' : null);

        /*
        | تأییدِ شمارهٔ خارجی‌ها — خاموشیِ صریح تا خروج از سندباکس. ایمیل و
        | KYCِ سندی (پاسپورت/قبض) به این کلید ربطی ندارند و همیشه سرِ جایشان‌اند.
        */
        Setting::put('foreign_phone_stage_off', $request->boolean('foreign_phone_stage_off') ? '1' : null);

        if ($request->boolean('google_forget')) {
            Setting::put('google_client_id', null);
            Setting::putSecret('google_client_secret', null);

            if (Schema::hasTable('google_calendar_tokens')) {
                \App\Models\GoogleCalendarToken::query()->delete();
            }

            return;
        }

        /*
         * نمادِ اعتماد.
         *
         * ⚠️ برخلافِ اعتبارنامهٔ گوگل، این دو با `filled()` شرط نمی‌شوند: خالی
         * فرستادن باید یعنی **پاک کردن**. اگر مثلِ بالا فقط پرها را بنویسیم،
         * مدیر هرگز نمی‌تواند نمادِ باطل‌شده را بردارد و مهرِ منقضی تا ابد روی
         * فوتر می‌مانَد — که از نبودِ مهر بدتر است.
         *
         * ⚠️ `putSecret()` عمداً نه: هر دو مقدار روی هر صفحهٔ سایت داخلِ آدرسِ
         * تصویر چاپ می‌شوند، پس راز نیستند.
         */
        /*
         * نماد + هویتِ حقوقی — هر دو با همان قاعده: **خالی یعنی پاک کن**.
         *
         * ⚠️ افزودن به `FIELDS` کافی نیست و یک بار همین‌جا گیر کرد: آن آرایه
         * فقط اعتبارسنجی می‌کند و نوشتن در `save*()` صریح است. بی‌این حلقه،
         * فرم بی‌هیچ خطایی ذخیره نمی‌کرد — بدترین حالت، چون «ذخیره شد» هم
         * می‌گفت.
         */
        $plain = [
            'enamad_id', 'enamad_code',
            'company_legal_name', 'company_reg_no', 'company_national_id',
            'company_economic_code', 'company_address', 'company_city',
            'company_province', 'company_postcode',
        ];

        foreach ($plain as $k) {
            if (array_key_exists($k, $data)) {
                Setting::put($k, filled($data[$k]) ? trim((string) $data[$k]) : null);
            }
        }

        if (filled($data['google_client_id'] ?? null)) {
            Setting::put('google_client_id', trim((string) $data['google_client_id']));
        }
        if (filled($data['google_client_secret'] ?? null)) {
            Setting::putSecret('google_client_secret', trim((string) $data['google_client_secret']));
        }
    }

    private function saveAccounts(array $data): void
    {
        foreach (self::BANK_KEYS as $k) {
            Setting::put($k, isset($data[$k]) ? trim((string) $data[$k]) : null);
        }

        // دورهٔ خنک‌شدنِ آدرسِ رمزارز — خالی = پیش‌فرضِ کد (۶ ساعت)
        Setting::put('crypto_cooldown_hours',
            filled($data['crypto_cooldown_hours'] ?? null) ? (string) (int) $data['crypto_cooldown_hours'] : null);

        /*
        | هدیهٔ تولد.
        |
        | ⚠️ `filled()` نه `isset()`: رشتهٔ خالی یعنی «پیش‌فرضِ config»، نه
        | «صفر». اگر خالی را صفر بنویسیم، یک فیلدِ پاک‌شده در فرم مبلغِ هدیه
        | را بی‌صدا صفر می‌کند و برنامه بی‌هیچ خطایی هیچ کوپنی صادر نمی‌کند.
        |
        | 🔴 چک‌باکسِ خاموش باید صریح `0` بنویسد، نه `null`. با `null` مقدار
        | به پیش‌فرضِ config برمی‌گردد — یعنی اگر روزی کسی `BIRTHDAY_GIFT` را
        | در env روشن کند، «خاموش کردم» در پنل بی‌اثر می‌شود.
        */
        Setting::put('birthday_enabled', $data['birthday_enabled'] ?? false ? '1' : '0');

        foreach (['birthday_amount_irt', 'birthday_valid_hours', 'birthday_min_invoice'] as $k) {
            Setting::put($k, filled($data[$k] ?? null) ? (string) (int) $data[$k] : null);
        }
    }

    private function savePricing(array $data): void
    {
        foreach (array_keys(self::FIELDS['pricing']) as $k) {
            // خالی = «خاموش / پیش‌فرضِ کد»، نه صفر
            Setting::put($k, filled($data[$k] ?? null) ? (string) $data[$k] : null);
        }

        // دروازهٔ فروشِ AI فقط «1» یا هیچ — `AiPricing::saleGates` دقیقاً «1» را
        // می‌خواند تا «true»/«on» ِ یک فرمِ دیگر بی‌صدا فروش را باز نکند.
        Setting::put('ai_sales_open', ! empty($data['ai_sales_open']) ? '1' : null);

        // فهرستِ مشتریانِ آزمایشی: فقط شناسه‌های صحیح، یکتا، با کاما
        $ids = collect(preg_split('/[\s,]+/', (string) ($data['ai_canary_customer_ids'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($v) => (int) $v)->filter(fn ($v) => $v > 0)->unique()->values();
        Setting::put('ai_canary_customer_ids', $ids->isEmpty() ? null : $ids->implode(','));
    }

    private function saveInfra(Request $request, array $data): void
    {
        // Cloudflare: توکن **رمزنگاری‌شده** و هرگز به فرم برنمی‌گردد. خالی یعنی
        // «دست نزن»؛ برای حذف تیکِ جداگانه هست (مثلِ توکنِ WHM).
        if ($request->boolean('cloudflare_forget')) {
            Setting::putSecret('cloudflare_token', null);
            Setting::put('cloudflare_zone_id', null);
        } elseif (filled($data['cloudflare_token'] ?? null)) {
            Setting::putSecret('cloudflare_token', trim((string) $data['cloudflare_token']));
            Setting::put('cloudflare_zone_id', null);      // با توکنِ تازه دوباره کشف شود
        }

        if (filled($data['cloudflare_zone_id'] ?? null)) {
            Setting::put('cloudflare_zone_id', trim((string) $data['cloudflare_zone_id']));
        }

        foreach (self::CLOUD_PROVIDERS as $p) {
            if ($request->boolean($p.'_forget')) {
                Setting::putSecret($p.'_api_token', null);
            } elseif (filled($data[$p.'_api_token'] ?? null)) {
                Setting::putSecret($p.'_api_token', trim((string) $data[$p.'_api_token']));
            }
        }

        if (array_key_exists('lightnode_manifest', $data)) {
            Setting::put('lightnode_manifest', filled($data['lightnode_manifest']) ? $data['lightnode_manifest'] : null);
        }

        // OVH سه کلیدِ جدا دارد، پس از حلقهٔ بالا (که یک `_api_token` فرض
        // می‌کند) بیرون است. «فراموش کن» هر سه را با هم پاک می‌کند — دو کلید
        // از سه‌تا یعنی امضای همیشه‌غلط و ۴۰۳ِ بی‌توضیح.
        if ($request->boolean('ovh_forget')) {
            foreach (['ovh_app_key', 'ovh_app_secret', 'ovh_consumer_key'] as $k) {
                Setting::putSecret($k, null);
            }
        } else {
            foreach (['ovh_app_key', 'ovh_app_secret', 'ovh_consumer_key'] as $k) {
                if (filled($data[$k] ?? null)) {
                    Setting::putSecret($k, trim((string) $data[$k]));
                }
            }
        }

        // منطقه بیرونِ شاخهٔ «فراموش کن» است، مثلِ کانفیگِ Proxmox: پاک‌کردنِ
        // کلیدها دلیلی نیست که یادمان برود حساب روی کدام نهاد است.
        if (filled($data['ovh_region'] ?? null)) {
            Setting::put('ovh_region', $data['ovh_region']);
        }

        // Hetzner Robot: کاربر و رمزِ webservice — دو کلید، مثل OVH با هم
        // پاک می‌شوند (یکی از دو یعنی 401ِ همیشگی).
        if ($request->boolean('hetzner_robot_forget')) {
            foreach (['hetzner_robot_user', 'hetzner_robot_pass'] as $k) {
                Setting::putSecret($k, null);
            }
        } else {
            foreach (['hetzner_robot_user', 'hetzner_robot_pass'] as $k) {
                if (filled($data[$k] ?? null)) {
                    Setting::putSecret($k, trim((string) $data[$k]));
                }
            }
        }

        // A different Robot account requires a fresh owner eligibility review.
        $robotCredentialsChanged = $request->boolean('hetzner_robot_forget')
            || filled($data['hetzner_robot_user'] ?? null) || filled($data['hetzner_robot_pass'] ?? null);
        if ($request->boolean('robot_gpu_config_present') && \App\Services\Cloud\RobotGpuSales::paidContractInstalled()) {
            Setting::put('robot_gpu_allowed_countries', strtoupper(trim((string) ($data['robot_gpu_allowed_countries'] ?? ''))));
            Setting::put('robot_gpu_eligibility_approval', trim((string) ($data['robot_gpu_eligibility_approval'] ?? '')));
            Setting::put('robot_gpu_expiry_mode', (string) ($data['robot_gpu_expiry_mode'] ?? ''));
            app(\App\Services\Cloud\RobotGpuSales::class)->saveReviewedProfiles(
                array_map('trim', explode(',', (string) ($data['robot_gpu_profile_ids'] ?? ''))),
                ! $robotCredentialsChanged && filled($data['robot_gpu_eligibility_approval'] ?? null)
                    && $request->boolean('robot_gpu_review_confirmed')
            );
            $sales = app(\App\Services\Cloud\RobotGpuSales::class);
            $sales->setDirectCheck(! $robotCredentialsChanged && $request->boolean('robot_gpu_direct_check'));
            Setting::put('robot_gpu_sales_enabled', ! $robotCredentialsChanged && $request->boolean('robot_gpu_sales_enabled')
                && ($sales->directEnabled() || filled($data['robot_gpu_allowed_countries'] ?? null))
                && filled($data['robot_gpu_eligibility_approval'] ?? null)
                && ($data['robot_gpu_expiry_mode'] ?? '') === 'terminate' ? '1' : '0');
        } elseif ($robotCredentialsChanged) {
            app(\App\Services\Cloud\RobotGpuSales::class)->setDirectCheck(false);
            Setting::put('robot_gpu_sales_enabled', '0');
        }

        // Proxmox: فقط `token_secret` سرّی است. «فراموش کن» فقط توکن را پاک
        // می‌کند؛ کانفیگِ ساده می‌مانَد تا با توکنِ تازه دوباره کار کند.
        if ($request->boolean('proxmox_forget')) {
            Setting::putSecret('proxmox_token_secret', null);
        } elseif (filled($data['proxmox_token_secret'] ?? null)) {
            Setting::putSecret('proxmox_token_secret', trim((string) $data['proxmox_token_secret']));
        }

        // NPM: ایمیل و رمز هر دو سرّی‌اند — آدرس و دامنهٔ پایه ساده می‌مانند.
        if ($request->boolean('npm_forget')) {
            Setting::putSecret('npm_email', null);
            Setting::putSecret('npm_password', null);
        } else {
            foreach (['npm_email', 'npm_password'] as $k) {
                if (filled($data[$k] ?? null)) {
                    Setting::putSecret($k, trim((string) $data[$k]));
                }
            }
        }

        if ($request->boolean('agent_forget')) {
            Setting::putSecret('agent_pull_token', null);
        } elseif (filled($data['agent_pull_token'] ?? null)) {
            Setting::putSecret('agent_pull_token', trim((string) $data['agent_pull_token']));
        }

        // زیرساختِ GPU: فقط کلیدِ API سرّی است. «فراموش کن» فقط کلید را پاک
        // می‌کند؛ نامِ سازمان و پروژه می‌مانند تا با کلیدِ تازه دوباره کار کند.
        if ($request->boolean('salad_forget')) {
            Setting::putSecret('salad_api_key', null);
        } elseif (filled($data['salad_api_key'] ?? null)) {
            Setting::putSecret('salad_api_key', trim((string) $data['salad_api_key']));
        }

        // رازِ دروازهٔ برندشده — باید بایت‌به‌بایت با GATE_SECRETِ Worker یکی باشد
        if (filled($data['salad_gateway_secret'] ?? null)) {
            Setting::putSecret('salad_gateway_secret', trim((string) $data['salad_gateway_secret']));
        }

        foreach (self::SALAD_PLAIN as $k) {
            if (str_ends_with($k, '_sales_paused') && ! array_key_exists($k, $data)) {
                continue;
            }
            Setting::put($k, filled($data[$k] ?? null) ? trim((string) $data[$k]) : null);
        }

        foreach (self::PROXMOX_PLAIN as $k) {
            Setting::put($k, filled($data[$k] ?? null) ? trim((string) $data[$k]) : null);
        }

        foreach (['cloud_guard_daily_max', 'domain_nameservers'] as $k) {
            Setting::put($k, filled($data[$k] ?? null) ? (string) $data[$k] : null);
        }

        Setting::put('aeza_include_promo', $request->boolean('aeza_include_promo') ? '1' : null);

        // ⚠️ نمایشِ «ترافیک نامحدود» یک **وعدهٔ تجاری** است، نه توصیفِ فنی:
        // سقفِ واقعیِ زیرساخت سرِ جایش می‌مانَد و اگر مشتری رد شود هزینه‌اش با
        // ماست. برای همین کلید است و نه سخت‌کد — تا بدونِ دیپلوی خاموش شود.
        Setting::put('cloud_traffic_unlimited', $request->boolean('cloud_traffic_unlimited') ? '1' : null);
    }

    private function deleteStamp(): void
    {
        $old = Setting::get('stamp_path');
        if ($old && Storage::disk('local')->exists($old)) {
            Storage::disk('local')->delete($old);
        }
        Setting::put('stamp_path', null);
        Setting::put('stamp_mime', null);
    }
}
