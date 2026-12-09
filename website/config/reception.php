<?php

return [
    // The provider sends CalleeExtension without the city prefix. Fail closed:
    // configure only the exact, tested lines assigned to the receptionist.
    'extensions' => array_values(array_filter(array_map('trim',
        explode(',', (string) env('RECEPTION_PHONE_EXTENSIONS', ''))))),
    'history_days' => 30,
];
