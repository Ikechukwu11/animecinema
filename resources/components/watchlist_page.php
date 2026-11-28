<?php
declare(strict_types=1);

load_files(['app/actions/wishlist_actions.php']);

function watchlist_page_state(array $props = []): array
{
    $lazy = (bool) ($props['lazy'] ?? false);
    $category = (string) ($props['tab'] ?? ($_GET['tab'] ?? 'plan_to_watch'));
    $user = auth_user('user');
    $items = (!$lazy && $user) ? wishlist_get_for_user((int) $user['id'], $category) : [];

    return [
        'lazy' => $lazy,
        'tab' => $category,
        'items' => $items,
    ];
}

function watchlist_page_action_init(array &$state): void
{
    $user = auth_user('user');
    $category = (string) ($state['tab'] ?? 'plan_to_watch');
    $state['items'] = $user ? wishlist_get_for_user((int) $user['id'], $category) : [];
    $state['lazy'] = false;
}

function watchlist_page_skeleton(array $state): void
{
    ?>
    <div class="watchlist-page max-w-[1400px] mx-auto px-6 lg:px-16 py-16">
        <div class="skeleton-shimmer h-12 w-72 rounded-xl mb-4"></div>
        <div class="skeleton-shimmer h-4 w-96 rounded-md mb-12"></div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-6 md:gap-8">
            <?php for ($i = 0; $i < 12; $i++): ?>
                <div>
                    <div class="skeleton-shimmer aspect-[2/3] w-full rounded-[2rem] mb-3"></div>
                    <div class="skeleton-shimmer h-4 w-3/4 rounded"></div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php
}

function watchlist_page_render(array $state): void
{
    $currentCategory = (string) ($state['tab'] ?? 'plan_to_watch');
    $items = $state['items'] ?? [];
    $categories = [
        'plan_to_watch' => 'Plan to Watch',
        'watching' => 'Currently Watching',
        'completed' => 'Completed',
        'on_hold' => 'On Hold',
        'dropped' => 'Dropped',
    ];
    ?>
    <div class="watchlist-page max-w-[1400px] mx-auto px-6 lg:px-16 py-16 animate-fadeInUp">
        <header class="mb-12 flex flex-col md:flex-row md:items-end justify-between gap-8">
            <div>
                <h1 class="font-headline text-5xl font-black tracking-tightest mb-4">My <span class="text-primary">Watchlist</span></h1>
                <p class="text-on-surface-variant max-w-2xl font-medium">Your personal curated collection of cinematic journeys. Organized, categorized, and ready for your next session.</p>
            </div>

            <div class="flex bg-surface-container-high p-1 rounded-2xl border border-outline-variant/10 overflow-x-auto">
                <?php foreach ($categories as $key => $label): ?>
                    <a href="/watchlist?tab=<?= $key ?>"
                        data-navigate
                        class="px-6 py-2.5 rounded-xl text-xs font-black uppercase tracking-widest transition-all <?= ($currentCategory === $key) ? 'bg-primary text-bg shadow-lg shadow-primary/20' : 'text-on-surface-variant hover:text-on-surface' ?>">
                        <?= explode(' ', $label)[0] ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </header>

        <?php if (empty($items)): ?>
            <div class="py-32 flex flex-col items-center justify-center text-center bg-surface-container/30 rounded-[3rem] border-2 border-dashed border-outline-variant/10">
                <div class="w-24 h-24 rounded-full bg-surface-container-highest flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-4xl text-on-surface-variant/30">bookmark</span>
                </div>
                <h2 class="text-2xl font-black mb-2">No titles in "<?= htmlspecialchars($categories[$currentCategory] ?? $currentCategory) ?>"</h2>
                <p class="text-on-surface-variant font-medium mb-8">Start exploring the archive to build your collection.</p>
                <a href="/anime/browse" data-navigate class="btn-premium py-3 px-10">Browse Archive</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-6 md:gap-8">
                <?php foreach ($items as $item): ?>
                    <div class="card group flex flex-col h-full bg-surface-container-low overflow-hidden rounded-[2rem] border border-outline-variant/5">
                        <div class="relative aspect-[2/3] overflow-hidden">
                            <img src="<?= htmlspecialchars($item['cover_image']) ?>"
                                alt="<?= htmlspecialchars($item['title']) ?>"
                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700">
                            <div class="absolute inset-0 bg-gradient-to-t from-bg/90 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-6">
                                <a href="/anime/<?= $item['anime_id'] ?>" data-navigate class="w-full py-2.5 bg-primary text-bg rounded-xl font-black text-[10px] uppercase tracking-widest text-center shadow-xl">
                                    View Details
                                </a>
                            </div>
                        </div>

                        <div class="p-5 flex flex-col flex-1 gap-4">
                            <h3 class="font-bold text-sm line-clamp-2 min-h-[40px] group-hover:text-primary transition-colors"><?= htmlspecialchars($item['title']) ?></h3>
                            <div class="mt-auto flex items-center justify-between gap-2">
                                <?= component_render('anime_status_select', ['anime_id' => $item['anime_id'], 'status' => $item['category']]); ?>
                                <?= component_render('anime_remove_btn', ['anime_id' => $item['anime_id'], 'type' => 'watchlist']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

