<?php

namespace App\Http\Controllers;

use App\Services\Cloud\ManagedCommunityCatalog;
use App\Support\InternationalMarket;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

final class CommunityPageController extends Controller
{
    /** Render the same informational storefront in the current public locale. */
    public function show(): View
    {
        // Browse-only localization does not open a new checkout or sales policy.
        $canOrder = config('community.sales_enabled', false) && Route::has('account.community.store')
            && class_exists(ManagedCommunityCatalog::class);
        $plans = $canOrder ? app(ManagedCommunityCatalog::class)->cards() : [];
        $altUrls = InternationalMarket::sharedPageAlternateUrls('community');

        return view('pages.community', compact('plans', 'altUrls'));
    }
}
