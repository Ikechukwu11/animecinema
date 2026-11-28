<?php
declare(strict_types=1);

/**
 * GET /api/anime/{id}/episodes
 *
 * Public. Episode metadata comes from AniZip, which accepts an AniList id
 * directly. Pass ?mal_id=123 to query by MyAnimeList id instead.
 *
 * Query:
 *   page     int  1-based page (default 1)
 *   limit    int  episodes per page (default 200, max 500)
 *   mal_id   int  look up by MAL id instead of the AniList id in the path
 */
load_files(['app/actions/anizip_actions.php']);
api_require_method('GET');

$id = (int) ($_GET['id'] ?? 0);
$malId = (int) ($_GET['mal_id'] ?? 0);

if ($malId <= 0 && $id <= 0) {
    api_error('A valid anime id is required.', 422);
}

$meta = $malId > 0
    ? anizip_get_meta_by_mal($malId)
    : anizip_get_meta_by_anilist($id);

if (!$meta) {
    api_error('Episode metadata is temporarily unavailable.', 502);
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$limit = max(1, min(500, (int) ($_GET['limit'] ?? 200)));

$all = array_values($meta['episodes']);
$total = count($all);
$offset = ($page - 1) * $limit;
$episodes = array_slice($all, $offset, $limit);

api_response([
    'anilist_id' => $meta['anilist_id'] ?: $id,
    'mal_id' => $meta['mal_id'],
    'episode_count' => $meta['episode_count'],
    'special_count' => $meta['special_count'],
    'episodes' => $episodes,
    'count' => count($episodes),
    'total' => $total,
    'page' => $page,
    'limit' => $limit,
    'has_more' => ($offset + count($episodes)) < $total,
]);
