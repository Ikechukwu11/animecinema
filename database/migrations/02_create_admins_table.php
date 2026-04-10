<?php
require_once __DIR__ . '/../../core/main/database.php';

try {
    db('default')->exec("CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT UNIQUE,
        password TEXT
    )");
    echo "Successfully migrated admins table.\n";
} catch (Exception $e) {
    echo "Error migrating admins: " . $e->getMessage() . "\n";
}
