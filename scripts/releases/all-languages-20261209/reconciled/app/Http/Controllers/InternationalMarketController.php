<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ConsoleHost;
use App\Support\InternationalMarket;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class InternationalMarketController extends Controller
{
    public function show(string $marketLocale, string $marketPage): View
    {
        abort_unless(isset(InternationalMarket::PAGES[$marketPage]), 404);

        $sharedPage = InternationalMarket::currentSharedPage();
        $shared = $sharedPage !== null && $sharedPage === ['locale' => $marketLocale, 'page' => $marketPage];
        $sharedHome = $shared && $marketPage === 'home';
        abort_unless($shared || InternationalMarket::isPublished($marketLocale), 404);

        $content = $shared ? [] : InternationalMarket::content($marketLocale);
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
