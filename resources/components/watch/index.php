<?php
declare(strict_types=1);

load_files([
    'app/actions/anilist_actions.php',
    'app/actions/anizip_actions.php',
    'app/actions/watch_actions.php',
    'app/actions/stream_actions.php',
]);

function watch_state(array $props = []): array
{
    $id = (int) ($props['anime_id'] ?? 0);
    $ep = max(1, (int) ($props['episode'] ?? 1));
    $lazy = (bool) ($props['lazy'] ?? false);

    if ($lazy) {
        return [
            'lazy'     => true,
            'found'    => false,
            'anime_id' => $id,
            'episode'  => $ep,
            'server'   => $props['server'] ?? null,
            'lang'     => $props['lang'] ?? 'dub',
        ];
    }

    return watch_build_state($id, $ep, $props['server'] ?? null, (string) ($props['lang'] ?? 'dub'));
}

function watch_action_init(array &$state): void
{
    $loaded = watch_build_state(
        (int) ($state['anime_id'] ?? 0),
        max(1, (int) ($state['episode'] ?? 1)),
        $state['server'] ?? null,
        (string) ($state['lang'] ?? 'dub')
    );
    $state = array_merge($state, $loaded, ['lazy' => false]);
}

function watch_skeleton(array $state): void
{
    ?>
    <div class="watch-page bg-bg min-h-screen pb-24">
        <div class="max-w-[1520px] mx-auto px-4 lg:px-8 pt-4">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-8 xl:col-span-9 space-y-5">
                    <div class="skeleton-shimmer aspect-video w-full rounded-2xl"></div>
                    <div class="skeleton-shimmer h-28 w-full rounded-2xl"></div>
                    <div class="skeleton-shimmer h-32 w-full rounded-2xl"></div>
                </div>
                <div class="lg:col-span-4 xl:col-span-3">
                    <div class="skeleton-shimmer h-[65vh] lg:h-[calc(100vh-5.5rem)] w-full rounded-2xl"></div>
                </div>
            </div>
        </div>
    </div>
    <?php
}

function watch_build_state(int $id, int $ep, ?string $rawServer, string $rawLang): array
{
    $anime = anilist_get_complete_details($id);
    if (!$anime) {
        return ['found' => false, 'anime_id' => $id, 'episode' => $ep];
    }

    $title = $anime['title']['english'] ?? $anime['title']['romaji'] ?? 'Unknown';
    $cover = $anime['coverImage']['large'] ?? '';

    $episodeMeta = anizip_get_meta_by_anilist($id);
    $episodesMap = $episodeMeta['episodes'] ?? [];
    $episode = $episodesMap[$ep] ?? null;

    $totalEpisodes = anizip_episode_total($episodeMeta) ?: (int) ($anime['episodes'] ?? 0);
    if (!$totalEpisodes && !empty($anime['nextAiringEpisode']['episode'])) {
        $totalEpisodes = (int) $anime['nextAiringEpisode']['episode'] - 1;
    }
    $totalEpisodes = max(1, (int) $totalEpisodes, $ep);

    $userId = auth_check('user') ? (int) auth_user('user')['id'] : null;
    $timestamp = $userId ? watch_get_episode_timestamp($userId, $id, $ep, $title, $cover) : 0;

    $enabledServers = stream_enabled_servers();
    $server = strtolower(trim((string) ($rawServer ?? stream_default_server())));
    if (!isset($enabledServers[$server])) {
        $server = stream_default_server();
    }

    $lang = stream_normalize_language(strtolower(trim($rawLang)), $server);
    $streamOpts = [
        'title' => $title,
        'autoplay' => true,
        'hasPrev' => $ep > 1,
        'hasNext' => $ep < $totalEpisodes,
    ];
    $servers = stream_build_all($id, $ep, $lang, $timestamp, $streamOpts);
    $src = $servers[$server]['url'] ?? stream_build_url($server, $id, $ep, $lang, $timestamp, $streamOpts);

    $availableLanguages = [];
    foreach ($enabledServers as $enabledServer) {
        foreach ($enabledServer['languages'] as $availableLanguage) {
            $availableLanguages[$availableLanguage] = true;
        }
    }

    return [
        'found' => true,
        'anime_id' => $id,
        'episode' => $ep,
        'title' => $title,
        'cover' => $cover,
        'episode_title' => (string) ($episode['title'] ?? ''),
        'episode_overview' => (string) ($episode['overview'] ?? ''),
        'episodes_map' => $episodesMap,
        'total_episodes' => $totalEpisodes,
        'server' => $server,
        'lang' => $lang,
        'servers' => $servers,
        'src' => (string) $src,
        'languages' => array_keys($availableLanguages),
        'is_auth' => $userId !== null,
    ];
}

function watch_render(array $state): void
{
    if (empty($state['found'])) {
        http_response_code(404);
        echo "<div class='text-center py-20'><h2>Anime Not Found</h2></div>";
        return;
    }

    $id = (int) $state['anime_id'];
    $ep = (int) $state['episode'];
    $title = (string) $state['title'];
    $cover = (string) $state['cover'];
    $episodeTitle = (string) $state['episode_title'];
    $episodeOverview = (string) $state['episode_overview'];
    $episodesMap = $state['episodes_map'];
    $totalEpisodes = (int) $state['total_episodes'];
    $server = (string) $state['server'];
    $lang = (string) $state['lang'];
    $servers = $state['servers'];
    $src = (string) $state['src'];
    $availableLanguages = $state['languages'];
    $watchSuffix = '&server=' . urlencode($server) . '&lang=' . urlencode($lang);
    ?>
    <div id="watch-workspace" class="watch-page bg-bg min-h-screen pb-24" data-anime-id="<?= $id ?>"
        data-episode="<?= $ep ?>" data-total-episodes="<?= $totalEpisodes ?>"
        data-anime-title="<?= htmlspecialchars($title) ?>" data-anime-cover="<?= htmlspecialchars($cover) ?>"
        data-server="<?= htmlspecialchars($server) ?>" data-lang="<?= htmlspecialchars($lang) ?>"
        data-is-auth="<?= !empty($state['is_auth']) ? '1' : '0' ?>">

        <style>
            .stream-server-btn {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                padding: 0.42rem 0.85rem;
                border-radius: 9999px;
                border: 1px solid rgb(var(--theme-outline-rgb, 44 48 64));
                background: rgb(var(--theme-surface-high-rgb, 30 33 44) / 0.5);
                color: rgb(var(--theme-on-surface-rgb, 244 244 245));
                font-size: 0.68rem;
                font-weight: 800;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                transition: all 0.2s ease;
                cursor: pointer;
            }

            .stream-server-btn:hover {
                border-color: var(--ac-primary, #cc97ff);
                color: var(--ac-primary, #cc97ff);
            }

            .stream-server-btn.is-active {
                background: var(--ac-primary, #cc97ff);
                border-color: var(--ac-primary, #cc97ff);
                color: #0f172a;
            }

            #watch-workspace.is-theater .watch-grid {
                grid-template-columns: 1fr;
            }

            #watch-workspace.is-theater #watch-player-container {
                height: 82vh;
            }
        </style>

        <div class="max-w-[1520px] mx-auto px-4 lg:px-8 pt-4">
            <div class="watch-grid grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- Left Column: Player + Transport + Info -->
                <div class="lg:col-span-8 xl:col-span-9 space-y-5">
                    <section id="watch-player-container"
                        class="relative w-full aspect-video bg-black rounded-2xl shadow-2xl overflow-hidden border border-outline">
                        <iframe id="anime-player" src="<?= htmlspecialchars($src) ?>"
                            class="absolute inset-0 w-full h-full border-none" allowfullscreen
                            allow="autoplay; fullscreen; picture-in-picture; encrypted-media"
                            referrerpolicy="no-referrer"></iframe>
                    </section>

                    <!-- Transport & Controls Bar -->
                    <div class="rounded-2xl border border-outline bg-surface-container p-4 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="/anime/<?= $id ?>" data-navigate class="stream-server-btn" title="Back to Details">
                                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                                    Details
                                </a>
                                <?php if ($ep > 1): ?>
                                    <a id="wp-prev-btn" href="/watch/<?= $id ?>?ep=<?= $ep - 1 ?><?= $watchSuffix ?>"
                                        data-navigate class="stream-server-btn" title="Previous Episode (Shift+P)">
                                        <span class="material-symbols-outlined text-sm">skip_previous</span>
                                        Prev
                                    </a>
                                <?php endif; ?>
                                <?php if ($ep < $totalEpisodes): ?>
                                    <a id="wp-next-btn" href="/watch/<?= $id ?>?ep=<?= $ep + 1 ?><?= $watchSuffix ?>"
                                        data-navigate class="stream-server-btn" title="Next Episode (Shift+N)">
                                        Next
                                        <span class="material-symbols-outlined text-sm">skip_next</span>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" id="wp-autonext-btn" class="stream-server-btn"
                                    title="Auto-play next episode">
                                    <span class="material-symbols-outlined text-sm">autoplay</span>
                                    Auto-Next
                                </button>
                                <button type="button" id="wp-reload-btn" class="stream-server-btn"
                                    title="Reload Stream (R)">
                                    <span class="material-symbols-outlined text-sm">refresh</span>
                                    Reload
                                </button>
                                <button type="button" id="wp-theater-btn" class="stream-server-btn hidden lg:inline-flex"
                                    title="Theater Mode (T)">
                                    <span class="material-symbols-outlined text-sm">width_wide</span>
                                    Theater
                                </button>
                                <button type="button" id="wp-fs-btn" class="stream-server-btn" title="Fullscreen (F)">
                                    <span class="material-symbols-outlined text-sm">fullscreen</span>
                                </button>
                                <span id="wp-shield-count"
                                    class="text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-full bg-primary/15 text-primary border border-primary/25">
                                    Guard ON
                                </span>
                            </div>
                        </div>

                        <!-- Server + Audio Selector -->
                        <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-outline">
                            <span class="text-[10px] font-black uppercase tracking-widest text-muted mr-1">Server</span>
                            <?php foreach ($servers as $serverKey => $serverInfo): ?>
                                <button type="button" class="stream-server-btn <?= $serverKey === $server ? 'is-active' : '' ?>"
                                    data-stream-server="<?= htmlspecialchars($serverKey) ?>"
                                    data-stream-src="<?= htmlspecialchars((string) $serverInfo['url']) ?>">
                                    <?= htmlspecialchars($serverInfo['label']) ?>
                                </button>
                            <?php endforeach; ?>

                            <span class="text-outline mx-1">|</span>
                            <span class="text-[10px] font-black uppercase tracking-widest text-muted mr-1">Audio</span>
                            <?php foreach ($availableLanguages as $availableLanguage): ?>
                                <a href="/watch/<?= $id ?>?ep=<?= $ep ?>&server=<?= urlencode($server) ?>&lang=<?= urlencode($availableLanguage) ?>"
                                    data-navigate
                                    class="stream-server-btn <?= $lang === $availableLanguage ? 'is-active' : '' ?>">
                                    <?= strtoupper(htmlspecialchars($availableLanguage)) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Episode Metadata -->
                    <div class="rounded-2xl border border-outline bg-surface-container p-6 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-widest text-primary">
                                Episode <?= $ep ?> of <?= $totalEpisodes ?>
                            </span>
                            <?= component_render('anime/wishlist_btn', [
                                'anime_id' => $id,
                                'anime_title' => $title,
                                'anime_cover' => $cover,
                                'mode' => 'minimal',
                            ]); ?>
                        </div>
                        <h1 class="text-2xl md:text-3xl font-headline font-black tracking-tight">
                            <?= htmlspecialchars($title) ?>    <?= $episodeTitle !== '' ? ' — ' . htmlspecialchars($episodeTitle) : '' ?>
                        </h1>
                        <?php if ($episodeOverview !== ''): ?>
                            <p class="text-sm text-muted leading-relaxed"><?= htmlspecialchars($episodeOverview) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column: Range-Paginated Episode Drawer (100/tab, full landscape height) -->
                <aside
                    class="lg:col-span-4 xl:col-span-3 rounded-2xl border border-outline bg-surface-container p-4 space-y-4 h-[65vh] lg:h-[calc(100vh-5.5rem)] lg:sticky lg:top-4 flex flex-col">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-headline font-black text-base tracking-tight">Episodes (<?= $totalEpisodes ?>)</h2>
                    </div>

                    <input id="wp-ep-search" type="search" placeholder="Filter episode # or title..."
                        class="w-full px-3 py-2 rounded-xl bg-surface-highest border border-outline text-xs text-main placeholder:text-muted outline-none focus:border-primary" />

                    <?php if ($totalEpisodes > 100): ?>
                        <div id="wp-ep-ranges" class="flex flex-wrap gap-1.5"></div>
                    <?php endif; ?>

                    <div class="overflow-y-auto space-y-1.5 pr-1 flex-1">
                        <?php for ($i = 1; $i <= $totalEpisodes; $i++):
                            $epMeta = $episodesMap[$i] ?? null;
                            $epName = trim((string) ($epMeta['title'] ?? ''));
                            $isCurrent = ($i === $ep);
                            ?>
                            <a href="/watch/<?= $id ?>?ep=<?= $i ?><?= $watchSuffix ?>" data-navigate data-ep-card
                                data-ep-number="<?= $i ?>" data-ep-title="<?= htmlspecialchars($epName) ?>"
                                class="flex items-center gap-3 px-3 py-2.5 rounded-xl border transition-all <?= $isCurrent ? 'bg-primary/20 border-primary text-primary font-bold' : 'bg-surface-highest/40 border-transparent hover:border-outline text-main' ?>">
                                <span class="text-xs font-black w-8 shrink-0 text-center opacity-80"><?= $i ?></span>
                                <span
                                    class="text-xs truncate flex-1"><?= $epName !== '' ? htmlspecialchars($epName) : "Episode $i" ?></span>
                                <?php if ($isCurrent): ?>
                                    <span class="material-symbols-outlined text-sm">play_arrow</span>
                                <?php endif; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                </aside>

            </div>
        </div>
    </div>
    <?php
}

