<?php
declare(strict_types=1);

return function () {
    db_query("CREATE INDEX IF NOT EXISTS idx_watch_history_user_anime_updated ON watch_history(user_id, anime_id, updated_at DESC)");
    db_query("CREATE INDEX IF NOT EXISTS idx_wishlists_user_status ON wishlists(user_id, status)");
};

