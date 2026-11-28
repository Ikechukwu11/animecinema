<?php
load_files(['app/actions/anilist_actions.php', 'app/actions/wishlist_actions.php']);

function anime_trending_bento_state(array $props = [])
{
    if (!empty($props['media'])) {
        return [
            'trending' => ['media' => $props['media']],
            'loading' => false
        ];
    }

    // Fallback when rendered standalone
    $trending = anilist_get_trending(1, 5);
    return [
        'trending' => $trending,
        'loading' => false
    ];
}

function anime_trending_bento_render(array $state)
{
    $trending = $state['trending']['media'];

    if (empty($trending)) return '';

    // Map trending items into bento slots
    $main = $trending[1] ?? null;
    $sec = $trending[2] ?? null;
    $ter = $trending[3] ?? null;
    $wide = $trending[4] ?? null;
?>
    <section class="max-w-[1400px] mx-auto px-8 md:px-16 mt-10 mb-16">
        <h2 class="font-headline text-3xl font-black tracking-tighter text-on-surface mb-8">Trending This Week</h2>

        <div class="grid grid-cols-1 md:grid-cols-4 md:grid-rows-2 gap-6 h-auto md:h-[600px]">

            <!-- Main Feature (2x2) -->
            <?php if ($main): ?>
                <div class="md:col-span-2 md:row-span-2 min-h-[340px] md:min-h-0 relative rounded-[2rem] overflow-hidden group shadow-2xl bg-surface-container">
                    <a href="/anime/<?= $main['id'] ?>" data-navigate class="absolute inset-0 z-10">
                        <img src="<?= $main['bannerImage'] ?? $main['coverImage']['extraLarge'] ?>"
                            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-60">
                        <div class="absolute inset-0 bg-gradient-to-t from-bg via-bg/20 to-transparent"></div>
                        <div class="absolute bottom-0 left-0 p-8 md:p-12 space-y-3">
                            <span class="bg-primary/20 text-primary text-[10px] font-bold px-3 py-1 rounded-full backdrop-blur-md border border-primary/20 uppercase tracking-widest">
                                Global Top #2
                            </span>
                            <h3 class="text-2xl md:text-5xl font-black tracking-tightest leading-none drop-shadow-2xl">
                                <?= htmlspecialchars($main['title']['english'] ?? $main['title']['romaji']) ?>
                            </h3>
                            <p class="text-on-surface-variant max-w-md line-clamp-2 text-sm md:text-base opacity-80">
                                <?= strip_tags($main['description'] ?? '') ?>
                            </p>
                        </div>
                    </a>

                    <div class="absolute top-4 right-4 z-20">
                        <?= component_render('anime_wishlist_btn', ['anime_id' => $main['id'], 'anime_title' => $main['title']['english'] ?? $main['title']['romaji'], 'anime_cover' => $main['coverImage']['extraLarge'] ?? '', 'mode' => 'card']); ?>
                    </div>

                </div>
            <?php endif; ?>

            <!-- Secondary (1x1) -->
            <?php if ($sec): ?>
                <div class="min-h-[240px] md:min-h-0 relative rounded-[2rem] overflow-hidden group shadow-xl bg-surface-container border border-outline-variant/10">
                    <a href="/anime/<?= $sec['id'] ?>" data-navigate class="absolute inset-0 z-10">
                        <img src="<?= $sec['coverImage']['large'] ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-70">
                        <div class="absolute inset-0 bg-black/40"></div>
                        <div class="absolute bottom-6 left-6">
                            <h4 class="text-xl font-black tracking-tightest leading-tight"><?= htmlspecialchars($sec['title']['english'] ?? $sec['title']['romaji']) ?></h4>
                            <p class="text-[10px] uppercase font-bold tracking-widest text-primary mt-1">Trending #3</p>
                        </div>
                    </a>
                    <div class="absolute top-4 right-4 z-20">
                        <?= component_render('anime_wishlist_btn', ['anime_id' => $sec['id'], 'anime_title' => $sec['title']['english'] ?? $sec['title']['romaji'], 'anime_cover' => $sec['coverImage']['large'] ?? '', 'mode' => 'card']); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Tertiary (1x1) -->
            <?php if ($ter): ?>
                <div class="min-h-[240px] md:min-h-0 relative rounded-[2rem] overflow-hidden group shadow-xl bg-surface-container border border-outline-variant/10">
                    <a href="/anime/<?= $ter['id'] ?>" data-navigate class="absolute inset-0 z-10">
                        <img src="<?= $ter['coverImage']['large'] ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-70">
                        <div class="absolute inset-0 bg-black/40"></div>
                        <div class="absolute bottom-6 left-6">
                            <h4 class="text-xl font-black tracking-tightest leading-tight"><?= htmlspecialchars($ter['title']['english'] ?? $ter['title']['romaji']) ?></h4>
                            <p class="text-[10px] uppercase font-bold tracking-widest text-primary mt-1">Trending #4</p>
                        </div>
                    </a>
                    <div class="absolute top-4 right-4 z-20">
                        <?= component_render('anime_wishlist_btn', ['anime_id' => $ter['id'], 'anime_title' => $ter['title']['english'] ?? $ter['title']['romaji'], 'anime_cover' => $ter['coverImage']['large'] ?? '', 'mode' => 'card']); ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Quaternary (Wide 2x1) -->
            <?php if ($wide): ?>
                <div class="md:col-span-2 min-h-[220px] md:min-h-0 relative rounded-[2rem] overflow-hidden group shadow-xl bg-surface-container border border-outline-variant/10">
                    <a href="/anime/<?= $wide['id'] ?>" data-navigate class="absolute inset-0 z-10">
                        <img src="<?= $wide['bannerImage'] ?? $wide['coverImage']['extraLarge'] ?>"
                            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-60">
                        <div class="absolute inset-0 bg-gradient-to-r from-bg via-transparent to-transparent"></div>
                        <div class="absolute inset-0 flex items-center p-8 md:p-12">
                            <div>
                                <h4 class="text-2xl md:text-3xl font-black tracking-tightest leading-tight mb-2">
                                    <?= htmlspecialchars($wide['title']['english'] ?? $wide['title']['romaji']) ?>
                                </h4>
                                <p class="text-primary text-[10px] font-bold uppercase tracking-widest">Discovery Choice</p>
                            </div>
                        </div>
                    </a>
                    <div class="absolute top-4 right-4 z-20">
                        <?= component_render('anime_wishlist_btn', ['anime_id' => $wide['id'], 'anime_title' => $wide['title']['english'] ?? $wide['title']['romaji'], 'anime_cover' => $wide['bannerImage'] ?? $wide['coverImage']['extraLarge'] ?? '', 'mode' => 'card']); ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </section>
<?php
}
