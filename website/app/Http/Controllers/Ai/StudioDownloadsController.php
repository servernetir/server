<?php

namespace App\Http\Controllers\Ai;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ConsoleHost;
use App\Services\Studio\StudioAuthorization;
use App\Services\Studio\StudioDownloads;
use App\Support\InternationalMarket;
use App\Support\LocalizedPublicDetails;
use Illuminate\Support\Facades\Route;

final class StudioDownloadsController extends Controller
{
    public static function link(string $language, mixed $params = []): ?string
    {
        $pilot = in_array($language, InternationalMarket::PILOT_LOCALES, true);
        $prefix = $pilot ? InternationalMarket::routeNamePrefix($language)
            : (['fa' => '', 'en' => 'en.', 'tr' => 'tr.'][$language] ?? null);
        if ($prefix === null || ! Route::has($prefix.'studio.download')
            || ($pilot && ! InternationalMarket::isSharedHomeLocale($language))
            || ! trans()->hasForLocale('studio_download.title', $language)
            || ! trans()->hasForLocale('studio_download.install_web', $language)) {
            return null;
        }

        return ConsoleHost::siteUrl(route($prefix.'studio.download', $params, false));
    }

    public function __invoke(StudioDownloads $downloads, StudioAuthorization $authorization)
    {
        $locale = app()->getLocale();
        $links = [];
        foreach (['fa', 'en', 'tr', ...InternationalMarket::PILOT_LOCALES] as $code) {
            if ($link = self::link($code)) {
                $links[$code] = $link;
            }
        }
        abort_unless(isset($links[$locale]), 404);

        $market = [];
        if (in_array($locale, InternationalMarket::PILOT_LOCALES, true)) {
            request()->attributes->set(LocalizedPublicDetails::class.'.locale', $locale);
            $market = [
                'marketLocale' => $locale, 'marketLanguage' => InternationalMarket::LANGUAGES[$locale],
                'marketContent' => [], 'marketFullHome' => true, 'marketPage' => 'studio-download',
                'marketCanonical' => $links[$locale], 'marketAlternates' => $links,
            ];
        }

        return response()->view('studio.download', $market + [
            'guideLanguageUrls' => $links,
            'altUrls' => $links,
            'release' => $downloads->release(),
            'preview' => $downloads->previews(),
            'studioAvailable' => $authorization->configured(),
        ], 200, ['Cache-Control' => 'no-store']);
    }
}
