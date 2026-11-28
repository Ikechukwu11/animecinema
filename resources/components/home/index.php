<?php
declare(strict_types=1);

load_files(['app/actions/anilist_actions.php']);

function home_state(array $props = []): array
{
    $lazy = (bool) ($props['lazy'] ?? false);
    if ($lazy) {
        return [
            'lazy'     => true,
            'trending' => [],
            'popular'  => [],
            'upcoming' => [],
        ];
    }

    $bundle = anilist_get_home_bundle(12);
    return [
        'lazy'     => false,
        'trending' => $bundle['trending'] ?? [],
        'popular'  => $bundle['popular'] ?? [],
        'upcoming' => $bundle['upcoming'] ?? [],
    ];
}

function home_action_init(array &$state): void
{
    $bundle = anilist_get_home_bundle(12);
    $state['trending'] = $bundle['trending'] ?? [];
    $state['popular']  = $bundle['popular'] ?? [];
    $state['upcoming'] = $bundle['upcoming'] ?? [];
    $state['lazy'] = false;
}

function home_skeleton(array $state): void
{
    ?>
    <div class="home-page pb-24">
        <div class="skeleton-shimmer h-[500px] md:h-[600px] w-full"></div>
        <div class="max-w-[1400px] mx-auto px-8 md:px-16 mt-10 space-y-12">
            <div class="skeleton-shimmer h-9 w-64 rounded-xl"></div>
            <div class="grid grid-cols-1 md:grid-cols-4 md:grid-rows-2 gap-6 h-auto md:h-[600px]">
                <div class="md:col-span-2 md:row-span-2 min-h-[340px] md:min-h-0 skeleton-shimmer rounded-[2rem]"></div>
                <div class="min-h-[240px] md:min-h-0 skeleton-shimmer rounded-[2rem]"></div>
                <div class="min-h-[240px] md:min-h-0 skeleton-shimmer rounded-[2rem]"></div>
                <div class="md:col-span-2 min-h-[220px] md:min-h-0 skeleton-shimmer rounded-[2rem]"></div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-6">
                <?php for ($i = 0; $i < 6; $i++): ?>
                    <div>
                        <div class="skeleton-shimmer aspect-[2/3] w-full rounded-xl mb-3"></div>
                        <div class="skeleton-shimmer h-4 w-3/4 rounded"></div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    <?php
}

function home_render(array $state): void
{
    $trendingList = $state['trending'] ?? [];
    $popularList  = $state['popular'] ?? [];
    $upcomingList = $state['upcoming'] ?? [];
    ?>
    <div class="home-page pb-24">
        <!-- Spotlight Hero -->
        <?= component_render('home/hero', ['anime' => $trendingList[0] ?? null]); ?>

        <!-- User Horizon (Continue Watching) -->
        <?php if (auth_check('user')): ?>
            <?= component_render('anime/continue_watching'); ?>
        <?php endif; ?>

        <!-- Trending Discovery (Bento Grid) -->
        <?= component_render('anime/trending_bento', ['media' => $trendingList]); ?>

        <!-- Catalog Sections -->
        <div class="max-w-[1400px] mx-auto px-8 md:px-16 mt-12 space-y-24">
            <!-- Popular Now -->
            <section>
                <?= component_render('anime/popular', ['popular' => $popularList]); ?>
            </section>

            <!-- Highly Anticipated -->
            <section>
                <?= component_render('anime/upcoming', ['upcoming' => $upcomingList]); ?>
            </section>
        </div>
    </div>
    <?php
}

