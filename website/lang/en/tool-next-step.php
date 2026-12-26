<?php

return [
    'label' => 'Your next project with ServerNet',
    'service_information' => 'Service information before you order',
    'status' => 'Service status',
    'sla' => 'Service level agreement',
    'domain' => [
        'title' => 'Choose a domain for your website or links',
        'description' => 'Search for a domain name and check registration pricing before ordering. This tool is free and does not require a domain purchase.',
        'action' => 'Search domains',
    ],
    'vps' => [
        'title' => 'From checking code to running your application',
        'description' => 'Compare hourly VPS plans, locations and starting costs for an application or test environment.',
        'action' => 'Compare hourly servers',
    ],
    'hosting' => [
        'title' => 'The next step in publishing your website',
        'description' => 'Once your website files and settings are ready, explore Linux hosting features and plan pricing.',
        'action' => 'Explore Linux hosting',
    ],
    'project' => [
        'title' => 'Free tools and hosting for your projects',
        'description' => 'ServerNet also provides website hosting alongside these everyday tools. If you are building a website, explore the plans and features.',
        'action' => 'View hosting plans',
    ],
    'after_calculation' => 'After the calculation',
    'calendar' => [
        'title' => 'Need a reminder before a deadline?',
        'description' => 'A calendar alert works for one date. For a list of renewals, run a daily n8n workflow in your local time zone and flag dates that are seven days away.',
        'action' => 'Explore n8n hosting',
        'related' => 'How to automate tasks with n8n',
    ],
    'birthday' => [
        'title' => 'How many days until the next birthday?',
        'description' => 'Compare today with the next birthday. A yearly reminder only needs the month and day. You can leave out the birth year.',
        'action' => 'Count days between dates',
    ],
    'latency' => [
        'title' => 'Which region works best for your users?',
        'description' => 'Repeat the test from your users’ network at different times of day. If two regions have similar latency, compare actual app response times. Ping alone cannot predict download speed.',
        'action' => 'Compare hourly VPS regions',
        'related' => 'Calculate hourly and monthly costs',
    ],
    'payload' => [
        'title' => 'Where will your API run after you validate the JSON?',
        'description' => 'For a Python web app, check which runtime versions the host supports. If you need a persistent worker or custom system packages, compare a VPS with shared hosting.',
        'action' => 'Explore VPS options for an API',
        'related' => 'Check Python hosting features',
    ],
    'compute' => [
        'title' => 'Compare a short run with a full month',
        'description' => 'For a six-hour job, multiply the hourly rate by six. Match memory and traffic allowances, then check whether keeping a stopped server incurs a charge.',
        'action' => 'Compare cloud server plans',
        'related' => 'Hourly and monthly billing explained',
    ],
    'render' => [
        'title' => 'What does one ComfyUI image cost?',
        'description' => 'A 12-minute batch uses one fifth of an hour of runtime. Include model loading time, divide the cost by the image count and check VRAM before choosing a GPU.',
        'action' => 'Check GPU memory and rates',
        'related' => 'Run ComfyUI on an hourly GPU',
    ],
    'tokens' => [
        'title' => 'Which model fits your request volume?',
        'description' => 'With 100 calls of 800 input and 200 output tokens each, price 80,000 input tokens and 20,000 output tokens separately.',
        'action' => 'Compare AI models',
        'related' => 'Read the API integration guide',
    ],
    'names' => [
        'title' => 'What should you check before registering a name?',
        'description' => 'Search for the name with two different extensions. Compare first-year and renewal prices separately. A suggested name may already be taken.',
        'action' => 'Check domain availability and pricing',
        'related' => 'Choose a domain extension',
    ],
];
