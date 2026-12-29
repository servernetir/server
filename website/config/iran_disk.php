<?php

// Per 30 days, whole IRT per provisioned GB, before tax. Zero closes only that SKU.
return [
    'ssd_irt' => env('IRAN_DISK_SSD_IRT', 18900),
    'snapshot_irt' => env('IRAN_DISK_SNAPSHOT_IRT', 18900),
];
