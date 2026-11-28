<?php
declare(strict_types=1);

/**
 * PATCH /api/user/password   (also accepts POST for compatibility)
 *
 * Body: { current_password, new_password }
 * On success every existing token is revoked and a fresh token is returned.
 */
api_require_method(['PATCH', 'POST']);

$user = api_auth_middleware('user');

// api_auth_middleware() returns the password-free profile, so fetch the hash.
$rawUser = model_find('users', (int) $user['id']);
if (!$rawUser) {
    api_error('User not found.', 404);
}

$input = api_input();
$current = (string) ($input['current_password'] ?? '');
$new = (string) ($input['new_password'] ?? '');

if ($current === '' || $new === '') {
    api_error('Current and new passwords are required.', 422);
}

if (!password_verify($current, $rawUser['password'])) {
    api_error('Current password is incorrect.', 403);
}

if (strlen($new) < 6) {
    api_error('New password must be at least 6 characters.', 422);
}

db_query(
    'UPDATE users SET password = ? WHERE id = ?',
    [password_hash($new, PASSWORD_BCRYPT), (int) $user['id']]
);

// Rotate credentials: invalidate every old token, then issue a new one.
api_opaque_token_revoke_all((int) $user['id']);
$ttl = max(60, (int) env('API_TOKEN_TTL', 60 * 60 * 24 * 30));
$token = api_opaque_token_create((int) $user['id'], 'mobile', 'user', $ttl);

api_response([
    'message' => 'Password changed successfully.',
    'token' => $token,
    'token_type' => 'Bearer',
    'expires_in' => $ttl,
]);
