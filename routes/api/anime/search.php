<?php
declare(strict_types=1);

/**
 * GET /api/anime/search
 *
 * Query: q, genre, year, format, status, sort, page, per_page
 * Public. Proxies AniList (server-cached for 1 hour).
 */
load_files(['app/actions/anilist_actions.php']);
api_require_method('GET');

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 20)));

$sort = isset($_GET['sort']) ? strtoupper(trim((string) $_GET['sort'])) : 'POPULARITY_DESC';
$allowedSorts = [
    'POPULARITY_DESC', 'TRENDING_DESC', 'SCORE_DESC', 'START_DATE_DESC',
    'START_DATE', 'TITLE_ROMAJI', 'TITLE_ENGLISH', 'EPISODES_DESC',
];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'POPULARITY_DESC';
}

$filters = [
    'q' => isset($_GET['q']) ? trim((string) $_GET['q']) : null,
    'genre' => isset($_GET['genre']) ? trim((string) $_GET['genre']) : null,
    'year' => isset($_GET['year']) && $_GET['year'] !== '' ? (int) $_GET['year'] : null,
    'format' => isset($_GET['format']) ? strtoupper(trim((string) $_GET['format'])) : null,
    'status' => isset($_GET['status']) ? strtoupper(trim((string) $_GET['status'])) : null,
    'sort' => [$sort],
];

$data = anilist_search($filters, $page, $perPage);

api_response([
    'media' => $data['media'] ?? [],
    'pageInfo' => $data['pageInfo'] ?? ['currentPage' => $page, 'lastPage' => 1],
    'filters' => [
        'q' => $filters['q'],
        'genre' => $filters['genre'],
        'year' => $filters['year'],
        'format' => $filters['format'],
        'status' => $filters['status'],
        'sort' => $sort,
    ],
]);
