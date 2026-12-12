<?php

return [
    'sales_enabled' => env('COMMUNITY_SALES_ENABLED', false),
    // Public, memorable hostnames reserved exclusively for managed Fluxer instances.
    'public_domain' => env('COMMUNITY_PUBLIC_DOMAIN', 'servernet.cloud'),
    'plan_ids' => array_values(array_filter(array_map('intval', explode(',', (string) env('COMMUNITY_PLAN_IDS', ''))))),
    'template_vmid' => (int) env('COMMUNITY_TEMPLATE_VMID', 0),
    'release_version' => env('COMMUNITY_RELEASE_VERSION', ''),
    'media_hook' => env('COMMUNITY_MEDIA_HOOK', ''),
    'media_public_ip' => env('COMMUNITY_MEDIA_PUBLIC_IP', ''),
    'media_port_base' => (int) env('COMMUNITY_MEDIA_PORT_BASE', 0),
    'private_subnet' => env('COMMUNITY_PRIVATE_SUBNET', ''),
];
