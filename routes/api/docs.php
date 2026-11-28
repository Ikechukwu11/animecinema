<?php
declare(strict_types=1);

/**
 * GET /api/docs
 *
 * Public, machine-readable endpoint catalog used by the API documentation
 * page and by client generators. Keep this in sync with docs/API.md.
 */
api_require_method('GET');

$endpoints = [
    // --- Meta -------------------------------------------------------------
    ['method' => 'GET', 'path' => '/api', 'auth' => 'public', 'summary' => 'API index'],
    ['method' => 'GET', 'path' => '/api/health', 'auth' => 'public', 'summary' => 'Health check'],
    ['method' => 'GET', 'path' => '/api/docs', 'auth' => 'public', 'summary' => 'This catalog'],

    // --- Auth -------------------------------------------------------------
    ['method' => 'POST', 'path' => '/api/auth/login', 'auth' => 'public', 'summary' => 'Login and receive a Bearer token', 'body' => ['email' => 'string', 'password' => 'string']],
    ['method' => 'POST', 'path' => '/api/auth/register', 'auth' => 'public', 'summary' => 'Register and receive a Bearer token', 'body' => ['username' => 'string?', 'email' => 'string', 'password' => 'string']],
    ['method' => 'GET', 'path' => '/api/auth/me', 'auth' => 'user', 'summary' => 'Current user'],
    ['method' => 'POST', 'path' => '/api/auth/logout', 'auth' => 'user', 'summary' => 'Revoke the current token'],

    // --- User -------------------------------------------------------------
    ['method' => 'GET', 'path' => '/api/user/profile', 'auth' => 'user', 'summary' => 'Get profile'],
    ['method' => 'PATCH', 'path' => '/api/user/profile', 'auth' => 'user', 'summary' => 'Update username/email', 'body' => ['username' => 'string?', 'email' => 'string?']],
    ['method' => 'PATCH', 'path' => '/api/user/password', 'auth' => 'user', 'summary' => 'Change password', 'body' => ['current_password' => 'string', 'new_password' => 'string']],
    ['method' => 'GET', 'path' => '/api/user/settings', 'auth' => 'user', 'summary' => 'Get settings'],
    ['method' => 'PATCH', 'path' => '/api/user/settings', 'auth' => 'user', 'summary' => 'Update settings', 'body' => ['theme' => 'dark|light', 'auto_play' => 'boolean']],

    // --- Anime (public) ---------------------------------------------------
    ['method' => 'GET', 'path' => '/api/anime/trending', 'auth' => 'public', 'summary' => 'Trending anime', 'query' => ['page' => 'int', 'per_page' => 'int']],
    ['method' => 'GET', 'path' => '/api/anime/popular', 'auth' => 'public', 'summary' => 'Popular anime', 'query' => ['page' => 'int', 'per_page' => 'int']],
    ['method' => 'GET', 'path' => '/api/anime/upcoming', 'auth' => 'public', 'summary' => 'Upcoming anime', 'query' => ['page' => 'int', 'per_page' => 'int']],
    ['method' => 'GET', 'path' => '/api/anime/search', 'auth' => 'public', 'summary' => 'Search anime', 'query' => ['q' => 'string', 'genre' => 'string', 'year' => 'int', 'format' => 'string', 'status' => 'string', 'sort' => 'string', 'page' => 'int', 'per_page' => 'int']],
    ['method' => 'GET', 'path' => '/api/anime/{id}', 'auth' => 'public', 'summary' => 'Anime details by AniList ID'],
    ['method' => 'GET', 'path' => '/api/anime/{id}/episodes', 'auth' => 'public', 'summary' => 'Episode metadata by AniList ID (AniZip)', 'query' => ['page' => 'int', 'limit' => 'int', 'mal_id' => 'int?']],

    // --- Watchlist --------------------------------------------------------
    ['method' => 'GET', 'path' => '/api/watchlist', 'auth' => 'user', 'summary' => 'List watchlist', 'query' => ['category' => 'string']],
    ['method' => 'POST', 'path' => '/api/watchlist', 'auth' => 'user', 'summary' => 'Add/update entry', 'body' => ['anime_id' => 'int', 'title' => 'string', 'cover_image' => 'string', 'category' => 'string']],
    ['method' => 'GET', 'path' => '/api/watchlist/{anime_id}', 'auth' => 'user', 'summary' => 'Get entry'],
    ['method' => 'PATCH', 'path' => '/api/watchlist/{anime_id}', 'auth' => 'user', 'summary' => 'Update category', 'body' => ['category' => 'string']],
    ['method' => 'DELETE', 'path' => '/api/watchlist/{anime_id}', 'auth' => 'user', 'summary' => 'Remove entry'],
    ['method' => 'GET', 'path' => '/api/watchlist/{anime_id}/status', 'auth' => 'user', 'summary' => 'Membership status'],

    // --- History ----------------------------------------------------------
    ['method' => 'GET', 'path' => '/api/history', 'auth' => 'user', 'summary' => 'List history', 'query' => ['limit' => 'int']],
    ['method' => 'DELETE', 'path' => '/api/history', 'auth' => 'user', 'summary' => 'Clear history'],
    ['method' => 'POST', 'path' => '/api/history/sync', 'auth' => 'user', 'summary' => 'Sync progress', 'body' => ['anime_id' => 'int', 'episode' => 'int', 'progress' => 'int', 'timestamp' => 'int', 'title' => 'string?', 'cover_image' => 'string?']],
    ['method' => 'GET', 'path' => '/api/history/{anime_id}', 'auth' => 'user', 'summary' => 'Latest entry for an anime'],
    ['method' => 'DELETE', 'path' => '/api/history/{anime_id}', 'auth' => 'user', 'summary' => 'Delete entries for an anime'],
];

api_response([
    'name' => 'AnimeCinema API',
    'version' => 1,
    'base_url' => (APP_BASE_URL ?: '') . '/api',
    'auth' => [
        'type' => 'Bearer',
        'header' => 'Authorization: Bearer <token>',
        'token_ttl_days' => (int) round(((int) env('API_TOKEN_TTL', 2592000)) / 86400),
    ],
    'response_shape' => [
        'success' => '<payload>',
        'error' => ['error' => true, 'message' => 'string', 'status' => 'int'],
    ],
    'endpoints' => $endpoints,
]);
