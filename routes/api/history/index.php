<?php
declare(strict_types=1);

/**
 * GET    /api/history?limit=50
 * DELETE /api/history            (clear all history)
 */
api_require_method(['GET', 'DELETE']);

$user = api_auth_middleware('user');
$userId = (int) $user['id'];
$method = strtoupper($_SERVER['REQUEST_METHOD']);

if ($method === 'DELETE') {
    db_query('DELETE FROM watch_history WHERE user_id = ?', [$userId]);
    api_response(['ok' => true, 'message' => 'Watch history cleared.']);
}

$limit = (int) ($_GET['limit'] ?? 50);
$limit = max(1, min(200, $limit));

// One row per anime (the most recently updated episode).
$items = db_query(
    "SELECT w.*
     FROM watch_history w
     WHERE w.user_id = ?
       AND w.updated_at = (
           SELECT MAX(updated_at) FROM watch_history
           WHERE user_id = w.user_id AND anime_id = w.anime_id
       )
     ORDER BY w.updated_at DESC
     LIMIT {$limit}",
    [$userId]
)->fetchAll();

api_response(['history' => $items, 'meta' => ['limit' => $limit, 'count' => count($items)]]);
