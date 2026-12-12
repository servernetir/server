<?php
// Supply server-side route assignments via the private JSON policy file. No public defaults.
return [
    'key'=>env('VERIFY_AWS_KEY'), 'secret'=>env('VERIFY_AWS_SECRET'),
    'region'=>'us-east-1', 'policy'=>storage_path('app/private/verify-routes.json'),
    'markup_bps'=>(int)env('VERIFY_MARKUP_BPS',2500),
    'rate_date'=>'2026-12-12', 'review_after'=>'2027-01-01',
    'notify'=>'0.045', 'wa_transport'=>'0.005',
    // International mobile prefixes only. One SMS segment, or a standard authentication template.
    'rates'=>[
        'DE'=>['49','0.10719','0.04148473434154859'],
        'FR'=>['33','0.07401','0.022628223974704129'],
        'GB'=>['44','0.05000','0.01658689765027644'],
        'IT'=>['39','0.08000','0.02260764725016589'],
    ],
];
