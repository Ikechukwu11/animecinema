<?php
load_files(['app/actions/anilist_actions.php']);
$layout = 'app';
$seo = ['title' => 'AnimeCinema - Discover the Extraordinary'];

// Single batched GraphQL call for all home sections (replaces 4 separate API calls)
$homeBundle = anilist_get_home_bundle(12);
$trendingList = $homeBundle['trending'] ?? [];
$popularList  = $homeBundle['popular'] ?? [];
$upcomingList = $homeBundle['upcoming'] ?? [];
?>

<div class="home-page pb-24">
    <!-- Spotlight Hero -->
    <?= component_render('home_hero', ['anime' => $trendingList[0] ?? null]); ?>

    <!-- User Horizon (Continue Watching) -->
    <?php if (auth_check('user')): ?>
        <?= component_render('anime_continue_watching'); ?>
    <?php endif; ?>

    <!-- Trending Discovery (Bento Grid) -->
    <?= component_render('anime_trending_bento', ['media' => $trendingList]); ?>

    <!-- Catalog Sections -->
    <div class="max-w-[1400px] mx-auto px-8 md:px-16 mt-12 space-y-24">

        <!-- Popular Now -->
        <section>
            <?= component_render('anime_popular', ['popular' => $popularList]); ?>
        </section>

        <!-- Highly Anticipated -->
        <section>
            <?= component_render('anime_upcoming', ['upcoming' => $upcomingList]); ?>
        </section>

    </div>
</div>