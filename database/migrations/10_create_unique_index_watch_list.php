
<?php
require_once __DIR__ . '/../../core/main/database.php';

try {
    db('default')->exec("
        CREATE UNIQUE INDEX IF NOT EXISTS idx_watch_unique
        ON watch_history(user_id, anime_id, episode)
    ");
    echo "Unique index created successfully!\n";
} catch (Exception $e) {
    echo "Failed to create unique index: " . $e->getMessage() . "\n";
}
