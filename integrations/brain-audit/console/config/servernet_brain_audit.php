<?php

// Deliberately unset by default. Supply production values outside Git.
return [
    'sha256' => env('SERVERNET_BRAIN_AUDIT_TOKEN_SHA256'),
    'host' => env('SERVERNET_BRAIN_AUDIT_HOST'),
    'first_date' => env('SERVERNET_BRAIN_AUDIT_FIRST_DATE'),
    'proxmox_target' => env('SERVERNET_BRAIN_AUDIT_PROXMOX_TARGET'),
    'application_target' => env('SERVERNET_BRAIN_AUDIT_APPLICATION_TARGET'),
];
