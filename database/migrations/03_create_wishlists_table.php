<?php
require_once __DIR__ . '/../../core/database.php';

try {
    $pdo = db('default');
    $pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        anime_id INTEGER,
        title TEXT,
        cover_image TEXT,
        category TEXT DEFAULT 'plan_to_watch',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(user_id, anime_id)
    )");

    // Ensure v2 column exists on older databases
    $cols = $pdo->query("PRAGMA table_info(wishlists)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('category', $cols, true)) {
        $pdo->exec("ALTER TABLE wishlists ADD COLUMN category TEXT DEFAULT 'plan_to_watch'");
    }

    echo "Successfully migrated wishlists table.\n";
} catch (Exception $e) {
    echo "Error migrating wishlists: " . $e->getMessage() . "\n";
}
