<?php

namespace App\Support;

use App\Providers\AppServiceProvider;
use App\Http\Middleware\ConsoleHost;
use Illuminate\Support\Facades\Lang;

/** Shared information pages, not a registration path for console or mutating routes. */
final class PublicInformationParity
{
    public const PAGES = [
        'about' => ['path' => '/about', 'content' => 'about'],
        'speed' => ['path' => '/speed', 'content' => 'speed'],
        'official' => ['path' => '/official-channels', 'content' => 'official-channels'],
    ];

    public static function currentPage(): ?string
    {
        $name = request()->route()?->getName();

        if ($name === null || ! in_array(request()->method(), ['GET', 'HEAD'], true)) {
            return null;
        }

        $prefixes = [...array_values(AppServiceProvider::LOCALES), ...array_map(InternationalMarket::routeNamePrefix(...), InternationalMarket::PILOT_LOCALES)];
        foreach ($prefixes as $prefix) {
            if (str_starts_with($name, $prefix)) {
                $page = substr($name, strlen($prefix));
                if (isset(self::PAGES[$page])) {
                    return $page;
                }
            }
        }

        return null;
    }

    public static function isReady(string $locale, string $page): bool
    {
        if (! isset(self::PAGES[$page]) || ! in_array($locale, InternationalMarket::PILOT_LOCALES, true)
            || ! in_array($page, (array) config('international-market.shared_public_pages.'.$locale, []), true)
            || ! InternationalMarket::isSharedHomeLocale($locale)) {
            return false;
        }

        // Keep the existing English source structure; a partial copy must not
        // become an alternate, link or sitemap entry that silently falls back.
        $content = (array) config('pages.'.self::PAGES[$page]['content'], []);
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
                $urls[$locale] = ConsoleHost::siteUrl(route($prefix.$page, [], false));
            }
        }
        $request->attributes->set($key, $urls + $market);

        return $urls + $market;
    }
}
