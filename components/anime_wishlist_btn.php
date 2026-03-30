<?php
/**
 * Component: Anime Wishlist Button (Universal Manager)
 * A state-aware component for managing watchlist presence and categorization.
 * 
 * Props:
 * - anime_id (int)
 * - anime_title (string)
 * - anime_cover (string)
 * - mode (string) 'hero', 'card', 'minimal'
 * - color (string) Tailwind color class for active state
 */
return function(array $props) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    
    $animeId = (int)$props['anime_id'];
    $mode = $props['mode'] ?? 'card';
    $userId = auth_check('user') ? auth_user('user')['id'] : null;
    
    // Check current status
    $status = 'none';
    if ($userId) {
        $row = db_query("SELECT category FROM wishlists WHERE user_id = ? AND anime_id = ?", [$userId, $animeId])->fetch();
        $status = $row['category'] ?? 'none';
    }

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
        $btnClasses .= "bg-surface-container-highest/60 backdrop-blur-2xl text-on-surface px-10 py-5 rounded-2xl font-black text-sm hover:bg-surface-bright active:scale-95 shadow-[0_20px_40px_rgba(0,0,0,0.3)] ";
    } elseif ($mode === 'minimal') {
        $btnClasses .= "bg-surface-container-highest/40 backdrop-blur-xl text-on-surface px-8 py-4 rounded-xl font-bold hover:bg-surface-bright active:scale-95 ";
    } else { // card mode
        $btnClasses .= "w-11 h-11 bg-black/40 backdrop-blur-md rounded-2xl text-on-surface hover:bg-primary hover:text-bg ";
    }
?>

<div class="relative inline-block text-left wishlist-manager-container" data-anime-id="<?= $animeId ?>">
    <button type="button" 
            class="<?= $btnClasses ?> <?= $isInList ? 'border-primary/50' : '' ?>"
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
                <span>Add to Watchlist</span>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($mode !== 'card'): ?>
            <span class="material-symbols-outlined text-xs opacity-40 group-hover:rotate-180 transition-transform">expand_more</span>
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
                       spark:click="call:wishlist_action_update_category,anime_id:<?= $animeId ?>,category:<?= $key ?>,anime_title:<?= htmlspecialchars(json_encode($props['anime_title'] ?? 'Title')) ?>,anime_cover:<?= htmlspecialchars(json_encode($props['anime_cover'] ?? '')) ?>,target:closest('.wishlist-manager-container'),yield:component_render,name:anime_wishlist_btn,props:<?= htmlspecialchars(json_encode($props)) ?>.status=<?= $key ?>">
                        <span class="material-symbols-outlined text-sm <?= ($status === $key) ? '' : $opt['color'] ?>" <?= ($status === $key) ? "style=\"font-variation-settings: 'FILL' 1;\"" : '' ?>><?= $opt['icon'] ?></span>
                        <?= $opt['label'] ?>
                    </button>
                <?php endforeach; ?>
                
                <?php if ($isInList): ?>
                    <div class="border-t border-outline-variant/10 my-1"></div>
                    <button 
                       class="w-full flex items-center gap-3 px-4 py-2.5 rounded-xl text-xs font-bold text-error hover:bg-error/10 transition-all"
                       spark:click="call:wishlist_action_remove,anime_id:<?= $animeId ?>,confirm:'Remove from your collection?',target:closest('.wishlist-manager-container'),yield:component_render,name:anime_wishlist_btn,props:<?= htmlspecialchars(json_encode($props)) ?>.status=none">
                        <span class="material-symbols-outlined text-sm">delete</span>
                        Remove from List
                    </button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php }; ?>
