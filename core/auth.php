<?php
declare(strict_types=1);

/**
 * Procedural Multi-Guard Authentication System.
 */

function auth_attempt(string $guard, string $email, string $password): bool
{
    $authConfig = config('auth.guards.' . $guard);
    if (!$authConfig) {
        throw new Exception("Guard '$guard' is not defined in config/auth.php");
    }

    load_files([$authConfig['model']]);
    
    // Dynamically retrieve the user
    $user = call_user_func($authConfig['by_email'], $email);

    // Suspended accounts cannot authenticate (missing status = legacy active).
    if (
        $user
        && ($user['status'] ?? 'active') === 'active'
        && password_verify($password, $user['password'])
    ) {
        auth_login($guard, $user);
        return true;
    }

    return false;
}

function auth_login(string $guard, array $user_data): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    // Session fixation defence: rotate the ID on privilege change.
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    unset($user_data['password']);
    $_SESSION['auth'][$guard] = $user_data['id'];
    $_SESSION['auth_user'][$guard] = $user_data;
}

function auth_check(string $guard): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return !empty($_SESSION['auth'][$guard]);
}

function auth_user(string $guard): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return $_SESSION['auth_user'][$guard] ?? null;
}

function auth_logout(string $guard): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    unset($_SESSION['auth'][$guard]);
    unset($_SESSION['auth_user'][$guard]);

    // Full teardown when no other guard remains authenticated.
    if (empty($_SESSION['auth'])) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}

/**
 * Protect a page by requiring a specific guard.
 */
function auth_require(string $guard, string $login_url = '/login'): void
{
    if (!auth_check($guard)) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['auth_intended_url'] = $_SERVER['REQUEST_URI'];
        router_redirect($login_url);
    }
}
