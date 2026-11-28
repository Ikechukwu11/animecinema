<?php
declare(strict_types=1);

/**
 * GET /api/watchlist/{anime_id}/status
 *
 * Returns whether the anime is in the user's watchlist and its category.
 */
api_require_method('GET');

$user = api_auth_middleware('user');
$animeId = (int) ($_GET['anime_id'] ?? 0);

if ($animeId <= 0) {
    api_error('anime_id is required.', 422);
}

$item = db_query(
    'SELECT category FROM wishlists WHERE user_id = ? AND anime_id = ? LIMIT 1',
    [(int) $user['id'], $animeId]
)->fetch();

api_response([
    'anime_id' => $animeId,
    'in_list' => (bool) $item,
    'category' => $item['category'] ?? null,
]);
