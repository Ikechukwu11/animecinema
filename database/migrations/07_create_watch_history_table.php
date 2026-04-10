<?php
require_once __DIR__ . '/../../core/main/database.php';

try {
    db('default')->exec("CREATE TABLE IF NOT EXISTS watch_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        anime_id INTEGER,
        title TEXT,
        cover_image TEXT,
        episode INTEGER,
        progress INTEGER,
        timestamp INTEGER,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(user_id, anime_id, episode)
    )");
    echo "Successfully migrated watch_history schema!\n";
} catch (Exception $e) {
    echo "Migration failed for watch_history: " . $e->getMessage() . "\n";
}
