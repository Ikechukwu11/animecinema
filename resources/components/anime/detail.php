<?php
declare(strict_types=1);

load_files([
    'app/actions/anilist_actions.php',
    'app/actions/watch_actions.php',
    'app/actions/wishlist_actions.php',
]);

function anime_detail_state(array $props = []): array
{
    $id = (int) ($props['anime_id'] ?? 0);
    $lazy = (bool) ($props['lazy'] ?? false);
    if ($lazy) {
        return [
            'anime_id' => $id,
            'lazy'     => true,
            'anime'    => null,
            'continue' => 1,
        ];
    }

    $anime = anilist_get_complete_details($id);
    $continue = 1;
    if ($anime && auth_check('user')) {
        $userId = (int) auth_user('user')['id'];
        $history = watch_get_history($userId, $id, 1);
        $continue = (int) ($history[0]['episode'] ?? 1);
    }

    return [
        'anime_id' => $id,
        'lazy'     => false,
        'anime'    => $anime,
        'continue' => $continue,
    ];
}

function anime_detail_action_init(array &$state): void
{
    $id = (int) ($state['anime_id'] ?? 0);
    $anime = anilist_get_complete_details($id);
    $continue = 1;
    if ($anime && auth_check('user')) {
        $userId = (int) auth_user('user')['id'];
        $history = watch_get_history($userId, $id, 1);
        $continue = (int) ($history[0]['episode'] ?? 1);
    }
    $state['anime'] = $anime;
    $state['continue'] = $continue;
    $state['lazy'] = false;
}

function anime_detail_skeleton(array $state): void
{
    ?>
    <div class="details-page pb-24">
        <div class="skeleton-shimmer h-[500px] md:h-[650px] w-full"></div>
        <div class="max-w-[1400px] mx-auto px-8 md:px-16 mt-10 grid grid-cols-1 lg:grid-cols-12 gap-12">
            <div class="lg:col-span-8 space-y-6">
                <div class="skeleton-shimmer h-8 w-48 rounded-xl"></div>
                <div class="skeleton-shimmer h-4 w-full rounded"></div>
                <div class="skeleton-shimmer h-4 w-5/6 rounded"></div>
                <div class="skeleton-shimmer h-4 w-2/3 rounded"></div>
            </div>
            <div class="lg:col-span-4">
                <div class="skeleton-shimmer h-72 w-full rounded-[2rem]"></div>
            </div>
        </div>
    </div>
    <?php
}

function anime_detail_render(array $state): void
{
    $id = (int) ($state['anime_id'] ?? 0);
    $anime = $state['anime'] ?? null;
    $continue = (int) ($state['continue'] ?? 1);

    if (!$anime) {
        http_response_code(404);
        echo "<div class='text-center py-20'><h1>404</h1><p>Title not found.</p></div>";
        return;
    }

    $title = $anime['title']['english'] ?? $anime['title']['romaji'] ?? 'Unknown';
    $banner = $anime['bannerImage'] ?? $anime['coverImage']['extraLarge'] ?? $anime['coverImage']['large'] ?? '';
    ?>
    <div class="details-page pb-24">
        <section class="relative h-[600px] md:h-[800px] w-full overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-t from-bg via-bg/40 to-transparent z-10"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-bg via-bg/20 to-transparent z-10"></div>

            <img src="<?= htmlspecialchars($banner) ?>"
                alt="<?= htmlspecialchars($title) ?>"
                class="absolute inset-0 w-full h-full object-cover transform scale-105 opacity-60">

            <div class="absolute bottom-0 left-0 w-full z-20 px-8 md:px-16 pb-20">
                <div class="max-w-4xl space-y-6">
                    <div class="flex flex-wrap gap-3 mb-4">
                        <span class="bg-primary/20 text-primary text-[10px] font-bold uppercase tracking-widest px-3 py-1.5 rounded-md backdrop-blur-md border border-primary/20">
                            <?= htmlspecialchars($anime['format'] ?? 'ANIME') ?>
                        </span>
                        <?php foreach (array_slice($anime['genres'] ?? [], 0, 3) as $genre): ?>
                            <span class="bg-surface-highest/50 text-muted text-[10px] font-bold uppercase tracking-widest px-3 py-1.5 rounded-md backdrop-blur-md border border-outline">
                                <?= htmlspecialchars($genre) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>

                    <h1 class="text-5xl md:text-7xl font-headline font-black tracking-tighter leading-[0.95] drop-shadow-2xl">
                        <?= htmlspecialchars($title) ?>
                    </h1>

                    <p class="text-lg text-muted max-w-2xl font-body leading-relaxed line-clamp-3">
                        <?= htmlspecialchars(strip_tags($anime['description'] ?? '')) ?>
                    </p>

                    <div class="flex flex-wrap gap-4 pt-6">
                        <a href="/watch/<?= $id ?>?ep=<?= $continue ?>"
                            data-navigate
                            class="btn-premium px-10 py-5 rounded-xl font-bold flex items-center gap-3 hover:scale-105 active:scale-95 transition-all shadow-[0_0_40px_rgba(204,151,255,0.2)]">
                            <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">play_arrow</span>
                            Stream Now
                        </a>

                        <?= component_render('anime/wishlist_btn', [
                            'anime_id'    => $id,
                            'anime_title' => $title,
                            'anime_cover' => $anime['coverImage']['extraLarge'] ?? $banner,
                            'mode'        => 'minimal',
                        ]); ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="max-w-[1400px] mx-auto px-8 md:px-16 -mt-12 relative z-30">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
                <div class="lg:col-span-8 space-y-16">
                    <div class="space-y-6">
                        <h2 class="font-headline text-3xl font-black tracking-tightest">Storyline</h2>
                        <div class="text-muted text-lg leading-relaxed space-y-4">
                            <?= $anime['description'] ?>
                        </div>
                    </div>

                    <div class="space-y-8">
                        <div class="flex items-center justify-between">
                            <h2 class="font-headline text-3xl font-black tracking-tightest">Episodes</h2>
                            <?php if (!empty($anime['nextAiringEpisode'])): ?>
                                <span class="text-primary text-xs font-bold uppercase tracking-widest bg-primary/10 px-3 py-1 rounded-full border border-primary/20">
                                    Next: Ep <?= $anime['nextAiringEpisode']['episode'] ?> in <?= round($anime['nextAiringEpisode']['timeUntilAiring'] / 86400) ?>d
                                </span>
                            <?php endif; ?>
                        </div>

                        <?= component_render_lazy('anime/episodes', [
                            'anilist_id'     => $id,
                            'mal_id'         => $anime['mal_id'] ?? $id,
                            'total_episodes' => $anime['episodes'] ?? 0,
                        ]); ?>
                    </div>
                </div>

                <div class="lg:col-span-4 space-y-10">
                    <div class="bg-surface-container rounded-[2rem] p-8 space-y-10 border border-outline shadow-2xl">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-surface-highest/40 p-4 rounded-2xl border border-outline">
                                <span class="text-muted text-[10px] font-bold uppercase tracking-widest block mb-1">Score</span>
                                <span class="text-primary text-2xl font-black"><?= $anime['averageScore'] ?? '??' ?>%</span>
                            </div>
                            <div class="bg-surface-highest/40 p-4 rounded-2xl border border-outline">
                                <span class="text-muted text-[10px] font-bold uppercase tracking-widest block mb-1">Status</span>
                                <span class="text-main text-sm font-bold truncate uppercase"><?= str_replace('_', ' ', (string) ($anime['status'] ?? '')) ?></span>
                            </div>
                        </div>

                        <div class="space-y-6">
                            <h3 class="text-muted text-[10px] font-bold uppercase tracking-[0.2em]">Quick Specs</h3>
                            <div class="grid grid-cols-1 gap-y-4 text-sm font-medium">
                                <div class="flex justify-between border-b border-outline pb-3">
                                    <span class="text-muted">Studio</span>
                                    <span class="text-main"><?= htmlspecialchars($anime['studios']['nodes'][0]['name'] ?? 'Unknown') ?></span>
                                </div>
                                <div class="flex justify-between border-b border-outline pb-3">
                                    <span class="text-muted">Season</span>
                                    <span class="text-main"><?= htmlspecialchars(($anime['season'] ?? '') . ' ' . ($anime['seasonYear'] ?? '')) ?></span>
                                </div>
                                <div class="flex justify-between border-b border-outline pb-3">
                                    <span class="text-muted">Format</span>
                                    <span class="text-main"><?= htmlspecialchars($anime['format'] ?? 'TV') ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($anime['relations']['edges'])): ?>
                        <?= component_render('anime/relations', ['relations' => $anime['relations']['edges']]); ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>
    <?php
}

