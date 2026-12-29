<?php

// Whole IRT for 720 hours, before VAT. A zero rate closes the SKU.
return [
    'objects_irt' => env('IRAN_EDGE_OBJECTS_IRT', 149_000),
    'objects_region' => 'ir-thr-at1',
    'capacity_bytes' => 25_000_000_000,
    'egress_bytes' => 25_000_000_000,
    'max_file_bytes' => 33_554_432,
    'cdn_irt' => env('IRAN_EDGE_CDN_IRT', 3_600_000),
    'cdn_max_cost_irt' => 3_000_000,
    'cdn_enabled' => env('IRAN_EDGE_CDN_ENABLED', false) === true,
    'cdn_alias' => 'cdn-ir.servernet.cloud',
    'cdn_dynamic' => true,
    'cdn_glue' => [],
];
