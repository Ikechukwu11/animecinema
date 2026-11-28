<?php
declare(strict_types=1);

load_files(['app/actions/anilist_actions.php', 'app/actions/wishlist_actions.php']);

function browse_state(array $props = []): array
{
    $q = trim((string) ($props['q'] ?? ''));
    $genre = trim((string) ($props['genre'] ?? ''));
    $year = $props['year'] ?? null;
    $format = $props['format'] ?? null;
    $sort = !empty($props['sort']) ? (string) $props['sort'] : 'POPULARITY_DESC';
    $page = max(1, (int) ($props['page'] ?? 1));
    $lazy = (bool) ($props['lazy'] ?? false);

    $state = [
        'q'              => $q,
        'genre'          => $genre,
        'year'           => $year,
        'format'         => $format,
        'sort'           => $sort,
        'page'           => $page,
        'url-sync'       => true,
        'lazy'           => $lazy,
        'trending_bento' => [],
        'results'        => [],
        'page_info'      => ['currentPage' => $page, 'lastPage' => 1, 'hasNextPage' => false],
    ];

    if (!$lazy) {
        browse_load_data($state);
    }

    return $state;
}

function browse_action_init(array &$state): void
{
    browse_load_data($state);
    $state['lazy'] = false;
}

function browse_action_search(array &$state): void
{
    $state['page'] = 1;
    browse_load_data($state);
}

function browse_action_filter_genre(array &$state, string $genre): void
{
    $state['genre'] = ($state['genre'] === $genre) ? '' : $genre;
    $state['page'] = 1;
    browse_load_data($state);
}

function browse_action_reset(array &$state): void
{
    $state['q'] = '';
    $state['genre'] = '';
    $state['year'] = null;
    $state['format'] = null;
    $state['page'] = 1;
    browse_load_data($state);
}

function browse_action_paginate(array &$state, int $page): void
{
    $state['page'] = max(1, $page);
    browse_load_data($state);
}

function browse_load_data(array &$state): void
{
    $q = trim((string) ($state['q'] ?? ''));
    $genre = trim((string) ($state['genre'] ?? ''));
    $year = $state['year'] ?? null;
    $format = $state['format'] ?? null;
    $sort = !empty($state['sort']) ? [(string) $state['sort']] : ['POPULARITY_DESC'];
    $page = max(1, (int) ($state['page'] ?? 1));
    $hasActiveSearch = ($q !== '' || $genre !== '' || !empty($year) || !empty($format));

    if (!$hasActiveSearch && $page === 1) {
        $bundle = anilist_get_home_bundle(12);
        $state['trending_bento'] = array_slice($bundle['trending'] ?? [], 0, 4);

        $seen = [];
        $results = [];
        foreach (array_merge($bundle['popular'] ?? [], $bundle['topRated'] ?? [], $bundle['trending'] ?? []) as $item) {
            $aid = (int) ($item['id'] ?? 0);
            if ($aid > 0 && !isset($seen[$aid])) {
                $seen[$aid] = true;
                $results[] = $item;
            }
        }
        $state['results'] = $results;
        $state['page_info'] = ['currentPage' => 1, 'lastPage' => 1, 'hasNextPage' => false];
    } else {
        $state['trending_bento'] = [];
        $searchData = anilist_search([
            'q'      => $q !== '' ? $q : null,
            'genre'  => $genre !== '' ? $genre : null,
            'year'   => $year,
            'format' => $format,
            'sort'   => $sort,
        ], $page, 30);
        $state['results'] = $searchData['media'] ?? [];
        $state['page_info'] = $searchData['pageInfo'] ?? ['lastPage' => 1, 'hasNextPage' => false];
    }
}

function browse_skeleton(array $state): void
{
    ?>
    <div class="browse-page pb-32 max-w-[1400px] mx-auto px-8 md:px-16 py-12 space-y-10">
        <div class="skeleton-shimmer h-14 w-80 rounded-2xl"></div>
        <div class="skeleton-shimmer h-14 w-full max-w-4xl rounded-full"></div>
        <div class="flex flex-wrap gap-2">
            <?php for ($i = 0; $i < 8; $i++): ?>
                <div class="skeleton-shimmer h-8 w-20 rounded-full"></div>
            <?php endfor; ?>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-8">
            <?php for ($i = 0; $i < 12; $i++): ?>
                <div>
                    <div class="skeleton-shimmer aspect-[2/3] w-full rounded-2xl mb-3"></div>
                    <div class="skeleton-shimmer h-4 w-3/4 rounded"></div>
                </div>
            <?php endfor; ?>
        </div>
    </div>
    <?php
}

function browse_render(array $state): void
{
    $q = (string) ($state['q'] ?? '');
    $activeGenre = (string) ($state['genre'] ?? '');
    $page = (int) ($state['page'] ?? 1);
    $trendingBento = $state['trending_bento'] ?? [];
    $results = $state['results'] ?? [];
    $pageInfo = $state['page_info'] ?? ['lastPage' => 1, 'hasNextPage' => false];
    $genres = ['Action', 'Adventure', 'Comedy', 'Drama', 'Ecchi', 'Fantasy', 'Horror', 'Mahou Shoujo', 'Mecha', 'Music', 'Mystery', 'Psychological', 'Romance', 'Sci-Fi', 'Slice of Life', 'Sports', 'Supernatural', 'Thriller'];
    ?>
    <div class="browse-page pb-32 relative" data-loading-show=".data-loading-show">
        <?php form_loading_overlay('Searching archive...', 'bg-bg/75', 'text-primary'); ?>

        <header class="py-12 mb-12 border-b border-outline-variant/5">
            <div class="max-w-[1400px] mx-auto px-8 md:px-16 space-y-10">
                <h1 class="text-4xl md:text-6xl font-headline font-black tracking-tightest text-on-surface">
                    Explore the <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-primary-dim">Archive</span>
                </h1>

                <form data-submit="search" class="relative group max-w-4xl">
                    <div class="relative flex items-center bg-surface-container-highest rounded-full p-2 pr-4 border border-outline-variant/10">
                        <span class="material-symbols-outlined ml-4 text-on-surface-variant">search</span>
                        <input type="text"
                            data-model="q"
                            data-input-debounce.500ms="search"
                            value="<?= htmlspecialchars($q) ?>"
                            placeholder="Search for titles, studios or directors..."
                            class="w-full bg-transparent border-none focus:ring-0 text-lg md:text-xl px-4 placeholder:text-on-surface-variant font-medium text-on-surface">
                        <button type="submit" class="bg-primary text-bg px-6 py-2.5 rounded-full font-black text-xs uppercase tracking-widest hover:scale-105 active:scale-95 transition-all shadow-lg shadow-primary/20 flex items-center gap-2">
                            <span>Explore</span>
                            <?php form_loading_spinner(); ?>
                        </button>
                    </div>
                </form>

                <div class="flex flex-wrap gap-2.5 items-center">
                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-on-surface-variant mr-2">Archive Filters:</span>
                    <?php foreach ($genres as $genre): ?>
                        <button type="button"
                            data-click="filter_genre"
                            data-args='<?= htmlspecialchars(json_encode([$genre]), ENT_QUOTES, 'UTF-8') ?>'
                            class="px-4 py-1.5 rounded-full text-[11px] font-bold transition-all border <?= ($activeGenre === $genre) ? 'bg-primary text-bg border-primary' : 'bg-surface-container-highest/40 text-on-surface-variant hover:text-primary hover:bg-surface-container-highest border-outline-variant/10' ?>">
                            <?= $genre ?>
                        </button>
                    <?php endforeach; ?>

                    <?php if ($activeGenre !== '' || $q !== ''): ?>
                        <button type="button" data-click="reset" class="text-error text-[10px] font-black uppercase tracking-widest ml-4 hover:underline flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">close</span>
                            Clear Results
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <?php if (!empty($trendingBento) && $q === '' && $activeGenre === '' && $page === 1): ?>
            <section class="max-w-[1400px] mx-auto px-8 md:px-16 mb-24">
                <h2 class="font-headline text-3xl font-black tracking-tightest mb-8">Trending This Week</h2>
                <div class="grid grid-cols-1 md:grid-cols-4 md:grid-rows-2 gap-6 h-auto md:h-[600px]">
                    <?php foreach (array_slice($trendingBento, 0, 4) as $idx => $anime):
                        $isMain = ($idx === 0);
                        $isWide = ($idx === 3);
                        $class = $isMain ? 'md:col-span-2 md:row-span-2 min-h-[340px] md:min-h-0' : ($isWide ? 'md:col-span-2 min-h-[220px] md:min-h-0' : 'min-h-[240px] md:min-h-0');
                    ?>
                        <div class="<?= $class ?> relative rounded-[2rem] overflow-hidden group shadow-2xl bg-surface-container border border-outline-variant/5 card-container">
                            <a href="/anime/<?= $anime['id'] ?>" data-navigate class="absolute inset-0 z-10">
                                <img src="<?= htmlspecialchars($anime['bannerImage'] ?? $anime['coverImage']['extraLarge'] ?? '') ?>"
                                    class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-60">
                                <div class="absolute inset-0 bg-gradient-to-t from-bg via-bg/20 to-transparent"></div>
                                <div class="absolute bottom-0 left-0 p-8 md:p-12 space-y-3">
                                    <span class="bg-primary/20 text-primary text-[10px] font-bold px-3 py-1 rounded-full backdrop-blur-md border border-primary/20 uppercase tracking-widest">
                                        #<?= $idx + 1 ?> Trending
                                    </span>
                                    <h3 class="<?= $isMain ? 'text-2xl md:text-5xl' : 'text-xl md:text-2xl' ?> font-headline font-black text-on-surface leading-tight drop-shadow-2xl">
                                        <?= htmlspecialchars($anime['title']['english'] ?? $anime['title']['romaji'] ?? '') ?>
                                    </h3>
                                </div>
                            </a>
                            <div class="absolute top-4 right-4 z-20">
                                <?= component_render('anime/wishlist_btn', [
                                    'anime_id'    => $anime['id'],
                                    'anime_title' => $anime['title']['english'] ?? $anime['title']['romaji'] ?? '',
                                    'anime_cover' => $anime['coverImage']['large'] ?? '',
                                    'mode'        => 'card',
                                ]); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="max-w-[1400px] mx-auto px-8 md:px-16">
            <div class="flex justify-between items-end mb-12">
                <div>
                    <h3 class="text-3xl font-headline font-black">
                        <?= ($q !== '' || $activeGenre !== '') ? 'Search Results' : 'Recommended for You' ?>
                    </h3>
                    <p class="text-on-surface-variant text-sm mt-2">Discovering your next favorite story</p>
                </div>
            </div>

            <?php if (empty($results)): ?>
                <div class="text-center py-32 bg-surface-container rounded-[2rem] border border-dashed border-outline-variant/30">
                    <span class="material-symbols-outlined text-6xl text-on-surface-variant mb-4">search_off</span>
                    <p class="text-on-surface-variant font-medium">No results found for your filters.</p>
                    <button type="button" data-click="reset" class="text-primary font-bold mt-4 inline-block hover:underline">Clear all filters</button>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-8">
                    <?php foreach ($results as $anime): ?>
                        <div class="group relative card-container">
                            <a href="/anime/<?= $anime['id'] ?>" data-navigate class="block">
                                <div class="aspect-[2/3] rounded-2xl overflow-hidden bg-surface-container mb-4 relative card shadow-lg">
                                    <img src="<?= htmlspecialchars($anime['coverImage']['extraLarge'] ?? $anime['coverImage']['large'] ?? '') ?>"
                                        class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">
                                    <div class="absolute top-3 right-3 bg-bg/80 backdrop-blur-xl px-2 py-1 rounded-lg text-[10px] font-black text-primary border border-outline-variant/10">
                                        <?= $anime['averageScore'] ?? '??' ?>%
                                    </div>
                                </div>
                                <h4 class="font-bold text-sm truncate group-hover:text-primary transition-colors">
                                    <?= htmlspecialchars($anime['title']['english'] ?? $anime['title']['romaji'] ?? '') ?>
                                </h4>
                                <div class="flex items-center justify-between mt-1 text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">
                                    <span><?= htmlspecialchars($anime['genres'][0] ?? 'Anime') ?></span>
                                    <span><?= $anime['seasonYear'] ?? '????' ?></span>
                                </div>
                            </a>
                            <div class="absolute top-2 right-2 z-20">
                                <?= component_render('anime/wishlist_btn', [
                                    'anime_id'    => $anime['id'],
                                    'anime_title' => $anime['title']['english'] ?? $anime['title']['romaji'] ?? '',
                                    'anime_cover' => $anime['coverImage']['large'] ?? '',
                                    'mode'        => 'card',
                                ]); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (($pageInfo['lastPage'] ?? 1) > 1): ?>
                    <div class="mt-20 flex justify-center items-center gap-4">
                        <?php if ($page > 1): ?>
                            <button type="button" data-click="paginate" data-args="[<?= $page - 1 ?>]"
                                class="w-12 h-12 flex items-center justify-center rounded-xl bg-surface-container hover:bg-surface-container-highest border border-outline-variant/10 transition-all">
                                <span class="material-symbols-outlined">chevron_left</span>
                            </button>
                        <?php endif; ?>
                        <span class="text-sm font-bold bg-surface-container px-6 py-3 rounded-xl border border-outline-variant/10">
                            Page <?= $page ?> <span class="text-on-surface-variant mx-2">of</span> <?= (int) $pageInfo['lastPage'] ?>
                        </span>
                        <?php if (!empty($pageInfo['hasNextPage'])): ?>
                            <button type="button" data-click="paginate" data-args="[<?= $page + 1 ?>]"
                                class="w-12 h-12 flex items-center justify-center rounded-xl bg-primary text-bg hover:scale-105 transition-all shadow-lg shadow-primary/20">
                                <span class="material-symbols-outlined">chevron_right</span>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
    <?php
}
