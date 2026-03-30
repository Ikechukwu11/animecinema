<?php
/**
 * Component: Anime Remove Button
 * A simple, reusable button for removing items from history or watchlist.
 */
return function(array $props) {
    $animeId = $props['anime_id'];
    $type = $props['type'] ?? 'history'; // 'history' or 'watchlist'
    $action = ($type === 'history') ? 'watch_action_remove_entry' : 'wishlist_action_remove';
    $label = ($type === 'history') ? 'Remove from History' : 'Remove from List';
?>
<button type="button" 
        class="p-2.5 bg-surface-container-highest/40 hover:bg-error/10 text-on-surface-variant hover:text-error rounded-xl transition-all group backdrop-blur-md active:scale-95 focus:ring-1 focus:ring-error/20"
        title="<?= $label ?>"
        spark:click="call:<?= $action ?>,anime_id:<?= $animeId ?>,target:closest('.card'),remove:true,confirm:'Are you sure you want to delete this? This action cannot be undone.'">
    <span class="material-symbols-outlined text-sm group-hover:scale-110 transition-transform">delete</span>
</button>
<?php }; ?>
