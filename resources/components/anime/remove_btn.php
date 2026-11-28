<?php
load_files(['app/actions/wishlist_actions.php', 'app/actions/watch_actions.php']);
/**
 * Component: Anime Remove Button
 * A simple, reusable button for removing items from history or watchlist.
 */

function anime_remove_btn_state(array $props = [])
{
    $type = $props['type'] ?? 'history';
    return [
        'anime_id'    => $props['anime_id'],
        'type' => $type,
        'action' => ($type === 'history') ? 'remove_history' : 'remove_wishlist',
        'label' => ($type === 'history') ? 'Remove from History' : 'Remove from List'
    ];
}

function anime_remove_btn_action_remove_entry(array &$state, int $anime_id)
{
    $state['anime_id'] = $anime_id;
    $state['status'] = 'none'; // Update local status for re-render

    wishlist_action_remove($state);
}

function anime_remove_btn_action_remove_history(int $anime_id)
{
    $state = [
        'anime_id' => $anime_id
    ];
    watch_action_remove_entry($state);
}


function anime_remove_btn_render(array $state)
{
    $animeId = $state['anime_id'];
    $action = $state['action'];
    $label = $state['label'];
    $type = $state['type'];
?>
    <button type="button"
        class="p-2.5 bg-surface-container-highest/40 hover:bg-error/10 text-on-surface-variant hover:text-error rounded-xl transition-all group backdrop-blur-md active:scale-95 focus:ring-1 focus:ring-error/20"
        title="<?= $label ?>"
        data-click-confirm="<?= $action ?>"
        data-args="[<?= $animeId ?>]"
        data-confirm-title="<?= $label ?>"
        data-confirm="Are you sure you want to remove this anime from your <?= $type ?>? This action cannot be undone."
        data-confirm-yes="Yes, Remove">
        <span class="material-symbols-outlined text-sm group-hover:scale-110 transition-transform">delete</span>
    </button>
<?php }; ?>