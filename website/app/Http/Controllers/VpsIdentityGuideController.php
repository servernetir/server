<?php

namespace App\Http\Controllers;

use App\Support\ComputeGuide;
use App\Support\InternationalMarket;
use App\Support\LocalizedPublicDetails;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/** Editorial information only. Never decides whether an account may purchase. */
final class VpsIdentityGuideController extends Controller
{
    private const LOCALES = ['en', 'tr', ...InternationalMarket::PILOT_LOCALES];

    public static function link(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        if (! in_array($locale, self::LOCALES, true)
            || ! Route::has($locale.'.vps.identity')
            || ! is_file(lang_path($locale.'/vps-identity.php'))
            || (in_array($locale, InternationalMarket::PILOT_LOCALES, true)
                && ! InternationalMarket::isSharedHomeLocale($locale))) {
            return null;
        }

        return route($locale.'.vps.identity');
    }

    /** Keep canonical, switcher, sitemap and discovery links in sync. */
    public static function alternates(): array
    {
        $links = [];
        foreach (self::LOCALES as $language) {
            if ($href = self::link($language)) {
                $links[$language] = $href;
            }
        }

        return $links;
    }

    public function show(): View
    {
        $locale = app()->getLocale();
        $links = self::alternates();
        abort_unless(isset($links[$locale]), 404);
        if (in_array($locale, InternationalMarket::PILOT_LOCALES, true)) {
            request()->attributes->set(LocalizedPublicDetails::class.'.locale', $locale);
        }

        return view('pages.vps-identity', [
            'identityCopy' => trans('vps-identity'),
            'pageUrl' => $links[$locale],
            'altUrls' => $links,
            'guideLanguageUrls' => $links,
            'regions' => ComputeGuide::regions(),
            'paymentGuide' => ComputeGuide::cryptoUrl(),
        ]);
    }
}
