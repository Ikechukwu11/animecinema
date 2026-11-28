<?php
declare(strict_types=1);

return [
    'default' => env('CACHE_DRIVER', 'sqlite_cache'),
    
    'stores' => [
        'sqlite_cache' => [
            'driver' => 'sqlite_cache',
            'database' => __DIR__ . '/../../storage/cache/cache.sqlite',
        ],
        'file' => [
            'driver' => 'file',
            'path' => __DIR__ . '/../../storage/cache',
        ],
        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CONNECTION', 'sqlite'), // Seamlessly inherits primary database connection
            'table' => 'cache',
        ],
        'redis' => [
            'driver' => 'redis',
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => env('REDIS_PORT', 6379),
            'password' => env('REDIS_PASSWORD', null),
        ]
    ]
];
