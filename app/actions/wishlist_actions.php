<?php
declare(strict_types=1);

load_files(['app/models/wishlist.php']);

/**
 * Procedural Wishlist Actions (business logic delegating DB access to app/models/wishlist.php)
 */
function wishlist_action_toggle(array &$state): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'You must be logged in to manage your wishlist.';
        return;
    }

    $animeId = (int) ($state['anime_id'] ?? 0);
    if ($animeId <= 0) return;

    $existing = model_wishlist_find((int) $user['id'], $animeId);

    if ($existing) {
        model_wishlist_delete((int) $user['id'], $animeId);
        $state['in_wishlist'] = false;
    } else {
        model_wishlist_upsert(
            (int) $user['id'],
            $animeId,
            (string) ($state['anime_title'] ?? 'Unknown'),
            (string) ($state['anime_cover'] ?? ''),
            (string) ($state['category'] ?? 'plan_to_watch')
        );
        $state['in_wishlist'] = true;
    }

    $state['error'] = '';
}

function wishlist_action_update_category(array &$state): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }

    $animeId = (int) ($state['anime_id'] ?? 0);
    $category = (string) ($state['category'] ?? 'plan_to_watch');

    model_wishlist_upsert(
        (int) $user['id'],
        $animeId,
        (string) ($state['anime_title'] ?? 'Unknown'),
        (string) ($state['anime_cover'] ?? ''),
        $category
    );

    $state['success'] = true;
    $state['in_wishlist'] = true;
    $state['current_category'] = $category;
}

function wishlist_action_remove(array &$state): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }

    $animeId = (int) ($state['anime_id'] ?? 0);
    model_wishlist_delete((int) $user['id'], $animeId);
    $state['success'] = true;
}

function wishlist_get_for_user(int $userId, ?string $category = null): array
{
    return model_wishlist_list($userId, $category);
}

function wishlist_check_exists(int $userId, int $animeId): bool
{
    return model_wishlist_find($userId, $animeId) !== null;
}
