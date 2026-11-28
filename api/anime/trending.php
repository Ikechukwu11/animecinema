<?php
load_files(['actions/anilist_actions.php']);
header('Content-Type: application/json');

// No authentication required for public trending endpoint


// Use default pagination values
$page = (int)($_GET['page'] ?? 1);
$perPage = (int)($_GET['per_page'] ?? 24);

$trending = anilist_get_trending($page, $perPage);

echo json_encode(['data' => $trending]);
