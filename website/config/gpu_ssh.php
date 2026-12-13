<?php

return [
    // Explicit service allowlist, host verification and a separate request-signing public key.
    'services' => env('GPU_SSH_PILOT_SERVICES', ''),
    'host' => env('GPU_SSH_HOST', ''),
    'port' => env('GPU_SSH_PORT', ''),
    'host_pin' => env('GPU_SSH_HOST_PIN', ''),
    'broker_verify_key' => env('GPU_SSH_VERIFY_KEY', ''),
];
