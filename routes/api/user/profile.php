<?php
declare(strict_types=1);

/**
 * GET   /api/user/profile
 * PATCH /api/user/profile   (also accepts POST/PUT for compatibility)
 *
 * Update supported fields: username, email.
 */
api_require_method(['GET', 'PATCH', 'POST', 'PUT']);

$user = api_auth_middleware('user');
$method = strtoupper($_SERVER['REQUEST_METHOD']);

if ($method === 'GET') {
    api_response(['user' => $user]);
}

$input = api_input();
$update = [];

if (array_key_exists('username', $input)) {
    $username = trim((string) $input['username']);
    if (strlen($username) < 2) {
        api_error('Username must be at least 2 characters.', 422);
    }
    $update['username'] = $username;
}

if (array_key_exists('email', $input)) {
    $email = strtolower(trim((string) $input['email']));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_error('Please provide a valid email address.', 422);
    }
    $existing = model_find('users', $email, 'email');
    if ($existing && (int) $existing['id'] !== (int) $user['id']) {
        api_error('Email is already in use by another account.', 409);
    }
    $update['email'] = $email;
}

if (empty($update)) {
    api_error('No valid fields to update.', 422);
}

model_update('users', (int) $user['id'], $update);
$fresh = user_find_by_id((int) $user['id']);

api_response([
    'message' => 'Profile updated successfully.',
    'user' => $fresh,
]);
