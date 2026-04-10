<?php
require_once __DIR__ . '/../../core/main/database.php';

try {
    db('default')->exec("CREATE TABLE IF NOT EXISTS cache (
        key TEXT PRIMARY KEY,
        value TEXT,
        expiration INTEGER
    )");
    echo "Successfully migrated dynamic cache table.\n";
} catch (Exception $e) {
    echo "Error migrating cache table: " . $e->getMessage() . "\n";
}
