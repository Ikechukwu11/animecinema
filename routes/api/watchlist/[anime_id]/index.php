<?php
declare(strict_types=1);

/**
 * GET    /api/watchlist/{anime_id}
 * PATCH  /api/watchlist/{anime_id}   (also accepts POST)
 * DELETE /api/watchlist/{anime_id}
 */
api_require_method(['GET', 'PATCH', 'POST', 'DELETE']);

$user = api_auth_middleware('user');
$userId = (int) $user['id'];

$animeId = (int) ($_GET['anime_id'] ?? 0);
if ($animeId <= 0) {
    api_error('anime_id is required.', 422);
}

$method = strtoupper($_SERVER['REQUEST_METHOD']);

if ($method === 'GET') {
    $item = db_query(
        'SELECT * FROM wishlists WHERE user_id = ? AND anime_id = ? LIMIT 1',
        [$userId, $animeId]
    )->fetch();

    if (!$item) {
        api_error('Not found in watchlist.', 404);
    }

    api_response(['item' => $item]);
}

if ($method === 'DELETE') {
    $stmt = db_query('DELETE FROM wishlists WHERE user_id = ? AND anime_id = ?', [$userId, $animeId]);
    if ($stmt->rowCount() === 0) {
        api_error('Not found in watchlist.', 404);
    }
    api_response(['ok' => true, 'message' => 'Removed from watchlist.']);
}

// PATCH/POST — update category and optionally title/cover.
$input = api_input();
$categories = ['plan_to_watch', 'watching', 'completed', 'on_hold', 'dropped'];

$category = (string) ($input['category'] ?? 'plan_to_watch');
if (!in_array($category, $categories, true)) {
    api_error('Invalid category.', 422);
}

$existing = db_query(
    'SELECT id FROM wishlists WHERE user_id = ? AND anime_id = ? LIMIT 1',
    [$userId, $animeId]
)->fetch();

if (!$existing) {
    api_error('Not found in watchlist. Use POST /api/watchlist to add it.', 404);
}

db_query(
    'UPDATE wishlists SET category = ?, title = COALESCE(NULLIF(?, \'\'), title), cover_image = COALESCE(NULLIF(?, \'\'), cover_image) WHERE id = ?',
    [$category, (string) ($input['title'] ?? ''), (string) ($input['cover_image'] ?? ''), $existing['id']]
);

$item = db_query(
    'SELECT * FROM wishlists WHERE user_id = ? AND anime_id = ? LIMIT 1',
    [$userId, $animeId]
)->fetch();

api_response(['ok' => true, 'message' => 'Watchlist entry updated.', 'item' => $item]);
