<?php
declare(strict_types=1);

/**
 * Procedural Wishlist Controller
 */
function wishlist_action_toggle(array &$state) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'You must be logged in to manage your wishlist.';
        return;
    }
    
    $animeId = (int)$state['anime_id'];
    
    // Check if the anime already exists in DB for this user
    $existing = db_query("SELECT id FROM wishlists WHERE user_id = ? AND anime_id = ?", [$user['id'], $animeId])->fetchColumn();
    
    if ($existing) {
        db_query("DELETE FROM wishlists WHERE id = ?", [$existing]);
        $state['in_wishlist'] = false;
        $state['error'] = '';
    } else {
        model_create('wishlists', [
            'user_id' => $user['id'],
            'anime_id' => $animeId,
            'title' => $state['anime_title'] ?? 'Unknown',
            'cover_image' => $state['anime_cover'] ?? ''
        ]);
        $state['in_wishlist'] = true;
        $state['error'] = '';
    }
}

function wishlist_action_update_category(array &$state) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }
    
    $animeId = (int)($state['anime_id'] ?? 0);
    $category = $state['category'] ?? 'plan_to_watch';
    
    // Upsert: check if exists, create or update
    $existing = db_query("SELECT id FROM wishlists WHERE user_id = ? AND anime_id = ?", [$user['id'], $animeId])->fetchColumn();
    
    if ($existing) {
        db_query("UPDATE wishlists SET category = ? WHERE id = ?", [$category, $existing]);
    } else {
        model_create('wishlists', [
            'user_id'     => $user['id'],
            'anime_id'    => $animeId,
            'title'       => $state['anime_title'] ?? 'Unknown',
            'cover_image' => $state['anime_cover'] ?? '',
            'category'    => $category,
        ]);
    }
    $state['success'] = true;
    $state['in_wishlist'] = true;
    $state['current_category'] = $category;
}

function wishlist_action_remove(array &$state) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    
    $user = auth_user('user');
    if (!$user) {
        $state['error'] = 'Not logged in.';
        return;
    }
    
    $animeId = (int)($state['anime_id'] ?? 0);
    db_query("DELETE FROM wishlists WHERE user_id = ? AND anime_id = ?", [$user['id'], $animeId]);
    $state['success'] = true;
}

function wishlist_get_for_user(int $userId, ?string $category = null): array {
    $sql = "SELECT * FROM wishlists WHERE user_id = ?";
    $params = [$userId];
    
    if ($category) {
        $sql .= " AND category = ?";
        $params[] = $category;
    }
    
    return db_query($sql, $params)->fetchAll();
}

function wishlist_check_exists(int $userId, int $animeId): bool {
    return (bool) db_query("SELECT 1 FROM wishlists WHERE user_id = ? AND anime_id = ?", [$userId, $animeId])->fetchColumn();
}
