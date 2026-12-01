<?php

return [
    'title' => 'Cloud hosting with USDT',
    'description' => 'Use USDT to pay an eligible ServerNet invoice or fund your wallet for supported cloud servers, GPU workloads and AI API usage.',
    'link' => 'How to pay with USDT',
    'breadcrumb' => 'Breadcrumb',
    'products' => 'Choose a service',
    'catalog' => 'Open the service catalogue for current prices, locations, availability and order requirements.',
    'payment' => 'How USDT payments work',
    'networks' => 'Supported USDT networks, when offered on your invoice:',
    'topup' => 'Fund your ServerNet wallet',
    'terms' => 'Terms of service',
    'contact' => 'Contact support',
    'cards' => [
        'cloud' => ['name' => 'Cloud VPS', 'detail' => 'Choose a location and plan for a website, application or long-running workload.', 'cta' => 'View cloud plans and prices'],
        'hourly' => ['name' => 'Hourly VPS', 'detail' => 'Use wallet balance for short builds, test environments and variable workloads. Check the required starting balance before ordering.', 'cta' => 'Check hourly plans'],
        'gpu' => ['name' => 'GPU workloads', 'detail' => 'Review hourly GPU options for inference and compute jobs. Capacity and starting credit are checked during ordering.', 'cta' => 'Check GPU availability'],
        'ai' => ['name' => 'AI API Gateway', 'detail' => 'Fund your wallet for usage-based API billing and check the catalogue for model prices.', 'cta' => 'View AI models and pricing'],
        'domains' => ['name' => 'Domain registration', 'detail' => 'Check live availability and registration prices. Requirements vary by domain extension.', 'cta' => 'Search for a domain'],
        'n8n' => ['name' => 'Managed n8n', 'detail' => 'Compare dedicated automation plans by location and billing period, subject to regional availability.', 'cta' => 'View n8n plans'],
    ],
    'faq' => [
        ['question' => 'When should I pay an invoice or fund my wallet?', 'answer' => 'For an eligible unpaid invoice, choose the USDT option shown at checkout. For a service billed from wallet balance, sign in, create a top-up invoice and select USDT if offered. The credited balance is shown in your account currency.'],
        ['question' => 'How do I send the payment?', 'answer' => 'Use the exact network, destination address and USDT amount shown on the active payment request. Send within its stated time limit and check the invoice for confirmation before sending another transfer.'],
        ['question' => 'Do I need an international card or identity documents?', 'answer' => 'A USDT transfer does not require an international payment card. Account verification, regional eligibility and service-specific requirements still apply. Check the order screen and terms for your service.'],
        ['question' => 'When does my service start?', 'answer' => 'Check the order status in your account after payment confirmation. Delivery depends on the service, confirmed capacity and completion of any required checks.'],
    ],
];
