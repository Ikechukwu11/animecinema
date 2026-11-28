<?php
declare(strict_types=1);

/**
 * GET /api/anime/trending?page=1&per_page=24
 * Public. Proxies AniList (server-cached).
 */
load_files(['app/actions/anilist_actions.php']);
api_require_method('GET');

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 24)));

$data = anilist_get_trending($page, $perPage);

api_response([
    'media' => $data['media'] ?? [],
    'pageInfo' => $data['pageInfo'] ?? ['currentPage' => $page, 'lastPage' => 1],
]);
