<?php

declare(strict_types=1);

/**
 * Procedural controller for Authentication.
 */
function auth_action_submit_login(array &$state)
{
    if (empty($state['email']) || empty($state['password'])) {
        $state['error'] = 'Please enter both email and password.';
        return;
    }

    if (auth_attempt($state['guard'], $state['email'], $state['password'])) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $dest = $_SESSION['auth_intended_url'] ?? ($state['guard'] === 'admin' ? '/admin/dashboard' : '/');
        unset($_SESSION['auth_intended_url']);
        spa_event('alert', 'Welcome back! Login successful.');
        router_redirect($dest, true);
    } else {
        $state['error'] = 'Invalid email or password.';
        $state['password'] = '';
    }
}

function auth_action_submit_register(array &$state)
{
    if (empty($state['email']) || empty($state['password'])) {
        $state['error'] = 'All fields are required.';
        return;
    }

    if (model_find('users', $state['email'], 'email')) {
        $state['error'] = 'Email is already registered. Please log in.';
        return;
    }

    $userId = model_create('users', [
        'username' => $state['username'] ?? explode('@', $state['email'])[0],
        'email'    => $state['email'],
        'password' => password_hash($state['password'], PASSWORD_BCRYPT),
    ]);

    $user = model_find('users', $userId);
    unset($user['password']);
    auth_login('user', $user);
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
    if (session_status() === PHP_SESSION_NONE) session_start();
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not authenticated.';
        return;
    }

    $username = trim($state['username'] ?? '');
    if (strlen($username) < 2) {
        $state['error'] = 'Username must be at least 2 characters.';
        return;
    }

    db_query("UPDATE users SET username = ? WHERE id = ?", [$username, $user['id']]);
    // Refresh session
    $_SESSION['auth_user']['user']['username'] = $username;
    $state['success'] = 'Profile updated successfully.';
}

/**
 * Update password — requires current password verification.
 */
function auth_action_update_password(array &$state)
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not authenticated.';
        return;
    }

    $current  = $state['current_password'] ?? '';
    $newPass  = $state['new_password'] ?? '';
    $confirm  = $state['confirm_password'] ?? '';

    // auth_user() deliberately omits the password hash, so fetch the raw row.
    $rawUser = model_find('users', (int) $user['id']);
    if (!$rawUser) {
        $state['error'] = 'User not found.';
        return;
    }

    if (!password_verify($current, $rawUser['password'] ?? '')) {
        $state['error'] = 'Current password is incorrect.';
        return;
    }
    if (strlen($newPass) < 6) {
        $state['error'] = 'New password must be at least 6 characters.';
        return;
    }
    if ($newPass !== $confirm) {
        $state['error'] = 'New passwords do not match.';
        return;
    }

    $hashedNew = password_hash($newPass, PASSWORD_BCRYPT);
    db_query("UPDATE users SET password = ? WHERE id = ?", [$hashedNew, $user['id']]);
    $state['success'] = 'Password changed successfully.';
    // Clear fields
    $state['current_password'] = $state['new_password'] = $state['confirm_password'] = '';
}

/**
 * Update general app settings (theme, auto_play).
 */
function auth_action_update_settings(array &$state)
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not authenticated.';
        return;
    }

    $theme     = in_array($state['theme'] ?? '', ['dark', 'light']) ? $state['theme'] : 'dark';
    $auto_play = isset($state['auto_play']) ? (int)(bool)$state['auto_play'] : 1;

    db_query("UPDATE users SET theme = ?, auto_play = ? WHERE id = ?", [$theme, $auto_play, $user['id']]);
    $_SESSION['auth_user']['user']['theme']     = $theme;
    $_SESSION['auth_user']['user']['auto_play'] = $auto_play;

    // Push theme change to client via cookie update
    setcookie('theme', $theme, time() + (365 * 24 * 3600), '/', '', false, false);
    $state['success'] = 'Settings saved.';
    $state['new_theme'] = $theme;
}
