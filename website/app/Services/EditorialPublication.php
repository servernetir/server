<?php

namespace App\Services;

use App\Models\Post;
use App\Providers\AppServiceProvider;
use App\Support\InternationalMarket;
use App\Support\LocalizedPublicDetails;
use Illuminate\Support\Facades\Route;

final class EditorialPublication
{
    /** Return the URL of a published equivalent, with no cross-language fallback. */
    public static function articleUrl(string $type, string $slug, string $locale): ?string
    {
        $route = $type === 'kb' ? 'docs' : 'blog';
        if (in_array($locale, InternationalMarket::PILOT_LOCALES, true)) {
            return LocalizedPublicDetails::link($locale, $route, [$slug]);
        }
        $prefix = AppServiceProvider::LOCALES[$locale] ?? null;
        if ($prefix === null || ! Route::has($prefix.$route)) {
            return null;
        }

        return route($prefix.$route, [$slug]);
    }

    /** Language URL entries for genuinely translated published articles only. */
    public static function localizedSitemap(): array
    {
        $locales = array_filter(InternationalMarket::PILOT_LOCALES, InternationalMarket::isSharedHomeLocale(...));
        if ($locales === []) {
            return [];
        }

        $entries = [];
        $posts = Post::query()->published()->whereIn('type', ['blog', 'kb'])
            ->with(['translations' => fn ($q) => $q->whereIn('locale', $locales)
                ->where('title', '<>', '')->where('content', '<>', '')
                ->select(['id', 'post_id', 'locale', 'updated_at'])])->lazyById(100);
        foreach ($posts as $post) {
            foreach ($post->translations as $translation) {
                if ($url = self::articleUrl($post->type, $post->slug, $translation->locale)) {
                    $date = $post->published_at ?? $post->created_at;
                    $lastEdit = $translation->updated_at;
                    $entries[] = [
                        'loc' => $url,
                        'lastmod' => ($lastEdit && (! $date || $lastEdit->gt($date)) ? $lastEdit : $date)?->toDateString(),
                    ];
                }
            }
        }

        return $entries;
    }

    public function articleBody(string $html, string $locale, string $type, string $slug, string $category): string
    {
        $html = self::availableAnchors($html, $locale);
        $targets = [];
        $updated = preg_replace_callback('~<a\b([^>]*)>(.*?)</a>~is', function (array $match) use ($locale, &$targets): string {
            if (! preg_match('~\bhref\s*=\s*(["\'])(.*?)\1~is', $match[1], $href)) {
                return $match[0];
            }
            $url = html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            if (($host !== '' && ! in_array($host, ['servernet.cloud', 'www.servernet.cloud', 'servernet.ir', 'www.servernet.ir'], true))
                || (! str_starts_with($url, '/') && ! preg_match('~^https?://~i', $url))) {
                return $match[0];
            }

            $path = (string) parse_url($url, PHP_URL_PATH);
            if (preg_match('~^/(?:(fa|en|tr|fr|ar|az|ru)/)?(blog|docs)/([a-z0-9-]+)/?$~D', $path, $parts)) {
                $type = $parts[2] === 'docs' ? 'kb' : 'blog';
                if (! $this->hasTranslation($type, $parts[3], $locale)) {
                    return $match[2];
                }
                if (($parts[1] ?: 'fa') === $locale && ! str_ends_with($host, 'servernet.ir')) {
                    $targets[rtrim($path, '/')] = true;

                    return $match[0];
                }
                $sameLocale = self::articleUrl($type, $parts[3], $locale);
                if ($sameLocale === null) {
                    return $match[2];
                }
                $targets[(string) parse_url($sameLocale, PHP_URL_PATH)] = true;
            } else {
                $sameLocale = $this->publicPage($path, $locale);
                if ($sameLocale === null) {
                    return $match[0];
                }
            }

            if ($path === parse_url($sameLocale, PHP_URL_PATH) && ! str_ends_with($host, 'servernet.ir')) {
                return $match[0];
            }

            // Preserve the text and safe anchor attributes, but drop fragments from a different translation.
            $attributes = str_replace($href[0], 'href="'.e($sameLocale).'"', $match[1]);

            return '<a'.$attributes.'>'.$match[2].'</a>';
        }, $html) ?? $html;

        if ($category === '' || count($targets) >= 2 || trim(strip_tags($updated)) === '') {
            return $updated;
        }
        try {
            $related = $this->relatedLinks($type, $slug, $category, $locale, array_keys($targets), 2 - count($targets));
        } catch (\Illuminate\Database\QueryException) {
            return $updated;
        }

        return $related === [] ? $updated : $updated.'<aside class="blog-note"><strong>'
            .e(__('ui.bl_related')).'</strong><ul>'.implode('', $related).'</ul></aside>';
    }

    /** Keep prose and code examples intact when an old market-specific landing is unavailable. */
    public static function availableAnchors(string $html, string $locale): string
    {
        // Translations may still contain the original English product URL.
        if ($locale === 'fa') { return $html; }
        return preg_replace_callback('~<a\b([^>]*)>(.*?)</a>~is', static function ($match) {
            if (! preg_match('~(?:^|\s)href\s*=\s*(["\'])(.*?)\1~is', $match[1], $href)) {
                return $match[0];
            }
            $url = html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return preg_match('~^(?:https?://(?:www\.)?servernet\.cloud)?/(?:en|tr)/vps/iran/?(?:[?#].*)?$~iD', $url)
                ? $match[2] : $match[0];
        }, $html) ?? $html;
    }

    private function publicPage(string $path, string $locale): ?string
    {
        $base = preg_replace('~^/(?:fa|en|tr|fr|ar|az|ru)(?=/|$)~', '', $path);
        foreach (InternationalMarket::pageDefinitions() as $id => $page) {
            if ($page['path'] !== $base) {
                continue;
            }

            if (in_array($locale, InternationalMarket::PILOT_LOCALES, true)) {
                return InternationalMarket::isSharedPageLocale($locale, $id) ? InternationalMarket::url($locale, $id) : null;
            }

            return InternationalMarket::establishedSwitcher($id)[$locale] ?? null;
        }

        return null;
    }

    private function relatedLinks(string $type, string $slug, string $category, string $locale, array $used, int $limit): array
    {
        // Restrict recommendations to the same topic and actual translations.
        $visible = fn ($query) => $query->where('locale', $locale)
            ->where('title', '<>', '')->where('content', '<>', '');
        $related = Post::query()->published()->whereIn('type', ['blog', 'kb'])->where('slug', '<>', $slug)
            ->where('category', $category)->whereHas('translations', $visible)
            ->with(['translations' => fn ($q) => $visible($q)->select('id', 'post_id', 'title')])
            ->orderByRaw('CASE WHEN type = ? THEN 0 ELSE 1 END', [$type])
            ->orderByDesc('published_at')->orderByDesc('id')->limit(6)->get(['id', 'slug', 'type']);
        $links = [];
        foreach ($related as $post) {
            $url = self::articleUrl($post->type, $post->slug, $locale);
            if ($url && ! in_array(parse_url($url, PHP_URL_PATH), $used, true)) {
                $links[] = '<li><a href="'.e($url).'">'.e($post->translations->first()->title).'</a></li>';
                if (count($links) >= $limit) {
                    break;
                }
            }
        }

        return $links;
    }

    private function hasTranslation(string $type, string $slug, string $locale): bool
    {
        $key = self::class.".{$type}.{$locale}";
        $attrs = request()->attributes;
        if (! $attrs->has($key)) {
            $published = Post::query()->published()->where('type', $type)
                ->whereHas('translations', fn ($query) => $query->where('locale', $locale)
                    ->where('title', '<>', '')->where('content', '<>', ''))
                ->pluck('slug')->all();
            $attrs->set($key, array_fill_keys($published, true));
        }

        return isset($attrs->get($key)[$slug]);
    }
}
