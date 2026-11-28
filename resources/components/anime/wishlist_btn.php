<?php

/**
 * Component: Anime Wishlist Button (Universal Manager)
 * A state-aware component for managing watchlist presence and categorization.
 */

load_files(['app/actions/wishlist_actions.php']);

function anime_wishlist_btn_state(array $props = [])
{
    $animeId = (int)($props['anime_id'] ?? 0);
    $userId = auth_check('user') ? auth_user('user')['id'] : null;

    // Check current status
    $status = $props['status'] ?? 'none';

    if ($status === 'none' && $userId && $animeId) {
        $row = db_query("SELECT category FROM wishlists WHERE user_id = ? AND anime_id = ?", [$userId, $animeId])->fetch();
        $status = $row['category'] ?? 'none';
    }

    return [
        'anime_id'    => $animeId,
        'anime_title' => $props['anime_title'] ?? 'Unknown',
        'anime_cover' => $props['anime_cover'] ?? '',
        'mode'        => $props['mode'] ?? 'card',
        'status'      => $status,
        'user_id'     => $userId
    ];
}

/**
 * Action Bridges to bridge SPA positional args to associative state expected by wishlist_actions.php
 */
function anime_wishlist_btn_action_update_category(array &$state, int $anime_id, string $category, string $title, string $cover)
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $state['anime_id'] = $anime_id;
    $state['category'] = $category;
    $state['anime_title'] = $title;
    $state['anime_cover'] = $cover;
    $state['status'] = $category; // Update local status for re-render

    wishlist_action_update_category($state);
}

function anime_wishlist_btn_action_remove(array &$state, int $anime_id)
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $state['anime_id'] = $anime_id;
    $state['status'] = 'none'; // Update local status for re-render

    wishlist_action_remove($state);
}

function anime_wishlist_btn_render(array $state)
{
    if (!auth_check('user')) {
        return;
    }

    $animeId = $state['anime_id'];
    $mode = $state['mode'];
    $userId = $state['user_id'];
    $status = $state['status'];

    $options = [
        'watching' => ['label' => 'Watching', 'icon' => 'play_circle', 'color' => 'text-primary'],
        'plan_to_watch' => ['label' => 'Plan to Watch', 'icon' => 'schedule', 'color' => 'text-on-surface-variant'],
        'completed' => ['label' => 'Completed', 'icon' => 'check_circle', 'color' => 'text-green-400'],
        'on_hold' => ['label' => 'On Hold', 'icon' => 'pause_circle', 'color' => 'text-yellow-400'],
        'dropped' => ['label' => 'Dropped', 'icon' => 'cancel', 'color' => 'text-error'],
    ];

    $isInList = ($status !== 'none');
    $current = $options[$status] ?? null;

    // Render logic for different modes
    $btnClasses = "flex items-center justify-center gap-3 transition-all duration-300 relative group ";

    if ($mode === 'hero') {
        $btnClasses .= "bg-surface-container-highest/60 backdrop-blur-2xl text-on-surface px-4 py-2 rounded-xl font-black text-sm hover:bg-surface-bright active:scale-95 shadow-[0_20px_40px_rgba(0,0,0,0.3)] ";
    } elseif ($mode === 'minimal') {
        $btnClasses .= "bg-surface-container-highest/40 backdrop-blur-xl text-on-surface px-8 py-4 rounded-xl font-bold hover:bg-surface-bright active:scale-95 ";
    } else { // card mode
        $btnClasses .= "w-11 h-11 bg-black/40 backdrop-blur-md rounded-2xl text-on-surface hover:bg-primary hover:text-bg ";
    }
?>

    <div class="relative inline-block text-left wishlist-manager-container" data-anime-id="<?= $animeId ?>">
        <button type="button"
            class="<?= $btnClasses ?> <?= $isInList ? 'border-primary/50 text-primary' : '' ?>"
            onclick="const d = this.nextElementSibling; document.querySelectorAll('.wishlist-dropdown').forEach(x => x !== d && x.classList.add('hidden')); d.classList.toggle('hidden');">

            <?php if ($isInList): ?>
                <span class="material-symbols-outlined <?= $mode !== 'card' ? ($current['color'] ?? 'text-primary') : '' ?>" style="font-variation-settings: 'FILL' 1;">
                    <?= $current['icon'] ?? 'bookmark_added' ?>
                </span>
                <?php if ($mode !== 'card'): ?>
                    <span class="truncate"><?= $current['label'] ?></span>
                <?php endif; ?>
            <?php else: ?>
                <span class="material-symbols-outlined">add</span>
                <?php if ($mode !== 'card'): ?>
                    <span class="hidden md:flex">Add to Watchlist</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($mode !== 'card'): ?>
                <!-- <span class="material-symbols-outlined text-xs opacity-40 group-hover:rotate-180 transition-transform">expand_more</span> -->
            <?php endif; ?>
        </button>

        <!-- Dropdown Menu -->
        <div class="wishlist-dropdown hidden absolute <?= $mode === 'hero' ? 'top-full mt-4' : 'bottom-full mb-4 md:bottom-auto md:top-full md:mt-2' ?> right-0 w-56 bg-surface-container-highest border border-outline-variant/20 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.5)] z-[100] overflow-hidden backdrop-blur-3xl animate-fadeInUp">
            <div class="p-2 space-y-1">
                <?php if (!$userId): ?>
                    <div class="p-4 text-center">
                        <p class="text-[10px] font-black uppercase tracking-widest text-on-surface-variant mb-3">Login Required</p>
                        <a href="/login" data-navigate class="block w-full py-2 bg-primary text-bg rounded-lg text-xs font-black uppercase tracking-widest">Sign In</a>
                    </div>
                <?php else: ?>
                    <p class="px-4 py-2 text-[9px] font-black uppercase tracking-[0.2em] text-on-surface-variant opacity-50">Set Status</p>
                    <?php foreach ($options as $key => $opt): ?>
                        <button
                            class="w-full flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-bold text-on-surface hover:text-primary hover:bg-primary/10 transition-all <?= ($status === $key) ? 'bg-primary/5 text-primary' : '' ?>"
                            data-click="update_category"
                            data-args='[<?= $animeId ?>, "<?= $key ?>", <?= json_encode($state['anime_title']) ?>, <?= json_encode($state['anime_cover']) ?>]'>
                            <span class="material-symbols-outlined text-sm <?= ($status === $key) ? '' : $opt['color'] ?>" <?= ($status === $key) ? "style=\"font-variation-settings: 'FILL' 1;\"" : '' ?>><?= $opt['icon'] ?></span>
                            <?= $opt['label'] ?>
                        </button>
                    <?php endforeach; ?>

                    <?php if ($isInList): ?>
                        <div class="border-t border-outline-variant/10 my-1"></div>
                        <button
                            class="w-full flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-bold text-error hover:bg-error/10 transition-all"
                            data-click-confirm="remove"
                            data-confirm="Remove this anime from your list?"
                            data-args='[<?= $animeId ?>]'>
                            <span class="material-symbols-outlined text-sm">delete</span>
                            Remove from List
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php
}
