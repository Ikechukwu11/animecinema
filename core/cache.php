<?php
declare(strict_types=1);

function cache_config(): array {
    static $config = null;
    return $config ??= require ROOT . '/app/config/cache.php';
}

/**
 * Procedural Dynamic Cache Engine
 * Evaluates requested environment wrappers intelligently falling back if missing libraries
 */
function cache_remember(string $key, int $ttl_seconds, callable $resolver) {
    $configList = cache_config();
    $driver = $configList['default'] ?? 'file';
    $config = $configList['stores'][$driver] ?? $configList['stores']['file'];

    if ($driver === 'database') {
        return cache_driver_database($key, $ttl_seconds, $resolver, $config);
    } elseif ($driver === 'sqlite_cache') {
        return cache_driver_sqlite($key, $ttl_seconds, $resolver, $config);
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

/** Resolve the sqlite_cache database path (shared by driver + forget). */
function cache_sqlite_path(array $config): string {
    $path = $config['database'] ?? (defined('ROOT') ? ROOT : dirname(__DIR__)) . '/storage/cache/cache.sqlite';
    if ($path[0] !== '/' && !preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)) {
        $path = (defined('ROOT') ? ROOT : dirname(__DIR__)) . '/' . ltrim($path, '/\\');
    }
    return $path;
}

/**
 * Encode a cache value. `serialize()` decodes ~3x faster than JSON for the
 * large alphabet snapshot, and the `v2:` prefix lets legacy JSON rows keep
 * working until they expire.
 */
function cache_encode_value($value): string
{
    return 'v2:' . serialize($value);
}

/**
 * Decode a cache value produced by cache_encode_value(), falling back to JSON
 * for rows written before the v2 prefix existed.
 */
function cache_decode_value(string $raw)
{
    if (str_starts_with($raw, 'v2:')) {
        $payload = substr($raw, 3);
        $decoded = @unserialize($payload, ['allowed_classes' => false]);
        if ($decoded !== false || $payload === 'b:0;') {
            return $decoded;
        }
    }

    return json_decode($raw, true);
}

/**
 * Shared SQLite cache connection (one per request, per path).
 *
 * Reusing one PDO avoids opening a new database handle (and re-running the
 * CREATE TABLE) on every cache read/write/forget — a check-in + page render
 * used to open several. WAL + a busy timeout keep concurrent kiosks from
 * blocking each other; the table is created once per process.
 */
function cache_sqlite_pdo(array $config): PDO {
    static $connections = [];
    $path = cache_sqlite_path($config);
    if (isset($connections[$path])) {
        return $connections[$path];
    }

    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0777, true);

    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // WAL is best-effort: a network-mounted storage dir may refuse it. In that
    // case keep the connection (rollback journal) rather than dropping to the
    // file driver for every cache call.
    try {
        $pdo->exec('PRAGMA journal_mode = WAL');
    } catch (Throwable $ignored) {
    }

    $pdo->exec('PRAGMA synchronous = NORMAL');
    $pdo->exec('PRAGMA busy_timeout = 3000');
    $pdo->exec('CREATE TABLE IF NOT EXISTS cache (
        key TEXT NOT NULL PRIMARY KEY,
        value TEXT NOT NULL,
        expiration INTEGER NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS cache_expiration ON cache (expiration)');

    // Opportunistic prune: expired rows are dead weight and the table can
    // accumulate short-lived search/stats variants during the event.
    try {
        if (random_int(1, 100) === 1) {
            $pdo->exec('DELETE FROM cache WHERE expiration < ' . time());
        }
    } catch (Throwable $ignored) {
        // Pruning is maintenance only; never fail a cache read over it.
    }

    return $connections[$path] = $pdo;
}

function cache_driver_sqlite(string $key, int $ttl, callable $resolver, array $config) {
    // Separate SQLite cache DB (isolated from the universal application DB).
    try {
        $pdo = cache_sqlite_pdo($config);

        $prefix = $config['prefix'] ?? 'cache_';
        $hash = $prefix . md5($key);

        $stmt = $pdo->prepare('SELECT value, expiration FROM cache WHERE key = ? LIMIT 1');
        $stmt->execute([$hash]);
        $row = $stmt->fetch();

        if ($row && (int)$row['expiration'] > time()) {
            return cache_decode_value($row['value']);
        }

        $result = $resolver();
        $expiration = time() + $ttl;

        $upsert = $pdo->prepare('INSERT INTO cache (key, value, expiration) VALUES (?, ?, ?)
            ON CONFLICT(key) DO UPDATE SET value = excluded.value, expiration = excluded.expiration');
        $upsert->execute([$hash, cache_encode_value($result), $expiration]);

        return $result;
    } catch (Exception $e) {
        // Failsafe to file driver if the cache DB is unavailable.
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

/**
 * Delete a single cache entry on the active driver (best effort).
 * Used to bust stale results after mutations (check-in, sync).
 */
function cache_forget(string $key): bool {
    $configList = cache_config();
    $driver = $configList['default'] ?? 'file';
    $config = $configList['stores'][$driver] ?? $configList['stores']['file'];
    $hash = md5($key);

    try {
        if ($driver === 'database') {
            $table = $config['table'] ?? 'cache';
            $conn = $config['connection'] ?? 'default';
            db_query("DELETE FROM {$table} WHERE key = ?", [$hash], $conn);
            return true;
        }

        if ($driver === 'sqlite_cache') {
            $pdo = cache_sqlite_pdo($config);
            $stmt = $pdo->prepare('DELETE FROM cache WHERE key = ?');
            $stmt->execute([($config['prefix'] ?? 'cache_') . $hash]);
            return true;
        }

        if ($driver === 'redis') {
            if (class_exists('Redis')) {
                static $redis = null;
                if ($redis === null) {
                    $redis = new Redis();
                    $redis->connect($config['host'], (int) $config['port']);
                    if (!empty($config['password'])) $redis->auth($config['password']);
                }
                $redis->del($hash);
                return true;
            }
            // fall through to file below when the extension is missing
        }

        $dir = $config['path'] ?? __DIR__ . '/../storage/cache';
        $file = $dir . '/' . $hash . '.json';
        if (file_exists($file)) {
            return unlink($file);
        }
    } catch (Exception $e) {
        // Best effort: an un-deletable entry simply expires via its TTL.
    }

    return false;
}

/**
 * Delete several cache entries at once (best effort).
 *
 * On the sqlite_cache driver this reuses one connection and one transaction
 * instead of opening a connection per key. Other drivers fall back to
 * cache_forget() so behaviour and TTL semantics stay identical.
 */
function cache_forget_many(array $keys): void {
    $keys = array_values(array_unique(array_filter(
        array_map(static fn($key): string => (string) $key, $keys),
        static fn(string $key): bool => $key !== ''
    )));
    if (empty($keys)) {
        return;
    }

    $configList = cache_config();
    $driver = $configList['default'] ?? 'file';
    $config = $configList['stores'][$driver] ?? $configList['stores']['file'];

    if ($driver !== 'sqlite_cache') {
        foreach ($keys as $key) {
            cache_forget($key);
        }
        return;
    }

    try {
        $pdo = cache_sqlite_pdo($config);
        $prefix = $config['prefix'] ?? 'cache_';
        $stmt = $pdo->prepare('DELETE FROM cache WHERE key = ?');
        $pdo->beginTransaction();
        foreach ($keys as $key) {
            $stmt->execute([$prefix . md5($key)]);
        }
        $pdo->commit();
    } catch (Exception $e) {
        // Best effort: entries that survive simply expire via their TTL.
        try {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
        } catch (Exception $ignored) {
        }
    }
}
