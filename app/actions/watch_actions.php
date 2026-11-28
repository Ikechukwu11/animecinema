<?php
declare(strict_types=1);

load_files(['app/models/watch_history.php']);

/**
 * Watch History Actions (business logic delegating DB access to app/models/watch_history.php)
 */
function watch_action_sync_progress(array &$state): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        return;
    }

    $animeId   = (int) ($state['anime_id'] ?? 0);
    $episode   = (int) ($state['episode'] ?? 1);
    $progress  = (int) ($state['progress'] ?? 0);
    $timestamp = (int) ($state['timestamp'] ?? 0);

    if (!$animeId || $timestamp <= 0) return;

    $last = model_watch_history_get_timestamp((int) $user['id'], $animeId, $episode);
    if ($last > 0 && abs($timestamp - $last) < 60) {
        return;
    }

    model_watch_history_upsert(
        (int) $user['id'],
        $animeId,
        (string) ($state['anime_title'] ?? 'Unknown'),
        (string) ($state['anime_cover'] ?? ''),
        $episode,
        $progress,
        $timestamp
    );

    $state['success'] = true;
}

function watch_get_history(int $userId, ?int $animeId = null, int $limit = 10): array
{
    return model_watch_history_latest_per_anime($userId, $animeId, $limit);
}

function watch_get_episode_timestamp(int $userId, int $animeId, int $episode, string $title = '', string $cover = ''): int
{
    return model_watch_history_get_timestamp($userId, $animeId, $episode);
}

function watch_action_remove_entry(array &$state): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }

    $animeId = (int) ($state['anime_id'] ?? 0);
    if (!$animeId) {
        $state['error'] = 'Missing anime ID.';
        return;
    }

    model_watch_history_delete_anime((int) $user['id'], $animeId);
    $state['success'] = true;
}

function watch_action_clear_history(array &$state): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }

    model_watch_history_clear_user((int) $user['id']);
    $state['success'] = true;
}
