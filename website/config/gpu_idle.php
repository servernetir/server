<?php

return [
    // Deploy code with no new destructive behavior. Owner-controlled activation
    // follows policy publication, customer notice and production acceptance.
    'enabled' => env('GPU_IDLE_RETENTION_ENABLED', false),
    'enforce' => env('GPU_IDLE_RETENTION_ENFORCE', false),
];
