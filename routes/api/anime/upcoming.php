<?php
declare(strict_types=1);

/**
 * GET /api/anime/upcoming?page=1&per_page=10
 * Public. Proxies AniList (server-cached).
 */
load_files(['app/actions/anilist_actions.php']);
api_require_method('GET');

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 10)));

$data = anilist_get_upcoming($page, $perPage);

api_response([
    'media' => $data,
    'meta' => ['page' => $page, 'per_page' => $perPage, 'count' => count($data)],
]);
