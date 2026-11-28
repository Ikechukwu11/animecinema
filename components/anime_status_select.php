<?php
/**
 * Component: Anime Status Select
 * Allows users to change the status of an anime in their watchlist.
 */
return function(array $props) {
    $animeId = $props['anime_id'];
    $currentStatus = $props['status'] ?? 'plan_to_watch';
    
    $options = [
        'watching' => ['label' => 'Watching', 'icon' => 'play_circle', 'color' => 'text-primary'],
        'completed' => ['label' => 'Completed', 'icon' => 'check_circle', 'color' => 'text-green-400'],
        'on_hold' => ['label' => 'On Hold', 'icon' => 'pause_circle', 'color' => 'text-yellow-400'],
        'dropped' => ['label' => 'Dropped', 'icon' => 'cancel', 'color' => 'text-error'],
        'plan_to_watch' => ['label' => 'Plan to Watch', 'icon' => 'schedule', 'color' => 'text-on-surface-variant'],
    ];
    
    $current = $options[$currentStatus] ?? $options['plan_to_watch'];
?>
<div class="relative inline-block text-left" data-status-dropdown="<?= $animeId ?>">
    <button type="button" 
            class="flex items-center gap-2 px-4 py-2 bg-surface-container-highest rounded-xl border border-outline-variant/10 hover:border-primary/50 transition-all group"
            onclick="this.nextElementSibling.classList.toggle('hidden')">
        <span class="material-symbols-outlined text-sm <?= $current['color'] ?>"><?= $current['icon'] ?></span>
        <span class="text-xs font-bold text-on-surface"><?= $current['label'] ?></span>
        <span class="material-symbols-outlined text-xs text-on-surface-variant group-hover:rotate-180 transition-transform">expand_more</span>
    </button>
    
    <!-- Dropdown Menu -->
    <div class="hidden absolute right-0 mt-2 w-48 bg-surface-container-highest border border-outline-variant/20 rounded-xl shadow-2xl z-[100] overflow-hidden backdrop-blur-3xl animate-fadeInUp">
        <div class="py-1">
            <?php foreach ($options as $key => $opt): ?>
                <button 
                   class="w-full flex items-center gap-3 px-4 py-2.5 text-xs font-bold text-on-surface-variant hover:text-primary hover:bg-primary/10 transition-colors"
                   spark:hover="scale(1.02)"
                   spark:click="call:wishlist_action_update_category,anime_id:<?= $animeId ?>,category:<?= $key ?>,target:[data-status-dropdown='<?= $animeId ?>'],yield:component_render,name:anime_status_select,props:{anime_id:<?= $animeId ?>,status:'<?= $key ?>'}">
                    <span class="material-symbols-outlined text-sm <?= $opt['color'] ?>"><?= $opt['icon'] ?></span>
                    <?= $opt['label'] ?>
                </button>
            <?php endforeach; ?>
            
            <div class="border-t border-outline-variant/10 my-1"></div>
            
            <button 
               class="w-full flex items-center gap-3 px-4 py-2.5 text-xs font-bold text-error hover:bg-error/10 transition-colors"
               spark:click="call:wishlist_action_remove,anime_id:<?= $animeId ?>,confirm:'Are you sure you want to remove this from your list?',target:closest('.card'),remove:true">
                <span class="material-symbols-outlined text-sm">delete</span>
                Remove from List
            </button>
        </div>
    </div>
</div>
<?php }; ?>
