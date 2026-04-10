<?php
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$email = $input['email'] ?? '';
$password = $input['password'] ?? '';
$username = $input['username'] ?? '';

if (!$email || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'Email and password required']);
    exit;
}

// Check if email already exists
if (model_find('users', $email, 'email')) {
    http_response_code(409);
    echo json_encode(['error' => 'Email already registered']);
    exit;
}

// Create user (store plain password as existing code does)
$userId = model_create('users', [
    'username' => $username ?: explode('@', $email)[0],
    'email'    => $email,
    'password' => $password,
]);

$user = model_find('users', $userId);
if (!$user) {
    http_response_code(500);
    echo json_encode(['error' => 'User creation failed']);
    exit;
}

$token = api_generate_token(['sub' => $user['id']]);
unset($user['password']);

echo json_encode(['token' => $token, 'user' => $user]);
