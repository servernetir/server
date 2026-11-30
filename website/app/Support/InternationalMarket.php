<?php

namespace App\Support;

use App\Http\Middleware\ConsoleHost;
use App\Providers\AppServiceProvider;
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

    public const PILOT_LOCALES = ['ru', 'az'];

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

    /** @return list<string> */
    public static function publishedLocales(): array
    {
        $configured = config('international-market.enabled_locales', '');
        $requested = is_string($configured) ? explode(',', $configured) : (array) $configured;
        $requested = array_map(static fn ($code) => is_string($code) ? trim($code) : '', $requested);

        // An unrecognized language, or a dictionary not installed on this
        // deployment, must not produce switcher, sitemap or alternate URLs.
        return array_values(array_filter(
            array_intersect(self::PILOT_LOCALES, $requested),
            static fn (string $locale): bool => self::dictionary($locale) !== null,
        ));
    }

    public static function isPublished(string $locale): bool
    {
        return in_array($locale, self::publishedLocales(), true);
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
    public static function alternateUrls(string $page): array
    {
        $urls = [];
        foreach (self::publishedLocales() as $locale) {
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
        $baseRoute = preg_replace('/^(en|tr)\./', '', $routeName);
        foreach (self::PAGES as $page => $definition) {
            if ($baseRoute === substr($definition['catalog'], 3)
                && $parameters === $definition['params']) {
                return self::alternateUrls($page);
            }
        }

        return [];
    }

    /** @return array<string, string> Corresponding established site pages. */
    public static function establishedSwitcher(string $page): array
    {
        $definition = self::PAGES[$page];
        $baseRoute = substr($definition['catalog'], 3);
        $urls = [];
        foreach (AppServiceProvider::LOCALES as $locale => $prefix) {
            $urls[$locale] = ConsoleHost::siteUrl(route($prefix.$baseRoute, $definition['params'], false));
        }

        return $urls;
    }

    public static function isPublishedPath(string $path): bool
    {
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
        foreach (self::publishedLocales() as $locale) {
            foreach (array_keys(self::PAGES) as $page) {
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
