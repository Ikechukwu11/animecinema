<?php
declare(strict_types=1);

/**
 * Add composite & unique performance indexes for watch_history and wishlists.
 */
try {
    db_exec("CREATE UNIQUE INDEX IF NOT EXISTS idx_watch_unique ON watch_history(user_id, anime_id, episode)");
    db_exec("CREATE INDEX IF NOT EXISTS idx_watch_history_user_anime_updated ON watch_history(user_id, anime_id, updated_at DESC)");
    db_exec("CREATE INDEX IF NOT EXISTS idx_wishlists_user_category ON wishlists(user_id, category)");
    echo "Created performance indexes.\n";
} catch (Exception $e) {
    echo "Notice: " . $e->getMessage() . "\n";
}
