<?php
load_files(['app/actions/anilist_actions.php', 'app/actions/wishlist_actions.php']);
function anime_popular_state(array $props = [])
{
    if (!empty($props['popular'])) {
        return [
            'popular' => $props['popular'],
            'lazy' => false
        ];
    }

    if ($props['lazy'] ?? false) {
        return ['popular' => [], 'lazy' => true];
    }

    $popular = anilist_get_popular(1, 24);
    shuffle($popular);
    return [
        'popular' => $popular,
        'lazy' => false
    ];
}

function anime_popular_action_init(array &$state)
{
    $popular = anilist_get_popular(1, 24);
    shuffle($popular);
    $state['popular'] = $popular;
    $state['lazy'] = false;
}

function anime_popular_skeleton(array $state)
{
?>
    <section class="mb-12">
        <div class="skeleton-shimmer h-8 w-48 rounded-md mb-8"></div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-6">
            <?php for ($i = 0; $i < 6; $i++): ?>
                <div class="group">
                    <div class="skeleton-shimmer aspect-[2/3] w-full rounded-xl mb-3"></div>
                    <div class="skeleton-shimmer h-4 w-3/4 rounded-sm"></div>
                </div>
            <?php endfor; ?>
        </div>
    </section>
<?php
}

function anime_popular_render(array $state)
{
    $popular = $state['popular'] ?? [];
?>
    <section class="mb-12">
        <div class="flex justify-between items-end mb-8">
            <div>
                <h2 class="font-headline text-2xl font-bold">Popular Now</h2>
                <p class="text-muted text-sm mt-1">What the community is watching</p>
            </div>
            <a href="/anime/browse" data-navigate class="text-primary text-sm font-semibold hover:underline">See All</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-6">
            <?php foreach ($popular as $anime): ?>
                <div class="group block relative card-container" data-anime-id="<?= $anime['id'] ?>">
                    <a href="/anime/<?= $anime['id'] ?>" data-navigate class="block">
                        <div class="aspect-[2/3] rounded-xl overflow-hidden bg-surface-highest mb-3 relative card">
                            <img src="<?= htmlspecialchars($anime['coverImage']['large']) ?>"
                                alt="Poster"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            
                            <!-- Score -->
                            <div class="absolute bottom-2 left-2 bg-bg/80 backdrop-blur-md px-2 py-0.5 rounded text-[10px] font-bold text-primary border border-outline opacity-0 group-hover:opacity-100 transition-opacity">
                                <?= $anime['averageScore'] ?>%
                            </div>

                            <div class="absolute inset-0 bg-primary/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        </div>
                        <h4 class="font-bold text-sm truncate group-hover:text-primary transition-colors">
                            <?= htmlspecialchars($anime['title']['english'] ?? $anime['title']['romaji']) ?>
                        </h4>
                    </a>
                    
                    <!-- Wishlist -->
                    <div class="absolute top-2 right-2 z-20">
                        <?= component_render('anime_wishlist_btn', [
                            'anime_id'    => $anime['id'],
                            'anime_title' => $anime['title']['english'] ?? $anime['title']['romaji'],
                            'anime_cover' => $anime['coverImage']['large'] ?? '',
                            'mode'        => 'card'
                        ]); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php
}
?>