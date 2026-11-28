<?php
declare(strict_types=1);

/**
 * POST /api/auth/login
 *
 * Public. Body: { email, password }
 * Returns an opaque Bearer token (30 days by default) and the user profile.
 */
api_require_method('POST');

$input = api_input();

$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

if ($email === '' || $password === '') {
    api_error('Email and password are required.', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    api_error('Please provide a valid email address.', 422);
}

if (!auth_attempt('user', $email, $password)) {
    api_error('Invalid email or password.', 401);
}

$user = auth_user('user');
if (!$user) {
    api_error('Authentication succeeded but the user could not be loaded.', 500);
}

$ttl = max(60, (int) env('API_TOKEN_TTL', 60 * 60 * 24 * 30));
$token = api_opaque_token_create((int) $user['id'], 'mobile', 'user', $ttl);

api_response([
    'token' => $token,
    'token_type' => 'Bearer',
    'expires_in' => $ttl,
    'expires_at' => gmdate('c', time() + $ttl),
    'user' => [
        'id' => (int) $user['id'],
        'username' => $user['username'] ?? explode('@', $user['email'])[0],
        'email' => $user['email'],
        'theme' => $user['theme'] ?? 'dark',
        'auto_play' => (bool) ($user['auto_play'] ?? 1),
    ],
]);
