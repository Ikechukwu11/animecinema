<?php
declare(strict_types=1);

/**
 * GET /api/anime/{id}
 *
 * Public. `id` is the AniList media ID. Returns normalized details
 * (including `mal_id` for episode lookups).
 */
load_files(['app/actions/anilist_actions.php']);
api_require_method('GET');

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    api_error('A valid anime id is required.', 422);
}

$anime = anilist_get_complete_details($id);
if (!$anime) {
    api_error('Anime not found.', 404);
}

api_response(['anime' => $anime]);
