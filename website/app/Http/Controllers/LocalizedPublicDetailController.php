<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ConsoleHost;
use App\Support\InternationalMarket;
use App\Support\LocalizedPublicDetails;
use Illuminate\View\View;

final class LocalizedPublicDetailController extends Controller
{
    public function modelpage(string $slug): View|\Illuminate\Http\RedirectResponse
    {
        $locale = app()->getLocale();
        if (InternationalMarket::isSharedHomeLocale($locale) && LocalizedPublicDetails::link($locale, 'ai.model', compact('slug')) === null) {
            $archived = \App\Models\AiModel::where('slug', $slug)->first(['slug', 'status', 'category', 'capabilities']);
            if ($archived && ! \App\Services\Ai\AiModelPage::indexable($archived)
                && InternationalMarket::isSharedPageLocale($locale, 'aimodels')) {
                $category = rawurlencode((string) $archived->category);
                return redirect()->to('/'.$locale.'/ai/models?type='.$category, 302);
            }
        }
        $market = $this->market('ai.model', compact('slug'));

        return app(AiStorefrontController::class)->model($slug)->with($market);
    }

    public function part(string $category, string $slug): View
    {
        $params = compact('category', 'slug');
        $market = $this->market('parts.show', $params);

        return app(PartsShopController::class)->show($category, $slug)->with($market);
    }

    public function server(string $slug): View
    {
        $market = $this->market('servers.show', compact('slug'));

        return app(ServerShopController::class)->show($slug)->with($market);
    }

    public function doc(string $slug): View
    {
        $market = $this->market('docs', compact('slug'));

        return app(DocsController::class)->show($slug)->with($market);
    }

    public function article(string $slug): View
    {
        $market = $this->market('blog', compact('slug'));

        return app(BlogController::class)->show($slug)->with($market);
    }

    private function market(string $routeName, array $params): array
    {
        $locale = app()->getLocale();
        $canonical = LocalizedPublicDetails::link($locale, $routeName, $params);
        abort_if($canonical === null, 404);
        request()->attributes->set(LocalizedPublicDetails::class.'.locale', $locale);

        return [
            'marketLocale' => $locale,
            'marketPage' => 'detail',
            'marketLanguage' => InternationalMarket::LANGUAGES[$locale],
            'marketContent' => [],
            'marketCanonical' => $canonical,
            'marketAlternates' => LocalizedPublicDetails::alternates($routeName, $params),
            'marketCatalogUrl' => ConsoleHost::siteUrl(route('en.'.$routeName, $params, false)),
            'marketLoginUrl' => ConsoleHost::panelUrl(route('en.login', [], false)),
            'marketFullHome' => true,
        ];
    }
}
