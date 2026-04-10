<?php
load_files(['actions/anilist_actions.php']);
header('Content-Type: application/json');

// No authentication required for public search endpoint


// Gather query parameters
$filters = [];
if (isset($_GET['q'])) $filters['q'] = $_GET['q'];
if (isset($_GET['genre'])) $filters['genre'] = $_GET['genre'];
if (isset($_GET['year'])) $filters['year'] = $_GET['year'];
if (isset($_GET['format'])) $filters['format'] = $_GET['format'];
if (isset($_GET['status'])) $filters['status'] = $_GET['status'];
if (isset($_GET['sort'])) $filters['sort'] = explode(',', $_GET['sort']);

$page = (int)($_GET['page'] ?? 1);
$perPage = (int)($_GET['per_page'] ?? 20);

$results = anilist_search($filters, $page, $perPage);

echo json_encode(['data' => $results]);
