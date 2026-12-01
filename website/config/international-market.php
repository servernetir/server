<?php

return [
    // A locale goes live only after its public pilot, language review and
    // acceptance tests pass. This does not enable customer/account routes.
    'enabled_locales' => env('INTERNATIONAL_MARKET_LOCALES', ''),

    // Upgrade the enabled, translated pilot home to the real site homepage.
    // This does not publish an otherwise disabled language or an account route.
    'shared_home_locales' => ['ru', 'az', 'fr', 'ar'],

    // Per-language reviewed pages only. Keep new public surfaces unpublished
    // until their content, routing, and release have all been accepted.
    'shared_public_pages' => [],

    // Existing authenticated dashboard only. Does not change Customer::locale.
    'customer_dashboard_locales' => [],

    // Sign-in copy on existing routes only; does not change OTP delivery or account policy.
    'customer_login_locales' => [],

    // International registration copy only. Legal consent remains the English record.
    'customer_registration_locales' => [],
];
