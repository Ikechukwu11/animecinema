<?php
load_files([
    'actions/anilist_actions.php',
    'actions/watch_actions.php',
    'actions/kitsu_actions.php',
]);

$layout = 'app';

$id = (int)($_GET['id'] ?? 0);
$ep = (int)($_GET['ep'] ?? 1);

// Get complete details (includes Kitsu ID mapping)
$anime = anilist_get_complete_details($id);

if (!$anime) {
    http_response_code(404);
    echo "<div class='text-center py-20'><h2>Anime Not Found</h2></div>";
    return;
}

$title = $anime['title']['english'] ?? $anime['title']['romaji'];
$cover = $anime['coverImage']['large'] ?? '';
$seo = ['title' => "Watch $title - Episode $ep | AnimeCinema"];

// Progress Sync Logic
$userId = auth_check('user') ? auth_user('user')['id'] : null;
$timestamp = 0;
if ($userId) {
    $timestamp = watch_get_episode_timestamp($userId, $id, $ep, $title, $cover);
}

// Player Configuration
$playerType = env('VID_PLAYER', 'videasy');
$src = match ($playerType) {
    'videasy' => "https://player.videasy.net/anime/$id/$ep?color=cc97ff&overlay=true" . ($timestamp > 0 ? "&progress=$timestamp" : ""),
    'megaplay' => "https://megaplay.buzz/stream/ani/$id/$ep/dub?autoPlay=true&q=360" . ($timestamp > 0 ? "&oa=$timestamp&progress=$timestamp&time=$timestamp" : ""),
    default => "https://vidsrc.cc/v2/embed/anime/ani$id/$ep/dub?autoPlay=true",
};

// Calculate Total Episodes
$totalEpisodes = $anime['episodes'] ?? 1;
if (!$anime['episodes'] && !empty($anime['nextAiringEpisode']['episode'])) {
    $totalEpisodes = $anime['nextAiringEpisode']['episode'] - 1;
}
?>


<div class="watch-page bg-bg min-h-screen">

    <!-- Player Section -->
    <section class="relative w-full aspect-video md:h-[75vh] bg-black shadow-2xl overflow-hidden group">
        <iframe
            id="videasy-player"
            src="<?= $src ?>"
            class="absolute inset-0 w-full h-full border-none"
            allowfullscreen
            allow="encrypted-media"
            <?= in_array($playerType, ['vidsrc', 'megaplay']) ? 'sandbox="allow-scripts allow-same-origin allow-presentation"' : '' ?>></iframe>

        <!-- Subtle Overlay Info (Top) -->
        <div class="absolute top-0 left-0 w-full p-6 z-10 opacity-0 group-hover:opacity-100 transition-opacity bg-gradient-to-b from-black/80 to-transparent">
            <div class="hidden items-center justify-between pointer-events-none">
                <a href="/anime/<?= $id ?>" data-navigate class="pointer-events-auto flex items-center gap-2 px-4 py-2 rounded-full bg-surface-highest/60 text-white backdrop-blur-md hover:bg-primary hover:text-bg transition-all font-bold text-xs uppercase tracking-widest text-main border border-outline">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Back to Details
                </a>
                <div class="hidden bg-primary/20 text-primary px-3 py-1 rounded-md text-[10px] font-black uppercase tracking-widest border border-primary/20 backdrop-blur-md">
                    Stream Mode: <?= strtoupper($playerType) ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Content Area -->
    <div class="max-w-[1400px] mx-auto px-6 lg:px-12 py-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">

            <!-- Information Column -->
            <div class="lg:col-span-8 space-y-10">

                <header class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="text-primary text-xs font-black uppercase tracking-widest bg-primary/10 px-3 py-1 rounded-full border border-primary/20">
                                Episode <?= $ep ?>
                            </span>
                            <span class="text-muted text-sm font-bold opacity-50">/</span>
                            <span class="text-muted text-sm font-bold"><?= $totalEpisodes ?> Total</span>
                        </div>
                        <div class="flex gap-2">
                            <a href="/anime/<?= $id ?>" data-navigate class="pointer-events-auto flex items-center gap-2 px-4 py-2 rounded-full bg-surface-highest/60 text-white backdrop-blur-md hover:bg-primary hover:text-bg transition-all font-bold text-xs  tracking-widest text-main border border-outline">
                                <span class="material-symbols-outlined text-sm">arrow_back</span>
                                <span class="hidden md:flex">Back</span>
                            </a>
                            <a href="" data-navigate class="pointer-events-auto flex items-center gap-2 px-4 py-2 rounded-full bg-surface-highest/60 text-white backdrop-blur-md hover:bg-primary hover:text-bg transition-all font-bold text-xs  tracking-widest text-main border border-outline">
                                <span class="material-symbols-outlined text-sm">refresh</span>
                                <span class="hidden md:flex">Reload</span>
                            </a>
                        </div>
                    </div>
                    <h1 class="text-4xl md:text-5xl font-headline font-black tracking-tightest">
                        <?= htmlspecialchars($title) ?>
                    </h1>
                </header>

                <!-- Navigation Controls -->
                <div class="flex items-center gap-4">

                    <?php if ($ep > 1): ?>
                        <a href="/watch/<?= $id ?>?ep=<?= $ep - 1 ?>" data-navigate class="flex-1 bg-surface-container text-xs px-4 py-2 rounded-full flex items-center justify-center gap-2 border border-outline hover:bg-surface-bright transition-all font-bold group">
                            <span class="material-symbols-outlined group-hover:-translate-x-1 transition-transform">chevron_left</span>
                            Previous
                        </a>
                    <?php endif; ?>

                    <?php if ($ep < ($totalEpisodes ?: 999)): ?>
                        <a id="nextEpisodeBtn" href="/watch/<?= $id ?>?ep=<?= $ep + 1 ?>" data-navigate class="flex-1 bg-primary text-bg text-xs px-4 py-2 rounded-full flex items-center justify-center gap-2 hover:scale-[1.02] transition-all font-black group">
                            Next Episode
                            <span class="material-symbols-outlined group-hover:translate-x-1 transition-transform">chevron_right</span>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Storyline / Episode Intro -->
                <div class="bg-surface-low p-8 rounded-[2rem] border border-outline/50 space-y-6">
                    <h3 class="font-headline text-2xl font-black tracking-tightest">Synopsis</h3>
                    <p class="text-muted text-lg leading-relaxed">
                        <?= $anime['description'] ?>
                    </p>
                </div>

            </div>

            <!-- Episode Selector Column -->
            <div class="lg:col-span-4 space-y-8">
                <div class="bg-surface-container rounded-[2rem] p-8 border border-outline shadow-2xl h-fit sticky top-24">
                    <h3 class="font-headline text-xl font-black tracking-tightest mb-8 flex items-center justify-between">
                        Upcoming
                        <span class="text-xs text-muted font-bold uppercase tracking-widest opacity-50">Selection</span>
                    </h3>

                    <!-- Use our paginated episodes component but in a compact watch-page mode? -->
                    <!-- For simplicity now, we'll just render the grid here with Obsidian styling -->
                    <div class="grid grid-cols-4 sm:grid-cols-5 lg:grid-cols-4 gap-3 max-h-[500px] overflow-y-auto pr-2 custom-scrollbar">
                        <?php
                        // Simplified selection for watch page, could also use a dropdown for groups of 100
                        for ($i = 1; $i <= $totalEpisodes; $i++):
                        ?>
                            <a href="/watch/<?= $id ?>?ep=<?= $i ?>"
                                data-navigate
                                class="aspect-square flex items-center justify-center rounded-xl font-black text-sm transition-all border
                                      <?= $i === $ep ? 'bg-primary text-bg border-primary shadow-[0_0_20px_rgba(204,151,255,0.4)]' : 'bg-surface-highest/40 text-muted border-outline hover:text-primary hover:border-primary' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- <script>
    // Progress Sync Bridge (Unified for V2)
    (function() {
        if (window._watchSync) window.removeEventListener("message", window._watchSync);

        window._watchSync = function(event) {
            try {
                let payload = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
                let type = payload.type;

                if (type === 'PLAYER_EVENT') {
                    let real_data = payload.data
                    let timestamp = Math.floor(real_data.timestamp || 0);
                    let progress = Math.floor(real_data.progress || 0);
                }


                if (timestamp > 0 && <?= $userId ?: 'null' ?>) {


                    // Send to our procedural action endpoint
                    fetch('/api/watch/sync', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            anime_id: <?= $id ?>,
                            episode: <?= $ep ?>,
                            timestamp: timestamp,
                            progress: progress,
                            anime_title: <?= json_encode($title) ?>,
                            anime_cover: <?= json_encode($anime['coverImage']['large'] ?? '') ?>
                        })
                    }).catch(() => {});
                }
            } catch (e) {}
        };

        window.addEventListener("message", window._watchSync);
    })();
</script> -->
<?php if (in_array($playerType, ['videasy', 'megaplay'])): ?>
    <?= component_render('watch_sync', [
        'anime_id' => $id,
        'episode' => $ep,
        'anime_title' => $title,
        'anime_cover' => $anime['coverImage']['large'] ?? ''
    ]) ?>
<?php endif; ?>