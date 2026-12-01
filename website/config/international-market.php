<?php

return [
    // A locale goes live only after its public pilot, language review and
    // acceptance tests pass. This does not enable customer/account routes.
    'enabled_locales' => env('INTERNATIONAL_MARKET_LOCALES', ''),

    // Upgrade a requested or explicitly home-only language to the real
    // homepage after its native content passes acceptance.
    'shared_home_locales' => ['ru', 'az', 'fr', 'ar'],

    // Optional separate approval for complete homepages whose service pilots
    // are not yet ready. Never enables any other public or account route.
    'home_only_locales' => [],
];
