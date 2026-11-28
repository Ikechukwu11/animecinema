<?php
declare(strict_types=1);

/**
 * GET /api
 *
 * Machine-readable API index. Public.
 */
api_require_method('GET');

api_response([
    'name' => 'AnimeCinema API',
    'version' => 1,
    'status' => 'ok',
    'documentation' => '/api-docs',
    'endpoints' => [
        'GET  /api/health' => 'Service health check',
        'POST /api/auth/login' => 'Email/password login (returns Bearer token)',
        'POST /api/auth/register' => 'Create an account (returns Bearer token)',
        'GET  /api/auth/me' => 'Current authenticated user',
        'POST /api/auth/logout' => 'Revoke the current token',
        'GET  /api/user/profile' => 'Get the current profile',
        'PATCH /api/user/profile' => 'Update username/email',
        'PATCH /api/user/password' => 'Change password',
        'GET  /api/user/settings' => 'Get theme/auto-play settings',
        'PATCH /api/user/settings' => 'Update settings',
        'GET  /api/anime/trending' => 'Trending anime (public)',
        'GET  /api/anime/popular' => 'Popular anime (public)',
        'GET  /api/anime/upcoming' => 'Upcoming anime (public)',
        'GET  /api/anime/search' => 'Search anime (public)',
        'GET  /api/anime/{id}' => 'Anime details (public)',
        'GET  /api/anime/{id}/episodes' => 'Episode metadata via AniZip (public)',
        'GET  /api/watchlist' => 'List watchlist entries',
        'POST /api/watchlist' => 'Add/update a watchlist entry',
        'GET  /api/watchlist/{anime_id}' => 'Get a watchlist entry',
        'PATCH /api/watchlist/{anime_id}' => 'Update category',
        'DELETE /api/watchlist/{anime_id}' => 'Remove an entry',
        'GET  /api/watchlist/{anime_id}/status' => 'Check membership',
        'GET  /api/history' => 'List watch history',
        'DELETE /api/history' => 'Clear watch history',
        'POST /api/history/sync' => 'Sync playback progress',
        'GET  /api/history/{anime_id}' => 'Latest entry for an anime',
        'DELETE /api/history/{anime_id}' => 'Delete entries for an anime',
    ],
]);
