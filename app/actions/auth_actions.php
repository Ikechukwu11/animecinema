<?php

declare(strict_types=1);

/**
 * Procedural controller for Authentication.
 */
function auth_action_submit_login(array &$state)
{
    if (empty($state['email']) || empty($state['password'])) {
        $state['error'] = 'Please enter both email and password.';
        spa_event('alert', ['message' => 'Please enter both email and password.', 'type' => 'error']);
        return;
    }

    if (auth_attempt($state['guard'], $state['email'], $state['password'])) {
        if (session_status() === PHP_SESSION_NONE)
            session_start();
        $dest = $_SESSION['auth_intended_url'] ?? ($state['guard'] === 'admin' ? '/admin/dashboard' : '/');
        unset($_SESSION['auth_intended_url']);
        spa_event('alert', ['message' => 'Welcome back! Login successful.', 'type' => 'success']);
        router_redirect($dest, true);
    } else {
        $state['error'] = 'Invalid email or password.';
        $state['password'] = '';
        spa_event('alert', ['message' => 'Invalid email or password.', 'type' => 'error']);
    }
}

function auth_action_submit_register(array &$state)
{
    if (empty($state['email']) || empty($state['password'])) {
        $state['error'] = 'All fields are required.';
        spa_event('alert', ['message' => 'All fields are required.', 'type' => 'error']);
        return;
    }

    if (model_find('users', $state['email'], 'email')) {
        $state['error'] = 'Email is already registered. Please log in.';
        spa_event('alert', ['message' => 'Email is already registered. Please log in.', 'type' => 'error']);
        return;
    }

    $userId = model_create('users', [
        'username' => $state['username'] ?? explode('@', $state['email'])[0],
        'email' => $state['email'],
        'password' => password_hash($state['password'], PASSWORD_BCRYPT),
    ]);

    $user = model_find('users', $userId);
    unset($user['password']);
    auth_login('user', $user);
    spa_event('alert', ['message' => 'Welcome! Your account has been created successfully.', 'type' => 'success']);
    router_redirect('/');
}

function auth_action_logout(array &$state)
{
    auth_logout('user');
    router_redirect('/', true);
}

/**
 * Update profile details (username).
 */
function auth_action_update_profile(array &$state)
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not authenticated.';
        spa_event('alert', ['message' => 'Not authenticated.', 'type' => 'error']);
        return;
    }

    $username = trim($state['username'] ?? '');
    if (strlen($username) < 2) {
        $state['error'] = 'Username must be at least 2 characters.';
        spa_event('alert', ['message' => 'Username must be at least 2 characters.', 'type' => 'error']);
        return;
    }

    db_query("UPDATE users SET username = ? WHERE id = ?", [$username, $user['id']]);
    // Refresh session
    $_SESSION['auth_user']['user']['username'] = $username;
    $state['success'] = 'Profile updated successfully.';
    spa_event('alert', ['message' => 'Profile updated successfully.', 'type' => 'success']);
}

/**
 * Update password — requires current password verification.
 */
function auth_action_update_password(array &$state)
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not authenticated.';
        spa_event('alert', ['message' => 'Not authenticated.', 'type' => 'error']);
        return;
    }

    $current = $state['current_password'] ?? '';
    $newPass = $state['new_password'] ?? '';
    $confirm = $state['confirm_password'] ?? '';

    // auth_user() deliberately omits the password hash, so fetch the raw row.
    $rawUser = model_find('users', (int) $user['id']);
    if (!$rawUser) {
        $state['error'] = 'User not found.';
        spa_event('alert', ['message' => 'User not found.', 'type' => 'error']);
        return;
    }

    if (!password_verify($current, $rawUser['password'] ?? '')) {
        $state['error'] = 'Current password is incorrect.';
        spa_event('alert', ['message' => 'Current password is incorrect.', 'type' => 'error']);
        return;
    }
    if (strlen($newPass) < 6) {
        $state['error'] = 'New password must be at least 6 characters.';
        spa_event('alert', ['message' => 'New password must be at least 6 characters.', 'type' => 'error']);
        return;
    }
    if ($newPass !== $confirm) {
        $state['error'] = 'New passwords do not match.';
        spa_event('alert', ['message' => 'New passwords do not match.', 'type' => 'error']);
        return;
    }

    $hashedNew = password_hash($newPass, PASSWORD_BCRYPT);
    db_query("UPDATE users SET password = ? WHERE id = ?", [$hashedNew, $user['id']]);
    $state['success'] = 'Password changed successfully.';
    spa_event('alert', ['message' => 'Password changed successfully.', 'type' => 'success']);
    // Clear fields
    $state['current_password'] = $state['new_password'] = $state['confirm_password'] = '';
}

/**
 * Update general app settings (theme, auto_play).
 */
function auth_action_update_settings(array &$state)
{
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not authenticated.';
        spa_event('alert', ['message' => 'Not authenticated.', 'type' => 'error']);
        return;
    }

    $theme = in_array($state['theme'] ?? '', ['dark', 'light']) ? $state['theme'] : 'dark';
    $auto_play = isset($state['auto_play']) ? (int) (bool) $state['auto_play'] : 1;

    db_query("UPDATE users SET theme = ?, auto_play = ? WHERE id = ?", [$theme, $auto_play, $user['id']]);
    $_SESSION['auth_user']['user']['theme'] = $theme;
    $_SESSION['auth_user']['user']['auto_play'] = $auto_play;

    // Push theme change to client via cookie update
    setcookie('theme', $theme, time() + (365 * 24 * 3600), '/', '', false, false);
    $state['success'] = 'Settings saved.';
    $state['new_theme'] = $theme;
    spa_event('alert', ['message' => 'Settings saved.', 'type' => 'success']);
}
