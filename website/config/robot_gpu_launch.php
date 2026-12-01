<?php

return [
    // Source rollout gate. This is deliberately not an environment switch:
    // the public price catalog is deployed before the reviewed paid contract,
    // payment, procurement and lifecycle sources reach production.
    'paid_contract_installed' => false,
];
