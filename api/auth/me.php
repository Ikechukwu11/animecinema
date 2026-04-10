<?php
header('Content-Type: application/json');

// No auth required – just return current user based on token
$user = api_get_current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid or missing token']);
    exit;
}

echo json_encode(['user' => $user]);
