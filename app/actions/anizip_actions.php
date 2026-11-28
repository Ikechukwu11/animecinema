<?php
declare(strict_types=1);

/**
 * AniZip integration.
 *
 * AniZip aggregates episode metadata from TheTVDB, AniDB and TMDB and accepts
 * an AniList (or MAL) id directly, so it replaces the old Jikan episode
 * lookups. No API key is required.
 *
 *   GET https://api.ani.zip/mappings?anilist_id=21
 *
 * Responses can be large for long-running shows (One Piece is ~1.9 MB), so the
 * normalized payload is cached for a day and callers should only request the
 * slice they need.
 */

/**
 * Fetch a raw AniZip mapping document.
 *
 * @param string $param One of anilist_id, mal_id, anidb_id, kitsu_id,
 *                      thetvdb_id, themoviedb_id, imdb_id.
 */
function anizip_fetch(string $param, int|string $id): ?array
{
    $allowed = [
        'anilist_id',
        'mal_id',
        'anidb_id',
        'kitsu_id',
        'thetvdb_id',
        'themoviedb_id',
        'imdb_id',
    ];

    if (!in_array($param, $allowed, true) || $id === '' || $id === 0) {
        return null;
    }

    $url = 'https://api.ani.zip/mappings?' . http_build_query([$param => $id]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_USERAGENT => 'AnimeCinema/1.0 (+https://animecinema.free.nf)',
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false || $error !== '') {
        error_log("AniZip cURL error ({$param}={$id}): {$error}");
        return null;
    }

    if ($status >= 400) {
        error_log("AniZip HTTP {$status} ({$param}={$id})");
        return null;
    }

    $data = json_decode($response, true);
    if (!is_array($data) || !isset($data['mappings'])) {
        error_log("AniZip malformed response ({$param}={$id})");
        return null;
    }

    return $data;
}

/**
 * Normalize a raw AniZip document into a compact, predictable shape.
 */
function anizip_normalize(array $data): array
{
    $episodes = [];

    foreach (($data['episodes'] ?? []) as $key => $episode) {
        // Numeric keys are regular episodes; "S1", "S2", ... are specials.
        if (!ctype_digit((string) $key) || !is_array($episode)) {
            continue;
        }

        $number = (int) $key;

        // AniZip usually returns a localized map, but tolerate a plain string
        // so one odd episode cannot break the whole title.
        $rawTitle = $episode['title'] ?? null;
        if (is_array($rawTitle)) {
            $title = $rawTitle['en']
                ?? $rawTitle['x-jat']
                ?? $rawTitle['ja']
                ?? reset($rawTitle);
        } elseif (is_string($rawTitle)) {
            $title = $rawTitle;
        } else {
            $title = '';
        }

        $episodes[$number] = [
            'number' => $number,
            'title' => is_string($title) && $title !== '' ? $title : ('Episode ' . $number),
            'overview' => (string) ($episode['overview'] ?? $episode['summary'] ?? ''),
            'image' => $episode['image'] ?? null,
            'air_date' => $episode['airDate'] ?? $episode['airdate'] ?? null,
            'runtime' => (int) ($episode['runtime'] ?? $episode['length'] ?? 0),
            'rating' => isset($episode['rating']) ? (float) $episode['rating'] : null,
            'tvdb_id' => $episode['tvdbId'] ?? null,
        ];
    }

    ksort($episodes);

    $mappings = is_array($data['mappings'] ?? null) ? $data['mappings'] : [];
    $maxEpisode = $episodes ? (int) max(array_keys($episodes)) : 0;

    return [
        'anilist_id' => (int) ($mappings['anilist_id'] ?? 0),
        'mal_id' => isset($mappings['mal_id']) ? (int) $mappings['mal_id'] : null,
        'mappings' => $mappings,
        'titles' => is_array($data['titles'] ?? null) ? $data['titles'] : [],
        'images' => is_array($data['images'] ?? null) ? $data['images'] : [],
        'episode_count' => max(
            (int) ($data['episodeCount'] ?? 0),
            $maxEpisode,
            count($episodes)
        ),
        'special_count' => (int) ($data['specialCount'] ?? 0),
        'episodes' => $episodes,
    ];
}

/**
 * Resolve and cache normalized AniZip metadata by any supported external id.
 */
function anizip_get_meta(string $param, int|string $id, int $ttl = 86400): ?array
{
    static $failed = [];

    $cacheKey = 'anizip_' . $param . '_' . $id;
    if (isset($failed[$cacheKey])) {
        return null;
    }

    try {
        return cache_remember($cacheKey, $ttl, function () use ($param, $id, $cacheKey, &$failed) {
            $data = anizip_fetch($param, $id);
            if ($data === null) {
                // Throwing prevents cache_remember() from persisting a failure.
                $failed[$cacheKey] = true;
                throw new RuntimeException('AniZip is unavailable for ' . $param . '=' . $id);
            }
            return anizip_normalize($data);
        });
    } catch (Throwable $e) {
        $failed[$cacheKey] = true;
        error_log('AniZip lookup failed: ' . $e->getMessage());
        return null;
    }
}

function anizip_get_meta_by_anilist(int $anilistId, int $ttl = 86400): ?array
{
    return anizip_get_meta('anilist_id', $anilistId, $ttl);
}

function anizip_get_meta_by_mal(int $malId, int $ttl = 86400): ?array
{
    return anizip_get_meta('mal_id', $malId, $ttl);
}

/**
 * Return a numerically-indexed list of episodes (regular episodes only).
 *
 * @return array<int, array<string, mixed>>
 */
function anizip_get_episodes(int $anilistId): array
{
    $meta = anizip_get_meta_by_anilist($anilistId);
    return $meta ? array_values($meta['episodes']) : [];
}

/**
 * Return one normalized episode, or null.
 */
function anizip_get_episode(int $anilistId, int $episode): ?array
{
    $meta = anizip_get_meta_by_anilist($anilistId);
    return $meta['episodes'][$episode] ?? null;
}

/**
 * Total number of regular episodes for a normalized AniZip payload.
 */
function anizip_episode_total(?array $meta): int
{
    if (!$meta) {
        return 0;
    }
    return (int) ($meta['episode_count'] ?? 0);
}
