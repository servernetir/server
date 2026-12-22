<?php

// Read this locale explicitly from the shared storefront content. No fallback.
return array_map(
    static fn (array $copy) => $copy['tr'],
    require dirname(__DIR__, 2).'/resources/content/domain-transfer.php',
);
