<?php
load_files([
    'actions/anilist_actions.php',
    'actions/kitsu_actions.php',
    'actions/watch_actions.php',
    'actions/wishlist_actions.php',
]);

$layout = 'app';

$id = (int)($_GET['id'] ?? 0);
$userId = auth_check('user') ? auth_user('user')['id'] : null;

// Use the complete details call to get Kitsu IR mapping
$anime = anilist_get_complete_details($id);

if (!$anime) {
    http_response_code(404);
    $seo = ['title' => 'Title Not Found'];
    echo "<div class='text-center py-20'><h1>404</h1><p>Title not found.</p></div>";
    return;
}

if ($userId && $anime) {
    $history = watch_get_history($userId, $id);
    $continue = $history[0]['episode'] ?? 1;
}

$title = $anime['title']['english'] ?? $anime['title']['romaji'];
$banner = $anime['bannerImage'] ?? $anime['coverImage']['extraLarge'] ?? $anime['coverImage']['large'];
$seo = ['title' => 'AnimeCinema - ' . $title];
?>

<div class="details-page pb-24">
    <!-- Immersive Header Section -->
    <section class="relative h-[600px] md:h-[800px] w-full overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-t from-bg via-bg/40 to-transparent z-10"></div>
        <div class="absolute inset-0 bg-gradient-to-r from-bg via-bg/20 to-transparent z-10"></div>

        <img src="<?= $banner ?>"
            alt="<?= htmlspecialchars($title) ?>"
            class="absolute inset-0 w-full h-full object-cover transform scale-105 opacity-60">

        <!-- Header Content -->
        <div class="absolute bottom-0 left-0 w-full z-20 px-8 md:px-16 pb-20">
            <div class="max-w-4xl space-y-6">
                <div class="flex flex-wrap gap-3 mb-4">
                    <span class="bg-primary/20 text-primary text-[10px] font-bold uppercase tracking-widest px-3 py-1.5 rounded-md backdrop-blur-md border border-primary/20">
                        <?= $anime['format'] ?? 'ANIME' ?>
                    </span>
                    <?php foreach (array_slice($anime['genres'], 0, 3) as $genre): ?>
                        <span class="bg-surface-highest/50 text-muted text-[10px] font-bold uppercase tracking-widest px-3 py-1.5 rounded-md backdrop-blur-md border border-outline">
                            <?= $genre ?>
                        </span>
                    <?php endforeach; ?>
                </div>

                <h1 class="text-6xl md:text-8xl font-headline font-black tracking-tighter leading-[0.9] drop-shadow-2xl">
                    <?= htmlspecialchars($title) ?>
                </h1>

                <p class="text-lg text-muted max-w-2xl font-body leading-relaxed line-clamp-3">
                    <?= strip_tags($anime['description'] ?? '') ?>
                </p>

                <div class="flex flex-wrap gap-4 pt-6">
                    <a href="/watch/<?= $id ?>?ep=<?= $continue ?? 1 ?>"
                        data-navigate
                        class="btn-premium px-10 py-5 rounded-xl font-bold flex items-center gap-3 hover:scale-105 active:scale-95 transition-all shadow-[0_0_40px_rgba(204,151,255,0.2)]">
                        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">play_arrow</span>
                        Stream Now
                    </a>

                    <?= component_render('anime_wishlist_btn', [
                        'anime_id'    => $id,
                        'anime_title' => $title,
                        'anime_cover' => $anime['coverImage']['extraLarge'] ?? $banner,
                        'mode'        => 'minimal',
                    ]); ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Content Grid -->
    <section class="max-w-[1400px] mx-auto px-8 md:px-16 -mt-12 relative z-30">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">

            <!-- Left Column: Synopsis & Episodes -->
            <div class="lg:col-span-8 space-y-16">

                <!-- About -->
                <div class="space-y-6">
                    <h2 class="font-headline text-3xl font-black tracking-tightest">Storyline</h2>
                    <div class="text-muted text-lg leading-relaxed space-y-4">
                        <?= $anime['description'] ?>
                    </div>
                </div>

                <!-- Episodes Component -->
                <div class="space-y-8">
                    <div class="flex items-center justify-between">
                        <h2 class="font-headline text-3xl font-black tracking-tightest">Episodes</h2>
                        <?php if (!empty($anime['nextAiringEpisode'])): ?>
                            <span class="text-primary text-xs font-bold uppercase tracking-widest bg-primary/10 px-3 py-1 rounded-full border border-primary/20">
                                Next: Ep <?= $anime['nextAiringEpisode']['episode'] ?> in <?= round($anime['nextAiringEpisode']['timeUntilAiring'] / 86400) ?>d
                            </span>
                        <?php endif; ?>
                    </div>

                    <?= component_render_lazy('anime_episodes', [
                        'anilist_id' => $id,
                        'mal_id' => $anime['idMal'] ?? $id,
                        'total_episodes' => $anime['episodes'] ?? $anime['nextAiringEpisode']['episode'] ?? 0
                    ]); ?>
                </div>

            </div>

            <!-- Right Column: Metadata & Relations -->
            <div class="lg:col-span-4 space-y-10">

                <!-- Info Bento Card -->
                <div class="bg-surface-container rounded-[2rem] p-8 space-y-10 border border-outline shadow-2xl">

                    <!-- Score & Stats -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-surface-highest/40 p-4 rounded-2xl border border-outline">
                            <span class="text-muted text-[10px] items-center gap-3 font-bold uppercase tracking-widest block mb-1">Score</span>
                            <span class="text-primary text-2xl font-black"><?= $anime['averageScore'] ?? '??' ?>%</span>
                        </div>
                        <div class="bg-surface-highest/40 p-4 rounded-2xl border border-outline">
                            <span class="text-muted text-[10px] items-center gap-3 font-bold uppercase tracking-widest block mb-1">Status</span>
                            <span class="text-main text-sm font-bold truncate uppercase"><?= str_replace('_', ' ', $anime['status']) ?></span>
                        </div>
                    </div>

                    <!-- Details List -->
                    <div class="space-y-6">
                        <h3 class="text-muted text-[10px] font-bold uppercase tracking-[0.2em]">Quick Specs</h3>
                        <div class="grid grid-cols-1 gap-y-4 text-sm font-medium">
                            <div class="flex justify-between border-b border-outline pb-3">
                                <span class="text-muted">Studio</span>
                                <span class="text-main"><?= $anime['studios']['nodes'][0]['name'] ?? 'Unknown' ?></span>
                            </div>
                            <div class="flex justify-between border-b border-outline pb-3">
                                <span class="text-muted">Season</span>
                                <span class="text-main"><?= ($anime['season'] ?? '') . ' ' . ($anime['seasonYear'] ?? '') ?></span>
                            </div>
                            <div class="flex justify-between border-b border-outline pb-3">
                                <span class="text-muted">Format</span>
                                <span class="text-main"><?= $anime['format'] ?? 'TV' ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Relations -->
                    <?php if (!empty($anime['relations']['edges'])): ?>
                        <div class="space-y-6">
                            <h3 class="text-muted text-[10px] font-bold uppercase tracking-[0.2em]">Relations</h3>
                            <div class="space-y-4">
                                <?php foreach (array_slice($anime['relations']['edges'], 0, 3) as $rel): ?>
                                    <a href="/anime/<?= $rel['node']['id'] ?>" data-navigate class="flex items-center gap-4 group">
                                        <img src="<?= $rel['node']['coverImage']['large'] ?>" class="w-12 h-16 rounded-lg object-cover group-hover:scale-105 transition-transform">
                                        <div class="overflow-hidden">
                                            <p class="font-bold text-sm truncate group-hover:text-primary transition-colors"><?= $rel['node']['title']['english'] ?? $rel['node']['title']['romaji'] ?></p>
                                            <p class="text-muted text-[10px] uppercase font-bold"><?= str_replace('_', ' ', $rel['relationType']) ?></p>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>

            </div>

        </div>
    </section>
</div>