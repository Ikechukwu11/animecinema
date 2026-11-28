<?php
load_files(['app/actions/anilist_actions.php', 'app/actions/wishlist_actions.php']);

function home_hero_state(array $props = [])
{
    $anime = $props['anime'] ?? null;
    if (!$anime) {
        $trending = anilist_get_trending(1, 1);
        $anime = $trending['media'][0] ?? null;
    }

    return [
        'anime' => $anime,
        'loading' => false
    ];
}

function home_hero_render(array $state)
{
    $anime = $state['anime'];
    if (!$anime) return '';

    $title = $anime['title']['english'] ?? $anime['title']['romaji'];
    $banner = $anime['bannerImage'] ?? $anime['coverImage']['extraLarge'];
    $description = strip_tags($anime['description'] ?? '');
?>
    <section class="relative h-[500px] md:h-[600px] w-full overflow-hidden group">
        <!-- Background Layer -->
        <div class="absolute inset-0 z-0">
            <div class="absolute inset-0 bg-gradient-to-t from-bg via-bg/25 to-transparent z-10"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-bg/85 via-bg/20 to-transparent z-10"></div>
            <?php if ($banner): ?>
                <img src="<?= htmlspecialchars($banner) ?>" class="w-full h-full object-cover object-center scale-105 group-hover:scale-110 transition-transform duration-[2s] ease-out opacity-85">
            <?php endif; ?>
        </div>

        <!-- Content Overlay -->
        <div class="relative z-20 h-full flex flex-col justify-end px-8 md:px-16 pb-12 md:pb-16 max-w-4xl space-y-5">
            <div class="flex items-center gap-3">
                <span class="bg-secondary-container/30 text-secondary text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-md backdrop-blur-md border border-secondary/20">
                    Trending #1
                </span>
                <span class="flex items-center gap-1 text-primary text-sm font-bold">
                    <span class="material-symbols-outlined text-sm" style="font-variation-settings: 'FILL' 1;">star</span>
                    <?= (int)$anime['averageScore'] ?>% Rating
                </span>
            </div>

            <h1 class="font-headline text-3xl md:text-5xl font-black tracking-tighter mb-4 text-glow leading-[0.9] drop-shadow-2xl">
                <?= htmlspecialchars($title) ?>
            </h1>

            <p class="font-body text-on-surface-variant text-lg md:text-xl mb-8 leading-relaxed max-w-2xl line-clamp-3">
                <?= htmlspecialchars($description) ?>
            </p>

            <div class="flex items-center flex-wrap gap-4 pt-4 relative">
                <a href="/anime/<?= $anime['id'] ?>" data-navigate class="btn-premium px-4 py-2 rounded-xl font-bold flex justify-center items-center gap-3 hover:scale-105 active:scale-95 transition-all shadow-[0_0_40px_rgba(204,151,255,0.2)]">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">play_arrow</span>
                    Watch Now
                </a>
                <?= component_render('anime_wishlist_btn', [
                    'anime_id'    => $anime['id'],
                    'anime_title' => $title,
                    'anime_cover' => $anime['coverImage']['extraLarge'] ?? $banner,
                    'mode'        => 'hero',
                ]); ?>
            </div>
        </div>
    </section>
<?php
}
