<?php
require_once __DIR__ . '/../../core/database.php';

try {
    $pdo = db('default');
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT UNIQUE,
        username TEXT,
        password TEXT,
        theme TEXT DEFAULT 'dark',
        auto_play INTEGER DEFAULT 1
    )");

    // Ensure v2 columns exist on older databases
    $cols = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach ([
        'username'  => 'TEXT',
        'theme'     => "TEXT DEFAULT 'dark'",
        'auto_play' => 'INTEGER DEFAULT 1',
    ] as $col => $type) {
        if (!in_array($col, $cols, true)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN $col $type");
        }
    }

    echo "Successfully migrated users table.\n";
} catch (Exception $e) {
    echo "Error migrating users: " . $e->getMessage() . "\n";
}
