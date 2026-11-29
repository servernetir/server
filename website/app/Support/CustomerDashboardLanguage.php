<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;

/** Presentation of the existing customer dashboard, not a login or billing locale. */
final class CustomerDashboardLanguage
{
    private const PREVIEW_LOCALES = ['ru', 'az'];

    private const REQUIRED = [
        'ui.pnl_dash_hi', 'ui.pnl_identity_ok', 'ui.pnl_identity_no', 'ui.pnl_add_credit',
        'ui.pnl_credit', 'ui.pnl_services', 'ui.ahome_svc_active', 'ui.pnl_invoices_open',
        'ui.pnl_tickets_open', 'ui.ahome_ticket_open', 'ui.pnl_todo', 'ui.pnl_open',
        'ui.pnl_quick', 'ui.pnl_new_domain', 'ui.pnl_new_service', 'ui.auth_s_identity',
        'ui.pnl_activity', 'ui.pnl_all', 'ui.pnl_none_yet', 'ui.pnl_paid',
        'ui.ahome_sec_title', 'ui.ahome_your_ip', 'ui.ahome_current_device', 'ui.ahome_unknown',
        'ui.ahome_last_login', 'ui.ahome_from', 'ui.ahome_staff', 'ui.auth_kyc_title', 'ui.auth_kyc_sub',
        'ui.pnl_act_verify', 'ui.pnl_bank_add', 'ui.pnl_bank_why', 'ui.pnl_act_bank',
        'ui.pnl_invoice_due', 'ui.pnl_act_pay', 'ui.pay_desc_topup', 'ui.pay_desc_invoice',
        'ui.nav_dash', 'ui.nav_my_services', 'ui.nav_hosting', 'ui.nav_servers', 'ui.nav_domains',
        'ui.nav_other_services', 'ui.nav_finance', 'ui.nav_invoices', 'ui.nav_bank', 'ui.tk_title',
        'ui.nav_account', 'ui.nav_profile', 'ui.menu', 'ui.close', 'ui.auth_logout',
        'birthday.friend', 'birthday.title', 'birthday.notice', 'birthday.valid_until',
        'birthday.shop', 'activity.detail', 'activity.summary_other', 'activity.reseller_heading',
        'activity.reseller_domains', 'conversion.checkout_recovery.title', 'conversion.checkout_recovery.intro',
        'conversion.checkout_recovery.failed_payment', 'conversion.checkout_recovery.resume',
        'conversion.checkout_recovery.note', 'customer-dashboard.language', 'customer-dashboard.english_links',
        'customer-dashboard.dns', 'customer-dashboard.wallet_refunds', 'customer-dashboard.madar',
        'customer-dashboard.identity', 'customer-dashboard.api', 'customer-dashboard.ai_usage',
        'customer-dashboard.cycles.monthly', 'customer-dashboard.cycles.quarterly',
        'customer-dashboard.cycles.semiannual', 'customer-dashboard.cycles.yearly', 'customer-dashboard.cycles.once',
        'activity.summary_purchase', 'activity.summary_provision', 'activity.summary_renew',
        'activity.summary_terminate', 'activity.summary_suspend', 'activity.summary_reactivate',
        'activity.summary_security', 'activity.summary_payment', 'activity.summary_bank_approved',
        'activity.summary_bank_rejected', 'activity.summary_service',
        'ui.act_login', 'ui.act_ch_email', 'ui.act_ch_mobile', 'ui.act_login_app', 'ui.act_login_app_bad',
        'ui.tk_staff', 'activity.two_factor_enabled', 'activity.two_factor_recovery', 'activity.two_factor_disabled',
        'activity.power_on', 'activity.power_off', 'activity.power_reboot',
    ];

    private function __construct(
        public readonly string $locale,
        public readonly array $links,
    ) {}

    public static function forRequest(Request $request): self
    {
        $base = app()->getLocale();
        $available = self::availableLocales();
        $links = [];
        if ($available !== []) {
            $links = ['fa' => route('account.home'), 'en' => route('en.account.home'), 'tr' => route('tr.account.home')];
            foreach ($available as $locale) {
                $links[$locale] = route('en.account.home', ['display' => $locale]);
            }
        }

        $requested = $request->routeIs('en.account.home') ? CustomerDisplayLocale::preference($request->query('display')) : null;
        $locale = in_array($requested, $available, true) ? $requested : $base;

        return new self($locale, $links);
    }

    /** Guest login handoff only: the existing authenticated dashboard is still the intended URL. */
    public static function isPreviewRequest(Request $request): bool
    {
        if (! $request->isMethod('GET') || ! $request->routeIs('en.account.home')) {
            return false;
        }
        $requested = CustomerDisplayLocale::preference($request->query('display'));

        return $requested !== null && in_array($requested, self::availableLocales(), true);
    }

    private static function availableLocales(): array
    {
        $configured = (array) config('international-market.customer_dashboard_locales', []);
        $reviewed = array_values(array_filter(self::PREVIEW_LOCALES, static fn ($locale) => in_array($locale, $configured, true)));

        return array_filter($reviewed, static fn (string $locale) => CustomerDisplayLocale::resolveForSurface(
            $locale, 'en', $reviewed, self::REQUIRED,
        ) === $locale);
    }

    public static function supports(string $locale): bool
    {
        return in_array($locale, self::availableLocales(), true);
    }

    public function isPreview(): bool
    {
        return in_array($this->locale, self::PREVIEW_LOCALES, true);
    }

    public function text(string $key, array $replace = []): string
    {
        return __($key, $replace, $this->locale);
    }

    public function navText(string $key, ?string $previewKey = null): string
    {
        return $this->text($this->isPreview() ? ($previewKey ?? $key) : $key);
    }

    public function billingCycle(array $order): string
    {
        if (! $this->isPreview()) {
            return $order['cycle_label'];
        }
        $cycle = $order['cycle'] ?? null;
        $cycle = array_key_exists((string) $cycle, (array) config('billing.cycles', [])) ? $cycle : 'once';
        $key = 'customer-dashboard.cycles.'.$cycle;

        return Lang::hasForLocale($key, $this->locale)
            ? $this->text($key) : $order['cycle_label'];
    }

    public function publicUrl(string $name): string
    {
        return $this->isPreview() && in_array($name, ['home', 'domain.search'], true)
            && InternationalMarket::isSharedHomeLocale($this->locale)
            ? InternationalMarket::sharedHomeLink($this->locale, $name)
            : lroute($name);
    }
}
