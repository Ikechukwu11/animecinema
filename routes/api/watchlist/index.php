<?php
declare(strict_types=1);

/**
 * GET    /api/watchlist?category=watching
 * POST   /api/watchlist
 * DELETE /api/watchlist              (clear the whole watchlist)
 */
api_require_method(['GET', 'POST', 'DELETE']);

$user = api_auth_middleware('user');
$userId = (int) $user['id'];
$method = strtoupper($_SERVER['REQUEST_METHOD']);

$categories = ['plan_to_watch', 'watching', 'completed', 'on_hold', 'dropped'];

if ($method === 'GET') {
    $category = isset($_GET['category']) ? trim((string) $_GET['category']) : null;

    $sql = 'SELECT * FROM wishlists WHERE user_id = ?';
    $params = [$userId];

    if ($category !== null && $category !== '') {
        if (!in_array($category, $categories, true)) {
            api_error('Invalid category.', 422);
        }
        $sql .= ' AND category = ?';
        $params[] = $category;
    }

    $sql .= ' ORDER BY created_at DESC';

    api_response(['watchlist' => db_query($sql, $params)->fetchAll()]);
}

if ($method === 'DELETE') {
    db_query('DELETE FROM wishlists WHERE user_id = ?', [$userId]);
    api_response(['ok' => true, 'message' => 'Watchlist cleared.']);
}

// POST — add or update an entry.
$input = api_input();
$animeId = (int) ($input['anime_id'] ?? 0);

if ($animeId <= 0) {
    api_error('anime_id is required.', 422);
}

$category = (string) ($input['category'] ?? 'plan_to_watch');
if (!in_array($category, $categories, true)) {
    api_error('Invalid category.', 422);
}

$existing = db_query(
    'SELECT id FROM wishlists WHERE user_id = ? AND anime_id = ? LIMIT 1',
    [$userId, $animeId]
)->fetch();

if ($existing) {
    db_query(
        'UPDATE wishlists SET category = ?, title = COALESCE(NULLIF(?, \'\'), title), cover_image = COALESCE(NULLIF(?, \'\'), cover_image) WHERE id = ?',
        [$category, (string) ($input['title'] ?? ''), (string) ($input['cover_image'] ?? ''), $existing['id']]
    );
} else {
    model_create('wishlists', [
        'user_id' => $userId,
        'anime_id' => $animeId,
        'title' => (string) ($input['title'] ?? 'Unknown'),
        'cover_image' => (string) ($input['cover_image'] ?? ''),
        'category' => $category,
    ]);
}

$item = db_query(
    'SELECT * FROM wishlists WHERE user_id = ? AND anime_id = ? LIMIT 1',
    [$userId, $animeId]
)->fetch();

api_response([
    'ok' => true,
    'message' => $existing ? 'Watchlist entry updated.' : 'Added to watchlist.',
    'item' => $item,
], $existing ? 200 : 201);
