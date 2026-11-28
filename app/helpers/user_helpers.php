<?php
declare(strict_types=1);

/**
 * User lookup helpers — auto-loaded by bootstrap via app/helpers/.
 * Used by the auth guard system in app/config/auth.php.
 */

function user_find_by_id(int $id): ?array
{
    $user = model_find('users', $id);
    if ($user) unset($user['password']);
    return $user;
}

function user_find_by_email(string $email): ?array
{
    // Include password here — auth_attempt() needs it for verification
    return model_find('users', $email, 'email');
}
