<?php

declare(strict_types=1);

/**
 * Integrated Database & Minimal ORM Logic 
 * Supporting multiple configurable connections (SQLite, MySQL, PostgreSQL)
 */

function db_config(): array
{
    return require __DIR__ . '/../../config/database.php';
}

function db(string $connection = 'default'): PDO
{
    static $connections = [];
    if (isset($connections[$connection])) return $connections[$connection];

    $configList = db_config();
    if (!isset($configList[$connection])) {
        throw new Exception("Database connection profile '$connection' not found.");
    }

    $config = $configList[$connection];
    $driver = $config['driver'] ?? 'sqlite';

    try {
        if ($driver === 'sqlite') {
            $path = $config['database'];
            if ($path !== ':memory:') {
                $dir = dirname($path);
                if (!file_exists($dir)) mkdir($dir, 0777, true);
            }
            $pdo = new PDO('sqlite:' . $path);
            // 🔥 CRITICAL SETTINGS (DO NOT SKIP)
            $pdo->exec("PRAGMA journal_mode=WAL;");
            $pdo->exec("PRAGMA synchronous=NORMAL;");
            $pdo->exec("PRAGMA busy_timeout = 5000;");
        } elseif ($driver === 'mysql' || $driver === 'pgsql') {
            $host = $config['host'] ?? '127.0.0.1';
            $port = $config['port'] ?? ($driver === 'mysql' ? '3306' : '5432');
            $dbName = $config['database'];
            $user = $config['username'] ?? 'root';
            $pass = $config['password'] ?? '';

            $dsn = "$driver:host=$host;port=$port;dbname=$dbName";
            if ($driver === 'mysql') $dsn .= ";charset=utf8mb4";

            $pdo = new PDO($dsn, $user, $pass);
        } else {
            throw new Exception("Unsupported database driver: $driver");
        }

        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $connections[$connection] = $pdo;
        return $pdo;
    } catch (PDOException $e) {
        die("Database Connection Error [$connection]: " . $e->getMessage());
    }
}

function db_query(string $sql, array $params = [], string $connection = 'default'): PDOStatement
{
    $stmt = db($connection)->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function model_all(string $table, string $orderBy = 'id DESC', string $connection = 'default'): array
{
    return db_query("SELECT * FROM $table ORDER BY $orderBy", [], $connection)->fetchAll();
}

function model_find(string $table, mixed $value, string $column = 'id', string $connection = 'default'): ?array
{
    $row = db_query("SELECT * FROM {$table} WHERE {$column} = ? LIMIT 1", [$value], $connection)->fetch();
    return $row ?: null;
}

function model_create(string $table, array $data, string $connection = 'default'): int
{
    $columns = implode(',', array_keys($data));
    $placeholders = implode(',', array_fill(0, count($data), '?'));
    db_query("INSERT INTO $table ($columns) VALUES ($placeholders)", array_values($data), $connection);
    return (int) db($connection)->lastInsertId();
}

function model_update(string $table, int $id, array $data, string $connection = 'default'): int
{
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
    $params = array_values($data);
    $params[] = $id;
    db_query("UPDATE $table SET $set WHERE id = ?", $params, $connection);
    return $id;
}
