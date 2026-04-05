<?php

function jikan_query(string $endpoint, string $cache_key = '', int $ttl = 3600): array|null
{
    $key = empty($cache_key) ? md5($endpoint) : $cache_key;

    try {
        return cache_remember("jikan_" . $key, $ttl, function () use ($endpoint) {

            $url = "https://api.jikan.moe/v4/" . ltrim($endpoint, '/');

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

            $response = curl_exec($ch);

            $error = curl_error($ch);
            //curl_close($ch);

            if ($error) {
                throw new \Exception("Jikan cURL Error: " . $error);
            }

            $data = json_decode($response, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception("Jikan JSON decode error: " . json_last_error_msg());
            }

            if (!isset($data['data'])) {
                throw new \Exception("Jikan malformed response");
            }

            return $data;
        });
    } catch (\Throwable $e) {
        error_log("Jikan API Exception (not cached): " . $e->getMessage());
        return null; // ❗ do NOT cache
    }
}

function jikan_get_episodes(int $malId, int $limit = 100): array
{
    $episodes = [];
    $page = 1;
    $hasNext = true;

    while ($hasNext && count($episodes) < $limit) {

        $response = jikan_query(
            "anime/{$malId}/episodes?page={$page}",
            "episodes_{$malId}_p{$page}",
            86400
        );

        if (!$response) {
            break; // stop on error (already logged, not cached)
        }

        $episodes = array_merge($episodes, $response['data'] ?? []);

        $hasNext = $response['pagination']['has_next_page'] ?? false;
        $page++;

        // safety guard
        if ($page > 10) break;
    }

    return array_slice($episodes, 0, $limit);
}

function jikan_resolve_mal_id(string $title): ?int
{
    $response = jikan_query(
        'anime?q=' . urlencode($title) . '&limit=1',
        'mal_search_' . md5($title),
        86400 * 30
    );

    if (!$response || empty($response['data'][0])) {
        return null;
    }

    return $response['data'][0]['mal_id'] ?? null;
}
