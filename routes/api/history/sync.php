<?php
declare(strict_types=1);

/**
 * POST /api/history/sync
 *
 * Body: { anime_id, episode, progress, timestamp, title?, cover_image? }
 * Upserts one watch_history row per (user, anime, episode).
 */
api_require_method('POST');

$user = api_auth_middleware('user');
$userId = (int) $user['id'];

$input = api_input();

$animeId = (int) ($input['anime_id'] ?? 0);
$episode = (int) ($input['episode'] ?? 1);
$progress = (int) ($input['progress'] ?? 0);
$timestamp = (int) ($input['timestamp'] ?? 0);
$title = trim((string) ($input['title'] ?? ''));
$cover = trim((string) ($input['cover_image'] ?? ''));

if ($animeId <= 0) {
    api_error('anime_id is required.', 422);
}

if ($episode <= 0) {
    api_error('episode must be a positive integer.', 422);
}

$progress = max(0, min(100, $progress));
$timestamp = max(0, $timestamp);

db_query(
    "INSERT INTO watch_history
        (user_id, anime_id, title, cover_image, episode, progress, timestamp, updated_at)
     VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
     ON CONFLICT(user_id, anime_id, episode)
     DO UPDATE SET
        progress = excluded.progress,
        timestamp = excluded.timestamp,
        title = CASE WHEN excluded.title <> '' THEN excluded.title ELSE watch_history.title END,
        cover_image = CASE WHEN excluded.cover_image <> '' THEN excluded.cover_image ELSE watch_history.cover_image END,
        updated_at = CURRENT_TIMESTAMP",
    [$userId, $animeId, $title ?: 'Unknown', $cover, $episode, $progress, $timestamp]
);

api_response([
    'ok' => true,
    'message' => 'Progress synced.',
    'entry' => [
        'anime_id' => $animeId,
        'episode' => $episode,
        'progress' => $progress,
        'timestamp' => $timestamp,
    ],
]);
