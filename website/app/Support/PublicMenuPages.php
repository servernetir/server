<?php

namespace App\Support;

use App\Http\Controllers\DomainSearchController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\SolutionController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\TransactionalEmailController;
use App\Http\Controllers\WebToolsController;
use Illuminate\View\View;

/** Explicit public landing pages. Forms keep the original action and authorization rules. */
final class PublicMenuPages
{
    public static function definitions(): array
    {
        static $pages = [];
        if ($pages !== []) {
            return $pages;
        }
        $pages = [
            'dnslookup' => ['/dns-lookup', 'hub.dns', []],
            'networkscan' => ['/network-scan', 'hub.network', []],
            'webtools' => ['/webtools', 'webtools.index', []],
            'domains' => ['/domains', 'domain.search', []],
            'solutions' => ['/solutions', 'solutions.index', []],
            'transactionalemail' => ['/transactional-email', 'email.transactional', []],
        ];
        foreach (['ip', 'whois', 'seo', 'meet', 'app-builder', 'domain-ideas', 'speedtest'] as $slug) {
            $pages[InternationalMarket::productKey('tool', $slug)] = ['/tools/'.$slug, 'tools', compact('slug')];
        }
        foreach (['email', 'blacklist', 'global-ping', 'global-http', 'pagespeed'] as $type) {
            $pages[InternationalMarket::productKey('lookup', $type)] = ['/lookup/'.$type, 'lookup', compact('type')];
        }
        foreach (['remote', 'cloud-phone', 'bpmn-designer'] as $slug) {
            $pages[InternationalMarket::productKey('solution', $slug)] = ['/solutions/'.$slug, 'solution', compact('slug')];
        }
        foreach ($pages as $id => [$path, $route, $params]) {
            $pages[$id] = ['path' => $path, 'catalog' => 'en.'.$route, 'params' => $params];
        }

        return $pages;
    }

    public static function ready(string $id, string $locale): bool
    {
        $definition = self::definitions()[$id];
        $params = $definition['params'];

        return match ($definition['catalog']) {
            'en.hub.dns' => is_array(config('toolhub.dns.'.$locale)),
            'en.hub.network' => is_array(config('toolhub.network.'.$locale)),
            'en.lookup' => is_array(config('lookup-record-copy.'.$params['type'].'.'.$locale)),
            'en.solution' => is_array(config('solutions.'.$params['slug'].'.'.$locale)),
            'en.solutions.index' => is_array(config('solutions.remote.'.$locale)),
            'en.webtools.index' => collect(config('webtools.categories'))->isNotEmpty()
                && collect(config('webtools.categories'))->every(fn ($category) => isset($category[$locale])),
            'en.email.transactional' => trans()->hasForLocale('transactional-email.meta_title', $locale),
            'en.domain.search' => trans()->hasForLocale('ui.brand', $locale) && is_file(lang_path($locale.'/domain-discovery.php')),
            'en.tools' => self::hasGuide($params['slug'], $locale),
            default => false,
        };
    }

    private static function hasGuide(string $slug, string $locale): bool
    {
        static $guides;
        $guides ??= require resource_path('content/tools-seo.php');

        return ! isset($guides[$slug]) || ! empty($guides[$slug][$locale]['intro']);
    }

    public static function render(string $id): View
    {
        $page = self::definitions()[$id];
        $params = $page['params'];

        return match ($page['catalog']) {
            'en.hub.dns' => app(LookupController::class)->hub('dns', request()),
            'en.hub.network' => app(LookupController::class)->hub('network', request()),
            'en.lookup' => app(LookupController::class)->show($params['type'], request()),
            'en.solution' => app(SolutionController::class)->show($params['slug']),
            'en.solutions.index' => app(SolutionController::class)->index(),
            'en.webtools.index' => app(WebToolsController::class)->index(),
            'en.email.transactional' => app()->call([app(TransactionalEmailController::class), 'show']),
            'en.domain.search' => app(DomainSearchController::class)->page(),
            'en.tools' => app(ToolController::class)->show($params['slug'], request()),
        };
    }

    public static function alternates(): array
    {
        $route = request()->route();
        if (! $route) {
            return [];
        }
        $name = preg_replace('/^(en|tr)\./', '', (string) $route->getName());
        $params = array_intersect_key($route->parameters(), array_flip($route->parameterNames()));
        foreach (self::definitions() as $id => $page) {
            if ($page['catalog'] === 'en.'.$name && $page['params'] === $params
                && InternationalMarket::sharedPageLocales($id) !== []) {
                return InternationalMarket::sharedPageAlternateUrls($id);
            }
        }

        return [];
    }
}
