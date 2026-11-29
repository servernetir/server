<?php

return [
    // Installed migrations, a locked transport and a dedicated VAPID key pair
    // are prerequisites. Deployment alone must never enroll or send to anyone.
    'enabled' => (bool) env('BROWSER_PUSH_ENABLED', false),
    'public_enabled' => (bool) env('BROWSER_PUSH_PUBLIC_ENABLED', false),
    'pilot_customer_ids' => env('BROWSER_PUSH_PILOT_CUSTOMER_IDS', ''),
    'public_key' => env('BROWSER_PUSH_VAPID_PUBLIC_KEY', ''),
    'private_key' => env('BROWSER_PUSH_VAPID_PRIVATE_KEY', ''),
    'subject' => env('BROWSER_PUSH_VAPID_SUBJECT', 'mailto:info@servernet.cloud'),
    'max_devices' => 10,
    'consent_days' => 365,
    'delivery_hours' => 24,
    'retention_days' => 30,
];
