<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Resolve once per menu and reuse the exact, safe destinations in the footer. */
final class PageLanguages
{
    public const FOOTER = 'sn_footer_languages';

    public static function navigation(Request $request, array $original, array $alternates, string $locale): array
    {
        $languages = InternationalMarket::LANGUAGES;
        $links = $original;
        $isAuction = $request->routeIs('dedicated.auction', '*.dedicated.auction');
        if ($isAuction) {
            // The four additional auction routes are not part of the checkout locale pool.
            // Keep the same public selection, never carry feed, callback or private inputs.
            $filters = [];
            $query = $request->query();
            foreach (['country'=>['de','fi'], 'sort'=>['price','soon','new','drop']] as $name=>$values) {
                if (in_array($query[$name] ?? null, $values, true)) $filters[$name] = $query[$name];
            }
            if (is_string($query['offer'] ?? null) && preg_match('/^[0-9a-f]{32}$/D', $query['offer'])) {
                $filters['offer'] = $query['offer'];
            }
            $links = [];
            foreach ($languages as $code=>$_) {
                $links[$code] = route(($code === 'fa' ? '' : $code.'.').'dedicated.auction', $filters);
            }
        } elseif ($request->isMethod('GET') && array_diff_key($languages, $original)
            && !array_diff_key($languages, $alternates) && isset($alternates[$locale])
            && !preg_match('~^(?:(?:en|tr|ru|fr|az|ar|fa)/)?(?:account|admin|login|register|password|checkout|cart|order|payment|oauth|system|api)(?:/|$)~', $request->path())
            && self::samePage($request, $alternates, $locale)) {
            // Prefer a complete, explicitly published map over three legacy fallbacks.
            $links = array_intersect_key($alternates, $languages);
        }
        // Never build a missing translation from a homepage URL. The two headers may
        // be rendered separately, so a partial set must not inherit a previous set.
        $request->attributes->remove(self::FOOTER);
        if (!array_diff_key($languages, $links) && count(array_unique(array_filter($links, 'is_string'))) === count($languages)) {
            $request->attributes->set(self::FOOTER, ['links'=>array_intersect_key($links, $languages),'locale'=>$locale]);
        }
        return $links;
    }

    private static function samePage(Request $request, array $links, string $locale): bool
    {
        foreach (InternationalMarket::LANGUAGES as $code => $_) {
            $href = $links[$code] ?? null;
            if (!is_string($href) || !str_starts_with($href, $request->getSchemeAndHttpHost().'/')
                || strpbrk($href, '?#') !== false) return false;
            $path = trim((string) parse_url($href, PHP_URL_PATH), '/');
            if ($code === $locale && $path !== trim($request->path(), '/')) return false;
            if ($code !== 'fa' && $path !== $code && !str_starts_with($path, $code.'/')) return false;
            if ($code === 'fa' && preg_match('~^(en|tr|ru|fr|az|ar)(/|$)~', $path)) return false;
            if (trim($request->path(), '/') !== $locale && trim($request->path(), '/') !== ''
                && ($path === '' || $path === $code)) return false;
        }
        return true;
    }
}
