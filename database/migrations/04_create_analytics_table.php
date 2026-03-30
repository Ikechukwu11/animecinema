<?php
require_once __DIR__ . '/../../core/database.php';

try {
    db('analytics')->exec("CREATE TABLE IF NOT EXISTS page_views (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        path TEXT,
        hits INTEGER DEFAULT 1
    )");
    echo "Successfully migrated page_views analytics table.\n";
} catch (Exception $e) {
    echo "Error migrating page_views: " . $e->getMessage() . "\n";
}
