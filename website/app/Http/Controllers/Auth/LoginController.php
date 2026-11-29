<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Otp\OtpService;
use App\Support\CustomerDashboardLanguage;
use App\Support\CustomerLoginLanguage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * ورود مشتری با کد یک‌بارمصرف — بدون رمز.
 *
 * قاعدهٔ کارفرما: موبایل اولویت است؛ اگر کاربر به موبایلش دسترسی نداشت، با
 * ایمیل و همان‌جور کدِ یک‌بارمصرف وارد شود. دو مرحله:
 *
 *   ۱) شناسه (موبایل یا ایمیل) → کد فرستاده می‌شود
 *   ۲) کد → ورود
 *
 * اگر شناسه به هیچ حسابی نخورد (یا ثبت‌نامش نیمه‌کاره باشد)، کد فرستاده
 * نمی‌شود؛ کاربر با همان شناسهٔ پرشده به صفحهٔ ثبت‌نام هدایت می‌شود. مقصدِ
 * مرحلهٔ دو از نشست می‌آید نه از فرم، پس کاربر نمی‌تواند با کدِ یک حساب،
 * وارد حساب دیگری شود.
 */
class LoginController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show(Request $request): View|RedirectResponse
    {
        $language = CustomerLoginLanguage::forRequest($request);
        if (Auth::guard('customer')->check()) {
            return redirect()->route($this->rp().'account.home');
        }

        return view('auth.login', ['loginLanguage' => $language]);
    }

    /** مرحلهٔ ۱: شناسه → ارسال کد → صفحهٔ کد */
    public function start(Request $request): View|RedirectResponse
    {
        $language = CustomerLoginLanguage::forRequest($request);
        $data = $request->validate([
            'method'     => ['required', 'in:mobile,email'],
            'identifier' => ['required', 'string', 'max:190'],
        ], $language->validationMessages(), ['identifier' => $language->text('activity.login_identifier')]);

        $channel = $data['method'] === 'email' ? 'email' : 'sms';
        $destination = $this->otp->normalize($channel, $data['identifier']);

        if ($destination === '' || ($channel === 'email' && ! filter_var($destination, FILTER_VALIDATE_EMAIL))) {
            return back()->withInput()->withErrors([
                'identifier' => $language->text($channel === 'email' ? 'activity.login_email_invalid' : 'activity.login_phone_invalid'),
            ]);
        }

        $customer = $this->find($channel, $destination);

        // حسابِ ناموجود یا نیمه‌ثبت‌نام: کد نفرست (پول و سردرگمی)، بلکه کاربر را
        // با شناسهٔ پرشده به صفحهٔ ثبت‌نام ببر تا کار حرفه‌ای باشد. این عمداً
        // جایگزینِ رفتار قدیمیِ «ضدِّ برشماری» است — کارفرما نمایشِ صریحِ
        // «چنین حسابی نیست» و هدایت به ثبت‌نام را خواست.
        if ($customer === null || $customer->status === 'pending') {
            $prefill = $channel === 'email' ? ['email' => $destination] : ['phone' => $destination];

            return redirect()->route($this->rp().'register')
                ->withInput($prefill)
                ->with('reg_notice', $language->text('ui.auth_no_account_signup'));
        }

        // حساب هست ولی فعال نیست (معلق/بسته): کدِ پولی نفرست، شفاف بگو.
        if (! $customer->isActive()) {
            return back()->withInput()->withErrors(['identifier' => $language->text('ui.auth_account_blocked')]);
        }

        $issue = $this->otp->issue($channel, $destination, 'login', $request->ip());

        // شکستِ سختِ ارسال (سرویس پیامک/ایمیل پایین) — برخلاف cooldown که
        // یعنی کد قبلی هنوز هست — باید به کاربر گفته شود
        if (! $issue->ok && $issue->retryAfter === null) {
            return back()->withInput()->withErrors(['identifier' => $language->otpMessage($issue->failureReason(), $issue->error)]);
        }

        // مقصد در نشست — مرحلهٔ ۲ نمی‌تواند دستکاری‌اش کند
        $request->session()->put('login_otp', ['channel' => $channel, 'destination' => $destination]);

        // Post-Redirect-Get: به مرحلهٔ کد هدایت می‌شویم تا رفرش دوباره POST نکند
        // و خطاهای اعتبارسنجی از نشست بیایند
        return redirect()->route($this->rp().'login.code', $language->parameters());
    }

    /** مرحلهٔ ۲ (نمایش): فرم کد، از روی نشست */
    public function code(Request $request): View|RedirectResponse
    {
        $language = CustomerLoginLanguage::forRequest($request);
        $ctx = $request->session()->get('login_otp');

        if (! is_array($ctx)) {
            return redirect()->route($this->rp().'login', $language->parameters());
        }

        return view('auth.login-code', [
            'loginLanguage' => $language,
            'channel' => $ctx['channel'],
            'masked'  => $this->mask($ctx['channel'], $ctx['destination']),
        ]);
    }

    /** مرحلهٔ ۲ (ثبت): کد → ورود */
    public function verify(Request $request): RedirectResponse
    {
        $language = CustomerLoginLanguage::forRequest($request);
        $data = $request->validate(['code' => ['required', 'string', 'max:12']], $language->validationMessages());

        $ctx = $request->session()->get('login_otp');

        if (! is_array($ctx)) {
            return redirect()->route($this->rp().'login', $language->parameters())
                ->withErrors(['identifier' => $language->text('ui.auth_session_expired')]);
        }

        $check = $this->otp->verify($ctx['channel'], $ctx['destination'], 'login', $data['code']);

        if (! $check->ok) {
            return redirect()->route($this->rp().'login.code', $language->parameters())
                ->withErrors(['code' => $language->otpMessage($check->failureReason(), $check->error)]);
        }

        $customer = $this->find($ctx['channel'], $ctx['destination']);

        if ($customer === null) {
            $request->session()->forget('login_otp');

            return redirect()->route($this->rp().'login', $language->parameters())
                ->withErrors(['identifier' => $language->text('ui.auth_not_found')]);
        }

        if ($customer->status === 'pending') {
            return redirect()->route($this->rp().'register')
                ->withErrors(['mobile' => $language->text('ui.auth_reg_incomplete')]);
        }

        if (! $customer->isActive()) {
            return redirect()->route($this->rp().'login.code', $language->parameters())
                ->withErrors(['code' => $language->text('ui.auth_account_blocked')]);
        }

        // قوانین IP (فقط اگر خودِ کاربر «سخت‌گیرانه» را روشن کرده باشد)
        if ($customer->ipBlocks($request->ip())) {
            $request->session()->forget('login_otp');

            return redirect()->route($this->rp().'login', $language->parameters())
                ->withErrors(['identifier' => $language->text('ui.auth_ip_blocked')]);
        }

        $request->session()->forget('login_otp');

        /*
        | دروازهٔ سوم — اپلیکیشنِ احرازِ هویت، فقط اگر خودِ کاربر روشنش کرده باشد.
        |
        | 🔴 این‌جا **هنوز وارد نشده‌ایم** و این عمدی است. اگر اول
        | `Auth::login()` می‌زدیم و بعد کد می‌خواستیم، هر میان‌افزارِ دیگری که
        | فقط `auth:customer` را می‌سنجد کاربرِ نیمه‌احرازشده را وارد می‌دید —
        | و کافی بود مهاجم به‌جای پرکردنِ فرمِ کد، مستقیم `/account/...` را باز
        | کند. مثلِ مرحلهٔ دو، نشانگرِ گذار در نشست است و نشست ورود نیست.
        */
        if ($customer->hasTwoFactor()) {
            $request->session()->put('login_2fa', [
                'customer_id' => $customer->id,
                'channel'     => $ctx['channel'],
            ]);

            return redirect()->route($this->rp().'login.2fa', $language->parameters());
        }

        return $this->completeLogin($request, $customer, $ctx['channel'], language: $language);
    }

    /** مرحلهٔ ۳ (نمایش): کدِ اپلیکیشنِ احرازِ هویت */
    public function twoFactor(Request $request): View|RedirectResponse
    {
        $language = CustomerLoginLanguage::forRequest($request);
        if (! is_array($request->session()->get('login_2fa'))) {
            return redirect()->route($this->rp().'login', $language->parameters());
        }

        return view('auth.login-2fa', ['loginLanguage' => $language]);
    }

    /** مرحلهٔ ۳ (ثبت): کدِ اپلیکیشن یا کدِ بازیابی → ورود واقعی */
    public function twoFactorVerify(Request $request): RedirectResponse
    {
        $language = CustomerLoginLanguage::forRequest($request);
        // ۲۴ نویسه و نه ۱۲: کدِ بازیابی (`xxxxx-xxxxx`) هم از همین فرم می‌آید
        $data = $request->validate(['code' => ['required', 'string', 'max:24']], $language->validationMessages());

        $ctx = $request->session()->get('login_2fa');

        if (! is_array($ctx)) {
            return redirect()->route($this->rp().'login', $language->parameters())
                ->withErrors(['identifier' => $language->text('ui.auth_session_expired')]);
        }

        $customer = Customer::find($ctx['customer_id']);

        // وضعیتِ حساب بینِ مرحلهٔ دو و سه ممکن است عوض شده باشد
        if ($customer === null || ! $customer->isActive()) {
            $request->session()->forget('login_2fa');

            return redirect()->route($this->rp().'login', $language->parameters())
                ->withErrors(['identifier' => $language->text('ui.auth_account_blocked')]);
        }

        if (! $customer->verifyTwoFactorCode($data['code'], $reason)) {
            \App\Models\ActivityLog::record($customer->id, 'login',
                __('ui.act_login_app_bad').' ('.($reason ?? 'invalid').')', $request, 'customer');

            return redirect()->route($this->rp().'login.2fa', $language->parameters())
                ->withErrors(['code' => $reason === 'replay' ? $language->text('ui.tfa_code_used') : $language->text('ui.tfa_code_wrong')]);
        }

        $request->session()->forget('login_2fa');

        return $this->completeLogin($request, $customer, $ctx['channel'] ?? 'sms', true, language: $language);
    }

    public function googleLogin(Request $request, Customer $customer, ?CustomerLoginLanguage $language = null): RedirectResponse
    {
        if (! $customer->isActive() || $customer->ipBlocks($request->ip())) {
            return redirect()->route($this->rp().'login', $language?->parameters() ?? [])
                ->withErrors(['identifier' => $language?->text('google.failed') ?? __('google.failed')]);
        }
        $request->session()->forget(['login_otp', 'login_2fa', 'reg', 'google_registration']);
        $request->session()->regenerate();
        if ($customer->hasTwoFactor()) {
            $request->session()->put('login_2fa', ['customer_id' => $customer->id, 'channel' => 'google']);
            return redirect()->route($this->rp().'login.2fa', $language?->parameters() ?? []);
        }
        return $this->completeLogin($request, $customer, 'google', language: $language);
    }

    /** برقراریِ نشست — نقطهٔ واحدِ «از این‌جا به بعد کاربر واقعاً وارد است» */
    private function completeLogin(Request $request, Customer $customer, string $channel, bool $twoFactor = false, ?CustomerLoginLanguage $language = null): RedirectResponse
    {
        $customer->forceFill([
            'last_login_at'      => now(),
            'last_login_ip'      => $request->ip(),
            'failed_login_count' => 0,
        ])->save();

        if (! $customer->isActive() || $customer->ipBlocks($request->ip())) {
            return redirect()->route($this->rp().'login', $language?->parameters() ?? [])
                ->withErrors(['identifier' => $language?->text('google.failed') ?? __('google.failed')]);
        }
        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();
        \App\Services\Analytics\DataLayerService::flashLogin($customer);

        \App\Models\ActivityLog::record($customer->id, 'login',
            __('ui.act_login', ['channel' => __($channel === 'google' ? 'google.channel' : ($channel === 'email' ? 'ui.act_ch_email' : 'ui.act_ch_mobile'))])
                .($twoFactor ? __('ui.act_login_app') : ''),
            $request, 'customer');

        $parameters = $language?->isPreview() && CustomerDashboardLanguage::supports($language->locale)
            ? ['display' => $language->locale] : [];
        $fallback = route($this->rp().'account.home', $parameters);
        // A language change can update the display of the same dashboard, not
        // the intended purchase, invoice, OAuth destination or any other URL.
        if ($this->rp() === 'en.' && ($language?->parameters() ?? []) !== []
            && CustomerLoginLanguage::dashboardIntentLocale($request->session()->get('url.intended')) !== null) {
            $request->session()->put('url.intended', $fallback);
        }
        return redirect()->intended($fallback);
    }

    /** ارسال دوبارهٔ کد */
    public function resend(Request $request): RedirectResponse
    {
        $language = CustomerLoginLanguage::forRequest($request);
        $ctx = $request->session()->get('login_otp');

        if (! is_array($ctx)) {
            return redirect()->route($this->rp().'login', $language->parameters());
        }

        $customer = $this->find($ctx['channel'], $ctx['destination']);

        // اگر حساب نیست/نیمه‌ثبت‌نام است، اصلاً نباید روی صفحهٔ کد باشد —
        // به ورود برگردان (هم‌راستا با start که دیگر برای این حالت کد نمی‌فرستد).
        if ($customer === null || $customer->status === 'pending') {
            $request->session()->forget('login_otp');

            return redirect()->route($this->rp().'login', $language->parameters());
        }

        /*
        | 🔴 نتیجهٔ `issue()` باید خوانده شود.
        |
        | نسخهٔ قبلی نتیجه را دور می‌ریخت و **همیشه** می‌گفت «کد دوباره فرستاده
        | شد». ولی `issue()` شش دلیلِ متفاوت برای شکست دارد — سقفِ آی‌پی، سقفِ
        | مقصد، خنک‌کننده، مقصدِ نامعتبر، شکستِ SMTP، شکستِ درایورِ پیامک — و
        | هیچ‌کدام به کاربر نمی‌رسید.
        |
        | نتیجهٔ عملی: کاربری که کدش نمی‌آید، پنج بار «ارسال دوباره» می‌زند،
        | هر بار پیامِ سبزِ موفقیت می‌بیند، و بی‌خبر به سقفِ ساعتی می‌خورد —
        | بعد از آن حتی مسیرِ درست هم برایش بسته است. بدترین نوعِ رابط: تأییدی
        | که هیچ ربطی به واقعیت ندارد.
        */
        $issue = $this->otp->issue($ctx['channel'], $ctx['destination'], 'login', $request->ip());

        if (! $issue->ok) {
            // ⚠️ خنک‌کننده خطا نیست: کدِ قبلی هنوز معتبر است و کاربر باید
            //    همان را وارد کند، نه اینکه فکر کند چیزی خراب شده.
            return redirect()->route($this->rp().'login.code', $language->parameters())
                ->with($issue->retryAfter === null ? 'err' : 'ok',
                    $language->otpMessage($issue->failureReason(), $issue->error, $issue->retryAfter));
        }

        return redirect()->route($this->rp().'login.code', $language->parameters())->with('ok', $language->text('ui.auth_code_resent'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['login_otp', 'login_2fa']);
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($this->rp().'home');
    }

    // ───────────────────────────── کمکی‌ها ─────────────────────────────

    private function find(string $channel, string $destination): ?Customer
    {
        return $channel === 'email'
            ? Customer::where('email', $destination)->first()
            : Customer::where('phone', $destination)->first();
    }

    /** نمایش نیمه‌پنهانِ مقصد — کاربر بشناسدش ولی روی صفحه کامل نیفتد */
    private function mask(string $channel, string $destination): string
    {
        if ($channel === 'email') {
            $at = strpos($destination, '@');
            if ($at === false || $at < 1) {
                return $destination;
            }
            $name = substr($destination, 0, $at);
            $head = mb_substr($name, 0, 1);

            return $head.str_repeat('*', max(1, mb_strlen($name) - 1)).substr($destination, $at);
        }

        // 0912***4567
        return mb_substr($destination, 0, 4).'***'.mb_substr($destination, -4);
    }

    private function rp(): string
    {
        return \App\Providers\AppServiceProvider::LOCALES[app()->getLocale()] ?? '';
    }
}
