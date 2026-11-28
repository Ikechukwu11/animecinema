<?php
declare(strict_types=1);

/**
 * GET    /api/history/{anime_id}
 * DELETE /api/history/{anime_id}
 */
api_require_method(['GET', 'DELETE']);

$user = api_auth_middleware('user');
$userId = (int) $user['id'];

$animeId = (int) ($_GET['anime_id'] ?? 0);
if ($animeId <= 0) {
    api_error('anime_id is required.', 422);
}

if (strtoupper($_SERVER['REQUEST_METHOD']) === 'DELETE') {
    db_query(
        'DELETE FROM watch_history WHERE user_id = ? AND anime_id = ?',
        [$userId, $animeId]
    );
    api_response(['ok' => true, 'message' => 'History removed for this anime.']);
}

$item = db_query(
    'SELECT * FROM watch_history WHERE user_id = ? AND anime_id = ? ORDER BY episode DESC, updated_at DESC LIMIT 1',
    [$userId, $animeId]
)->fetch();

if (!$item) {
    api_error('No history for this anime.', 404);
}

api_response(['history' => $item]);
