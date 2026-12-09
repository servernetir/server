<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Cloud\ManagedCommunityCatalog;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CommunityStoreController extends Controller
{
    public function __invoke(ManagedCommunityCatalog $catalog): View
    {
        abort_unless(app()->getLocale() === 'fa', 404);

        return view('account.community-store', AccountController::shell('store') + [
            'cards' => $catalog->cards(),
            'requestKey' => Str::random(40),
            'tax' => CloudStoreController::taxPercent(),
        ]);
    }
}
