<?php
declare(strict_types=1);

/**
 * POST /api/auth/register
 *
 * Public. Body: { username?, email, password }
 * Creates an account and returns an opaque Bearer token.
 */
api_require_method('POST');

$input = api_input();

$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');
$username = trim((string) ($input['username'] ?? ''));

if ($email === '' || $password === '') {
    api_error('Email and password are required.', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    api_error('Please provide a valid email address.', 422);
}

if (strlen($password) < 6) {
    api_error('Password must be at least 6 characters.', 422);
}

if (model_find('users', $email, 'email')) {
    api_error('Email is already registered.', 409);
}

if ($username === '') {
    $username = explode('@', $email)[0];
}

if (strlen($username) < 2) {
    api_error('Username must be at least 2 characters.', 422);
}

$userId = model_create('users', [
    'username' => $username,
    'email' => $email,
    'password' => password_hash($password, PASSWORD_BCRYPT),
]);

$user = user_find_by_id($userId);
if (!$user) {
    api_error('Account could not be created.', 500);
}

$ttl = max(60, (int) env('API_TOKEN_TTL', 60 * 60 * 24 * 30));
$token = api_opaque_token_create($userId, 'mobile', 'user', $ttl);

api_response([
    'token' => $token,
    'token_type' => 'Bearer',
    'expires_in' => $ttl,
    'expires_at' => gmdate('c', time() + $ttl),
    'user' => [
        'id' => (int) $user['id'],
        'username' => $user['username'] ?? $username,
        'email' => $user['email'],
        'theme' => $user['theme'] ?? 'dark',
        'auto_play' => (bool) ($user['auto_play'] ?? 1),
    ],
], 201);
