<?php

declare(strict_types=1);

load_files(['actions/jikan_actions.php']);

function anime_episodes_state(array $props = []): array
{
    return [
        'anilist_id' => $props['anilist_id'] ?? 0,
        'mal_id' => $props['mal_id'] ?? null,
        'total' => $props['total_episodes'] ?? 0,
        'page' => 1,
        'episodes' => [],
        'loading' => true,
        'lazy' => $props['lazy'] ?? false
    ];
}

function anime_episodes_action_init(array &$state)
{
    if (!$state['mal_id']) {
        $state['loading'] = false;
        return;
    }

    $response = jikan_query(
        "anime/{$state['mal_id']}/episodes?page=1",
        "episodes_{$state['mal_id']}_p1",
        86400
    );

    if (!$response) {
        $state['loading'] = false;
        return;
    }

    $state['episodes'] = normalize_jikan_episodes($response['data'] ?? []);
    $state['total'] = $response['pagination']['items']['total'] ?? count($state['episodes']);
    $state['loading'] = false;
}

function anime_episodes_action_load_more(array &$state)
{
    if (!$state['mal_id']) return;

    $state['page']++;

    $response = jikan_query(
        "anime/{$state['mal_id']}/episodes?page={$state['page']}",
        "episodes_{$state['mal_id']}_p{$state['page']}",
        86400
    );

    if (!$response) return;

    $newEpisodes = normalize_jikan_episodes($response['data'] ?? []);

    $state['episodes'] = array_merge($state['episodes'], $newEpisodes);
    $state['total'] = $response['pagination']['items']['total'] ?? $state['total'];
}

/**
 * Normalize Jikan → your UI format
 */
function normalize_jikan_episodes(array $episodes): array
{
    return array_map(function ($ep) {
        return [
            'number' => $ep['mal_id'] ?? 0,
            'title' => $ep['title'] ?? 'Episode',
            'thumbnail' => $ep['images']['jpg']['image_url'] ?? null,
            'length' => null, // Jikan doesn’t reliably provide this
        ];
    }, $episodes);
}
