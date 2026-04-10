<?php
load_files(['actions/anilist_actions.php']);
header('Content-Type: application/json');


$animeId = (int)($_GET['id'] ?? 0);
if (!$animeId) {
    http_response_code(400);
    echo json_encode(['error' => 'Anime ID required']);
    exit;
}

$details = anilist_get_complete_details($animeId);
if (!$details) {
    http_response_code(404);
    echo json_encode(['error' => 'Anime not found']);
    exit;
}

echo json_encode(['data' => $details]);
