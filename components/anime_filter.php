<?php

declare(strict_types=1);
load_files(['actions/anilist_actions.php']);

function anime_filter_state(array $props = []): array
{
    return [
        'search' => $_GET['search'] ?? '',
        'genre' => $_GET['genre'] ?? '',
        'page' => (int)($_GET['page'] ?? 1),
        'url-sync' => true,
        'lazy' => $props['lazy'] ?? false
    ];
}

function anime_filter_action_init(array &$state)
{
    $state['lazy'] = false;
    // Sync state from query params on lazy load init
    if (isset($_GET['search'])) $state['search'] = $_GET['search'];
    if (isset($_GET['genre'])) $state['genre'] = $_GET['genre'];
    if (isset($_GET['page'])) $state['page'] = (int)$_GET['page'];
}

function anime_filter_action_search(array &$state)
{
    $state['page'] = 1;
}

function anime_filter_action_filter(array &$state)
{
    // Simplified: Action stays on the same page but triggers the client-side data-loading skeleton
    $state['page'] = 1;
}

function anime_filter_action_reset(array &$state)
{
    $state['search'] = '';
    $state['genre'] = '';
    $state['page'] = 1;
}

function anime_filter_action_paginate(array &$state, int $page)
{
    $state['page'] = max(1, $page);
}

/**
 * Helper to render the common shimmer skeleton grid.
 */
function anime_filter_skeleton_html()
{
?>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-6">
        <?php for ($i = 0; $i < 12; $i++): ?>
            <div class="group">
                <div class="skeleton-shimmer aspect-[2/3] w-full rounded-xl mb-3"></div>
                <div class="skeleton-shimmer h-4 w-3/4 rounded-sm"></div>
            </div>
        <?php endfor; ?>
    </div>
<?php
}

function anime_filter_skeleton(array $state)
{
    $genres = ['Action', 'Adventure', 'Comedy', 'Drama', 'Fantasy', 'Horror', 'Mecha', 'Psychological', 'Romance', 'Sci-Fi', 'Slice of Life', 'Sports', 'Supernatural', 'Thriller'];
?>
    <div class="mb-12">
        <div class="relative group max-w-2xl mx-auto mb-8">
            <div class="absolute -inset-1 bg-gradient-to-r from-primary/20 to-primary-dim/20 rounded-full blur opacity-25 group-focus-within:opacity-100 transition duration-1000"></div>
            <div class="relative flex items-center bg-surface-highest rounded-full p-2 pr-4 shadow-2xl border border-outline">
                <span class="material-symbols-outlined ml-4 text-muted">search</span>
                <input class="w-full bg-transparent border-none focus:ring-0 text-lg px-4 text-main placeholder-muted" 
                       placeholder="Search for titles, directors, or studios..." 
                       type="text" 
                       disabled>
                <div class="bg-surface-bright p-3 rounded-full">
                    <span class="material-symbols-outlined text-primary">tune</span>
                </div>
            </div>
        </div>
        
        <div class="flex flex-wrap gap-2 justify-center mb-12">
            <?php foreach (array_slice($genres, 0, 8) as $genre): ?>
                <div class="px-5 py-2 rounded-full bg-surface-container text-muted text-sm font-medium border border-outline animate-pulse">
                    <?= $genre ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php anime_filter_skeleton_html(); ?>
<?php
}

function show_pagination(int $page, int $lastPage)
{
    if ($lastPage <= 1) return;
?>
    <div class="flex justify-center gap-3 items-center mt-12 mb-8">
        <button type="button"
                data-click="paginate" data-args="[<?= $page - 1 ?>]"
                <?= $page <= 1 ? 'disabled class="opacity-30 cursor-not-allowed"' : 'class="cursor-pointer hover:bg-surface-bright"' ?>
                class="bg-surface-container text-main px-6 py-2.5 rounded-xl border border-outline font-bold text-sm transition-all flex items-center gap-2">
            <span class="material-symbols-outlined text-sm">arrow_back_ios</span>
            Prev
        </button>

        <span class="text-muted font-bold text-sm px-4">
            Page <span class="text-primary"><?= $page ?></span> of <?= $lastPage ?>
        </span>

        <button type="button"
                data-click="paginate" data-args="[<?= $page + 1 ?>]"
                <?= $page >= $lastPage ? 'disabled class="opacity-30 cursor-not-allowed"' : 'class="cursor-pointer hover:bg-surface-bright"' ?>
                class="bg-surface-container text-main px-6 py-2.5 rounded-xl border border-outline font-bold text-sm transition-all flex items-center gap-2">
            Next
            <span class="material-symbols-outlined text-sm">arrow_forward_ios</span>
        </button>
    </div>
<?php
}

function anime_filter_render(array $state)
{
    $page = (int)($state['page'] ?? 1);

    // Evaluate AniList GraphQL responses structurally
    if (!empty($state['search']) || !empty($state['genre'])) {
        $data = anilist_search($state['search'], $state['genre'], $page, 48);
    } else {
        $data = anilist_get_trending($page, 48);
    }

    $results = $data['media'] ?? [];
    shuffle($results);
    $pageInfo = $data['pageInfo'] ?? ['lastPage' => 1];
    $lastPage = $pageInfo['lastPage'] ?? 1;

    $genres = ['Action', 'Adventure', 'Comedy', 'Drama', 'Fantasy', 'Horror', 'Mecha', 'Psychological', 'Romance', 'Sci-Fi', 'Slice of Life', 'Sports', 'Supernatural', 'Thriller'];
?>
    <div class="mb-12">
        <div class="relative group max-w-2xl mx-auto mb-8">
            <div class="absolute -inset-1 bg-gradient-to-r from-primary/20 to-primary-dim/20 rounded-full blur opacity-25 group-focus-within:opacity-100 transition duration-1000"></div>
            <div class="relative flex items-center bg-surface-highest rounded-full p-2 pr-4 shadow-2xl border border-outline">
                <span class="material-symbols-outlined ml-4 text-muted">search</span>
                <input class="w-full bg-transparent border-none focus:ring-0 text-lg px-4 text-main placeholder-muted" 
                       placeholder="Search for titles, directors, or studios..." 
                       type="text" 
                       data-model="search" 
                       data-input-debounce.500ms="search" 
                       value="<?= htmlspecialchars($state['search']) ?>">
                
                <?php if (!empty($state['search']) || !empty($state['genre'])): ?>
                    <button type="button" data-click="reset" class="mr-2 text-muted hover:text-error transition-colors">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                <?php endif; ?>

                <div class="bg-surface-bright p-3 rounded-full hover:bg-surface-variant transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-primary">tune</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-3 justify-center">
            <button data-click="filter" data-model="genre" data-value="" 
                    class="px-5 py-2 rounded-full text-sm font-bold transition-all border <?= empty($state['genre']) ? 'bg-primary text-bg border-primary' : 'bg-surface-container text-muted border-outline hover:text-primary' ?>">
                All Trends
            </button>
            <?php foreach (array_slice($genres, 0, 10) as $genre): ?>
                <button data-click="filter" data-model="genre" data-value="<?= $genre ?>" 
                        class="px-5 py-2 rounded-full text-sm font-bold transition-all border <?= $state['genre'] === $genre ? 'bg-primary text-bg border-primary' : 'bg-surface-container text-muted border-outline hover:text-primary' ?>">
                    <?= $genre ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Livewire-style Action Loader: Shows skeleton during Search/Pagination -->
    <div data-loading>
        <?php anime_filter_skeleton_html(); ?>
    </div>

    <!-- Pagination Links -->
    <?php show_pagination($page, $lastPage); ?>

    <div data-results>
        <?php if (empty($results)): ?>
            <div class="text-center py-20">
                <span class="material-symbols-outlined text-6xl text-muted/20 mb-4">search_off</span>
                <p class="text-muted text-lg">No anime found matching your criteria.</p>
                <button data-click="reset" class="text-primary font-bold mt-4 hover:underline">Clear all filters</button>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-6">
                <?php foreach ($results as $anime): ?>
                    <a href="/anime/<?= $anime['id'] ?>" data-navigate class="group block">
                        <div class="aspect-[2/3] rounded-xl overflow-hidden bg-surface-highest mb-3 relative card">
                            <img src="<?= htmlspecialchars($anime['coverImage']['large']) ?>" 
                                 alt="Poster" 
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            
                            <?php if (isset($anime['averageScore'])): ?>
                                <div class="absolute top-2 right-2 bg-bg/80 backdrop-blur-md px-2 py-1 rounded text-[10px] font-bold text-primary border border-outline">
                                    <?= $anime['averageScore'] ?>%
                                </div>
                            <?php endif; ?>
                            
                            <div class="absolute inset-0 bg-primary/5 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                        </div>
                        <h4 class="font-bold text-sm truncate group-hover:text-primary transition-colors">
                            <?= htmlspecialchars($anime['title']['english'] ?? $anime['title']['romaji']) ?>
                        </h4>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Pagination Links -->
    <?php show_pagination($page, $lastPage); ?>

    </div>
<?php
}
