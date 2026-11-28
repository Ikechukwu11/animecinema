<?php
declare(strict_types=1);

/**
 * GET   /api/user/settings
 * PATCH /api/user/settings   (also accepts POST/PUT for compatibility)
 *
 * Fields: theme (dark|light), auto_play (bool)
 */
api_require_method(['GET', 'PATCH', 'POST', 'PUT']);

$user = api_auth_middleware('user');
$method = strtoupper($_SERVER['REQUEST_METHOD']);

$settings = [
    'theme' => $user['theme'] ?? 'dark',
    'auto_play' => (bool) ($user['auto_play'] ?? 1),
];

if ($method === 'GET') {
    api_response($settings);
}

$input = api_input();
$update = [];

if (array_key_exists('theme', $input)) {
    $theme = strtolower(trim((string) $input['theme']));
    if (!in_array($theme, ['dark', 'light'], true)) {
        api_error('Theme must be "dark" or "light".', 422);
    }
    $update['theme'] = $theme;
}

if (array_key_exists('auto_play', $input)) {
    $update['auto_play'] = filter_var($input['auto_play'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($update['auto_play'] === null) {
        api_error('auto_play must be a boolean.', 422);
    }
    $update['auto_play'] = (int) $update['auto_play'];
}

if (empty($update)) {
    api_error('No valid settings to update.', 422);
}

model_update('users', (int) $user['id'], $update);
$fresh = user_find_by_id((int) $user['id']);

api_response([
    'message' => 'Settings updated successfully.',
    'settings' => [
        'theme' => $fresh['theme'] ?? 'dark',
        'auto_play' => (bool) ($fresh['auto_play'] ?? 1),
    ],
]);
