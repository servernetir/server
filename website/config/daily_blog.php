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
    'preferred_models' => ['di-nvidianvidia-nemotron-3-super-120b-a12b-53ec3257b4','di-googlegemini-25-flash-cd62f9d5ea'],
    'max_output_tokens' => 4096,
];
