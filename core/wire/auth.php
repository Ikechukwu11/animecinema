<?php

declare(strict_types=1);

/**
 * Procedural Multi-Guard Authentication System.
 * Simulates different tables via hardcoded arrays, but logic is production-ready.
 */

function auth_attempt(string $guard, string $email, string $password): bool
{
    // Determine the literal table (users or admins)
    $table = $guard . 's';

    // Use the newly integrated procedural ORM model_find()
    $user = model_find($table, $email, 'email');

    if ($user && $user['password'] === $password) { // plain text match just for demo!
        auth_login($guard, $user);
        return true;
    }

    return false;
}

function auth_login(string $guard, array $user_data): void
{
    if (session_status() === PHP_SESSION_NONE) {
        //session_start();
    }
    unset($user_data['password']);
    $_SESSION['auth'][$guard] = $user_data['id'];
    $_SESSION['auth_user'][$guard] = $user_data;
}

function auth_check(string $guard): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        //session_start();
    }
    return !empty($_SESSION['auth'][$guard]);
}

function auth_user(string $guard): ?array
{
    if (session_status() === PHP_SESSION_NONE) {
        //session_start();
    }
    return $_SESSION['auth_user'][$guard] ?? null;
}

function auth_logout(string $guard): void
{
    if (session_status() === PHP_SESSION_NONE) {
        //session_start();
    }
    unset($_SESSION['auth'][$guard]);
    unset($_SESSION['auth_user'][$guard]);
}

/**
 * Protect a page by requiring a specific guard.
 * Redirects to /login and saves the intended URL for redirection after login.
 */
function auth_require(string $guard, string $login_url = '/login'): void
{
    if (!auth_check($guard)) {
        // Save where we are for later redirection
        //if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['auth_intended_url'] = $_SERVER['REQUEST_URI'];

        router_redirect($login_url);
    }
}
