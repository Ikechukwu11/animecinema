<?php
require_once __DIR__ . '/../../core/api_auth.php';
header('Content-Type: application/json');

// Expect POST with email and password
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$email = $input['email'] ?? '';
$password = $input['password'] ?? '';

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'Email and password required']);
    exit;
}

if (auth_attempt('user', $email, $password)) {
    // Get user record
    $user = model_find('users', $email, 'email');
    if (!$user) {
        http_response_code(500);
        echo json_encode(['error' => 'User not found after login']);
        exit;
    }
    // Generate token
    $token = api_generate_token(['sub' => $user['id']]);
    // Remove password before returning
    unset($user['password']);
    echo json_encode(['token' => $token, 'user' => $user]);
    exit;
}

http_response_code(401);
echo json_encode(['error' => 'Invalid credentials']);
?>
