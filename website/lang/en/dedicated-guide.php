<?php

// Search titles and buying questions for /dedicated/hetzner, /dedicated/budget and /dedicated/auction.
return [
    'title' => [
        'hetzner' => 'Buy Hetzner Dedicated Servers | Germany and Finland',
        'budget' => 'Cheap Dedicated Servers | Germany and Finland Auction',
        'auction' => 'Hetzner Server Auction | Cheap Dedicated Servers',
    ],
    'faq' => [
        'series' => ['q' => 'What is the difference between Hetzner AX, EX and SX servers?', 'a' => 'AX servers use AMD processors (Ryzen or EPYC) and EX servers use Intel processors. SX servers are built for storage and carry several large hard drives. AX or EX with NVMe usually suits websites and databases, while SX suits archives and backups.'],
        'auction' => ['q' => 'How does an auction server differ from a standard one?', 'a' => 'The auction lists ready machines with previous-generation hardware. There is only one of each, the configuration is fixed, and some prices drop over time. Standard servers use current models, and you choose the country yourself.'],
        'setup' => ['q' => 'How much is the setup fee?', 'a' => 'It depends on the model and is shown next to the monthly rent. If a server has a setup fee, you pay it once, with the first payment. Auction servers also list this amount one by one.'],
        'delivery' => ['q' => 'When is the server delivered?', 'a' => 'Delivery depends on hardware preparation and operating system installation. Selecting a server does not reserve it. Price and availability are checked again before you order.'],
    ],
];
