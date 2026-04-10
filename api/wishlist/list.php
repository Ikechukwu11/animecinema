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

$category = $_GET['category'] ?? null;
$wishlist = wishlist_get_for_user($user['id'], $category);

echo json_encode(['data' => $wishlist]);
?>
