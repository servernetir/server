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
    // Full product pages a pilot language renders from the real site once its
    // homepage is shared and the page dictionaries are complete. The compact
    // pilot guide for that page is then replaced, never shown beside it.
    'shared_hourly_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_gpu_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_vps_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_ai_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_contact_locales' => ['ru', 'az', 'fr', 'ar'],

    // Pilot languages that may open the console cloud store
    // (/{locale}/account/cloud-store). Ordering and sign-in stay in English.
    'shared_storage_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_countries_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_menu_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_products_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_n8n_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_python_locales' => ['ru', 'az', 'fr', 'ar'],

    'console_store_locales' => ['ru', 'az', 'fr', 'ar'],

    'home_only_locales' => ['fr', 'ar'],
];
