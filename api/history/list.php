<?php
require_once __DIR__ . '/../../core/api_auth.php';
require_once __DIR__ . '/../../actions/watch_actions.php';
header('Content-Type: application/json');

$user = api_get_current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or missing token']);
    exit;
}

$animeId = (int)($_GET['anime_id'] ?? 0);
$episode = (int)($_GET['episode'] ?? 0);
$limit   = (int)($_GET['limit'] ?? 10);

if (!$animeId) {
    // Return all history if no specific anime
    $history = watch_get_history($user['id'], null, $limit);
} else {
    $history = watch_get_history($user['id'], $animeId, $limit);
}

echo json_encode(['data' => $history]);
?>
