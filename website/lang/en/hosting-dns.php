<?php

return [
    'title' => 'Domain connection',
    'loading' => 'Checking…',
    'loading_note' => 'Comparing the domain nameservers with this hosting server.',
    'current' => 'Current nameservers',
    'expected' => 'Nameservers for this hosting',
    'checked' => 'Last checked',
    'recheck' => 'Check again',
    'whois' => 'Whois for this domain',
    'preserved_note' => 'Your existing domain records and DNS service have been preserved. To move your website, change only the required web records after reviewing the current settings; retain mail and other service records. Correct nameservers alone do not verify that the website points to the new hosting.',
    'preserved_web_ip' => 'Public IP of the new hosting for your website:',
    'states' => [
        'correct' => 'Nameservers are configured correctly',
        'mismatch' => 'Nameservers differ from this hosting',
        'missing' => 'No public DNS nameservers found',
        'unknown' => 'Unable to check right now',
        'unconfigured' => 'Hosting settings need support review',
        'managed' => 'Subdomain managed by ServerNet',
    ],
    'notes' => [
        'correct' => 'The public nameservers match this hosting. This does not verify website availability or SSL.',
        'mismatch' => 'For a direct connection, set the nameservers below at your domain registrar. If you intentionally use Cloudflare or another DNS provider, point its records to your hosting; different nameservers alone do not indicate a broken website. Changes can take up to 48 hours.',
        'missing' => 'Check the domain name and registration, then set the nameservers below at your registrar. DNS changes can take up to 48 hours.',
        'unknown' => 'No valid lookup result was received. This does not mean the settings are wrong. Try again later.',
        'unconfigured' => 'This hosting server does not yet have a complete nameserver configuration. Contact support; do not use another hosting server’s nameservers.',
        'managed' => 'ServerNet manages DNS for this subdomain. You do not need to change the parent domain’s nameservers.',
    ],
];
