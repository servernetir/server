<?php

namespace App\Support;

use App\Http\Middleware\ConsoleHost;
use App\Providers\AppServiceProvider;
use App\Models\CloudLocation;
use App\Services\Cloud\CloudCountry;
use App\Services\Cloud\ManagedN8nSeo;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

/**
 * Public discovery pilots, distinct from the fully localized checkout locales.
 * Never expand AppServiceProvider::LOCALES until all its consumers are ready.
 */
final class InternationalMarket
{
    public const LANGUAGES = [
        'fa' => ['label' => 'فارسی', 'dir' => 'rtl', 'og' => 'fa_IR'],
        'en' => ['label' => 'English', 'dir' => 'ltr', 'og' => 'en_US'],
        'tr' => ['label' => 'Türkçe', 'dir' => 'ltr', 'og' => 'tr_TR'],
        'ru' => ['label' => 'Русский', 'dir' => 'ltr', 'og' => 'ru_RU'],
        'az' => ['label' => 'Azərbaycanca', 'dir' => 'ltr', 'og' => 'az_AZ'],
        'fr' => ['label' => 'Français', 'dir' => 'ltr', 'og' => 'fr_FR'],
        'ar' => ['label' => 'العربية', 'dir' => 'rtl', 'og' => 'ar'],
    ];

    public const PILOT_LOCALES = ['ru', 'az', 'fr', 'ar'];

    public const ROUTE_NAME_PREFIX = 'international.';

    /** Only these public GET pages exist in the pilot. Handoffs stay on en. */
    public const PAGES = [
        'home' => ['path' => '/', 'catalog' => 'en.home', 'params' => []],
        'vps' => ['path' => '/cloud', 'catalog' => 'en.cloud.index', 'params' => []],
        'hourly' => ['path' => '/vps/hourly', 'catalog' => 'en.vps.hourly', 'params' => []],
        'n8n' => ['path' => '/cloud/n8n', 'catalog' => 'en.cloud.location', 'params' => ['location' => 'n8n']],
        'gpu' => ['path' => '/gpu', 'catalog' => 'en.gpu', 'params' => []],
        'ai' => ['path' => '/ai', 'catalog' => 'en.ai.home', 'params' => []],
        'crypto' => ['path' => '/crypto-hosting', 'catalog' => 'en.crypto-hosting', 'params' => []],
    ];

    private const SHARED_ONLY_PAGES = [
        'contact' => ['path' => '/contact', 'catalog' => 'en.contact', 'params' => []],
        'python' => ['path' => '/hosting/python', 'catalog' => 'en.hosting', 'params' => ['slug' => 'python']],
        'community' => ['path' => '/cloud/community', 'catalog' => 'en.community.show', 'params' => []],
    ];

    /** Only products using the standard storefront. Storage and n8n have separate controllers. */
    private const MENU_PRODUCTS = [
        'dedicated' => ['germany', 'finland', 'managed', 'france', 'canada', 'usa', 'ovh','hetzner','cloud','custom','ecommerce','budget'],
        'vps' => ['international', 'trading', 'cloud','linux','windows'],
        'hosting' => ['wordpress', 'woocommerce', 'download', 'email', 'backup', 'linux', 'windows', 'reseller-linux', 'reseller-windows', 'reseller-wordpress', 'reseller-directadmin'],
        'domain' => ['popular-tlds', 'ir', 'persian', 'premium', 'reseller', 'backorder'],
        'services' => ['site-builder', 'premium-support', 'devops', 'security', 'wordpress-care', 'ssl', 'licenses', 'more'],
        'cloud' => ['iaas', 'bmaas', 'kubernetes', 'cdn', 'ddos-protection', 'ai-infrastructure'],
    ];

    public static function menuProducts(): array
    {
        static $pages = [];
        if ($pages === []) {
            foreach (self::MENU_PRODUCTS as $category => $slugs) {
                foreach ($slugs as $slug) {
                    [$catalog, $params] = match ($category) {
                        'hosting' => ['en.hosting', compact('slug')],
                        'cloud' => ['en.cloud.location', ['location' => $slug]],
                        default => ['en.catalog', compact('category', 'slug')],
                    };
                    $path = "/$category/$slug";
                    $pages[self::productKey($category, $slug)] = compact('path', 'catalog', 'params', 'category', 'slug');
                }
            }
        }

        return $pages;
    }

    public static function productKey(string $category, string $slug): string
    {
        return $category.str_replace('-', '', $slug);
    }

    public static function storagePages(): array
    {
        static $pages = [];
        if ($pages !== []) {
            return $pages;
        }
        foreach (['object-storage', 'block-storage', 'storage-box'] as $slug) {
            $pages[self::productKey('cloud', $slug)] = [
                'path' => '/cloud/'.$slug, 'catalog' => 'en.cloud.location',
                'params' => ['location' => $slug], 'category' => 'cloud', 'storage' => $slug,
            ];
        }

        return $pages;
    }

    /** Public country pages use the same live availability rules as the original catalog. */
    public static function countryPages(): array
    {
        static $pages = [];
        if ($pages === []) {
            foreach (CloudCountry::marketingSlugs() as $iso => $slug) {
                if (in_array($iso, ['IR', 'XX'], true) || ! isset(CloudLocation::COUNTRIES[$iso])) {
                    continue;
                }
                $pages['country'.strtolower($iso)] = [
                    'path' => '/vps/'.$slug, 'catalog' => 'en.catalog',
                    'params' => ['category' => 'vps', 'slug' => $slug], 'iso' => $iso,
                ];
            }
        }

        return $pages;
    }

    private static function sharedPages(): array
    {
        static $resolved;
        return $resolved ??= array_merge(self::SHARED_PAGES, array_keys(PublicMenuPages::definitions()), array_keys(self::menuProducts()), array_keys(self::countryPages()), array_keys(self::storagePages()));
    }

    public static function pageDefinitions(): array
    {
        static $resolved;
        return $resolved ??= self::PAGES + self::SHARED_ONLY_PAGES + PublicMenuPages::definitions() + self::menuProducts() + self::countryPages() + self::storagePages();
    }

    /** Real site pages a shared-home language may render in full. */
    public const SHARED_PAGES = ['hourly', 'gpu', 'contact', 'python', 'n8n', 'community'];

    /** A shared page is advertised only when its own copy is really translated. */
    private const SHARED_PAGE_KEYS = [
        'community' => ['community_intro.title', 'community_intro.intro', 'community_intro.features',
            'community_download.title', 'community_download.intro', 'community_page.meta_title',
            'community_page.meta_description', 'community_page.plans_title', 'community_page.faq_title',
            'community_page.closing_title'],
        'n8n' => ['n8n.title', 'n8n.description', 'n8n.hero_title', 'n8n.configure_title',
            'n8n.country_step', 'n8n.package_step', 'n8n.details_step', 'search-growth.n8n.title'],
        'python' => ['hosting-product.git_deploy', 'ui.cvb_s4', 'ui.bill_monthly', 'ui.bill_yearly',
            'search-growth.python.title', 'search-growth.python.intro'],
        'contact' => ['ui.ct_title', 'ui.ct_sub', 'ui.ct_h1a', 'ui.ct_h1b', 'ui.ct_f_name',
            'ui.ct_f_phone', 'ui.ct_f_email', 'ui.ct_f_msg', 'ui.ct_f_send', 'atlas.contact_form',
            'atlas.contact_eyebrow', 'atlas.contact_caption', 'atlas.contact_channels'],
        'hourly' => ['ui.hv_meta_t', 'ui.hv_meta_d', 'ui.hv_h1', 'ui.hv_lead', 'ui.hv_badge',
            'ui.hv_faq1_q', 'ui.hv_faq8_a', 'ui.hv_vs_t', 'ui.hv_uses_t', 'hourly.duration',
            'hourly.compare_short', 'hourly.live.dir_title', 'vps-catalog.hourly_price', 'vps-catalog.order'],
        'gpu' => ['ui.gpu_meta_t', 'ui.gpu_meta_d', 'ui.gpu_meta_d_nop', 'ui.gpu_h1', 'ui.gpu_cta', 'ui.gpu_apps_t',
            'ui.gpu_apps_d', 'ui.gpu_hourly_t', 'ui.gpu_hourly_d', 'ui.gpu_per_hour', 'ui.gpu_use1_t',
            'gpu.faq_title', 'gpu.faq1_q', 'gpu.faq12_a', 'gpu.app_llm_details', 'gpu.app_nb_details'],
    ];

    /** Console route name prefix of the cloud store in a pilot language. */
    public const CONSOLE_STORE_ROUTE_PREFIX = 'console-store.';

    /** @return list<string> Pilot languages whose console cloud store is open. */
    public static function consoleStoreLocales(): array
    {
        $configured = array_filter((array) config('international-market.console_store_locales', []), 'is_string');

        return array_values(array_intersect(self::PILOT_LOCALES, $configured));
    }

    /** The pilot language of the console cloud store being rendered, if any. */
    public static function currentConsoleStoreLocale(): ?string
    {
        $name = (string) request()->route()?->getName();
        if (! preg_match('/^console-store\.(ru|az|fr|ar)$/', $name, $match)
            || ! in_array($match[1], self::consoleStoreLocales(), true)) {
            return null;
        }

        return $match[1];
    }

    /** @return array<string, string> The console cloud store in every open language. */
    public static function consoleStoreUrls(): array
    {
        $urls = [];
        foreach (AppServiceProvider::LOCALES as $locale => $prefix) {
            $urls[$locale] = 'https://console.servernet.cloud'.route($prefix.'account.cloud.store', [], false);
        }
        foreach (self::consoleStoreLocales() as $locale) {
            $urls[$locale] = 'https://console.servernet.cloud'.route(self::CONSOLE_STORE_ROUTE_PREFIX.$locale, [], false);
        }

        return $urls;
    }

    /**
     * Links inside the console store of a pilot language: the store itself
     * stays in that language; ordering, sign-in and every other page hand
     * off to the English console and site.
     */
    public static function consoleStoreLink(string $locale, string $name, mixed $parameters = []): string
    {
        if ($name === 'account.cloud.store') {
            return route(self::CONSOLE_STORE_ROUTE_PREFIX.$locale, $parameters);
        }

        return route(AppServiceProvider::LOCALES['en'].$name, $parameters);
    }

    /** @return list<string> */
    public static function publishedLocales(): array
    {
        // An unrecognized language, or a dictionary not installed on this
        // deployment, must not produce compact product pages or alternates.
        return array_values(array_filter(
            self::requestedLocales(),
            static fn (string $locale): bool => self::dictionary($locale) !== null,
        ));
    }

    /** @return list<string> */
    public static function requestedLocales(): array
    {
        $configured = config('international-market.enabled_locales', '');
        $requested = is_string($configured) ? explode(',', $configured) : (array) $configured;
        $requested = array_map(static fn ($code) => is_string($code) ? trim($code) : '', $requested);

        return array_values(array_intersect(self::PILOT_LOCALES, $requested));
    }

    public static function isPublished(string $locale): bool
    {
        return in_array($locale, self::publishedLocales(), true);
    }

    /** @return list<string> The fully translated home needs its own publication scope. */
    public static function requestedSharedHomeLocales(): array
    {
        // Explicitly home-only languages cannot activate informational product
        // pilots even if their compact dictionaries arrive in a later release.
        // The requested/published pilot lists remain unchanged.
        $homeOnly = array_filter((array) config('international-market.home_only_locales', []), 'is_string');
        $shared = array_filter((array) config('international-market.shared_home_locales', []), 'is_string');

        return array_values(array_intersect(self::PILOT_LOCALES, $shared, array_merge(self::requestedLocales(), $homeOnly)));
    }

    public static function isSharedHomeLocale(string $locale): bool
    {
        if (app()->runningInConsole()) {
            return self::resolveisSharedHomeLocale($locale);
        }
        $bag = request()->attributes;
        $key = __METHOD__.'|'. $locale;
        if (!$bag->has($key)) {
            $bag->set($key, self::resolveisSharedHomeLocale($locale));
        }
        return $bag->get($key);
    }

    private static function resolveisSharedHomeLocale(string $locale): bool
    {
        if (! in_array($locale, self::requestedSharedHomeLocales(), true)) {
            return false;
        }

        // File installation and publication can happen separately. Never
        // advertise parity for a homepage rendered from fallback dictionaries.
        foreach (['home_discovery.meta_title', 'home_discovery.meta_description',
            'home_discovery.meta_description_without_studio', 'home_discovery.restricted_vps_description',
            'home_discovery.restricted_metal_description', 'ui.brand', 'ui.hero_h1a', 'ui.hero_rot1',
            'home_slides.vps_label', 'home_slides.vps_lead', 'home_slides.vps_cta',
            'atlas.ai_eyebrow', 'atlas.gpu_compute', 'atlas.compute_caption', 'atlas.vision', 'atlas.audio',
            'atlas.nav_main', 'atlas.nav_language', 'atlas.theme_switch'] as $key) {
            $value = Lang::get($key, [], $locale, fallback: false);
            if (! is_string($value) || trim($value) === '' || $value === $key) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> Pilot languages requested for a full shared page. */
    public static function requestedSharedPageLocales(string $page): array
    {
        if (! in_array($page, self::sharedPages(), true)) {
            return [];
        }
        if (isset(PublicMenuPages::definitions()[$page])) {
            $page = 'menu';
        } elseif (isset(self::menuProducts()[$page])) {
            $page = 'products';
        } elseif (isset(self::countryPages()[$page])) {
            $page = 'countries';
        } elseif (isset(self::storagePages()[$page])) {
            $page = 'storage';
        }
        $shared = array_filter((array) config('international-market.shared_'.$page.'_locales', []), 'is_string');

        return array_values(array_intersect(self::PILOT_LOCALES, $shared));
    }

    public static function isSharedPageLocale(string $locale, string $page): bool
    {
        if (app()->runningInConsole()) {
            return self::resolveisSharedPageLocale($locale, $page);
        }
        $bag = request()->attributes;
        $key = __METHOD__.'|'. $locale.'|'. $page;
        if (!$bag->has($key)) {
            $bag->set($key, self::resolveisSharedPageLocale($locale, $page));
        }
        return $bag->get($key);
    }

    private static function resolveisSharedPageLocale(string $locale, string $page): bool
    {
        if ($page === 'home') {
            return self::isSharedHomeLocale($locale);
        }
        // The header, menus and footer come from the shared homepage; without
        // it the page would mix languages.
        if (! in_array($locale, self::requestedSharedPageLocales($page), true) || ! self::isSharedHomeLocale($locale)) {
            return false;
        }
        if ($page === 'n8n' && ! app(ManagedN8nSeo::class)->hasLocalizedCopy($locale)) {
            return false;
        }
        if (isset(PublicMenuPages::definitions()[$page])) {
            return PublicMenuPages::ready($page, $locale);
        }
        if (isset(self::countryPages()[$page])) {
            $iso = self::countryPages()[$page]['iso'];

            return ! empty(CloudLocation::COUNTRIES[$iso][$locale])
                && Lang::hasForLocale('country-seo.h1', $locale)
                && Lang::hasForLocale('country-seo.intro', $locale)
                && Lang::hasForLocale('country-seo.faq', $locale)
                && Lang::hasForLocale('vps-catalog.catalog', $locale);
        }
        if (isset(self::storagePages()[$page])) {
            $kind = self::storagePages()[$page]['storage'];

            return Lang::hasForLocale('storage.'.$kind.'_title', $locale)
                && Lang::hasForLocale('storage.'.$kind.'_intro', $locale)
                && Lang::hasForLocale('storage.'.$kind.'_conditions', $locale);
        }
        $product = self::menuProducts()[$page] ?? null;
        if ($product !== null) {
            $group = $product['category'] === 'hosting' ? 'hosting.products' : 'catalog.'.$product['category'];
            $copy = config($group.'.'.$product['slug'].'.'.$locale);
            $copy ??= config('menu-servers.'.$product['category'].'.'.$product['slug'].'.'.$locale);
            foreach (['t', 'tag', 'hero_t', 'hero_g', 'hero_d'] as $field) {
                if (! is_string($copy[$field] ?? null) || trim($copy[$field]) === '') {
                    return false;
                }
            }

            return true;
        }
        if ($page === 'python') {
            $copy = (array) config('hosting.products.python.'.$locale, []);
            foreach (['t', 'seo_t', 'seo_d', 'tag', 'hero_t', 'hero_g', 'hero_d'] as $field) {
                if (! is_string($copy[$field] ?? null) || trim($copy[$field]) === '') {
                    return false;
                }
            }
        }
        foreach (self::SHARED_PAGE_KEYS[$page] as $key) {
            $value = Lang::get($key, [], $locale, fallback: false);
            if (! is_string($value) || trim($value) === '' || $value === $key) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> */
    public static function sharedPageLocales(string $page): array
    {
        if (app()->runningInConsole()) {
            return self::resolvesharedPageLocales($page);
        }
        $bag = request()->attributes;
        $key = __METHOD__.'|'. $page;
        if (!$bag->has($key)) {
            $bag->set($key, self::resolvesharedPageLocales($page));
        }
        return $bag->get($key);
    }

    private static function resolvesharedPageLocales(string $page): array
    {
        return array_values(array_filter(self::requestedSharedPageLocales($page),
            static fn (string $locale): bool => self::isSharedPageLocale($locale, $page)));
    }

    /**
     * The real site page being rendered for a pilot language, if any.
     *
     * @return array{locale: string, page: string}|null
     */
    public static function currentSharedPage(): ?array
    {
        $locale = app()->getLocale();
        $request = request();
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return null;
        }
        $name = $request->route()?->getName();
        $prefix = self::routeNamePrefix($locale);
        if (!is_string($name) || !str_starts_with($name, $prefix)) {
            return null;
        }
        $page = substr($name, strlen($prefix));
        if ($page !== 'home' && !in_array($page, self::sharedPages(), true)) {
            return null;
        }
        $key = self::class.'.sharedPage';
        if (! $request->attributes->has($key)) {
            $request->attributes->set($key, self::isSharedPageLocale($locale, $page) ? $locale.'|'.$page : false);
        }

        return $request->attributes->get($key) === $locale.'|'.$page ? ['locale' => $locale, 'page' => $page] : null;
    }

    /**
     * Match the actual public request, not a worker's ambient locale. Covers
     * the shared homepage and every shared full page (links, menus and login
     * hand off to English exactly as on the shared home).
     */
    public static function currentSharedHomeLocale(): ?string
    {
        return self::currentSharedPage()['locale'] ?? request()->attributes->get(LocalizedPublicDetails::class.'.locale');
    }

    /** Route name without locale prefix, e.g. vps.hourly. */
    public static function baseRoute(string $page): string
    {
        return substr(self::pageDefinitions()[$page]['catalog'], 3);
    }

    /** Public sitemap/link tooling knows the pilot prefixes without enabling checkout. */
    public static function localeFromPath(string $path): string
    {
        $prefix = explode('/', trim((string) parse_url($path, PHP_URL_PATH), '/'))[0];

        return (isset(AppServiceProvider::LOCALES[$prefix]) || in_array($prefix, self::PILOT_LOCALES, true))
            ? $prefix : 'fa';
    }

    public static function routeNamePrefix(string $locale): string
    {
        return self::ROUTE_NAME_PREFIX.$locale.'.';
    }

    public static function path(string $locale, string $page): string
    {
        return route(self::routeNamePrefix($locale).$page, [], false);
    }

    public static function url(string $locale, string $page): string
    {
        return ConsoleHost::siteUrl(self::path($locale, $page));
    }

    /** @return array<string, string> Exact, reciprocal equivalents only. */
    public static function alternateUrls(string $page, ?string $locale = null): array
    {
        if ($page === 'home' && $locale !== null && self::isSharedHomeLocale($locale)) {
            return self::sharedHomeAlternateUrls();
        }

        $shared = self::sharedPageLocales($page);
        if ($shared !== [] && ($page !== 'n8n' || $locale === null || in_array($locale, $shared, true))) {
            return self::sharedPageAlternateUrls($page);
        }

        $urls = [];
        if (! isset(self::PAGES[$page])) {
            return $urls;
        }
        foreach (self::publishedLocales() as $locale) {
            // A compact guide and an equivalent full page must not share a hreflang cluster.
            if (($page === 'home' && self::isSharedHomeLocale($locale)) || ($page === 'n8n' && in_array($locale, $shared, true))) {
                continue;
            }
            $urls[$locale] = self::url($locale, $page);
        }

        return $urls;
    }

    /** @return array<string, string> Exact home equivalents, not fallback navigation. */
    public static function sharedHomeAlternateUrls(): array
    {
        $urls = [];
        foreach (AppServiceProvider::LOCALES as $locale => $prefix) {
            $urls[$locale] = ConsoleHost::siteUrl(route($prefix.'home', [], false));
        }
        foreach (self::requestedSharedHomeLocales() as $locale) {
            if (self::isSharedHomeLocale($locale)) {
                $urls[$locale] = self::url($locale, 'home');
            }
        }

        return $urls;
    }

    /** @return array<string, string> Full equivalents of an established page. */
    public static function sharedPageAlternateUrls(string $page): array
    {
        $urls = self::establishedSwitcher($page);
        foreach (self::sharedPageLocales($page) as $locale) {
            $urls[$locale] = self::url($locale, $page);
        }

        return $urls;
    }

    /**
     * Navigation only, not hreflang. Match the actual named route and all its
     * path parameters. An untranslated page must not silently jump to a
     * different product (or to the market home).
     *
     * @return array<string, string>
     */
    public static function switcher(?string $routeName = null, array $parameters = []): array
    {
        if ($routeName === null) {
            return [];
        }
        $details = LocalizedPublicDetails::alternates($routeName, $parameters);
        if ($details !== []) {
            return $details;
        }
        if (in_array($routeName, ['account.cloud.store', 'en.account.cloud.store', 'tr.account.cloud.store'], true)
            || str_starts_with($routeName, self::CONSOLE_STORE_ROUTE_PREFIX)) {
            return self::consoleStoreLocales() === [] ? [] : self::consoleStoreUrls();
        }
        // A pilot route is named after its page (international.ar.hourly),
        // not after the site route it mirrors (vps.hourly).
        if (preg_match('/^international\.(?:ru|az|fr|ar)\.([a-z0-9]+)$/', $routeName, $match)
            && isset(self::pageDefinitions()[$match[1]])) {
            $definition = self::pageDefinitions()[$match[1]];
            $routeName = $definition['catalog'];
            $parameters = $definition['params'];
        }
        $baseRoute = preg_replace('/^(?:en|tr)\./', '', $routeName);
        foreach (self::pageDefinitions() as $page => $definition) {
            if ($baseRoute === substr($definition['catalog'], 3)
                && $parameters === $definition['params']) {
                if ($page === 'home' && array_filter(
                    self::requestedSharedHomeLocales(),
                    static fn (string $locale): bool => self::isSharedHomeLocale($locale),
                ) !== []) {
                    return self::sharedHomeAlternateUrls();
                }

                return self::alternateUrls($page);
            }
        }

        return [];
    }

    /** Resolve shared-home links to a published public route or an English handoff. */
    public static function sharedHomeLink(string $locale, string $name, mixed $parameters = []): string
    {
        $english = AppServiceProvider::LOCALES['en'].$name;
        if (self::currentSharedHomeLocale() === $locale || self::isSharedHomeLocale($locale)) {
            static $byRoute;
            if ($byRoute === null) {
                $byRoute = [];
                foreach (self::pageDefinitions() as $id => $entry) {
                    $byRoute[$entry['catalog']][$id] = $entry;
                    if ($id === 'n8n' || ($entry['category'] ?? null) === 'cloud') {
                        $byRoute['en.catalog'][$id] = $entry;
                    }
                }
            }
            foreach ($byRoute[$english] ?? [] as $page => $definition) {
                $required = $definition['params'];
                if ($english !== $definition['catalog']) {
                    // Both catalogue names resolve to the same existing n8n page.
                    if ($name !== 'catalog' || ($page !== 'n8n' && ($definition['category'] ?? null) !== 'cloud')) {
                        continue;
                    }
                    $required = ['category' => 'cloud', 'slug' => $definition['params']['location']];
                }
                $query = self::consumePublicParameters(Arr::wrap($parameters), $required);
                if ($query !== null && ((isset(self::PAGES[$page]) && self::isPublished($locale))
                    || ($page === 'home' && self::isSharedHomeLocale($locale))
                    || (in_array($page, self::sharedPages(), true) && self::isSharedPageLocale($locale, $page)))) {
                    return ConsoleHost::siteUrl(route(self::routeNamePrefix($locale).$page, $query, false));
                }
            }
            if ($detail = LocalizedPublicDetails::link($locale, $name, Arr::wrap($parameters))) {
                return $detail;
            }
        }

        if ($name === 'account.cloud.store' && in_array($locale, self::consoleStoreLocales(), true)) {
            return 'https://console.servernet.cloud'.route(self::CONSOLE_STORE_ROUTE_PREFIX.$locale, $parameters, false);
        }
        $path = route($english, $parameters, false);
        if (str_starts_with($name, 'account.') || str_starts_with($name, 'password.')
            || in_array($name, ['login', 'logout', 'register'], true)) {
            if (in_array($name, ['login', 'register', 'account.home', 'account.order', 'account.topup', 'account.builder.checkout', 'account.domains.checkout'], true)) {
                return url()->query('https://console.servernet.cloud'.$path, ['panel_lang' => $locale]);
            }
            return 'https://console.servernet.cloud'.$path;
        }

        return ConsoleHost::siteUrl($path);
    }

    private static function consumePublicParameters(array $parameters, array $required): ?array
    {
        foreach ($required as $name => $value) {
            $key = array_key_exists($name, $parameters) ? $name : array_key_first($parameters);
            if ((! is_int($key) && $key !== $name) || ($parameters[$key] ?? null) !== $value) {
                return null;
            }
            unset($parameters[$key]);
        }

        return array_filter(array_keys($parameters), 'is_int') === [] ? $parameters : null;
    }

    /** @return array<string, string> Corresponding established site pages. */
    public static function establishedSwitcher(string $page): array
    {
        $definition = self::pageDefinitions()[$page];
        $baseRoute = substr($definition['catalog'], 3);
        $urls = [];
        foreach (AppServiceProvider::LOCALES as $locale => $prefix) {
            $urls[$locale] = ConsoleHost::siteUrl(route($prefix.$baseRoute, $definition['params'], false));
        }

        return $urls;
    }

    public static function isPublishedPath(string $path): bool
    {
        foreach (self::requestedSharedHomeLocales() as $locale) {
            if (self::isSharedHomeLocale($locale)
                && trim(self::path($locale, 'home'), '/') === trim($path, '/')) {
                return true;
            }
        }
        foreach (self::sharedPages() as $page) {
            foreach (self::sharedPageLocales($page) as $locale) {
                if (trim(self::path($locale, $page), '/') === trim($path, '/')) {
                    return true;
                }
            }
        }
        foreach (self::publishedLocales() as $locale) {
            foreach (array_keys(self::PAGES) as $page) {
                if (trim(self::path($locale, $page), '/') === trim($path, '/')) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return list<array{loc: string, lastmod: null}> */
    public static function sitemapEntries(): array
    {
        $entries = [];
        foreach (self::requestedSharedHomeLocales() as $locale) {
            if (self::isSharedHomeLocale($locale)) {
                $entries[] = ['loc' => self::url($locale, 'home'), 'lastmod' => null];
            }
        }
        $eligibleCountries = null;
        foreach (self::sharedPages() as $page) {
            foreach (self::sharedPageLocales($page) as $locale) {
                // Only advertise staged destinations after the locale's public menu is live.
                // Keep compact pilot paths in the loop below so each URL appears once.
                if (isset(self::PAGES[$page]) && self::isPublished($locale)) {
                    continue;
                }
                $country = self::countryPages()[$page] ?? null;
                if ($country !== null) {
                    // Match the catalogue's noindex policy without changing route availability.
                    $eligibleCountries ??= app(\App\Services\Cloud\CountryVpsEligibility::class)->countries();
                    if (! isset($eligibleCountries[$country['iso']])) {
                        continue;
                    }
                }
                $staged = $country !== null || isset(self::SHARED_ONLY_PAGES[$page]) || $page === 'n8n';
                if ($page === 'community' || ! $staged
                    || in_array($locale, (array) config('international-market.shared_menu_locales', []), true)) {
                    $entries[] = ['loc' => self::url($locale, $page), 'lastmod' => null];
                }
            }
        }
        foreach (self::publishedLocales() as $locale) {
            foreach (array_keys(self::PAGES) as $page) {
                if ($page === 'home' && self::isSharedHomeLocale($locale)) {
                    continue;
                }
                $entries[] = ['loc' => self::url($locale, $page), 'lastmod' => null];
            }
        }

        return $entries;
    }

    public static function content(string $locale): array
    {
        if (! in_array($locale, self::PILOT_LOCALES, true)) {
            throw new \InvalidArgumentException('Unknown public market locale');
        }

        return self::dictionary($locale) ?? throw new \UnexpectedValueException('Public market translation is incomplete');
    }

    private static function dictionary(string $locale): ?array
    {
        // Use the same Laravel translation loader as the regular site. Do not
        // advertise English fallback content as a translated public page.
        $content = Lang::get('international-market', [], $locale, fallback: false);

        if (! is_array($content) || ! is_array($content['pages'] ?? null)) {
            return null;
        }

        $crypto = Lang::get('market-crypto-hosting', [], $locale, fallback: false);
        if (is_array($crypto)) {
            $content['pages']['crypto'] = $crypto;
        }

        return array_keys($content['pages']) === array_keys(self::PAGES) ? $content : null;
    }
}
