<?php
declare(strict_types=1);

/**
 * GET /api/auth/me
 *
 * Returns the currently authenticated user (session or Bearer token).
 */
api_require_method('GET');

$user = api_auth_middleware('user');

api_response([
    'user' => [
        'id' => (int) $user['id'],
        'username' => $user['username'] ?? explode('@', $user['email'])[0],
        'email' => $user['email'],
        'theme' => $user['theme'] ?? 'dark',
        'auto_play' => (bool) ($user['auto_play'] ?? 1),
    ],
]);
