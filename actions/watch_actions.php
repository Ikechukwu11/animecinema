<?php

declare(strict_types=1);

/**
 * Handle postMessage sync events natively resolving iframe timestamps back to user schema.
 */
function watch_action_sync_progresso(array &$state)
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }

    $animeId = (int)($state['anime_id'] ?? 0);
    $episode = (int)($state['episode'] ?? 1);
    $progress = (int)($state['progress'] ?? 0);
    $timestamp = (int)($state['timestamp'] ?? 0);

    if (!$animeId) return;

    // Evaluate if record already exists safely avoiding constraints
    $existing = db_query("SELECT id FROM watch_history WHERE user_id = ? AND anime_id = ? AND episode = ?", [$user['id'], $animeId, $episode])->fetchColumn();

    if ($existing) {
        db_query("UPDATE watch_history SET progress = ?, timestamp = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?", [$progress, $timestamp, $existing]);
    } else {
        model_create('watch_history', [
            'user_id' => $user['id'],
            'anime_id' => $animeId,
            'title' => $state['anime_title'] ?? 'Unknown',
            'cover_image' => $state['anime_cover'] ?? '',
            'episode' => $episode,
            'progress' => $progress,
            'timestamp' => $timestamp
        ]);
    }
    $state['success'] = true;
}

function watch_action_sync_progress(array &$state)
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        return;
    }

    $animeId  = (int)($state['anime_id'] ?? 0);
    $episode  = (int)($state['episode'] ?? 1);
    $progress = (int)($state['progress'] ?? 0);
    $timestamp = (int)($state['timestamp'] ?? 0);

    if (!$animeId || $timestamp <= 0) return;

    // 🔒 Backend guard (1 minute minimum change)
    $last = db_query(
        "SELECT timestamp FROM watch_history 
         WHERE user_id = ? AND anime_id = ? AND episode = ?",
        [$user['id'], $animeId, $episode]
    )->fetchColumn();

    if ($last && abs($timestamp - (int)$last) < 60) {
        return; // Ignore spam
    }

    // ⚡ UPSERT (atomic, no lock race)
    db_query("
        INSERT INTO watch_history 
        (user_id, anime_id, title, cover_image, episode, progress, timestamp, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ON CONFLICT(user_id, anime_id, episode)
        DO UPDATE SET
            progress = excluded.progress,
            timestamp = excluded.timestamp,
            updated_at = CURRENT_TIMESTAMP
    ", [
        $user['id'],
        $animeId,
        $state['anime_title'] ?? 'Unknown',
        $state['anime_cover'] ?? '',
        $episode,
        $progress,
        $timestamp
    ]);

    $state['success'] = true;
}

/**
 * Get user's watch history, optionally for a single anime.
 *
 * @param int $userId
 * @param int|null $animeId Optional anime ID to filter by a specific anime
 * @param int $limit Number of results to return (default 10)
 * @return array
 */
function watch_get_history(int $userId, ?int $animeId = null, int $limit = 10): array
{
    $params = [$userId];

    $animeFilter = '';
    if ($animeId !== null) {
        $animeFilter = ' AND w.anime_id = ?';
        $params[] = $animeId;
    }

    $sql = "
        SELECT *
        FROM watch_history w
        WHERE w.user_id = ? 
        $animeFilter
        AND w.updated_at = (
            SELECT MAX(updated_at)
            FROM watch_history
            WHERE anime_id = w.anime_id
            AND user_id = ?
        )
        ORDER BY w.updated_at DESC
        LIMIT $limit
    ";

    // Add userId again for the subquery
    $params[] = $userId;

    return db_query($sql, $params)->fetchAll();
}

function watch_get_episode_timestamp(int $userId, int $animeId, int $episode, string $title, string $cover): int
{
    $ts = db_query(
        "SELECT timestamp, id 
         FROM watch_history 
         WHERE user_id = ? AND anime_id = ? AND episode = ? 
         ORDER BY id DESC 
         LIMIT 1",
        [$userId, $animeId, $episode]
    )->fetch();

    if (!$ts) {
        model_create('watch_history', [
            'user_id' => $userId,
            'anime_id' => $animeId,
            'title' => $title,
            'cover_image' => $cover,
            'episode' => $episode,
            'progress' => 0,
            'timestamp' => 0
        ]);

        return 0;
    }

    return (int)$ts['timestamp'];
}

/**
 * Remove an individual entry from the user's watch history.
 */
function watch_action_remove_entry(array &$state)
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }

    $animeId = (int)($state['anime_id'] ?? 0);
    if (!$animeId) {
        $state['error'] = 'Missing anime ID.';
        return;
    }

    db_query("DELETE FROM watch_history WHERE user_id = ? AND anime_id = ?", [$user['id'], $animeId]);
    $state['success'] = true;
}


/**
 * Clear the entire watch history for a user.
 */
function watch_action_clear_all_history(array &$state)
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }

    db_query("DELETE FROM watch_history WHERE user_id = ?", [$user['id']]);
    $state['success'] = true;
}
