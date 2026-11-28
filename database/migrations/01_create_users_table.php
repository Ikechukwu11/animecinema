<?php
require_once __DIR__ . '/../../core/main/database.php';

try {
    db('default')->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT UNIQUE,
        password TEXT
    )");
    echo "Successfully migrated users table.\n";
} catch (Exception $e) {
    echo "Error migrating users: " . $e->getMessage() . "\n";
}
