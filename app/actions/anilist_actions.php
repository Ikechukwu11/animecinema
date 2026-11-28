<?php

declare(strict_types=1);

/**
 * Procedural integration for the AniList GraphQL API.
 * Does not cache responses if there is an error.
 */

function anilist_query(string $query, array $variables = [], string $cache_key = '', int $ttl = 3600): array|null
{
    static $memo = [];
    $key = empty($cache_key) ? md5($query . serialize($variables)) : $cache_key;
    $fullKey = "anilist_" . $key;

    if (array_key_exists($fullKey, $memo)) {
        return $memo[$fullKey];
    }

    try {
        $result = cache_remember($fullKey, $ttl, function () use ($query, $variables) {
            $url = 'https://graphql.anilist.co';

            $payload = json_encode([
                'query'     => $query,
                'variables' => $variables
            ]);

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json'
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error    = curl_error($ch);

            if ($error) {
                throw new \Exception("AniList API cURL Error: " . $error);
            }

            if ($httpCode >= 400 || $response === false) {
                throw new \Exception("AniList API HTTP Error: " . $httpCode);
            }

            $data = json_decode($response, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception("JSON decode error: " . json_last_error_msg());
            }

            if (isset($data['errors'])) {
                throw new \Exception("AniList GraphQL Errors: " . json_encode($data['errors']));
            }

            return $data ?? [];
        });

        $memo[$fullKey] = $result;
        return $result;
    } catch (\Throwable $e) {
        error_log("AniList API Exception (not cached): " . $e->getMessage());
        return null;
    }
}

/**
 * Fetch Trending, Popular, Upcoming, and Top Rated in a single batched GraphQL query.
 * Replaces 4 separate AniList HTTP requests on the Home page.
 */
function anilist_get_home_bundle(int $perPage = 12): array
{
    $query = '
    query ($perPage: Int) {
      trending: Page (page: 1, perPage: $perPage) {
        media (sort: TRENDING_DESC, type: ANIME, isAdult: false) {
          id
          idMal
          title { romaji english }
          coverImage { large extraLarge }
          bannerImage
          description
          averageScore
          genres
          format
          episodes
          status
          seasonYear
        }
      }
      popular: Page (page: 1, perPage: $perPage) {
        media (sort: POPULARITY_DESC, type: ANIME, isAdult: false) {
          id
          idMal
          title { romaji english }
          coverImage { large extraLarge }
          averageScore
          genres
          format
          seasonYear
        }
      }
      upcoming: Page (page: 1, perPage: $perPage) {
        media (sort: POPULARITY_DESC, type: ANIME, status: NOT_YET_RELEASED, isAdult: false) {
          id
          idMal
          title { romaji english }
          coverImage { large extraLarge }
          averageScore
          seasonYear
          format
        }
      }
      topRated: Page (page: 1, perPage: $perPage) {
        media (sort: SCORE_DESC, type: ANIME, isAdult: false) {
          id
          idMal
          title { romaji english }
          coverImage { large extraLarge }
          averageScore
          seasonYear
          format
        }
      }
    }';

    $result = anilist_query($query, ['perPage' => $perPage], "home_bundle_v1_{$perPage}", 10800);
    $data = $result['data'] ?? [];

    return [
        'trending' => $data['trending']['media'] ?? [],
        'popular'  => $data['popular']['media'] ?? [],
        'upcoming' => $data['upcoming']['media'] ?? [],
        'topRated' => $data['topRated']['media'] ?? [],
    ];
}

function anilist_get_trending(int $page = 1, int $perPage = 24): array
{
    $query = '
    query ($page: Int, $perPage: Int) {
      Page (page: $page, perPage: $perPage) {
        pageInfo {
          currentPage
          lastPage
          perPage
          hasNextPage
          total
        }
        media (sort: TRENDING_DESC, type: ANIME) {
          id
          title {
            romaji
            english
          }
          coverImage {
            large
            extraLarge
          }
          bannerImage
          description
          averageScore
          genres
        }
      }
    }';

    $result = anilist_query($query, ['page' => $page, 'perPage' => $perPage], "trending_p{$page}_{$perPage}", 10800);
    return $result['data']['Page'] ?? ['media' => [], 'pageInfo' => ['lastPage' => 1]];
}

function anilist_search(array $filters = [], int $page = 1, int $perPage = 20): array
{
    $query = '
    query ($page: Int, $perPage: Int, $search: String, $genre: String, $year: Int, $format: MediaFormat, $status: MediaStatus, $sort: [MediaSort]) {
      Page (page: $page, perPage: $perPage) {
        pageInfo {
          currentPage
          lastPage
          hasNextPage
          total
        }
        media (search: $search, genre: $genre, seasonYear: $year, format: $format, status: $status, type: ANIME, sort: $sort) {
          id
          title {
            english
            romaji
          }
          coverImage {
            large
            extraLarge
          }
          averageScore
          genres
          format
          status
          seasonYear
        }
      }
    }';

    $variables = [
        'page'    => $page,
        'perPage' => $perPage,
        'search'  => $filters['q'] ?? null,
        'genre'   => $filters['genre'] ?? null,
        'year'    => isset($filters['year']) ? (int)$filters['year'] : null,
        'format'  => $filters['format'] ?? null,
        'status'  => $filters['status'] ?? null,
        'sort'    => $filters['sort'] ?? ['POPULARITY_DESC']
    ];

    // Clean null variables
    $variables = array_filter($variables, fn($v) => !is_null($v));

    $cacheKey = "search_v2_" . md5(serialize($variables));
    $result   = anilist_query($query, $variables, $cacheKey, 3600);
    return $result['data']['Page'] ?? ['media' => [], 'pageInfo' => ['lastPage' => 1]];
}

function anilist_get_details(int $id): ?array
{
    $query = '
    query ($id: Int) {
      Media (id: $id, type: ANIME) {
        id
        idMal
        title {
          english
          romaji
        }
        type
        format
        coverImage {
          extraLarge
          large
        }
        bannerImage
        startDate {
          year
        }
        description
        episodes
        season
        seasonInt
        seasonYear
        averageScore
        genres
        status
        relations {
          edges {
            relationType
            node {
              id
              title {
                romaji
                english
              }
              type
              description
              format
              genres
              coverImage {
                medium
                large
                extraLarge
              }
              episodes
              season
              seasonInt
              seasonYear
              averageScore
              status
            }
          }
        }
      }
    }';

    $result = anilist_query($query, ['id' => $id], "details_{$id}", 86400); // Details rarely change, cache for 24h
    return $result['data']['Media'] ?? null;
}

function anilist_get_popular(int $page = 1, int $perPage = 10): array
{
    $query = '
    query ($page: Int, $perPage: Int) {
      Page (page: $page, perPage: $perPage) {
        media (sort: POPULARITY_DESC, type: ANIME, isAdult: false) {
          id
          idMal
          title { romaji english }
          coverImage { large }
          averageScore
        }
      }
    }';
    $result = anilist_query($query, ['page' => $page, 'perPage' => $perPage], "popular_p{$page}_{$perPage}", 43200);
    return $result['data']['Page']['media'] ?? [];
}

function anilist_get_upcoming(int $page = 1, int $perPage = 10): array
{
    $query = '
    query ($page: Int, $perPage: Int) {
      Page (page: $page, perPage: $perPage) {
        media (sort: POPULARITY_DESC, type: ANIME, status: NOT_YET_RELEASED, isAdult: false) {
          id
          idMal
          title { romaji english }
          coverImage { large }
          averageScore
        }
      }
    }';
    $result = anilist_query($query, ['page' => $page, 'perPage' => $perPage], "upcoming_p{$page}_{$perPage}", 43200);
    return $result['data']['Page']['media'] ?? [];
}

function anilist_get_complete_details(int $id): ?array
{
    $details = anilist_get_details($id);
    if (!$details) return null;

    // Expose MAL ID under a clean key for episode lookups
    $details['mal_id'] = $details['idMal'] ?? null;

    return $details;
}
