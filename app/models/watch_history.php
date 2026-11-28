<?php
declare(strict_types=1);

/**
 * Watch History Model — all direct DB interactions for `watch_history`.
 */

function model_watch_history_upsert(
    int $userId,
    int $animeId,
    string $title,
    string $coverImage,
    int $episode,
    int $progress,
    int $timestamp
): void {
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
        $userId,
        $animeId,
        $title,
        $coverImage,
        $episode,
        $progress,
        $timestamp,
    ]);
}

function model_watch_history_get_timestamp(int $userId, int $animeId, int $episode): int
{
    $ts = db_query(
        "SELECT timestamp
         FROM watch_history
         WHERE user_id = ? AND anime_id = ? AND episode = ?
         ORDER BY id DESC
         LIMIT 1",
        [$userId, $animeId, $episode]
    )->fetchColumn();

    return $ts !== false ? (int) $ts : 0;
}

function model_watch_history_latest_per_anime(int $userId, ?int $animeId = null, int $limit = 10): array
{
    $params = [$userId];
    $limit = max(1, min(100, $limit));

    $animeFilter = '';
    if ($animeId !== null) {
        $animeFilter = ' AND anime_id = ?';
        $params[] = $animeId;
    }

    $sql = "
        WITH ranked AS (
            SELECT *,
                   ROW_NUMBER() OVER (
                       PARTITION BY anime_id
                       ORDER BY updated_at DESC, id DESC
                   ) AS rn
            FROM watch_history
            WHERE user_id = ?
            $animeFilter
        )
        SELECT *
        FROM ranked
        WHERE rn = 1
        ORDER BY updated_at DESC
        LIMIT $limit
    ";

    return db_query($sql, $params)->fetchAll();
}

function model_watch_history_delete_anime(int $userId, int $animeId): void
{
    db_query(
        "DELETE FROM watch_history WHERE user_id = ? AND anime_id = ?",
        [$userId, $animeId]
    );
}

function model_watch_history_clear_user(int $userId): void
{
    db_query("DELETE FROM watch_history WHERE user_id = ?", [$userId]);
}

