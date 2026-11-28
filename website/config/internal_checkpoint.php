<?php

// Intentionally disabled until an exact operator-approved maintenance scope is
// configured. Never copy scopes or operation IDs between environments.
return [
    'enabled' => env('INTERNAL_CHECKPOINT_ENABLED', false) === true,
    'operation' => (string) env('INTERNAL_CHECKPOINT_OPERATION', ''),
    'service_id' => (int) env('INTERNAL_CHECKPOINT_SERVICE_ID', 0),
    'owner_id' => (int) env('INTERNAL_CHECKPOINT_OWNER_ID', 0),
    'provider_ref' => (string) env('INTERNAL_CHECKPOINT_PROVIDER_REF', ''),
    'ipv4' => (string) env('INTERNAL_CHECKPOINT_IPV4', ''),
    'disk_gb' => (int) env('INTERNAL_CHECKPOINT_DISK_GB', 0),
    'max_monthly_micro' => (int) env('INTERNAL_CHECKPOINT_MAX_MONTHLY_MICRO_EUR', 0),
    'not_before' => (int) env('INTERNAL_CHECKPOINT_NOT_BEFORE', 0),
    'expires_at' => (int) env('INTERNAL_CHECKPOINT_EXPIRES_AT', 0),
];
