<?php

return [
    // Official editorial feeds only; content cannot introduce arbitrary fetch targets.
    'quality_repair' => true,
    'trend_signals' => true,
    'feeds' => [
        'https://developer.nvidia.com/blog/feed/',
        'https://blog.cloudflare.com/rss/',
        'https://kubernetes.io/feed.xml',
        'https://pytorch.org/feed.xml',
    ],
    'product_paths' => ['/gpu', '/ai', '/vps/hourly', '/hosting/linux'],
    // Commercial gateway routes only.
    'preferred_models' => ['di-nvidianvidia-nemotron-35-lightning-95f304f824','di-qwenqwen4-35b-a3b-93d5c888b6','di-googlegemini-25-flash-cd62f9d5ea'],
    'max_output_tokens' => 4096,
];
