<?php

declare(strict_types=1);

return [
    'driver'       => (string) env('RELATIONAL_CACHE_DRIVER', 'redis'),

    // Prepend this prefix to all cache keys
    'cache_prefix' => (string) env('RELATIONAL_CACHE_PREFIX', 'rc:'),

    // The default cache TTL. Can be overwritten by every manager
    'default_ttl'  => 300,
];
