<?php
declare(strict_types=1);

/**
 * Wishlist Model — all direct DB interactions for `wishlists`.
 */

function model_wishlist_find(int $userId, int $animeId): ?array
{
    $row = db_query(
        "SELECT * FROM wishlists WHERE user_id = ? AND anime_id = ? LIMIT 1",
        [$userId, $animeId]
    )->fetch();

    return $row ?: null;
}

function model_wishlist_list(int $userId, ?string $category = null): array
{
    if ($category !== null && $category !== '' && $category !== 'all') {
        return db_query(
            "SELECT * FROM wishlists WHERE user_id = ? AND category = ? ORDER BY id DESC",
            [$userId, $category]
        )->fetchAll();
    }

    return db_query(
        "SELECT * FROM wishlists WHERE user_id = ? ORDER BY id DESC",
        [$userId]
    )->fetchAll();
}

function model_wishlist_upsert(int $userId, int $animeId, string $title, string $coverImage, string $category = 'plan_to_watch'): void
{
    $existing = model_wishlist_find($userId, $animeId);
    if ($existing) {
        db_query(
            "UPDATE wishlists SET category = ?, title = ?, cover_image = ? WHERE id = ?",
            [$category, $title, $coverImage, $existing['id']]
        );
        return;
    }

    model_create('wishlists', [
        'user_id'     => $userId,
        'anime_id'    => $animeId,
        'title'       => $title,
        'cover_image' => $coverImage,
        'category'    => $category,
    ]);
}

function model_wishlist_delete(int $userId, int $animeId): void
{
    db_query(
        "DELETE FROM wishlists WHERE user_id = ? AND anime_id = ?",
        [$userId, $animeId]
    );
}
