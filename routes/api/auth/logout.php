<?php
declare(strict_types=1);

/**
 * POST /api/auth/logout
 *
 * Revokes the current Bearer token (if any) and clears the web session.
 */
api_require_method('POST');

api_auth_middleware('user');

$token = api_bearer_token();
if ($token !== null) {
    if (api_token_looks_like_jwt($token)) {
        api_jwt_revoke($token);
    } else {
        api_opaque_token_revoke($token);
    }
}

auth_logout('user');

api_response([
    'ok' => true,
    'message' => 'Logged out successfully.',
]);
