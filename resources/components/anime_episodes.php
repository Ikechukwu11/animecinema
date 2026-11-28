<?php
declare(strict_types=1);

/**
 * Episode browser backed by AniZip.
 *
 * AniZip returns the complete episode list in one request, so this component
 * fetches it once (server-cached), then reveals `per_page` entries at a time.
 * Only the light episode fields are kept in component state to keep the
 * serialized `data-state` payload small.
 */

load_files(['app/actions/anizip_actions.php']);

const ANIME_EPISODES_PER_PAGE = 100;

function anime_episodes_state(array $props = []): array
{
    $state = [
        'anilist_id' => (int) ($props['anilist_id'] ?? 0),
        'mal_id' => $props['mal_id'] ?? null,
        'total' => (int) ($props['total_episodes'] ?? 0),
        'page' => 1,
        'per_page' => ANIME_EPISODES_PER_PAGE,
        'episodes' => [],
        'loading' => true,
        'error' => '',
        'lazy' => (bool) ($props['lazy'] ?? false),
    ];

    if (!$state['lazy']) {
        anime_episodes_load_page($state, 1);
    }

    return $state;
}

function anime_episodes_actions(): array
{
    return ['init', 'load_more'];
}

function anime_episodes_action_init(array &$state): void
{
    anime_episodes_load_page($state, 1);
}

function anime_episodes_action_load_more(array &$state): void
{
    anime_episodes_load_page($state, ((int) ($state['page'] ?? 1)) + 1);
}

function anime_episodes_meta(array $state): ?array
{
    if (!empty($state['anilist_id'])) {
        return anizip_get_meta_by_anilist((int) $state['anilist_id']);
    }

    if (!empty($state['mal_id'])) {
        return anizip_get_meta_by_mal((int) $state['mal_id']);
    }

    return null;
}

function anime_episodes_load_page(array &$state, int $page): void
{
    $meta = anime_episodes_meta($state);

    if (!$meta) {
        $state['loading'] = false;
        $state['error'] = 'Episode metadata is temporarily unavailable.';
        return;
    }

    $all = array_values($meta['episodes']);
    $state['total'] = $meta['episode_count'] ?: count($all);
    $state['page'] = max(1, $page);
    $state['loading'] = false;
    $state['error'] = '';
    $state['episodes'] = anime_episodes_light($all);
}

/**
 * Keep only the fields the grid needs.
 */
function anime_episodes_light(array $episodes): array
{
    return array_map(static function (array $episode): array {
        return [
            'number' => (int) ($episode['number'] ?? 0),
            'title' => (string) ($episode['title'] ?? ''),
            'image' => $episode['image'] ?? null,
            'runtime' => (int) ($episode['runtime'] ?? 0),
            'air_date' => $episode['air_date'] ?? null,
        ];
    }, $episodes);
}

function anime_episodes_skeleton(array $state): void
{
    ?>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-4">
        <?php for ($i = 0; $i < 10; $i++): ?>
            <div>
                <div class="skeleton-shimmer aspect-video w-full rounded-xl mb-2"></div>
                <div class="skeleton-shimmer h-3 w-3/4 rounded-sm"></div>
            </div>
        <?php endfor; ?>
    </div>
    <?php
}

function anime_episodes_render(array $state): void
{
    $episodes = $state['episodes'] ?? [];
    $total = (int) ($state['total'] ?? 0);
    $loaded = count($episodes);
    $hasMore = $loaded < $total;

    if (!empty($state['error'])): ?>
        <div class="rounded-xl border border-outline bg-surface-container px-6 py-8 text-center text-muted">
            <?= htmlspecialchars($state['error']) ?>
        </div>
        <?php return;
    endif;

    if (empty($episodes)): ?>
        <div class="rounded-xl border border-outline bg-surface-container px-6 py-8 text-center text-muted">
            No episodes have been published for this title yet.
        </div>
        <?php return;
    endif;
    ?>
    <div class="space-y-4" data-details-episodes>
        <!-- Search & 100-per-tab Range Controls -->
        <div class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
            <input type="search"
                data-dep-search
                placeholder="Search episode # or title..."
                class="w-full sm:max-w-xs px-4 py-2 rounded-xl bg-surface-highest border border-outline text-xs text-main placeholder:text-muted outline-none focus:border-primary" />

            <?php if ($total > 100): ?>
                <div class="flex flex-wrap gap-1.5" data-dep-ranges>
                    <?php
                    $numRanges = (int) ceil($total / 100);
                    for ($r = 0; $r < $numRanges; $r++):
                        $rStart = $r * 100 + 1;
                        $rEnd = min($total, ($r + 1) * 100);
                    ?>
                        <button type="button"
                            data-dep-range="<?= $r ?>"
                            class="px-3 py-1.5 rounded-full text-[11px] font-bold border transition-all <?= $r === 0 ? 'bg-primary text-bg border-primary' : 'bg-surface-container text-muted border-outline hover:border-primary hover:text-primary' ?>">
                            <?= $rStart ?>–<?= $rEnd ?>
                        </button>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Scrollable Episode Grid -->
        <div class="max-h-[65vh] overflow-y-auto pr-2">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-4">
                <?php foreach ($episodes as $episode): ?>
                    <?php
                    $number = (int) $episode['number'];
                    $title = $episode['title'] !== '' ? $episode['title'] : ('Episode ' . $number);
                    $runtime = (int) ($episode['runtime'] ?? 0);
                    $hiddenByRange = ($total > 100 && $number > 100) ? 'hidden' : '';
                    ?>
                    <a href="/watch/<?= (int) $state['anilist_id'] ?>?ep=<?= $number ?>"
                        data-navigate
                        data-dep-card
                        data-dep-number="<?= $number ?>"
                        data-dep-title="<?= htmlspecialchars(strtolower($title)) ?>"
                        class="<?= $hiddenByRange ?> group block rounded-xl overflow-hidden border border-outline bg-surface-container hover:border-primary transition-colors">
                    <div class="relative aspect-video bg-surface-highest overflow-hidden">
                        <?php if (!empty($episode['image'])): ?>
                            <img src="<?= htmlspecialchars((string) $episode['image']) ?>"
                                alt="Episode <?= $number ?>"
                                loading="lazy"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center text-muted font-headline text-3xl font-black">
                                <?= $number ?>
                            </div>
                        <?php endif; ?>
                        <span class="absolute top-2 left-2 bg-bg/80 backdrop-blur-md text-primary text-[10px] font-black px-2 py-0.5 rounded border border-primary/20">
                            EP <?= $number ?>
                        </span>
                    </div>
                    <div class="p-3 space-y-1">
                        <p class="text-sm font-bold truncate group-hover:text-primary transition-colors" title="<?= htmlspecialchars($title) ?>">
                            <?= htmlspecialchars($title) ?>
                        </p>
                        <p class="text-[10px] text-muted uppercase tracking-widest font-bold">
                            <?php if ($runtime > 0): ?><?= $runtime ?> min<?php endif; ?>
                            <?php if (!empty($episode['air_date'])): ?>
                                <?= $runtime > 0 ? ' · ' : '' ?><?= htmlspecialchars((string) $episode['air_date']) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </a>
            <?php endforeach; ?>
            </div>
        </div>

        <div class="flex items-center justify-between gap-4 pt-2">
            <p class="text-xs text-muted font-bold uppercase tracking-widest">
                <?= $total ?> Episodes
            </p>
        </div>
    </div>
    <?php
}
