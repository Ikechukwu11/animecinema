<?php

declare(strict_types=1);

/**
 * Procedural integration for the Kitsu API.
 */

function kitsu_query(string $endpoint, array $params = [], string $cache_prefix = '', int $ttl = 86400): array
{
    $queryString = http_build_query($params);
    $url = "https://kitsu.io/api/edge/" . ltrim($endpoint, '/') . "?" . $queryString;
    $cacheKey = "kitsu_" . ($cache_prefix ?: md5($url));

    return cache_remember($cacheKey, $ttl, function () use ($url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: application/vnd.api+json',
            'Content-Type: application/vnd.api+json'
        ]);
        curl_setopt($ch, CURLOPT_USERAGENT, 'AetherCinema/1.0');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

        $response = curl_exec($ch);

        dd($response);
        $error = curl_error($ch);

        if ($error) {
            error_log("Kitsu API Error: " . $error);
            return [];
        }

        $data = json_decode($response, true);
        return $data ?? [];
    });
}

/**
 * Search for an anime on Kitsu and return the first match.
 */
function kitsu_resolve_id(string $title): ?string
{
    $result = kitsu_query('anime', [
        'filter[text]' => $title,
        'page[limit]' => 1
    ], 'resolve_' . md5($title));

    return $result['data'][0]['id'] ?? null;
}

/**
 * Get paginated episodes for a specific Kitsu anime ID.
 */
function kitsu_get_episodes(string|int $kitsuId, int $limit = 26, int $offset = 0): array
{
    $result = kitsu_query("anime/{$kitsuId}/episodes", [
        'page[limit]' => $limit,
        'page[offset]' => $offset,
        'sort' => 'number'
    ], "episodes_{$kitsuId}_l{$limit}_o{$offset}");

    $episodes = [];
    if (isset($result['data'])) {
        foreach ($result['data'] as $item) {
            $attr = $item['attributes'];
            $episodes[] = [
                'id' => $item['id'],
                'number' => $attr['number'],
                'title' => $attr['canonicalTitle'] ?? "Episode " . $attr['number'],
                'synopsis' => $attr['synopsis'] ?? '',
                'thumbnail' => $attr['thumbnail']['original'] ?? null,
                'airdate' => $attr['airdate'] ?? null,
                'length' => $attr['length'] ?? null
            ];
        }
    }

    return [
        'data' => $episodes,
        'total' => $result['meta']['count'] ?? count($episodes)
    ];
}
