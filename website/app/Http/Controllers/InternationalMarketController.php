<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ConsoleHost;
use App\Services\Shop\PartFinder;
use App\Support\InternationalMarket;
use App\Support\PublicMenuPages;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class InternationalMarketController extends Controller
{
    public function show(Request $request, string $marketLocale, string $marketPage): View|\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
    {
        $definition = InternationalMarket::pageDefinitions()[$marketPage] ?? null;
        abort_if($definition === null, 404);

        $sharedPage = InternationalMarket::currentSharedPage();
        $shared = $sharedPage !== null && $sharedPage === ['locale' => $marketLocale, 'page' => $marketPage];
        $sharedHome = $shared && $marketPage === 'home';
        abort_unless($shared || InternationalMarket::isPublished($marketLocale), 404);

        abort_unless($shared || isset(InternationalMarket::PAGES[$marketPage]), 404);
        $content = $shared ? [] : InternationalMarket::content($marketLocale);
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

        if ($shared && $marketPage === 'contact') {
            return app(SiteController::class)->contact($request, app(PartFinder::class))
                ->with($market + ['marketFullHome' => true]);
        }

        if ($shared && $marketPage === 'identity') {
            return app(IdentityStorefrontController::class)->home(app(\App\Services\IdentityApi\Catalog::class), $market + ['marketFullHome' => true]);
        }

        if ($shared && isset(PublicMenuPages::definitions()[$marketPage])) {
            if (str_starts_with($definition['catalog'], 'en.urmia.') && UrmiaController::moved()) {
                $local = app(UrmiaController::class);

                return match ($definition['catalog']) {
                    'en.urmia.hub' => $local->hub(),
                    'en.urmia.page' => $local->page($definition['params']['slug']),
                    'en.urmia.city' => $local->city($definition['params']['slug']),
                    default => abort(404),
                };
            }
            $view = PublicMenuPages::render($marketPage);
            if (in_array($definition['catalog'], ['en.parts.category', 'en.servers.index'], true)) {
                $market['marketAlternates'] = $view->getData()['altUrls'];
            }

            return $view->with($market + ['marketFullHome' => true]);
        }

        if ($shared && isset($definition['storage'])) {
            return app(StorageCatalogController::class)->show($definition['storage'])->with($market + ['marketFullHome' => true]);
        }

        if ($shared && isset($definition['iso'])) {
            return app(CountryVpsController::class)->show($definition['iso'])->with($market + ['marketFullHome' => true]);
        }

        if ($shared && isset(InternationalMarket::menuProducts()[$marketPage])) {
            $controller = app(CatalogController::class);
            $view = $definition['category'] === 'hosting'
                ? $controller->hosting($definition['slug'])
                : $controller->show($definition['category'], $definition['slug']);

            return $view->with($market + ['marketFullHome' => true]);
        }

        if ($shared && $marketPage === 'python') {
            return app(CatalogController::class)->hosting('python')->with($market + ['marketFullHome' => true]);
        }

        if ($shared && $marketPage === 'n8n') {
            return app(ManagedN8nController::class)->landing()->with($market + ['marketFullHome' => true]);
        }

        if ($shared && $marketPage === 'community') {
            return app(CommunityPageController::class)->show()->with($market + ['marketFullHome' => true]);
        }

        if ($sharedHome) {
            return app(SiteController::class)->home()->with($market + ['marketFullHome' => true]);
        }

        if ($shared && $marketPage === 'hourly') {
            // The real hourly page, prices in EUR like every non-Persian page.
            return app(HourlyVpsController::class)->show()->with($market + ['marketFullHome' => true]);
        }

        if ($shared && $marketPage === 'gpu') {
            // The real GPU page. Ordering and sign-in hand off to English.
            return app(GpuController::class)->show()->with($market + ['marketFullHome' => true]);
        }

        if ($marketPage === 'gpu') {
            // Pilot routes remain informational, even after an independent
            // paid launch. They never hand off a transactional order link.
            $market['dedicatedCards'] = app(\App\Services\Cloud\RobotGpuPresentation::class)->cards(false);
            $market['dedicatedReviewUrl'] = ConsoleHost::siteUrl(route('en.contact', [], false));
        }

        return view('pages.international-market', $market);
    }

    /** The console cloud store in a pilot language, once that language is open. */
    public function consoleStore(Request $request, string $marketLocale): mixed
    {
        abort_unless(InternationalMarket::currentConsoleStoreLocale() === $marketLocale, 404);

        return app(Account\CloudStoreController::class)->index($request);
    }
}
