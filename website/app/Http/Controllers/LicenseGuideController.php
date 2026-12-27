<?php

namespace App\Http\Controllers;

use App\Support\InternationalMarket;
use App\Support\LicenseDirectory;
use App\Support\LocalizedPublicDetails;
use Illuminate\View\View;

final class LicenseGuideController extends Controller
{
    public function show(string $sku): View
    {
        $lang = app()->getLocale();
        if (in_array($lang, InternationalMarket::PILOT_LOCALES, true)) {
            request()->attributes->set(LocalizedPublicDetails::class.'.locale', $lang);
        }

        return LicenseDirectory::page($sku);
    }
}
