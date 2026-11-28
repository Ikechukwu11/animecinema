<?php
declare(strict_types=1);

load_files(['app/actions/anilist_actions.php']);

function home_state(array $props = []): array
{
    $bundle = anilist_get_home_bundle(12);
    return [
        'trending' => $bundle['trending'] ?? [],
        'popular'  => $bundle['popular'] ?? [],
        'upcoming' => $bundle['upcoming'] ?? [],
    ];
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

