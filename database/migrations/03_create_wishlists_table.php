<?php
require_once __DIR__ . '/../../core/main/database.php';

try {
    db('default')->exec("CREATE TABLE IF NOT EXISTS wishlists (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        anime_id INTEGER,
        title TEXT,
        cover_image TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(user_id, anime_id)
    )");
    echo "Successfully migrated wishlists table.\n";
} catch (Exception $e) {
    echo "Error migrating wishlists: " . $e->getMessage() . "\n";
}
