<?php

/*
| Cards with their own hourly rental page. `model` must equal the catalogue name,
| so price and availability always come from cloud_plans. The other values are
| NVIDIA reference specifications of the desktop / workstation card.
*/
return [
    'rtx-3090' => ['name' => 'RTX 3090', 'model' => 'RTX 3090 (24 GB)', 'vram' => 24, 'arch' => 'Ampere', 'memory' => 'GDDR6X', 'bandwidth' => 936, 'cuda' => 10496],
    'rtx-4090' => ['name' => 'RTX 4090', 'model' => 'RTX 4090 (24 GB)', 'vram' => 24, 'arch' => 'Ada Lovelace', 'memory' => 'GDDR6X', 'bandwidth' => 1008, 'cuda' => 16384],
    'rtx-5090' => ['name' => 'RTX 5090', 'model' => 'RTX 5090 (32 GB)', 'vram' => 32, 'arch' => 'Blackwell', 'memory' => 'GDDR7', 'bandwidth' => 1792, 'cuda' => 21760],
    'rtx-a6000' => ['name' => 'RTX A6000', 'model' => 'RTX A6000 (48 GB)', 'vram' => 48, 'arch' => 'Ampere', 'memory' => 'GDDR6 ECC', 'bandwidth' => 768, 'cuda' => 10752],
];
