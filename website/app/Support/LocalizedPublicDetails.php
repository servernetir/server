<?php

namespace App\Support;

use App\Http\Middleware\ConsoleHost;
use App\Models\PhysicalServer;
use App\Models\Post;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

final class LocalizedPublicDetails
{
    private const DEFINITIONS = [
        'ai.model' => ['modelpage', 'ai/models/{slug}', ['slug']],
        'parts.show' => ['part', 'parts/{category}/{slug}', ['category', 'slug']],
        'servers.show' => ['server', 'servers/{slug}', ['slug']],
        'docs' => ['doc', 'docs/{slug}', ['slug']],
        'blog' => ['article', 'blog/{slug}', ['slug']],
    ];

    public static function register(string $locale): void
    {
        foreach (self::DEFINITIONS as [$kind, $path, $parameters]) {
            $handler = $kind === 'part' ? 'part' : $kind;
            Route::get($path, [\App\Http\Controllers\LocalizedPublicDetailController::class, $handler])
                ->where(array_fill_keys($parameters, '[a-z0-9-]+'))
                ->name('details.'.$kind);
        }
    }

    public static function link(string $locale, string $name, array $parameters): ?string
    {
        $definition = self::DEFINITIONS[$name] ?? null;
        if ($definition === null || ! InternationalMarket::isSharedHomeLocale($locale)) {
            return null;
        }

        [$kind, , $keys] = $definition;
        $params = self::params($keys, $parameters);
        if (! $params || ! isset(self::published($locale, $kind)[self::itemKey($kind, $params)])) {
            return null;
        }

        return ConsoleHost::siteUrl(route(InternationalMarket::routeNamePrefix($locale).'details.'.$kind, $params, false));
    }

    public static function alternates(string $name, array $parameters): array
    {
        $routeName = preg_replace('/^(?:en|tr)\./', '', $name);
        if (preg_match('/^international\.(?:az|ar|fr|ru)\.details\.(part|server|doc|article|modelpage)$/D', $routeName, $match)) {
            foreach (self::DEFINITIONS as $base => [$kind]) {
                if ($kind === $match[1]) {
                    $routeName = $base;
                    break;
                }
            }
        }
        $definition = self::DEFINITIONS[$routeName] ?? null;
        if (! $definition || ! ($params = self::params($definition[2], $parameters))) {
            return [];
        }

        $kind = $definition[0];
        $document = in_array($kind, ['doc', 'article'], true);
        $urls = [];
        foreach (AppServiceProvider::LOCALES as $locale => $prefix) {
            if (! $document || isset(self::published($locale, $kind)[self::itemKey($kind, $params)])) {
                $urls[$locale] = ConsoleHost::siteUrl(route($prefix.$routeName, $params, false));
            }
        }
        $localized = [];
        foreach (InternationalMarket::PILOT_LOCALES as $locale) {
            if ($url = self::link($locale, $routeName, $params)) {
                $localized[$locale] = $url;
            }
        }

        return $localized === [] ? [] : $urls + $localized;
    }

    private static function params(array $keys, array $parameters): ?array
    {
        $params = [];
        foreach ($keys as $index => $key) {
            $value = $parameters[$key] ?? $parameters[$index] ?? null;
            if (! is_string($value) || ! preg_match('/^[a-z0-9-]{1,230}$/D', $value)) {
                return null;
            }
            $params[$key] = $value;
        }

        return $params;
    }

    private static function itemKey(string $kind, array $params): string
    {
        return $kind === 'part' ? $params['category'].'/'.$params['slug'] : $params['slug'];
    }

    /** Keep repeated card and article link checks to one query per type and locale. */
    private static function published(string $locale, string $kind): array
    {
        if ($kind === 'part') {
            return \App\Services\Shop\PartsCatalog::languages()[$locale] ?? [];
        }
        $cacheKey = self::class.'.'.$kind.'.'.($kind === 'modelpage' ? 'all' : $locale);
        $attributes = request()->attributes;
        if ($attributes->has($cacheKey)) {
            return $attributes->get($cacheKey);
        }
        if ($kind === 'modelpage') {
            $keys = \App\Models\AiModel::query()->where('status', '!=', 'deprecated')
                ->get(['slug', 'status', 'capabilities'])
                ->filter(fn ($row) => \App\Services\Ai\AiModelPage::indexable($row))
                ->pluck('slug')->all();
        } elseif ($kind === 'doc' || $kind === 'article') {
            if (! Schema::hasTable('posts') || ! Schema::hasTable('post_translations')) {
                return [];
            }
            $keys = Post::query()->where('type', $kind === 'doc' ? 'kb' : 'blog')->published()
                ->whereHas('translations', fn ($query) => $query->where('locale', $locale)
                    ->where('title', '<>', '')->where('content', '<>', ''))
                ->pluck('slug')->all();
        } else {
            $class = PhysicalServer::class;
            if (! Schema::hasTable((new $class)->getTable())) {
                return [];
            }
            $description = 'hero_d';
            $rows = $class::query()->active()->where("name->{$locale}", '<>', '')
                ->where("{$description}->{$locale}", '<>', '')->where("body->{$locale}", '<>', '');
            $keys = $rows->pluck('slug')->all();
        }

        $results = array_fill_keys($keys, true);
        $attributes->set($cacheKey, $results);

        return $results;
    }
}
