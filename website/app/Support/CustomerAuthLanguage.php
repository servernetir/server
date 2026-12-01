<?php

namespace App\Support;

use App\Http\Middleware\ConsoleHost;
use Illuminate\Http\Request;

/** Locale of customer-facing auth copy, never the locale of the auth transaction. */
final class CustomerAuthLanguage
{
    private const PAGES = ['login', 'login.code', 'login.2fa'];

    private const ACTIONS = ['login.start', 'login.verify', 'login.resend', 'login.2fa.verify'];

    private const REGISTER_PAGES = ['register', 'register.verify.form', 'register.finish.form'];

    private const REGISTER_ACTIONS = ['register.start', 'register.verify', 'register.finish', 'register.resend',
        'register.identity.form', 'register.identity'];

    private const PREVIEWS = ['ru', 'az'];

    private const REQUIRED = [
        'ui.auth_login_title', 'ui.auth_login_sub', 'ui.auth_email', 'ui.auth_mobile', 'ui.auth_mobile_ph',
        'ui.auth_login_send_code', 'ui.auth_login_via_mobile', 'ui.auth_login_via_email',
        'ui.auth_code_nostore', 'ui.auth_secure', 'ui.auth_no_account', 'ui.auth_do_register',
        'ui.auth_code_title', 'ui.auth_code_sub', 'ui.auth_code', 'ui.auth_code_digit', 'ui.auth_code_ttl',
        'ui.auth_bale_hint', 'ui.auth_code_submit', 'ui.auth_resend', 'ui.auth_change_email',
        'ui.auth_change_mobile', 'ui.auth_code_once', 'ui.tfa_login_h', 'ui.tfa_login_note',
        'ui.tfa_login_recovery', 'ui.tfa_login_submit', 'ui.tfa_login_back', 'ui.tfa_code',
        'ui.tfa_sub', 'ui.auth_pending_kept', 'ui.auth_panel_intro', 'ui.auth_pw_show', 'ui.auth_pw_hide',
        'ui.auth_no_account_signup', 'ui.auth_account_blocked', 'ui.auth_session_expired', 'ui.auth_not_found',
        'ui.auth_reg_incomplete', 'ui.auth_ip_blocked', 'ui.tfa_code_used', 'ui.tfa_code_wrong',
        'ui.auth_code_resent', 'activity.login_identifier', 'activity.login_email_invalid', 'activity.login_phone_invalid',
        'google.continue', 'google.note', 'google.failed', 'customer-login.language', 'customer-login.english_signup',
        'customer-login.validation.method', 'customer-login.validation.identifier',
        'customer-login.validation.identifier_max', 'customer-login.validation.code',
        'customer-login.validation.code_max', 'customer-login.otp.invalid_email',
        'customer-login.otp.invalid_phone', 'customer-login.otp.ip_limit', 'customer-login.otp.destination_limit',
        'customer-login.otp.cooldown', 'customer-login.otp.email_unavailable', 'customer-login.otp.sms_unavailable',
        'customer-login.otp.inactive', 'customer-login.otp.attempts', 'customer-login.otp.invalid_code',
        'customer-login.otp.unavailable',
    ];

    private const REGISTER_REQUIRED = [
        'ui.auth_reg_title', 'ui.auth_reg_sub', 'ui.auth_acct_type', 'ui.auth_individual',
        'ui.auth_individual_d', 'ui.auth_company', 'ui.auth_company_d', 'ui.auth_first_name', 'ui.auth_last_name',
        'ui.auth_mobile_intl_hint', 'ui.auth_mobile_intl_bad', 'ui.auth_email_bad', 'ui.auth_email_hint',
        'ui.auth_send_code', 'ui.auth_email_private', 'ui.auth_have_account', 'ui.auth_do_login',
        'ui.auth_s_contact', 'ui.auth_s_contact_d', 'ui.auth_s_verify', 'ui.auth_s_verify_d',
        'ui.auth_s_password', 'ui.auth_s_password_d', 'ui.auth_steps', 'ui.auth_step_of',
        'ui.auth_pw_title', 'ui.auth_pw_welcome', 'ui.auth_pw_sub', 'ui.auth_pw_sub_verified',
        'ui.auth_pw_hint', 'ui.auth_pw_short', 'ui.auth_pw_mismatch', 'ui.auth_pw_strength',
        'ui.auth_pw_v1', 'ui.auth_pw_v2', 'ui.auth_pw_v3', 'ui.auth_pw_v4', 'ui.auth_pw_v5',
        'ui.auth_password', 'ui.auth_password_again', 'ui.auth_terms_accept', 'ui.auth_terms', 'ui.auth_privacy',
        'ui.auth_create', 'ui.auth_pw_hashed', 'ui.auth_2fa_later', 'ui.auth_account_created',
        'ui.auth_email_taken', 'ui.auth_phone_taken', 'ui.auth_code_wrong', 'ui.auth_sms_stage_fail',
        'ui.auth_sms_stage_sent', 'ui.auth_sms_sandbox_sent', 'auth_notice.registration_terms', 'auth_notice.terms',
        'google.terms_required', 'google.continue_registration', 'google.verified', 'google.phone_import',
        'google.phone_note', 'google.phone_signup_note', 'google.phone_received', 'google.phone_unavailable',
        'google.phone_not_granted', 'google.phone_no_number', 'customer-registration.language',
        'customer-registration.legal_english', 'customer-registration.sandbox_code', 'customer-registration.validation.required',
        'customer-registration.validation.invalid', 'customer-registration.validation.max',
    ];

    private function __construct(
        public readonly string $locale,
        public readonly array $links,
        private readonly bool $explicitEnglish,
        private readonly string $surface = 'login',
    ) {}

    public static function forRequest(Request $request): self
    {
        $route = $request->route()?->getName() ?? '';
        $base = app()->getLocale();
        $step = preg_replace('/^(en|tr)\./', '', $route);
        $registration = in_array($step, [...self::REGISTER_PAGES, ...self::REGISTER_ACTIONS], true);
        $surface = $registration ? 'registration' : 'login';
        if (! $registration && ! in_array($step, [...self::PAGES, ...self::ACTIONS], true)) {
            return new self($base, [], false, $surface);
        }
        if ($registration && ($base !== 'en' || $request->session()->get('reg.iranian') === true)) {
            return new self($base, [], false, $surface);
        }

        $available = self::availableLocales($surface);
        $links = [];
        if ($available !== [] && in_array($step, $registration ? self::REGISTER_PAGES : self::PAGES, true)) {
            $links = ['en' => route('en.'.$step, ['display' => 'en'])];
            // Do not send an in-flight registration to another transactional locale.
            if (! $registration || ($step === 'register' && ! $request->session()->has('reg'))) {
                $links = ['fa' => route($step)] + $links + ['tr' => route('tr.'.$step)];
            }
            foreach ($available as $locale) {
                $links[$locale] = route('en.'.$step, ['display' => $locale]);
            }
        }

        if ($base !== 'en' || ! str_starts_with($route, 'en.')) {
            return new self($base, $links, false);
        }

        $requested = CustomerDisplayLocale::preference($request->query('display'));
        $explicitEnglish = $available !== [] && $requested === 'en';
        if ($requested === null && ! $request->query->has('display')) {
            // Read the already-authorized intended destination only to pick copy.
            // Do not accept an arbitrary next/return URL or change that destination.
            $requested = self::dashboardIntentLocale($request->session()->get('url.intended'));
        }

        return new self(in_array($requested, $available, true) ? $requested : $base, $links, $explicitEnglish, $surface);
    }

    public static function forGoogleStart(Request $request): self
    {
        $phone = $request->routeIs('en.google.phone');
        $surface = $phone || $request->query('entry') === 'register' ? 'registration' : 'login';
        return self::oauthCopy($request, $phone ? 'en.google.phone' : 'en.google.start', $request->query('display'), $surface);
    }

    /** Called only after the existing OAuth state/context checks have passed. */
    public static function forGoogleCallback(Request $request, mixed $trustedDisplay, mixed $trustedSurface = null): self
    {
        return self::oauthCopy($request, 'en.google.callback', $trustedDisplay, $trustedSurface === 'registration' ? 'registration' : 'login');
    }

    private static function oauthCopy(Request $request, string $route, mixed $preference, string $surface): self
    {
        $base = app()->getLocale();
        $display = $base === 'en' && $request->routeIs($route) ? CustomerDisplayLocale::preference($preference) : null;

        return new self($display !== null && self::supports($display, $surface) ? $display : $base, [],
            $display === 'en' && self::availableLocales($surface) !== [], $surface);
    }

    public static function supports(string $locale, string $surface = 'login'): bool
    {
        return in_array($locale, self::availableLocales($surface), true);
    }

    public static function dashboardIntentLocale(mixed $intended): ?string
    {
        if (! is_string($intended)) {
            return null;
        }
        foreach (['en', ...self::PREVIEWS] as $locale) {
            $params = $locale === 'en' ? [] : ['display' => $locale];
            if ($intended === route('en.account.home', $params)) {
                return $locale;
            }
        }
        return null;
    }

    private static function availableLocales(string $surface): array
    {
        $registration = $surface === 'registration';
        $configured = (array) config($registration ? 'international-market.customer_registration_locales' : 'international-market.customer_login_locales', []);
        $reviewed = array_values(array_intersect(self::PREVIEWS, $configured));
        $keys = $registration ? [...self::REQUIRED, ...self::REGISTER_REQUIRED] : self::REQUIRED;

        return array_filter($reviewed, static fn (string $locale) => CustomerDisplayLocale::resolveForSurface(
            $locale, 'en', $reviewed, $keys,
        ) === $locale);
    }

    public function isPreview(): bool
    {
        return in_array($this->locale, self::PREVIEWS, true);
    }

    public function parameters(?string $surface = null): array
    {
        if ($surface !== null && $surface !== $this->surface
            && ! self::supports($this->locale, $surface) && ! ($this->explicitEnglish && self::availableLocales($surface) !== [])) {
            return [];
        }
        return $this->isPreview() || $this->explicitEnglish ? ['display' => $this->locale] : [];
    }

    public function oauthParameters(): array
    {
        $params = $this->parameters();
        return $params !== [] && $this->surface === 'registration' ? $params + ['display_surface' => 'registration'] : $params;
    }

    public function pickerLabel(): string
    {
        return $this->text($this->surface === 'registration' ? 'customer-registration.language' : 'customer-login.language');
    }

    public function legalUrl(string $name): string
    {
        return $this->isPreview() && in_array($name, ['terms', 'privacy'], true)
            ? ConsoleHost::siteUrl(route('en.'.$name, [], false))
            : lroute($name);
    }

    public function dashboardDestination(Request $request, string $routeName): string
    {
        $params = $routeName === 'en.account.home' && $this->isPreview() && CustomerDashboardLanguage::supports($this->locale)
            ? ['display' => $this->locale] : [];
        $destination = route($routeName, $params);
        // Change only the presentation of the same dashboard. Keep any real
        // checkout, invoice, authorization or other intended URL untouched.
        if ($routeName === 'en.account.home' && $this->parameters() !== []
            && self::dashboardIntentLocale($request->session()->get('url.intended')) !== null) {
            $request->session()->put('url.intended', $destination);
        }
        return $destination;
    }

    public function text(string $key, array $replace = []): string
    {
        return __($key, $replace, $this->locale);
    }

    public function validationMessages(): array
    {
        if (! $this->isPreview()) {
            return [];
        }

        $messages = [];
        foreach (['method' => ['required', 'in'], 'identifier' => ['required', 'string', 'max'], 'code' => ['required', 'string', 'max']] as $field => $rules) {
            foreach ($rules as $rule) {
                $key = $rule === 'max' ? $field.'_max' : $field;
                $messages[$field.'.'.$rule] = $this->text('customer-login.validation.'.$key);
            }
        }

        return $messages;
    }

    public function registrationValidationMessages(): array
    {
        if (! $this->isPreview()) {
            return [];
        }

        $messages = $this->validationMessages();
        foreach (['email', 'phone', 'first_name', 'last_name', 'type', 'password'] as $field) {
            $messages[$field.'.required'] = $this->text('customer-registration.validation.required');
            foreach (['string', 'email', 'in'] as $rule) {
                $messages[$field.'.'.$rule] = $this->text('customer-registration.validation.invalid');
            }
            $messages[$field.'.max'] = $this->text('customer-registration.validation.max');
        }
        return $messages;
    }

    public function otpMessage(?string $reason, ?string $existing, ?int $wait = null): string
    {
        if (! $this->isPreview()) {
            return (string) $existing;
        }
        $supported = ['invalid_email', 'invalid_phone', 'ip_limit', 'destination_limit', 'cooldown',
            'email_unavailable', 'sms_unavailable', 'inactive', 'attempts', 'invalid_code'];
        $key = in_array($reason, $supported, true) ? $reason : 'unavailable';

        return $this->text('customer-login.otp.'.$key, ['seconds' => $wait]);
    }
}
