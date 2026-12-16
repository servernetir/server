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
    'shared_hourly_locales' => [],
    'shared_gpu_locales' => [],
    'shared_contact_locales' => [],
    'shared_community_locales' => ['ru', 'az', 'fr', 'ar'],
    'shared_storage_locales' => explode(',', env('SHARED_STORAGE_LOCALES', '')),
    'shared_countries_locales' => explode(',', env('SHARED_COUNTRY_LOCALES', '')),
    'shared_menu_locales' => [],
    'shared_products_locales' => explode(',', env('SHARED_PRODUCT_LOCALES', '')),
    'shared_python_locales' => [],
    'shared_n8n_locales' => [],

    // Pilot languages that may open the console cloud store
    // (/{locale}/account/cloud-store). Ordering and sign-in stay in English.
    'console_store_locales' => [],

    'home_only_locales' => [],
];
