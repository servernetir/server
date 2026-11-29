<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Locale of login copy on existing routes; never the locale of the auth transaction. */
final class CustomerLoginLanguage
{
    private const PAGES = ['login', 'login.code', 'login.2fa'];

    private const ACTIONS = ['login.start', 'login.verify', 'login.resend', 'login.2fa.verify'];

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

    private function __construct(
        public readonly string $locale,
        public readonly array $links,
        private readonly bool $explicitEnglish,
    ) {}

    public static function forRequest(Request $request): self
    {
        $route = $request->route()?->getName() ?? '';
        $base = app()->getLocale();
        $step = preg_replace('/^(en|tr)\./', '', $route);
        if (! in_array($step, [...self::PAGES, ...self::ACTIONS], true)) {
            return new self($base, [], false);
        }

        $available = self::availableLocales();
        $links = [];
        if ($available !== [] && in_array($step, self::PAGES, true)) {
            $links = ['fa' => route($step), 'en' => route('en.'.$step, ['display' => 'en']), 'tr' => route('tr.'.$step)];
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

        return new self(in_array($requested, $available, true) ? $requested : $base, $links, $explicitEnglish);
    }

    public static function forGoogleStart(Request $request): self
    {
        return self::oauthCopy($request, 'en.google.start', $request->query('display'));
    }

    /** Called only after the existing OAuth state/context checks have passed. */
    public static function forGoogleCallback(Request $request, mixed $trustedDisplay): self
    {
        return self::oauthCopy($request, 'en.google.callback', $trustedDisplay);
    }

    private static function oauthCopy(Request $request, string $route, mixed $preference): self
    {
        $base = app()->getLocale();
        $display = $base === 'en' && $request->routeIs($route) ? CustomerDisplayLocale::preference($preference) : null;

        return new self($display !== null && self::supports($display) ? $display : $base, [],
            $display === 'en' && self::availableLocales() !== []);
    }

    public static function supports(string $locale): bool
    {
        return in_array($locale, self::availableLocales(), true);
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

    private static function availableLocales(): array
    {
        $configured = (array) config('international-market.customer_login_locales', []);
        $reviewed = array_values(array_intersect(self::PREVIEWS, $configured));

        return array_filter($reviewed, static fn (string $locale) => CustomerDisplayLocale::resolveForSurface(
            $locale, 'en', $reviewed, self::REQUIRED,
        ) === $locale);
    }

    public function isPreview(): bool
    {
        return in_array($this->locale, self::PREVIEWS, true);
    }

    public function parameters(): array
    {
        return $this->isPreview() || $this->explicitEnglish ? ['display' => $this->locale] : [];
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
