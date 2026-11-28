<?php
load_files(['app/actions/anilist_actions.php', 'app/actions/wishlist_actions.php']);

$layout = 'app';
$seo = ['title' => 'Browse Anime - AnimeCinema'];
$page_name = 'browse';

// 1. Extract Filters
$filters = [
    'q' => $_GET['q'] ?? null,
    'genre' => $_GET['genre'] ?? null,
    'year' => $_GET['year'] ?? null,
    'format' => $_GET['format'] ?? null,
    'sort' => isset($_GET['sort']) ? [$_GET['sort']] : ['POPULARITY_DESC']
];

$page = max(1, (int)($_GET['page'] ?? 1));
$hasActiveSearch = !empty($filters['q']) || !empty($filters['genre']) || !empty($filters['year']) || !empty($filters['format']);

// 2. Fetch Data — reuse cached home recommendations unless an actual search/filter is active
if (!$hasActiveSearch && $page === 1) {
    $bundle = anilist_get_home_bundle(12);
    $trending_bento = array_slice($bundle['trending'] ?? [], 0, 4);

    // Merge cached popular + topRated + trending (deduplicated) for instant zero-query Browse
    $seen = [];
    $results = [];
    foreach (array_merge($bundle['popular'] ?? [], $bundle['topRated'] ?? [], $bundle['trending'] ?? []) as $item) {
        $aid = (int) ($item['id'] ?? 0);
        if ($aid > 0 && !isset($seen[$aid])) {
            $seen[$aid] = true;
            $results[] = $item;
        }
    }
    $page_info = ['currentPage' => 1, 'lastPage' => 1, 'hasNextPage' => false];
} else {
    $trending_bento = [];
    $search_data = anilist_search($filters, $page, 30);
    $results = $search_data['media'] ?? [];
    $page_info = $search_data['pageInfo'] ?? ['lastPage' => 1];
}

// 3. UI Helpers
$genres = ['Action', 'Adventure', 'Comedy', 'Drama', 'Ecchi', 'Fantasy', 'Horror', 'Mahou Shoujo', 'Mecha', 'Music', 'Mystery', 'Psychological', 'Romance', 'Sci-Fi', 'Slice of Life', 'Sports', 'Supernatural', 'Thriller', 'Avant Garde', 'Award Winning', 'Shounen', 'Shoujo', 'Seinen', 'Josei'];
?>

<div class="browse-page pb-32">
    <!-- Discovery Header - Fixed spacing for non-fixed navbar -->
    <header class="py-12 mb-12 border-b border-outline-variant/5">
        <div class="max-w-[1400px] mx-auto px-8 md:px-16 space-y-10">
            <h1 class="text-4xl md:text-6xl font-headline font-black tracking-tightest text-on-surface">
                Explore the <span class="text-transparent bg-clip-text bg-gradient-to-r from-primary to-primary-dim">Archive</span>
            </h1>

            <!-- Advanced Search Bar -->
            <form action="/anime/browse" method="GET" class="relative group max-w-4xl" data-search-form>
                <div class="absolute -inset-1 bg-gradient-to-r from-primary/20 to-secondary/20 rounded-full blur opacity-25 group-focus-within:opacity-100 transition duration-1000"></div>
                <div class="relative flex items-center bg-surface-container-highest rounded-full p-2 pr-4 border border-outline-variant/10">
                    <span class="material-symbols-outlined ml-4 text-on-surface-variant">search</span>
                    <input type="text"
                        name="q"
                        value="<?= htmlspecialchars($filters['q'] ?? '') ?>"
                        placeholder="Search for titles, studios or directors..."
                        class="w-full bg-transparent border-none focus:ring-0 text-lg md:text-xl px-4 placeholder:text-on-surface-variant font-medium text-on-surface">
                    <button type="submit" class="bg-primary text-bg px-6 py-2.5 rounded-full font-black text-xs uppercase tracking-widest hover:scale-105 active:scale-95 transition-all shadow-lg shadow-primary/20">
                        Explore
                    </button>
                </div>
            </form>

            <!-- Filter Chips -->
            <div class="flex flex-wrap gap-2.5 items-center">
                <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-on-surface-variant mr-2">Archive Filters:</span>
                <?php foreach ($genres as $genre): ?>
                    <a href="/anime/browse?genre=<?= urlencode($genre) ?>"
                        data-navigate
                        class="px-4 py-1.5 rounded-full text-[11px] font-bold transition-all border <?= ($filters['genre'] === $genre) ? 'bg-primary text-bg border-primary' : 'bg-surface-container-highest/40 text-on-surface-variant hover:text-primary hover:bg-surface-container-highest border-outline-variant/10' ?>">
                        <?= $genre ?>
                    </a>
                <?php endforeach; ?>

                <?php if ($filters['genre'] || $filters['q']): ?>
                    <a href="/anime/browse" data-navigate class="text-error text-[10px] font-black uppercase tracking-widest ml-4 hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">close</span>
                        Clear Results
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>



    <!-- Bento Trend Grid (Show only if not searching) -->
    <?php if (!$filters['q'] && !$filters['genre'] && $page === 1): ?>
        <section class="max-w-[1400px] mx-auto px-8 md:px-16 mb-24">
            <div class="flex justify-between items-end mb-8">
                <h2 class="font-headline text-3xl font-black tracking-tightest">Trending This Week</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 md:grid-rows-2 gap-6 h-[900px] md:h-[600px]">
                <?php foreach (array_slice($trending_bento, 0, 4) as $idx => $anime):
                    $is_main = ($idx === 0);
                    $is_wide = ($idx === 3);
                    $class = $is_main ? 'md:col-span-2 md:row-span-2' : ($is_wide ? 'md:col-span-2' : '');
                ?>
                    <div class="<?= $class ?> relative rounded-[2rem] overflow-hidden group shadow-2xl bg-surface-container border border-outline-variant/5 card-container" data-anime-id="<?= $anime['id'] ?>">
                        <a href="/anime/<?= $anime['id'] ?>" data-navigate class="absolute inset-0 z-10">
                            <img src="<?= $anime['bannerImage'] ?? $anime['coverImage']['extraLarge'] ?>"
                                class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-700 opacity-60">
                            <div class="absolute inset-0 bg-gradient-to-t from-bg via-bg/20 to-transparent"></div>

                            <div class="absolute bottom-0 left-0 p-8 md:p-12 space-y-3">
                                <div class="flex items-center gap-3">
                                    <span class="bg-primary/20 text-primary text-[10px] font-bold px-3 py-1 rounded-full backdrop-blur-md border border-primary/20 uppercase tracking-widest">
                                        #<?= $idx + 1 ?> Trending
                                    </span>
                                    <div class="flex items-center gap-1 text-primary text-xs font-black">
                                        <span class="material-symbols-outlined text-xs" style="font-variation-settings: 'FILL' 1;">star</span>
                                        <?= $anime['averageScore'] ?>%
                                    </div>
                                </div>
                                <h3 class="<?= $is_main ? 'text-2xl md:text-5xl' : 'text-xl md:text-2xl' ?> font-headline font-black text-on-surface leading-tight drop-shadow-2xl">
                                    <?= $anime['title']['english'] ?? $anime['title']['romaji'] ?>
                                </h3>
                            </div>
                        </a>

                        <!-- Wishlist Trigger -->
                        <div class="absolute top-4 right-4 z-20">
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
    <?php endif; ?>

    <!-- Main Results Grid -->
    <section class="max-w-[1400px] mx-auto px-8 md:px-16">
        <div class="flex justify-between items-end mb-12">
            <div>
                <h3 class="text-3xl font-headline font-black">
                    <?= ($filters['q'] || $filters['genre']) ? 'Search Results' : 'Recommended for You' ?>
                </h3>
                <p class="text-on-surface-variant text-sm mt-2">Discovering your next favorite story</p>
            </div>
            <div class="flex gap-4">
                <!-- Simple Sort Toggle -->
                <select class="bg-surface-container-highest border-none rounded-xl px-4 py-2 text-xs font-bold uppercase tracking-widest focus:ring-1 focus:ring-primary cursor-pointer">
                    <option>Popularity</option>
                    <option>Trending</option>
                    <option>Score</option>
                </select>
            </div>
        </div>

        <?php if (empty($results)): ?>
            <div class="text-center py-32 bg-surface-container rounded-[2rem] border border-dashed border-outline-variant/30">
                <span class="material-symbols-outlined text-6xl text-on-surface-variant mb-4">search_off</span>
                <p class="text-on-surface-variant font-medium">No results found for your filters.</p>
                <a href="/anime/browse" data-navigate class="text-primary font-bold mt-4 inline-block hover:underline">Clear all filters</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-8">
                <?php foreach ($results as $anime): ?>
                    <div class="group relative card-container" data-anime-id="<?= $anime['id'] ?>">
                        <a href="/anime/<?= $anime['id'] ?>" data-navigate class="block">
                            <div class="aspect-[2/3] rounded-2xl overflow-hidden bg-surface-container mb-4 relative card shadow-lg">
                                <img src="<?= $anime['coverImage']['extraLarge'] ?? $anime['coverImage']['large'] ?>"
                                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500">

                                <!-- Score Badge -->
                                <div class="absolute top-3 right-3 bg-bg/80 backdrop-blur-xl px-2 py-1 rounded-lg text-[10px] font-black text-primary border border-outline-variant/10">
                                    <?= $anime['averageScore'] ?? '??' ?>%
                                </div>

                                <!-- Format/Year Badge -->
                                <div class="absolute bottom-3 left-3 flex gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <span class="bg-primary text-bg px-2 py-0.5 rounded-md text-[9px] font-bold uppercase">
                                        <?= $anime['format'] ?? 'TV' ?>
                                    </span>
                                </div>

                                <div class="absolute inset-0 bg-gradient-to-t from-bg/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            </div>
                            <h4 class="font-bold text-sm truncate group-hover:text-primary transition-colors duration-300">
                                <?= $anime['title']['english'] ?? $anime['title']['romaji'] ?>
                            </h4>
                            <div class="flex items-center justify-between mt-1 text-[10px] font-bold uppercase tracking-wider text-on-surface-variant">
                                <span><?= $anime['genres'][0] ?? 'Anime' ?></span>
                                <span><?= $anime['seasonYear'] ?? '????' ?></span>
                            </div>
                        </a>

                        <!-- Wishlist Trigger -->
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

            <!-- Enhanced Pagination -->
            <?php if ($page_info['lastPage'] > 1): ?>
                <div class="mt-20 flex justify-center items-center gap-4">
                    <?php if ($page > 1): ?>
                        <a href="<?= update_query_params(['page' => $page - 1]) ?>"
                            data-navigate
                            class="w-12 h-12 flex items-center justify-center rounded-xl bg-surface-container hover:bg-surface-container-highest border border-outline-variant/10 transition-all">
                            <span class="material-symbols-outlined">chevron_left</span>
                        </a>
                    <?php endif; ?>

                    <span class="text-sm font-bold bg-surface-container px-6 py-3 rounded-xl border border-outline-variant/10">
                        Page <?= $page ?> <span class="text-on-surface-variant mx-2">of</span> <?= $page_info['lastPage'] ?>
                    </span>

                    <?php if ($page_info['hasNextPage']): ?>
                        <a href="<?= update_query_params(['page' => $page + 1]) ?>"
                            data-navigate
                            class="w-12 h-12 flex items-center justify-center rounded-xl bg-primary text-bg hover:scale-105 transition-all shadow-lg shadow-primary/20">
                            <span class="material-symbols-outlined">chevron_right</span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<script>
    // Handle category/filter clicks to update URL and navigate via SPA
    document.querySelectorAll('[data-filter-chip]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const genre = btn.dataset.genre;
            const url = new URL(window.location);
            url.searchParams.set('genre', genre);
            url.searchParams.set('page', '1');
            navigate(url.pathname + url.search);
        });
    });

    // Handle search form submission via SPA
    const searchForm = document.querySelector('[data-search-form]');
    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(searchForm);
            const q = formData.get('q');
            const url = new URL(window.location);
            url.searchParams.set('q', q);
            url.searchParams.set('page', '1');
            navigate(url.pathname + url.search);
        });
    }
</script>