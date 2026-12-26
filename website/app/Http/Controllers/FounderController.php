<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

final class FounderController
{
    public const EXTRA = ['ru', 'az', 'fr', 'ar'];

    public function __invoke(): View
    {
        if (is_file(base_path('routes/international-market.php'))) {
            return view('pages.founder');
        }

        $links = [];
        foreach (['fa', 'en', 'tr', ...self::EXTRA] as $code) {
            $links[$code] = route(($code === 'fa' ? '' : $code.'.').'founder');
        }
        $data = ['altUrls' => $links, 'founderLinks' => $links];
        if (in_array(app()->getLocale(), self::EXTRA, true)) {
            $data['founderLayout'] = 'layouts.founder';
        }

        return view('pages.founder', $data);
    }
}
