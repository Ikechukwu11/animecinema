<?php
declare(strict_types=1);

function cache_config(): array {
    return require __DIR__ . '/../config/cache.php';
}

/**
 * Procedural Dynamic Cache Engine
 * Evaluates requested environment wrappers intelligently falling back if missing libraries
 */
function cache_remember(string $key, int $ttl_seconds, callable $resolver) {
    if (!env('APP_DEBUG', true) && false) {
        // Disabled logic hook if requested explicitly. 
    }
    
    $configList = cache_config();
    $driver = $configList['default'] ?? 'file';
    $config = $configList['stores'][$driver] ?? $configList['stores']['file'];

    if ($driver === 'database') {
        return cache_driver_database($key, $ttl_seconds, $resolver, $config);
    } elseif ($driver === 'redis') {
        return cache_driver_redis($key, $ttl_seconds, $resolver, $config);
    } else {
        return cache_driver_file($key, $ttl_seconds, $resolver, $config);
    }
}

function cache_driver_file(string $key, int $ttl, callable $resolver, array $config) {
    $dir = $config['path'] ?? __DIR__ . '/../storage/cache';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $hash = md5($key);
    $file = $dir . '/' . $hash . '.json';
    
    if (file_exists($file) && (time() - filemtime($file)) < $ttl) {
        return json_decode(file_get_contents($file), true);
    }
    
    $result = $resolver();
    file_put_contents($file, json_encode($result));
    
    return $result;
}

function cache_driver_database(string $key, int $ttl, callable $resolver, array $config) {
    $table = $config['table'] ?? 'cache';
    $conn = $config['connection'] ?? 'default';
    
    // Hash keys aggressively neutralizing boundary breaks on VARCHAR lengths natively
    $hash = md5($key);
    
    // Try catching pre-configured schemas transparently mapping to cross-database ORM configurations
    try {
        $row = db_query("SELECT value, expiration FROM {$table} WHERE key = ? LIMIT 1", [$hash], $conn)->fetch();
        
        if ($row && (int)$row['expiration'] > time()) {
            return json_decode($row['value'], true);
        }
        
        $result = $resolver();
        $expiration = time() + $ttl;
        
        if ($row) {
            db_query("UPDATE {$table} SET value = ?, expiration = ? WHERE key = ?", [json_encode($result), $expiration, $hash], $conn);
        } else {
            db_query("INSERT INTO {$table} (key, value, expiration) VALUES (?, ?, ?)", [$hash, json_encode($result), $expiration], $conn);
        }
        
        return $result;
    } catch (Exception $e) {
        // Failsafe to file driver precisely if migrations are pending execution bounds allowing smooth startup!
        return cache_driver_file($key, $ttl, $resolver, cache_config()['stores']['file']);
    }
}

function cache_driver_redis(string $key, int $ttl, callable $resolver, array $config) {
    // If Redis is invoked structurally without PHP extension loaded, fail over sequentially to Filesystem
    if (!class_exists('Redis')) {
        return cache_driver_file($key, $ttl, $resolver, cache_config()['stores']['file']);
    }
    
    static $redis = null;
    if ($redis === null) {
        $redis = new Redis();
        $redis->connect($config['host'], (int)$config['port']);
        if (!empty($config['password'])) $redis->auth($config['password']);
    }
    
    $hash = md5($key);
    $cached = $redis->get($hash);
    if ($cached !== false) {
        return json_decode($cached, true);
    }
    
    $result = $resolver();
    $redis->setex($hash, $ttl, json_encode($result));
    return $result;
}
