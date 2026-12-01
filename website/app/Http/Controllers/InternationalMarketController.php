<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ConsoleHost;
use App\Support\InternationalMarket;
use App\Support\PublicPageParity;
use Illuminate\View\View;

final class InternationalMarketController extends Controller
{
    public function showInformation(string $marketLocale, string $marketPage): View
    {
        abort_unless(PublicPageParity::isReady($marketLocale, $marketPage), 404);

        $site = app(SiteController::class);
        $view = match ($marketPage) {
            'knowledge' => $site->knowledge(),
            'domains' => app(DomainSearchController::class)->page(),
            'domain-transfer' => view('pages.domain-transfer'),
            default => $site->page(PublicPageParity::INFORMATION_PAGES[$marketPage]['content']),
        };

        return $view->with([
            'marketLocale' => $marketLocale,
            'marketPage' => $marketPage,
            'marketLanguage' => InternationalMarket::LANGUAGES[$marketLocale],
            'marketContent' => InternationalMarket::content($marketLocale),
            'marketCanonical' => PublicPageParity::url($marketLocale, $marketPage),
            'marketAlternates' => PublicPageParity::currentEquivalents(),
            'marketFullPage' => true,
        ]);
    }

    public function show(string $marketLocale, string $marketPage): View
    {
        $sharedHome = $marketPage === 'home' && InternationalMarket::isSharedHomeLocale($marketLocale);
        abort_unless(isset(InternationalMarket::PAGES[$marketPage])
            && ($sharedHome || InternationalMarket::isPublished($marketLocale)), 404);

        $content = InternationalMarket::isPublished($marketLocale)
            ? InternationalMarket::content($marketLocale) : [];
        $definition = InternationalMarket::PAGES[$marketPage];
        $canonical = InternationalMarket::url($marketLocale, $marketPage);

        $market = [
            'marketLocale' => $marketLocale,
            'marketPage' => $marketPage,
            'marketLanguage' => InternationalMarket::LANGUAGES[$marketLocale],
            'marketContent' => $content,
            'marketCanonical' => $canonical,
            'marketAlternates' => InternationalMarket::alternateUrls($marketPage, $marketLocale),
            'marketCatalogUrl' => ConsoleHost::siteUrl(route($definition['catalog'], $definition['params'], false)),
            'marketLoginUrl' => ConsoleHost::panelUrl(route('en.login', [], false)),
        ];

        if ($sharedHome && InternationalMarket::currentSharedHomeLocale() === $marketLocale) {
            return app(SiteController::class)->home()->with($market + ['marketFullHome' => true]);
        }

        if (isset(PublicPageParity::PRODUCTS[$marketPage]) && PublicPageParity::isReady($marketLocale, $marketPage)) {
            $market['marketAlternates'] = PublicPageParity::currentEquivalents();
            $view = match ($marketPage) {
                'vps' => app(CloudCatalogController::class)->index(),
                'hourly' => app(HourlyVpsController::class)->show(),
                'n8n' => app(ManagedN8nController::class)->landing(),
                'gpu' => app(GpuController::class)->show(),
                'ai' => app(AiStorefrontController::class)->home(),
            };

            return $view->with($market + ['marketFullPage' => true]);
        }

        return view('pages.international-market', $market);
    }
}
