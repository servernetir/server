<?php

namespace App\Support;

use App\Http\Middleware\ConsoleHost;
use App\Http\Controllers\AiStorefrontController;
use App\Http\Controllers\CloudCatalogController;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

/** Exact public-page counterparts, never a registration path for console or mutating routes. */
final class PublicPageParity
{
    public const INFORMATION_PAGES = [
        'about' => ['path' => '/about', 'content' => 'about'],
        'speed' => ['path' => '/speed', 'content' => 'speed'],
        'official' => ['path' => '/official-channels', 'content' => 'official-channels'],
    ];

    public const PRODUCTS = [
        'vps' => 'cloud.index',
        'hourly' => 'vps.hourly',
        'n8n' => 'cloud.location',
        'gpu' => 'gpu',
        'ai' => 'ai.home',
    ];

    public static function existingRoute(string $page): string
    {
        return self::PRODUCTS[$page] ?? $page;
    }

    public static function existingParameters(string $page): array
    {
        return $page === 'n8n' ? ['location' => 'n8n'] : [];
    }

    public static function fromExistingRoute(string $route, array $params = []): ?string
    {
        if (isset(self::INFORMATION_PAGES[$route])) {
            return $route;
        }
        if ($route === 'cloud.location') {
            return ($params['location'] ?? null) === 'n8n' ? 'n8n' : null;
        }

        return array_search($route, self::PRODUCTS, true) ?: null;
    }

    public static function currentPage(): ?string
    {
        $name = request()->route()?->getName();

        if ($name === null || ! in_array(request()->method(), ['GET', 'HEAD'], true)) {
            return null;
        }

        foreach (InternationalMarket::PILOT_LOCALES as $locale) {
            $prefix = InternationalMarket::routeNamePrefix($locale);
            if (str_starts_with($name, $prefix)) {
                $page = substr($name, strlen($prefix));

                return isset(self::INFORMATION_PAGES[$page]) || isset(self::PRODUCTS[$page]) ? $page : null;
            }
        }
        foreach (array_reverse(array_values(AppServiceProvider::LOCALES)) as $prefix) {
            if (str_starts_with($name, $prefix)) {
                return self::fromExistingRoute(substr($name, strlen($prefix)), request()->route()?->parameters() ?? []);
            }
        }

        return null;
    }

    public static function isReady(string $locale, string $page): bool
    {
        if ((! isset(self::INFORMATION_PAGES[$page]) && ! isset(self::PRODUCTS[$page]))
            || ! in_array($locale, InternationalMarket::PILOT_LOCALES, true)
            || ! in_array($page, (array) config('international-market.shared_public_pages.'.$locale, []), true)
            || ! InternationalMarket::isSharedHomeLocale($locale)) {
            return false;
        }

        if ($page === 'hourly') {
            return self::hourlyReady($locale);
        }
        if ($page === 'n8n') {
            return self::n8nReady($locale);
        }
        if ($page === 'vps') {
            return CloudCatalogController::hasLocalizedIndexCopy($locale)
                && self::matchesDictionary(Lang::get('vps-plan-labels', [], 'en', fallback: false), Lang::get('vps-plan-labels', [], $locale, fallback: false));
        }
        if ($page === 'gpu') {
            return self::gpuReady($locale);
        }
        if ($page === 'ai') {
            return AiStorefrontController::hasLocalizedHomeCopy($locale);
        }

        // Keep the existing English source structure; a partial copy must not
        // become an alternate, link or sitemap entry that silently falls back.
        $content = (array) config('pages.'.self::INFORMATION_PAGES[$page]['content'], []);
        if (! self::hasLocalizedRow($content, $locale)) {
            return false;
        }

        $groups = $page === 'about' ? ['stats', 'story', 'values'] : ['sections'];
        foreach ($groups as $group) {
            $rows = $content[$group] ?? null;
            if (! is_array($rows) || $rows === []) {
                return false;
            }
            foreach ($rows as $row) {
                if (! is_array($row) || ! self::hasLocalizedRow($row, $locale)) {
                    return false;
                }
            }
        }

        $strings = ['ui.cta_title', 'ui.cta_sub', 'ui.ent_cta'];
        array_push($strings, ...($page === 'about'
            ? ['public-information.about_values', 'ui.about_reg_t', 'ui.about_reg_addr',
                'ui.trust_legal_name', 'ui.trust_reg_no', 'ui.trust_national', 'ui.trust_economic']
            : ['public-information.questions_contact']));

        foreach ($strings as $key) {
            $value = Lang::get($key, [], $locale, fallback: false);
            if (! is_string($value) || trim($value) === '' || $value === $key) {
                return false;
            }
        }

        return true;
    }

    private static function gpuReady(string $locale): bool
    {
        $source = Lang::get('gpu', [], 'en', fallback: false);
        if (! is_array($source)) {
            return false;
        }
        unset($source['intent_expired'], $source['resuming'], $source['resume_note']);
        $copy = Lang::get('gpu-public', [], $locale, fallback: false);
        if (! self::matchesDictionary($source, $copy)) {
            return false;
        }

        foreach (['gpu_h1', 'gpu_lead', 'gpu_meta_d', 'gpu_warn_t', 'gpu_cta', 'gpu_empty_t',
            'cvb_gpu_app_title', 'practical.title', 'decision.title', 'visual.horizon'] as $key) {
            if (! filled(Arr::get($copy, $key))) {
                return false;
            }
        }

        return true;
    }

    private static function hourlyReady(string $locale): bool
    {
        foreach (['hourly', 'vps-catalog', 'vps-plan-labels'] as $group) {
            $source = Lang::get($group, [], 'en', fallback: false);
            $copy = Lang::get($group, [], $locale, fallback: false);
            if (! self::matchesDictionary($source, $copy)) {
                return false;
            }
        }

        foreach (['ui.hv_h1', 'ui.hv_faq5_a_nop', 'ui.hp_guides_title', 'ui.choice_country_hourly',
            'vps-guide.country_link', 'vps-hourly-public.related_heading', 'vps-hourly-public.related_gpu',
            'vps-hourly-public.console_handoff'] as $key) {
            $value = Lang::get($key, [], $locale, fallback: false);
            if (! is_string($value) || trim($value) === '' || $value === $key) {
                return false;
            }
        }

        return true;
    }

    private static function n8nReady(string $locale): bool
    {
        $legacyCopy = (require resource_path('content/n8n-seo.php'))['en'];
        return self::matchesDictionary(Lang::get('n8n', [], 'en', fallback: false), Lang::get('n8n', [], $locale, fallback: false))
            && self::matchesDictionary($legacyCopy, Lang::get('managed-n8n', [], $locale, fallback: false))
            && self::matchesDictionary(Lang::get('search-growth.n8n', [], 'en', fallback: false), Lang::get('search-growth.n8n', [], $locale, fallback: false));
    }

    private static function matchesDictionary(mixed $source, mixed $copy): bool
    {
        if (! is_array($source) || $source === [] || ! is_array($copy)) {
            return false;
        }
        $local = Arr::dot($copy);
        foreach (Arr::dot($source) as $key => $value) {
            if (is_string($value) ? ! is_string($local[$key] ?? null) || trim($local[$key]) === ''
                : ($local[$key] ?? null) !== $value) {
                return false;
            }
            // Route and fragment contracts in practical guides are not prose.
            if (preg_match('~(?:^|\.)(?:route|slug|fragment)$~D', $key) && $local[$key] !== $value) {
                return false;
            }
        }

        return true;
    }

    private static function hasLocalizedRow(array $row, string $locale): bool
    {
        $source = $row['en'] ?? null;
        $translated = $row[$locale] ?? null;
        if (is_string($source)) {
            return is_string($translated) && trim($translated) !== '' && $translated !== $source;
        }
        if (! is_array($source) || $source === [] || ! is_array($translated)
            || array_diff_key($source, $translated) !== [] || array_diff_key($translated, $source) !== []) {
            return false;
        }
        foreach ($source as $key => $text) {
            if (! is_string($translated[$key]) || trim($translated[$key]) === '' || $translated[$key] === $text) {
                return false;
            }
        }

        return true;
    }

    public static function url(string $locale, string $page, array $query = []): string
    {
        return ConsoleHost::siteUrl(route(InternationalMarket::routeNamePrefix($locale).$page, $query, false));
    }

    /** @return array<string, string> Published counterparts for this exact page. */
    public static function marketAlternates(string $page): array
    {
        $urls = [];
        foreach (InternationalMarket::PILOT_LOCALES as $locale) {
            if (self::isReady($locale, $page)) {
                $urls[$locale] = self::url($locale, $page);
            }
        }

        return $urls;
    }

    /** Keep the selected public n8n offer when changing language, not in search-engine alternates. */
    public static function n8nNavigation(array $urls, array $cards): array
    {
        $query = request()->query();
        $country = $query['country'] ?? null;
        $location = $query['location'] ?? null;
        $plan = $query['plan'] ?? null;
        $selection = [];

        foreach ($cards as $card) {
            if ($card['location'] === $location && $card['slug'] === $plan) {
                $country = $card['country'];
                $selection = ['location' => $card['location'], 'plan' => $card['slug']];
                $cycle = $query['cycle'] ?? null;
                if (in_array($cycle, ['monthly', 'quarterly', 'semiannual', 'yearly'], true)) {
                    $selection['cycle'] = $cycle;
                }
                if ($country !== 'TR' && $card['hourly'] > 0 && ($query['billing_mode'] ?? null) === 'hourly') {
                    $selection['billing_mode'] = 'hourly';
                }
                break;
            }
        }

        if (! in_array($country, ['IR', 'DE', 'TR'], true)
            || ($country === 'IR' && app()->getLocale() !== 'fa')) {
            return $urls;
        }

        foreach ($urls as $locale => $url) {
            if ($country !== 'IR' || $locale === 'fa') {
                $urls[$locale] = $url.'?'.http_build_query(['country' => $country] + $selection, '', '&', PHP_QUERY_RFC3986)
                    .($selection === [] ? '#configure' : '#n8n-details');
            }
        }

        return $urls;
    }

    /** @return array<string, string> Empty when the current URL has no same-page pilot equivalents. */
    public static function currentEquivalents(): array
    {
        $page = self::currentPage();
        $request = request();
        $key = self::class.'.equivalents';
        if ($request->attributes->has($key)) {
            return $request->attributes->get($key);
        }

        $market = $page === null ? [] : self::marketAlternates($page);
        $urls = [];
        if ($market !== []) {
            foreach (AppServiceProvider::LOCALES as $locale => $prefix) {
                $urls[$locale] = ConsoleHost::siteUrl(route($prefix.self::existingRoute($page), self::existingParameters($page), false));
            }
        }
        $request->attributes->set($key, $urls + $market);

        return $urls + $market;
    }
}
