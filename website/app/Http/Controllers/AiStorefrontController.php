<?php

namespace App\Http\Controllers;

use App\Models\AiModel;
use App\Services\Ai\AiAvailability;
use App\Services\Ai\AiModelPage;
use App\Support\InternationalMarket;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

class AiStorefrontController extends Controller
{
    // The shared landing also includes the navigation, featured chat cards,
    // comparison tray, browser controls and practical guide. Deeper product
    // routes are deliberately not enabled by this copy check.
    private const HOME_TRANSLATIONS = [
        'ai' => [
            'title', 'desc', 'catalog', 'start', 'docs', 'pending', 'ready', 'deprecated',
            'status_note', 'price', 'input', 'output', 'prices_pending', 'tokens', 'key_safety',
            'curl', 'retries', 'faq', 'q1', 'a1', 'q2', 'a2', 'q3', 'a3',
        ],
        'ai_experience' => [
            'workspace', 'compare', 'pick', 'picked', 'compare_open', 'compare_clear', 'compare_limit',
            'compare_count', 'see_model', 'hero_label', 'hero_title', 'hero_lead', 'hero_browse',
            'hero_compare', 'models_label', 'categories_label', 'one_key', 'how_label', 'how_title',
            'how_lead', 'steps', 'your_app', 'gateway', 'choose_route', 'api_route',
            'selection_title', 'selection_lead', 'selection', 'featured', 'featured_note', 'estimator',
            'estimate_invalid', 'copy', 'copied', 'copy_failed', 'quickstart', 'quickstart_note',
            'ready_count', 'start_title', 'start_text',
        ],
        'ai_model' => ['gateway_window'],
        'ai_studio' => ['heading', 'name', 'description', 'download', 'api_name', 'api_description'],
        'studio_download' => ['install_web', 'web_guide', 'web_landing', 'soon', 'preview_page'],
        'home_discovery' => ['services.studio.cta'],
        'search-growth' => ['ai', 'curl_note'],
    ];

    public static function hasLocalizedHomeCopy(string $locale): bool
    {
        if (! in_array($locale, InternationalMarket::PILOT_LOCALES, true)) {
            return false;
        }

        $groups = self::HOME_TRANSLATIONS;
        $groups['ai'] = [...$groups['ai'], ...AiModel::CATEGORIES];
        foreach ($groups as $group => $keys) {
            foreach ($keys as $leaf) {
                $key = $group.'.'.$leaf;
                $copy = Lang::get($key, [], $locale, fallback: false);
                $source = Lang::get($key, [], 'en', fallback: false);
                if ($copy === $key || $source === $key || ! self::matchesHomeTranslation($source, $copy)) {
                    return false;
                }
            }
        }

        foreach (['start_label', 'catalogue_label', 'developer_label', 'english_handoff'] as $leaf) {
            $key = 'ai-landing.'.$leaf;
            $value = Lang::get($key, [], $locale, fallback: false);
            if (! is_string($value) || trim($value) === '' || $value === $key) {
                return false;
            }
        }

        return true;
    }

    private static function matchesHomeTranslation(mixed $source, mixed $copy): bool
    {
        if (is_array($source)) {
            if (! is_array($copy) || $source === []) {
                return false;
            }
            $source = Arr::dot($source);
            $copy = Arr::dot($copy);
            if (array_diff_key($source, $copy) !== [] || array_diff_key($copy, $source) !== []) {
                return false;
            }
            foreach ($source as $key => $value) {
                if (preg_match('~(?:^|\.)(?:route|fragment|slug|location)$~D', $key)
                    ? $copy[$key] !== $value
                    : ! self::matchesHomeTranslation($value, $copy[$key])) {
                    return false;
                }
            }

            return true;
        }

        if (! is_string($source) || ! is_string($copy) || trim($copy) === '') {
            return false;
        }

        preg_match_all('~:[A-Za-z][A-Za-z0-9_]*~', $source, $expected);
        preg_match_all('~:[A-Za-z][A-Za-z0-9_]*~', $copy, $translated);
        sort($expected[0]);
        sort($translated[0]);

        return $expected[0] === $translated[0];
    }

    public function home()
    {
        $models = AiModel::with('provider')->where('category', 'chat')->where('status', 'active')->orderByDesc('context_tokens')->limit(6)->get();
        return view('pages.ai.home', ['models' => $this->cards($models), 'count' => AiModel::count(),
            'categories' => $this->categories()]);
    }

    public function models(Request $request)
    {
        $query = AiModel::with(['provider', 'activeUnitPrices'])->orderBy('name');
        $rawSearch = $request->query('q', '');
        $rawCategory = $request->query('type', '');
        abort_unless(is_string($rawSearch) && is_string($rawCategory), 400);
        $search = mb_substr(trim($rawSearch), 0, 100);
        $category = $rawCategory;
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('vendor', 'like', '%'.addcslashes($search, '%_\\').'%'));
        }
        if (in_array($category, AiModel::CATEGORIES, true)) {
            $query->where('category', $category);
        }
        $routing = app(\App\Services\Ai\AiProviderRouting::class);
        if ($routing->enabled()) {
            $catalogue = $routing->publicCatalogue($query->get());
            $current = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
            $page = new \Illuminate\Pagination\LengthAwarePaginator($catalogue->forPage($current, 24)->values(),
                $catalogue->count(), 24, $current, ['path' => $request->url(), 'query' => $request->query()]);
        } else {
            $page = $query->paginate(24)->withQueryString();
        }
        $categories = $this->categories();
        $categoryPage = $search === '' && in_array($category, $categories, true) && $page->isNotEmpty();
        $canonicalParams = $categoryPage ? ['type' => $category] : [];
        if ($page->currentPage() > 1) {
            $canonicalParams['page'] = $page->currentPage();
        }
        $altUrls = [];
        foreach (\App\Providers\AppServiceProvider::LOCALES as $locale => $prefix) {
            $altUrls[$locale] = route($prefix.'ai.models', $canonicalParams);
        }
        return view('pages.ai.models', ['models' => $this->cards($page->getCollection()), 'page' => $page,
            'search' => $search, 'category' => $category, 'altUrls' => $altUrls,
            'canonical' => lroute('ai.models', $canonicalParams), 'categoryPage' => $categoryPage,
            'categories' => $categories]);
    }

    public function model(string $slug)
    {
        $model = AiModel::with('provider')->where('slug', $slug)->firstOrFail();
        $state = app(AiAvailability::class)->inspect($model);
        $related = AiModel::with('provider')->where('category', $model->category)->whereKeyNot($model->id)
            ->where('status', 'active')->whereNull('suspended_at')
            ->orderByRaw('case when vendor = ? then 0 else 1 end', [$model->vendor])
            ->orderByRaw('ABS(CAST(context_tokens AS DECIMAL(20,0)) - ?)', [$model->context_tokens])->orderBy('name')->limit(6)->get();
        $relatedCards = $this->cards($related);
        $nativeTask = $state['quote']?->native['task'] ?? null;
        $candidates = $relatedCards->filter(fn ($card) => $nativeTask !== null
            ? ($card['state']['quote']?->native['task'] ?? null) === $nativeTask
            : in_array($model->category, ['chat', 'embedding', 'rerank'], true));
        return view('pages.ai.model', ['model' => $model, 'state' => $state,
            'seo' => app(AiModelPage::class)->build($model, $state), 'related' => $relatedCards,
            'comparisonSlugs' => implode(',', [$model->slug, ...$candidates->take(2)->pluck('model.slug')->all()])]);
    }


    /** Public comparison, using the same availability and quote contracts as model pages. */
    public function compare(Request $request)
    {
        $raw = $request->query('models', '');
        abort_unless(is_string($raw) && strlen($raw) <= 600, 400);
        $slugs = $raw === '' ? [] : array_values(array_unique(explode(',', $raw)));
        abort_if(count($slugs) > 3 || collect($slugs)->contains(fn ($slug) => ! preg_match('/^[a-zA-Z0-9_.-]{1,190}$/', $slug)), 400);
        $custom = $slugs !== [];
        $query = AiModel::with('provider');
        $selected = $custom ? $query->whereIn('slug', $slugs)->get()->sortBy(fn ($m) => array_search($m->slug, $slugs, true))->values()
            : $query->where('category', 'chat')->where('status', 'active')->whereNull('suspended_at')->orderByDesc('context_tokens')->orderBy('slug')->limit(3)->get();
        abort_if($custom && $selected->count() !== count($slugs), 404);
        $models = $this->cards($selected)->map(fn ($card) => $card + [
            'seo' => app(AiModelPage::class)->build($card['model'], $card['state']),
        ]);
        $altUrls = [];
        foreach (\App\Providers\AppServiceProvider::LOCALES as $locale => $prefix) {
            $altUrls[$locale] = route($prefix.'ai.compare', $custom ? ['models' => implode(',', $slugs)] : []);
        }
        return view('pages.ai.compare', compact('models', 'custom', 'altUrls'));
    }

    public function docs()
    {
        $model = AiModel::where('category', 'chat')->where('status', 'active')->orderBy('name')->first();
        return view('pages.ai.docs', ['exampleModel' => $model?->slug ?? 'MODEL_FROM_V1_MODELS']);
    }

    private function cards($models)
    {
        return $models->map(fn ($m) => ['model' => $m, 'state' => app(AiAvailability::class)->inspect($m)]);
    }

    private function categories(): array
    {
        $present = AiModel::where('status', 'active')->distinct()->pluck('category')->all();

        return array_values(array_intersect(AiModel::CATEGORIES, $present));
    }
}
