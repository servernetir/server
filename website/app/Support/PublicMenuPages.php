<?php

namespace App\Support;

use App\Http\Controllers\CareersController;
use App\Http\Controllers\DomainSearchController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PartsShopController;
use App\Http\Controllers\ServerShopController;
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
            'careers' => ['/careers', 'careers', []],
            'about' => ['/about', 'about', []],
            'platformdocs' => ['/developers/platform', 'developers.platform', []],
            'dnslookup' => ['/dns-lookup', 'hub.dns', []],
            'networkscan' => ['/network-scan', 'hub.network', []],
            'webtools' => ['/webtools', 'webtools.index', []],
            'transfer' => ['/domains/transfer', 'domain.transfer.page', []],
            'identity' => ['/identity-api', 'identity.home', []],
            'planner' => ['/parts/planner', 'parts.planner', []],
            'readingblog' => ['/blog', 'blog.index', []],
            'readingdocs' => ['/docs', 'docs.index', []],
            'readinghub' => ['/knowledge', 'knowledge', []],
            'servershome' => ['/servers', 'servers.index', []],
            'dl380gen9' => ['/servers/hpe-proliant-dl380-gen9', 'servers.show', ['slug' => 'hpe-proliant-dl380-gen9']],
            'dl380gen10' => ['/servers/hpe-proliant-dl380-gen10', 'servers.show', ['slug' => 'hpe-proliant-dl380-gen10']],
            'partshome' => ['/parts', 'parts.index', []],
            'domains' => ['/domains', 'domain.search', []],
            'solutions' => ['/solutions', 'solutions.index', []],
            'transactionalemail' => ['/transactional-email', 'email.transactional', []],
        ];
        foreach (array_keys(\App\Models\ServerPart::CATEGORIES) as $category) {
            $pages['parts'.$category] = ['/parts/'.$category, 'parts.category', compact('category')];
        }
        foreach (array_keys((array) config('gpu_cards')) as $card) {
            $pages[InternationalMarket::productKey('gpucard', $card)] = ['/gpu/'.$card, 'gpu.card', compact('card')];
        }
        foreach (array_keys(\App\Http\Controllers\GpuAppController::APPS) as $app) {
            $pages[InternationalMarket::productKey('gpuapp', $app)] = ['/gpu/'.$app, 'gpu.app', compact('app')];
        }
        foreach (['gen8', 'gen9', 'gen10', 'gen11', 'gen12'] as $gen) {
            $pages['hp'.$gen] = ['/servers/hp/'.$gen, 'servers.generation', compact('gen')];
        }
        foreach (['jalali-converter', 'age-calculator', 'date-difference', 'date-calculator'] as $slug) {
            $pages[InternationalMarket::productKey('calendar', $slug)] = ['/webtools/'.$slug, 'webtools', compact('slug')];
        }
        foreach (['ip', 'whois', 'seo', 'meet', 'app-builder', 'domain-ideas', 'speedtest'] as $slug) {
            $pages[InternationalMarket::productKey('tool', $slug)] = ['/tools/'.$slug, 'tools', compact('slug')];
        }
        foreach (['email', 'blacklist', 'global-ping', 'global-http', 'pagespeed'] as $type) {
            $pages[InternationalMarket::productKey('lookup', $type)] = ['/lookup/'.$type, 'lookup', compact('type')];
        }
        foreach (['remote', 'web-design', 'seo-services', 'cloud-phone', 'bpmn-designer'] as $slug) {
            $pages[InternationalMarket::productKey('solution', $slug)] = ['/solutions/'.$slug, 'solution', compact('slug')];
        }
        foreach ($pages as $id => [$path, $route, $params]) {
            // Localized guides must not recreate the Persian-only VPS route or its alternates.
            if ($path === '/vps/iran') {
                unset($pages[$id]);
                continue;
            }
            $pages[$id] = ['path' => $path, 'catalog' => 'en.'.$route, 'params' => $params];
        }

        return $pages;
    }

    private static function platformReady(string $locale): bool
    {
        $copy = trans()->get('customer-api', [], $locale, false);
        $reference = trans()->get('customer-api', [], 'en', false);
        if (! is_array($copy) || ! is_array($reference) || ! isset($reference['poll_comment'])) {
            return false;
        }
        foreach ($reference as $key => $value) {
            if (! is_string($copy[$key] ?? null) || trim($copy[$key]) === '') {
                return false;
            }
        }

        return $copy['title'] !== $reference['title'] && $copy['intro'] !== $reference['intro'];
    }

    public static function ready(string $id, string $locale): bool
    {
        $definition = self::definitions()[$id];
        $params = $definition['params'];

        return match ($definition['catalog']) {
            'en.careers' => self::careersReady($locale),
            'en.about' => self::aboutPage($locale) !== null,
            'en.developers.platform' => self::platformReady($locale),
            'en.blog.index', 'en.docs.index', 'en.knowledge' => filled(config('menu-reading.'.$locale.'.groups.blog')) && filled(config('menu-reading.'.$locale.'.groups.docs')),
            'en.servers.index' => trans()->hasForLocale('shop_seo.servers_hub_title', $locale),
            'en.servers.show' => filled(config('menu-hardware.copy.'.$params['slug'].'.'.$locale.'.hero_d')),
            'en.parts.index' => trans()->hasForLocale('shop_seo.parts_hub_h1', $locale),
            'en.parts.planner' => trans()->hasForLocale('equipment.planner_title', $locale),
            'en.parts.category' => filled(config('parts_content.'.$params['category'].'.meta.'.$locale)),
            'en.servers.generation' => filled(config('hp_generations.'.$params['gen'].'.headline.'.$locale)),
            'en.domain.transfer.page' => trans()->hasForLocale('domain-transfer.title', $locale),
            'en.identity.home' => trans()->hasForLocale('identity.title', $locale) && trans()->hasForLocale('identity_product.eyebrow', $locale),
            'en.gpu.card' => trans()->hasForLocale('gpu-card.use.'.$params['card'], $locale),
            'en.gpu.app' => trans()->hasForLocale('gpu-app.'.$params['app'].'.title', $locale),
            'en.hub.dns' => is_array(config('toolhub.dns.'.$locale)),
            'en.hub.network' => is_array(config('toolhub.network.'.$locale)),
            'en.lookup' => is_array(config('lookup-record-copy.'.$params['type'].'.'.$locale)),
            'en.solution' => in_array($params['slug'], ['web-design', 'seo-services'], true)
                ? self::fullSolutionReady($params['slug'], $locale)
                : is_array(config('solutions.'.$params['slug'].'.'.$locale)),
            'en.solutions.index' => is_array(config('solutions.remote.'.$locale)),
            'en.webtools' => filled(config('calendar.tools.'.$params['slug'].'.'.$locale.'.t'))
                && filled(config('calendar.guide.'.$params['slug'].'.'.$locale.'.intro'))
                && is_array(config('calendar.ui.'.$locale))
                && is_array(config('calendar.labels.'.$locale)),
            'en.webtools.index' => collect(config('webtools.categories'))->isNotEmpty()
                && collect(config('webtools.categories'))->every(fn ($category) => isset($category[$locale])),
            'en.email.transactional' => trans()->hasForLocale('transactional-email.meta_title', $locale),
            'en.domain.search' => trans()->hasForLocale('ui.brand', $locale) && is_file(lang_path($locale.'/domain-discovery.php')),
            'en.tools' => self::hasGuide($params['slug'], $locale),
            default => false,
        };
    }

    private static function fullSolutionReady(string $slug, string $locale): bool
    {
        $solution = config('solutions.'.$slug);
        if (! is_array($solution) || ! is_array($solution['en'] ?? null)
            || ! is_array($solution[$locale] ?? null)) {
            return false;
        }

        $reference = \Illuminate\Support\Arr::dot($solution['en']);
        $copy = \Illuminate\Support\Arr::dot($solution[$locale]);
        if ($reference === [] || array_diff_key($reference, $copy) || array_diff_key($copy, $reference)) {
            return false;
        }

        foreach ($reference as $key => $original) {
            $value = $copy[$key];
            if (! is_string($original)) {
                if ($value !== $original) {
                    return false;
                }
                continue;
            }
            if (! is_string($value) || trim($value) === '') {
                return false;
            }
            $portable = str_ends_with($key, '.href') || str_ends_with($key, '.icon');
            if ($locale !== 'en' && ! $portable && trim($value) === trim($original)) {
                return false;
            }
        }

        return true;
    }

    private static function careersReady(string $locale): bool
    {
        $keys = [
            'ui.cr_title', 'ui.cr_meta_d', 'ui.cr_badge', 'ui.cr_h1a', 'ui.cr_h1b',
            'ui.cr_lead', 'ui.cr_see_jobs', 'ui.cr_perks_t', 'ui.cr_perks_d', 'ui.cr_open_badge',
            'ui.cr_open_t', 'ui.cr_fulltime', 'ui.cr_req', 'ui.cr_apply_this', 'ui.cr_apply_t',
            'ui.cr_apply_d', 'ui.cr_ok', 'ui.cr_busy', 'ui.cr_err', 'ui.cr_f_name',
            'ui.cr_f_email', 'ui.cr_f_phone', 'ui.cr_f_position', 'ui.cr_other', 'ui.cr_f_resume',
            'ui.cr_resume_note', 'ui.cr_f_message', 'ui.cr_submit', 'ui.cr_or_email',
        ];
        foreach ($keys as $key) {
            $value = trans()->get($key, [], $locale, false);
            if (! is_string($value) || trim($value) === '' || $value === $key
                || trim($value) === trans()->get($key, [], 'en', false)) {
                return false;
            }
        }

        $application = config('careers.application');
        if (! is_array($application) || ! self::hasCareerCopy($application, $locale)
            || substr_count($application[$locale]['label'] ?? '', ':position') !== 1) {
            return false;
        }
        foreach (['perks', 'positions'] as $group) {
            $items = config('careers.'.$group);
            if (! is_array($items) || $items === []) {
                return false;
            }
            foreach ($items as $item) {
                if (! is_array($item) || ! self::hasCareerCopy($item, $locale)) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function hasCareerCopy(array $item, string $locale): bool
    {
        if (! is_array($item['en'] ?? null) || ! is_array($item[$locale] ?? null)) {
            return false;
        }
        $source = \Illuminate\Support\Arr::dot($item['en']);
        $copy = \Illuminate\Support\Arr::dot($item[$locale]);
        if ($source === [] || array_diff_key($source, $copy) || array_diff_key($copy, $source)) {
            return false;
        }
        foreach ($source as $key => $original) {
            if (! is_string($copy[$key]) || trim($copy[$key]) === ''
                || (trim($copy[$key]) === $original && $original !== 'HTML/CSS/JavaScript')) {
                return false;
            }
        }

        return true;
    }

    private static function aboutPage(string $locale): ?array
    {
        $page = config('pages.about');
        $copy = config('menu-about.'.$locale);
        if (! is_array($page) || ! is_array($copy)) {
            return null;
        }

        $expected = ['hero' => $page['en'], 'values_title' => 'Our values'];
        foreach (['stats', 'story', 'values'] as $group) {
            $expected[$group] = array_column($page[$group], 'en');
        }
        $reference = \Illuminate\Support\Arr::dot($expected);
        $local = \Illuminate\Support\Arr::dot($copy);
        if (array_diff_key($reference, $local) || array_diff_key($local, $reference)) {
            return null;
        }
        foreach ($reference as $key => $original) {
            if (! is_string($local[$key]) || trim($local[$key]) === '' || trim($local[$key]) === $original) {
                return null;
            }
        }

        $page[$locale] = $copy['hero'];
        $page['values_title'] = $copy['values_title'];
        foreach (['stats', 'story', 'values'] as $group) {
            foreach ($page[$group] as $i => $item) {
                $page[$group][$i][$locale] = $copy[$group][$i];
            }
        }

        return $page;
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
            'en.careers' => app(CareersController::class)->show(),
            'en.about' => view('pages.content', ['slug' => 'about', 'page' => self::aboutPage(app()->getLocale())]),
            'en.developers.platform' => view('pages.developers-platform'),
            'en.blog.index', 'en.docs.index', 'en.knowledge' => view('pages.menu-reading', [
                'section' => ['readingblog' => 'blog', 'readingdocs' => 'docs', 'readinghub' => 'knowledge'][$id],
                'copy' => config('menu-reading.'.app()->getLocale()),
            ]),
            'en.servers.index' => app(ServerShopController::class)->index(request()),
            'en.servers.show' => app(ServerShopController::class)->show($params['slug']),
            'en.parts.index' => app()->call([app(PartsShopController::class), 'index']),
            'en.parts.planner' => app(PartsShopController::class)->planner(),
            'en.parts.category' => app(PartsShopController::class)->category(request(), $params['category']),
            'en.servers.generation' => app(PartsShopController::class)->generation($params['gen']),
            'en.domain.transfer.page' => view('pages.domain-transfer'),
            'en.gpu.card' => app(\App\Http\Controllers\GpuCardController::class)->show($params['card']),
            'en.gpu.app' => app(\App\Http\Controllers\GpuAppController::class)->show($params['app']),
            'en.hub.dns' => app(LookupController::class)->hub('dns', request()),
            'en.hub.network' => app(LookupController::class)->hub('network', request()),
            'en.lookup' => app(LookupController::class)->show($params['type'], request()),
            'en.solution' => app(SolutionController::class)->show($params['slug']),
            'en.solutions.index' => app(SolutionController::class)->index(),
            'en.webtools' => app(WebToolsController::class)->show($params['slug']),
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
