<?php

/** Search copy and price-table text for /domains, plus the /servers description. Contains no prices. */
return [
    'domains' => [
        'title' => 'Buy a Domain | Registration & Renewal Prices — ServerNet',
        'description' => 'Search any name and compare current registration and renewal prices for .com, .net, .org and hundreds of other extensions. Manage DNS in your panel.',
        'crumb' => 'Domain registration',
        'prices_title' => 'Domain registration and renewal prices',
        'prices_text' => 'These prices come from the same price book used at checkout. Some extensions are discounted for the first term, so check the renewal cost before you choose.',
        'extension' => 'Extension',
        'register' => 'Registration',
        'renew' => 'Yearly renewal (estimate)',
        'discount' => 'First-term discount',
        'one_year' => '1 year',
        'no_renewal' => 'On request',
        'transfer_link' => 'Transfer a domain to ServerNet',
        'ir_link' => 'Requirements for .ir domains',
        'faq_title' => 'Domain registration questions',
        'faq' => [
            ['Does renewal cost the same as the first year?', 'Not always. Each extension has its own renewal price, which can be higher than the first term. The renewal column shows today’s estimate, and you see the exact amount at checkout.'],
            ['Why are some extensions so cheap in the first year?', 'The registry discount covers the first term only. If you plan to keep the name for several years, compare registration plus renewals rather than the starting price.'],
            ['How do I transfer a domain from another provider?', 'Get the transfer (EPP) code from your current provider, pay for the transfer and enter the code on the domain page. A transfer usually takes 5 to 7 days and includes one year of renewal.'],
            ['Why does a specific name cost more than the table?', 'Registries price some short or popular names as premium. The search result shows the exact price for each name.'],
            ['What do I need for a .ir domain?', 'A .ir domain requires an IRNIC handle, and its price is not in this table. The .ir domain page explains the requirements.'],
        ],
    ],
    'servers' => [
        'description' => 'Compare HP, Dell and other servers by chassis, upgrade path, remote management and compatible parts, then ask for price and delivery time for your build.',
    ],
];
