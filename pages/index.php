<?php
$layout = 'app';
$seo = ['title' => 'AnimeCinema - Discover the Extraordinary'];
?>

<div class="home-page pb-24">
    <!-- Spotlight Hero -->
    <?= component_render('home_hero'); ?>
    <?= var_dump($_SESSION); ?>
    <!-- User Horizon (Continue Watching) -->
    <?php if (auth_check('user')): ?>
        <?= component_render('anime_continue_watching'); ?>
    <?php endif; ?>

    <!-- Trending Discovery (Bento Grid) -->
    <?= component_render('anime_trending_bento'); ?>

    <!-- Catalog Sections -->
    <div class="max-w-[1400px] mx-auto px-8 md:px-16 mt-12 space-y-24">

        <!-- Popular Now -->
        <section>
            <?= component_render_lazy('anime_popular', ['lazy' => true]); ?>
        </section>

        <!-- Highly Anticipated -->
        <section>
            <?= component_render_lazy('anime_upcoming', ['lazy' => true]); ?>
        </section>

    </div>
</div>