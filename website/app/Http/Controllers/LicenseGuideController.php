<?php

namespace App\Http\Controllers;

use App\Support\InternationalMarket;
use App\Support\LicenseDirectory;
use App\Support\LocalizedPublicDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

final class LicenseGuideController extends Controller
{
    /** Does not place an order, create a ticket or contact the supplier. */
    public function draft(Request $request): RedirectResponse
    {
        $args = $request->request->all();
        $lang = $args['language'] ?? '';
        $sku = $args['license'] ?? '';
        $term = $args['term'] ?? '';
        $ip = $args['server_ipv4'] ?? '';
        abort_unless(is_string($lang) && isset(LicenseDirectory::urls()[$lang])
            && LicenseDirectory::inquiry($sku, $term) !== null, 422);
        $token = null;
        if ($ip !== '' && $ip !== null) {
            if (!LicenseDirectory::isPublicV4($ip)) {
                return redirect()->to(LicenseDirectory::urls()[$lang].'#builder', 303)
                    ->with('invalid_license_ip', true);
            }
            $token = bin2hex(random_bytes(32));
            abort_unless(Cache::put('license-quote:'.$token.':'.$sku.':'.$term,
                Crypt::encryptString($ip), now()->addMinutes(10)), 503);
        }

        return redirect()->away(LicenseDirectory::ticketUrl($lang, $sku, $term, $token), 303)
            ->withHeaders(['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function show(string $sku): View
    {
        $lang = app()->getLocale();
        if (in_array($lang, InternationalMarket::PILOT_LOCALES, true)) {
            request()->attributes->set(LocalizedPublicDetails::class.'.locale', $lang);
        }

        return LicenseDirectory::page($sku);
    }
}
