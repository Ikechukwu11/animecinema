<?php
declare(strict_types=1);

// Helper ensuring SQLite databases bind physically to the project root unless an explicit absolute bound is invoked!
$resolveSQLite = function (string $path) {
    if ($path === ':memory:') return $path;
    // Allow Windows absolute paths or Unix absolute paths
    if (preg_match('#^([a-zA-Z]:[\\\\/]|/)#', $path) || strpos($path, realpath(__DIR__ . '/../')) === 0) {
        return $path;
    }
    return realpath(__DIR__ . '/../') . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
};

return [
    'default' => [
        'driver' => env('DB_CONNECTION', 'sqlite'),
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', env('DB_CONNECTION') === 'mysql' ? '3306' : '5432'),
        'database' => env('DB_CONNECTION', 'sqlite') === 'sqlite' 
            ? $resolveSQLite(env('DB_DATABASE', 'database/db.sqlite')) 
            : env('DB_DATABASE', 'lite_db'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_Password', '')
    ],
    'analytics' => [
        'driver' => env('ANALYTICS_DB_CONNECTION', 'sqlite'),
        'database' => env('ANALYTICS_DB_CONNECTION', 'sqlite') === 'sqlite'
            ? $resolveSQLite(env('ANALYTICS_DB_DATABASE', 'database/analytics.sqlite'))
            : env('ANALYTICS_DB_DATABASE', 'lite_analytics')
    ]
];
