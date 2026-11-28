<?php
declare(strict_types=1);

load_files(['app/actions/watch_actions.php']);

function history_page_state(array $props = []): array
{
    $lazy = (bool) ($props['lazy'] ?? false);
    $user = auth_user('user');
    $history = (!$lazy && $user) ? watch_get_history((int) $user['id'], null, 50) : [];

    return [
        'lazy' => $lazy,
        'history' => $history,
    ];
}

function history_page_action_init(array &$state): void
{
    $user = auth_user('user');
    $state['history'] = $user ? watch_get_history((int) $user['id'], null, 50) : [];
    $state['lazy'] = false;
}

function history_page_skeleton(array $state): void
{
    ?>
    <div class="history-page max-w-[1400px] mx-auto px-6 lg:px-16 py-16">
        <div class="skeleton-shimmer h-12 w-72 rounded-xl mb-4"></div>
        <div class="skeleton-shimmer h-4 w-96 rounded-md mb-12"></div>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            <?php for ($i = 0; $i < 6; $i++): ?>
                <div class="rounded-[2rem] bg-surface-container overflow-hidden">
                    <div class="skeleton-shimmer h-52 w-full"></div>
                    <div class="p-6 space-y-3">
                        <div class="skeleton-shimmer h-5 w-3/4 rounded"></div>
                        <div class="skeleton-shimmer h-10 w-full rounded-xl"></div>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php
}

function history_page_render(array $state): void
{
    $history = $state['history'] ?? [];
    ?>
    <div class="history-page max-w-[1400px] mx-auto px-6 lg:px-16 py-16 animate-fadeInUp">
        <header class="mb-12 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div>
                <h1 class="font-headline text-5xl font-black tracking-tightest mb-3">
                    Watch <span class="text-transparent bg-clip-text bg-gradient-to-r from-on-surface-variant to-on-surface">History</span>
                </h1>
                <p class="text-on-surface-variant font-medium">Your viewing journey — resume, revisit, or remove.</p>
            </div>

            <?php if (!empty($history)): ?>
                <button class="shrink-0 px-6 py-3 bg-surface-container-highest rounded-2xl text-xs font-black uppercase tracking-widest text-on-surface-variant hover:text-error transition-all"
                    data-click.confirm="clear_all_history"
                    data-confirm-title="Clear Watch History"
                    data-confirm-message="Wipe your entire watch history? This cannot be undone."
                    data-confirm-yes="Yes, Clear"
                    data-confirm-no="Cancel">
                    <span class="material-symbols-outlined text-sm align-middle mr-1">delete_sweep</span>
                    Clear All History
                </button>
            <?php endif; ?>
        </header>

        <?php if (empty($history)): ?>
            <div class="py-32 flex flex-col items-center justify-center text-center bg-surface-container/30 rounded-[3rem] border-2 border-dashed border-outline-variant/10">
                <div class="w-24 h-24 rounded-full bg-surface-container-highest flex items-center justify-center mb-6">
                    <span class="material-symbols-outlined text-4xl text-on-surface-variant/30">history</span>
                </div>
                <h2 class="text-2xl font-black mb-2">Nothing here yet.</h2>
                <p class="text-on-surface-variant font-medium mb-8">Start watching to build your history.</p>
                <a href="/" data-navigate class="btn-premium py-3 px-10">Discover Titles</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                <?php foreach ($history as $item): ?>
                    <div class="card group relative flex flex-col bg-surface-container rounded-[2rem] overflow-hidden hover:bg-surface-container-high transition-all">
                        <div class="absolute top-0 left-0 w-full h-1 bg-white/5 z-20">
                            <div class="h-full bg-primary shadow-[0_0_12px_rgba(204,151,255,0.7)] transition-all"
                                style="width: <?= (int) $item['progress'] ?>%"></div>
                        </div>

                        <div class="relative h-52 overflow-hidden">
                            <img src="<?= htmlspecialchars($item['cover_image']) ?>"
                                alt="<?= htmlspecialchars($item['title']) ?>"
                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-60">
                            <div class="absolute inset-0 bg-gradient-to-t from-bg via-transparent to-transparent"></div>
                            <div class="absolute bottom-4 left-5 right-5">
                                <span class="inline-block px-3 py-1 bg-primary/20 text-primary text-[10px] font-black uppercase tracking-widest rounded-lg border border-primary/20 backdrop-blur-md">
                                    Ep <?= $item['episode'] ?> &bull; <?= (int) $item['progress'] ?>% viewed
                                </span>
                            </div>
                        </div>

                        <div class="p-6 flex flex-col flex-1 gap-4">
                            <h3 class="font-headline text-lg font-black truncate group-hover:text-primary transition-colors">
                                <?= htmlspecialchars($item['title']) ?>
                            </h3>
                            <div class="flex items-center gap-3 mt-auto">
                                <a href="/watch/<?= $item['anime_id'] ?>?ep=<?= $item['episode'] ?>" data-navigate
                                    class="flex-1 py-2.5 bg-primary text-bg rounded-xl font-black text-[10px] uppercase tracking-widest text-center hover:scale-[1.02] active:scale-95 transition-all shadow-lg shadow-primary/20">
                                    Resume
                                </a>
                                <?= component_render('anime_remove_btn', ['anime_id' => $item['anime_id'], 'type' => 'history']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

