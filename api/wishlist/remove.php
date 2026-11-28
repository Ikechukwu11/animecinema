<?php
require_once __DIR__ . '/../../core/api_auth.php';
require_once __DIR__ . '/../../actions/wishlist_actions.php';
header('Content-Type: application/json');

$user = api_get_current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or missing token']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$animeId = (int)($input['anime_id'] ?? 0);
if (!$animeId) {
    http_response_code(400);
    echo json_encode(['error' => 'anime_id required']);
    exit;
}

$state = [];
$state['anime_id'] = $animeId;

wishlist_action_remove($state);

if (isset($state['error'])) {
    http_response_code(500);
    echo json_encode(['error' => $state['error']]);
    exit;
}

echo json_encode(['success' => true]);
?>
