<?php

declare(strict_types=1);

/**
 * Procedural controller for Authentication.
 */
function auth_action_submit_login(array &$state)
{
    try {
        error_log('LOGIN: Start');

        // Log incoming state (sanitize password)
        $logState = $state;
        if (isset($logState['password'])) {
            $logState['password'] = '***';
        }
        error_log('LOGIN: Incoming state: ' . json_encode($logState));

        // Validate input
        if (empty($state['email']) || empty($state['password'])) {
            $state['error'] = 'Please enter both email and password.';
            error_log('LOGIN ERROR: Missing credentials');
            return;
        }

        $guard = $state['guard'] ?? 'user';
        error_log("LOGIN: Attempting auth for guard: {$guard}, email: {$state['email']}");

        // Attempt login
        $authResult = auth_attempt($guard, $state['email'], $state['password']);
        error_log('LOGIN: Auth attempt result: ' . ($authResult ? 'SUCCESS' : 'FAILED'));

        if ($authResult) {

            // Ensure session
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
                error_log('LOGIN: Session started');
            }

            // Determine redirect destination
            $dest = $_SESSION['auth_intended_url']
                ?? ($guard === 'admin' ? '/admin/dashboard' : '/');

            error_log('LOGIN: Redirect destination: ' . $dest);

            // Cleanup intended URL
            if (isset($_SESSION['auth_intended_url'])) {
                unset($_SESSION['auth_intended_url']);
                error_log('LOGIN: Cleared intended URL from session');
            }

            // Fire SPA event
            spa_event('alert', 'Welcome back! Login successful.');
            spa_event('redirect', ['url' => $dest, 'replace' => true]);
            error_log('LOGIN SUCCESS: User authenticated');

            // Redirect
            //router_redirect($dest, true);
        } else {
            $state['error'] = 'Invalid email or password.';
            $state['password'] = '';

            error_log('LOGIN ERROR: Invalid credentials for email: ' . $state['email']);
        }
    } catch (Throwable $e) {

        // Build debug info
        $debugMessage = [
            'error'   => 'Login failed',
            'message' => $e->getMessage(),
            'file'    => $e->getFile(),
            //'line'  => $e->getLine(),
            //'trace' => $e->getTrace()
        ];

        // User-safe message
        $state['error'] = 'Login failed. Please try again.'
            . json_encode($debugMessage, JSON_PRETTY_PRINT);

        // Logs
        error_log('LOGIN EXCEPTION: ' . $e->getMessage());
        error_log('LOGIN TRACE: ' . $e->getTraceAsString());
        error_log('LOGIN STATE AT ERROR: ' . json_encode($logState ?? $state));
    }
}

function auth_action_submit_register(array &$state)
{
    try {
        error_log('REGISTER: Start', 0);

        // Validate input
        error_log('REGISTER: Incoming state: ' . json_encode($state));

        if (empty($state['email']) || empty($state['password'])) {
            $state['error'] = 'All fields are required.';
            error_log('REGISTER ERROR: Missing fields - ' . json_encode($state));
            return;
        }

        // Check if user exists
        $existingUser = model_find('users', $state['email'], 'email');
        error_log('REGISTER: Existing user lookup result: ' . json_encode($existingUser));

        if ($existingUser) {
            $state['error'] = 'Email is already registered. Please log in.';
            error_log('REGISTER ERROR: Email already exists - ' . $state['email']);
            return;
        }

        // Prepare user data
        $userData = [
            'username' => $state['username'] ?? explode('@', $state['email'])[0],
            'email'    => $state['email'],
            'password' => $state['password'],
        ];

        error_log('REGISTER: Creating user with data: ' . json_encode($userData));

        // Create user
        $userId = model_create('users', $userData);
        error_log('REGISTER: User created with ID: ' . $userId);

        // Fetch created user
        $user = model_find('users', $userId);
        error_log('REGISTER: Retrieved user: ' . json_encode($user));

        // Remove password before login
        unset($user['password']);

        // Login user
        auth_login('user', $user);
        error_log('REGISTER SUCCESS: User logged in - ' . json_encode($user));

        // Redirect
        error_log('REGISTER: Redirecting to home');
        router_redirect('/');
    } catch (Throwable $e) {
        // Catch ANY error (Exception + Error)
        // Build full debug message
        $debugMessage = [
            'error'   => 'Registration failed',
            'message' => $e->getMessage(),
            'file'    => $e->getFile(),
            //'line'    => $e->getLine(),
            //'trace'   => $e->getTrace()
        ];


        $state['error'] = 'Registration failed. Please try again.' . json_encode($debugMessage, JSON_PRETTY_PRINT);

        error_log('REGISTER EXCEPTION: ' . $e->getMessage());
        error_log('REGISTER TRACE: ' . $e->getTraceAsString());
        error_log('REGISTER STATE AT ERROR: ' . json_encode($state));
    }
}

function auth_action_logout(array &$state)
{
    auth_logout('user');
    spa_event('redirect', ['url' => '/', 'replace' => true]);
    //router_redirect('/', true);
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

    if ($user['password'] !== $current) {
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

    db_query("UPDATE users SET password = ? WHERE id = ?", [$newPass, $user['id']]);
    $_SESSION['auth_user']['user']['password'] = $newPass;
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
