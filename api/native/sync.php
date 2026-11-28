<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

// Sync Theme State from Cookies/Session
$user = auth_check('user') ? auth_user('user') : null;
$theme = $_COOKIE['theme'] ?? 'dark';
$theme_color = $theme === 'dark' ? '#cc97ff' : '#7c3aed';

// Determine initials for navbar rendering
$initials = '??';
if ($user) {
    if (!empty($user['username'])) {
        $parts = explode(' ', $user['username']);
        $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    } else {
        $initials = strtoupper(substr($user['email'], 0, 2));
    }
}

// 1. "Direct Re-render" Strategy:
// Render the navbar component which naturally calls native_topbar() and native_ui_set_statusbar()
component_render('navbar', [
    'user' => $user,
    'theme' => $theme,
    'theme_color' => $theme_color,
    'initials' => $initials
]);

// 2. "Persistence" Strategy (Optional Demo):
// We can also save this state to a temporary file for fast retrieval elsewhere
$cachePath = __DIR__ . '/../../storage/framework/native_ui.json';
if (!is_dir(dirname($cachePath))) {
    mkdir(dirname($cachePath), 0777, true);
}
native_ui_save_to_file($cachePath);

// Output the full NATIVE_UI JSON
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'ui' => json_decode(native_ui_get_state(), true)
]);
