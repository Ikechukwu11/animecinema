<?php



/**
 * Build the state for anime relations, given the component props.
 */
function anime_relations_state(array $props = []): array
{
    /*
    $edges = $props['anime/relations']['edges'] ?? [];

    if (!$edges) {
        return ['results' => []];
    }

    $mainSeasons = [];
    $otherWorks = [];

    foreach ($edges as $edge) {
        $node = $edge['node'] ?? null;
        if (!$node) continue;

        $node['relationType'] = $edge['relationType'] ?? 'OTHER';
        $node['seasonInt'] = $node['seasonInt'] ?? ($node['season'] && $node['seasonYear'])
            ? seasonToInt($node['season'], $node['seasonYear'])
            : null;


        if (in_array($edge['relationType'], ['PREQUEL', 'SEQUEL'])) {
            $mainSeasons[$node['id']] = $node;
        } else {
            $otherWorks[] = $node;
        }
    }

    // Order main seasons by SEQUEL chain
    $ordered = [];
    if ($mainSeasons) {
        // Start with season not a SEQUEL of another
        $start = null;
        foreach ($mainSeasons as $id => $anime) {
            $isSequelTarget = false;
            foreach ($edges as $e) {
                if (($e['relationType'] ?? '') === 'SEQUEL' && ($e['node']['id'] ?? 0) === $id) {
                    $isSequelTarget = true;
                    break;
                }
            }
            if (!$isSequelTarget) {
                $start = $anime;
                break;
            }
        }

        $start = $start ?? reset($mainSeasons);
        $ordered[] = $start;
        $currentId = $start['id'] ?? null;

        while ($currentId) {
            $next = null;
            foreach ($edges as $e) {
                if (($e['relationType'] ?? '') === 'SEQUEL' && ($e['node']['id'] ?? 0) != $currentId) {
                    $node = $e['node'];
                    //$node['seasonInt'] = $node['seasonInt'] ?? ($node['season'] && $node['seasonYear'])
                    //    ? seasonToInt($node['season'], $node['seasonYear'])
                    //    : null;
                    $next = $node;
                    break;
                }
            }
            if ($next) {
                $ordered[] = $next;
                $currentId = $next['id'] ?? null;
            } else {
                break;
            }
        }
    }

    // Sort other works by seasonInt, fallback to format+title
    usort($otherWorks, function ($a, $b) {
        $aInt = $a['seasonInt'] ?? null;
        $bInt = $b['seasonInt'] ?? null;

        if ($aInt && $bInt) return $aInt <=> $bInt;
        if ($aInt) return -1;
        if ($bInt) return 1;

        $cmp = strcmp($a['format'] ?? '', $b['format'] ?? '');
        if ($cmp !== 0) return $cmp;

        return strcmp($a['title']['romaji'] ?? '', $b['title']['romaji'] ?? '');
    });

    $results = array_merge($ordered, $otherWorks);

    return ['results' => $results];
    */
    $edges = $props['relations']['edges'] ?? $props['relations'] ?? [];
    return ['results' => is_array($edges) ? $edges : []];
}

/**
 * Convert season + year to an integer for sorting
 */
function seasonToInt(string $season, int $year): int
{
    $map = [
        'WINTER' => 1,
        'SPRING' => 2,
        'SUMMER' => 3,
        'FALL' => 4,
    ];
    return ($year * 10) + ($map[$season] ?? 0);
}

/**
 * Render the anime relations grid
 */
function anime_relations_render(array $state)
{
    $results = $state['results'] ?? [];

    ?>
    <?php if (empty($results)): ?>
        <div style="display: none; text-align: center; color: #94a3b8; padding: 4rem 0;">No anime found matching those filters.
        </div>
    <?php else: ?>
        <h2 style="font-size: 1.5rem; margin: 2rem 0 1rem 0; line-height: 1.1; color: #f8fafc;">Relations</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1.5rem;">
            <?php
            usort($results, function ($a, $b) {
                $aInt = $a['seasonInt'] ?? null;
                $bInt = $b['seasonInt'] ?? null;

                if ($aInt && $bInt)
                    return $aInt <=> $bInt;
                if ($aInt)
                    return -1;
                if ($bInt)
                    return 1;

                $cmp = strcmp($a['format'] ?? '', $b['format'] ?? '');
                if ($cmp !== 0)
                    return $cmp;

                return strcmp($a['title']['romaji'] ?? '', $b['title']['romaji'] ?? '');
            });
            foreach ($results as $anime):
                $node = $anime['node'] ?? null;
                $title = $node['title']['english'] ?? $node['title']['romaji'];
                $score = $node['averageScore'] ?? 0;
                $cover = $node['coverImage']['large'] ?? $node['coverImage']['medium'] ?? '';
                $format = strtoupper($node['format'] ?? '');
                $year = $node['seasonYear'] ?? null;
                $type = $node['format'] ?? '';

                if ($type == 'MANGA' || $type == 'NOVEL' || $type == 'MUSIC')
                    continue;
                ?>
                <a href="/anime/<?= $node['id'] ?>" data-navigate
                    style="position: relative; text-decoration: none; color: inherit; display: block; background: #1e293b; border-radius: 0.75rem; overflow: hidden; border: 1px solid #334155; transition: transform 0.2s, box-shadow 0.2s;"
                    onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0, 0, 0, 0.3)';"
                    onmouseout="this.style.transform='none'; this.style.boxShadow='none';">
                    <span
                        style="position: absolute; top: 0.5rem; right: 0.5rem; background: #3341558a; padding: 0.1rem 0.4rem; border-radius: 0.25rem; font-size: 0.75rem; color: #94a3b8;">
                        <?= $anime['relationType'] ?? null ?>
                    </span>
                    <img src="<?= htmlspecialchars($cover) ?>" alt="Cover"
                        style="width: 100%; height: 260px; object-fit: cover; display: block;">
                    <div style="padding: 1rem;">
                        <h3 title="<?= htmlspecialchars($title) ?>"
                            style="margin: 0; font-size: 0.95rem; font-weight: 600; color: #f8fafc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= htmlspecialchars($title) ?>
                        </h3>
                        <div
                            style="position:relative;margin-top: 0.5rem; display: flex; align-items: center; justify-content: space-between; font-size: 0.875rem;">
                            <span style="color: <?= ($score ?? 0) >= 80 ? '#4ade80' : '#fbbf24' ?>; font-weight: 600;">
                                ⭐ <?= $score ?? 'N/A' ?>%
                            </span>
                            <span
                                style="background: #334155; padding: 0.1rem 0.4rem; border-radius: 0.25rem; font-size: 0.75rem; color: #94a3b8;">
                                <?= htmlspecialchars($format) ?>
                            </span>

                            <span
                                style="background: #334155; padding: 0.1rem 0.4rem; border-radius: 0.25rem; font-size: 0.75rem; color: #94a3b8;">
                                <?= $year ?>
                            </span>

                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif;
}
