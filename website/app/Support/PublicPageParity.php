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
        'knowledge' => ['path' => '/knowledge', 'content' => 'knowledge'],
        'domains' => ['path' => '/domains', 'route' => 'domain.search'],
        'domain-transfer' => ['path' => '/domains/transfer', 'route' => 'domain.transfer.page'],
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
        return self::PRODUCTS[$page] ?? self::INFORMATION_PAGES[$page]['route'] ?? $page;
    }

    public static function existingParameters(string $page): array
    {
        return $page === 'n8n' ? ['location' => 'n8n'] : [];
    }

    public static function fromExistingRoute(string $route, array $params = []): ?string
    {
        foreach (self::INFORMATION_PAGES as $page => $definition) {
            if (($definition['route'] ?? $page) === $route) {
                return $page;
            }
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
        if ($page === 'knowledge') {
            return self::knowledgeReady($locale);
        }
        if ($page === 'domains' || $page === 'domain-transfer') {
            return self::domainsReady($locale, $page);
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

    private static function domainsReady(string $locale, string $page): bool
    {
        if ($page === 'domain-transfer') {
            $copy = require resource_path('content/domain-transfer.php');
            $source = array_map(static fn (array $value) => $value['en'] ?? null, $copy);
            $source += ['domain_placeholder' => 'example.com'];

            return self::matchesDictionary($source, Lang::get('domains-public.transfer', [], $locale, fallback: false));
        }

        $keys = [
            'dsr_title', 'dsr_meta_desc', 'dsr_taken_note', 'dsr_taken_pill', 'dsr_fx_unavailable', 'dsr_no_price',
            'dsr_not_orderable_pill', 'dsr_premium_note', 'dsr_free_note', 'dsr_premium_pill', 'dsr_free_pill',
            'dsr_unchecked_pill', 'dsr_unchecked_note', 'dsr_unsupported_pill', 'dsr_unsupported_note',
            'dsr_no_price_pill', 'dsr_lookup_failed', 'dsr_price_unit', 'dsr_register_btn', 'dsr_err_empty',
            'dsr_err_conn', 'dsr_count', 'dsr_f_all_hidden', 'dsr_input_ph', 'dsr_search_btn', 'dsr_sort_best',
            'pt_sort_cheap', 'pt_sort_dear', 'dsr_sort_tld', 'dsr_f_hide_taken', 'dsr_f_hide_premium',
            'dsr_f_hide_unorderable', 'pt_plan', 'dsr_th_state', 'pt_price', 'dsr_more', 'dsr_explore',
            'orbit_tagline', 'console_handoff',
        ];

        return self::matchesDictionary(array_fill_keys($keys, 'text'), Lang::get('domains-public.search', [], $locale, fallback: false))
            && self::matchesDictionary(
                Lang::get('domain-discovery', [], 'en', fallback: false),
                Lang::get('domain-discovery', [], $locale, fallback: false),
            );
    }

    private static function knowledgeReady(string $locale): bool
    {
        // Do not claim parity for live events that do not have reviewed translations.
        if (config('knowledge.webinars', []) || config('knowledge.learning', [])) {
            return false;
        }
        $copy = Lang::get('knowledge-public', [], $locale, fallback: false);
        if (! is_array($copy)) {
            return false;
        }
        $required = ['kb_title', 'kb_h1a', 'kb_h1b', 'hub_intro', 'search_visible', 'kb_blog_title',
            'kb_blog_sub', 'kb_min', 'kb_read', 'bl_all', 'kb_docs_title', 'docs_intro', 'kb_articles',
            'kb_dev_badge', 'kb_dev_title', 'dev_intro', 'kb_dev_cta', 'article_handoff',
            'archive_title', 'archive_intro', 'archive_link', 'docs_count', 'menu.blog', 'menu.docs'];
        foreach (array_keys((array) config('docs.sections', [])) as $section) {
            $required[] = 'doc_sections.'.$section.'.t';
            $required[] = 'doc_sections.'.$section.'.d';
        }
        foreach ($required as $key) {
            $value = Arr::get($copy, $key);
            if (! is_string($value) || trim($value) === '') {
                return false;
            }
        }

        return true;
    }

    private static function gpuReady(string $locale): bool
    {
        $source = Lang::get('gpu', [], 'en', fallback: false);
        $ui = Lang::get('ui', [], 'en', fallback: false);
        $guide = Lang::get('search-growth.gpu', [], 'en', fallback: false);
        if (! is_array($source) || ! is_array($ui) || ! is_array($guide)
            || ! is_array($guide['cards'] ?? null) || count($guide['cards']) !== 3) {
            return false;
        }
        unset($source['intent_expired'], $source['resuming'], $source['resume_note']);

        $keys = [
            'cvb_gpu_app_title', 'gpu_app_sales_paused', 'gpu_apps_d', 'gpu_apps_t', 'gpu_cards_n',
            'gpu_chip1', 'gpu_chip3', 'gpu_cta', 'gpu_empty_d', 'gpu_empty_t', 'gpu_from', 'gpu_h1',
            'gpu_hourly_d', 'gpu_hourly_t', 'gpu_how_t', 'gpu_jupyter_sales_paused', 'gpu_lead',
            'gpu_meta_d', 'gpu_meta_d_nop', 'gpu_meta_t', 'gpu_min_credit', 'gpu_per_day', 'gpu_per_hour',
            'gpu_pick_d', 'gpu_pick_t', 'gpu_spec_cpu', 'gpu_spec_disk', 'gpu_spec_ram', 'gpu_ssh_d',
            'gpu_ssh_t', 'gpu_total', 'gpu_units_d', 'gpu_use1_d', 'gpu_use1_t', 'gpu_use2_d', 'gpu_use2_t',
            'gpu_use3_d', 'gpu_use3_t', 'gpu_warn_d', 'gpu_warn_t', 'gpu_app_llm_d', 'gpu_app_img_d', 'gpu_app_nb_d',
        ];
        foreach ([1, 2, 3] as $step) {
            $keys[] = 'gpu_how'.$step.'_t';
            $keys[] = 'gpu_how'.$step.'_d';
        }
        $source += array_intersect_key($ui, array_flip($keys));

        $guideCards = array_map(static fn (array $card): array => array_intersect_key($card, array_flip(['title', 'text', 'link'])), $guide['cards']);
        $source['practical'] = $guide;
        $source['practical']['cards'] = array_combine(['comfyui', 'jupyter', 'ai'], $guideCards);
        $copy = Lang::get('gpu-public', [], $locale, fallback: false);
        if (! self::matchesDictionary($source, $copy) || ! is_array($copy['practical']['cards'] ?? null)
            || array_keys($copy['practical']['cards']) !== ['comfyui', 'jupyter', 'ai']) {
            return false;
        }

        $required = ['name_example', 'spec_gb', 'related_label', 'related_heading', 'english_link',
            'decision.title', 'decision.memory_title', 'decision.memory_text', 'decision.work_title',
            'decision.work_text', 'decision.save_text', 'decision.route_title', 'decision.route_text',
            'decision.models_link', 'decision.docs_link', 'decision.vps_link', 'decision.jupyter_link', 'decision.comfyui_link',
            'visual.horizon', 'visual.art_brand', 'visual.art_compute', 'visual.language', 'visual.vision',
            'visual.notebooks', 'visual.art_caption', 'visual.ai_ml'];
        foreach ($required as $key) {
            $text = Arr::get($copy, $key);
            if (! is_string($text) || trim($text) === '') {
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
