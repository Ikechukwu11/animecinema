<?php

declare(strict_types=1);

/**
 * Procedural integration for the AniList GraphQL API.
 * Does not cache responses if there is an error.
 */

function anilist_query(string $query, array $variables = [], string $cache_key = '', int $ttl = 3600): array|null
{
  $key = empty($cache_key) ? $query . serialize($variables) : $cache_key;

  // Wrap cache_remember in try-catch to prevent caching on error
  try {
    return cache_remember("anilist_" . $key, $ttl, function () use ($query, $variables) {
      $url = 'https://graphql.anilist.co';

      $payload = json_encode([
        'query' => $query,
        'variables' => $variables
      ]);

      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_POST, true);
      curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
      curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
      ]);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

      $response = curl_exec($ch);
      $error = curl_error($ch);
      //curl_close($ch);

      if ($error) {
        throw new \Exception("AniList API cURL Error: " . $error);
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
  } catch (\Throwable $e) {
    error_log("AniList API Exception (not cached): " . $e->getMessage());
    //die($e->getMessage());
    return null; // Return empty array, but do not cache
  }
}

/**
 * Procedural integration for the AniList GraphQL API.
 * Uses `cache_remember` to securely cache HTTP requests and bypass rate-limiting.
 */
/**
 * Procedural integration for the AniList GraphQL API.
 * Uses `cache_remember` to securely cache HTTP requests and bypass rate-limiting.
 * Includes error logging for both cURL and GraphQL errors.
 */

function anilist_query1(string $query, array $variables = [], string $cache_key = '', int $ttl = 3600): array
{
  $key = empty($cache_key) ? $query . serialize($variables) : $cache_key;

  return cache_remember("anilist_" . $key, $ttl, function () use ($query, $variables) {
    try {
      $url = 'https://graphql.anilist.co';

      $payload = json_encode([
        'query' => $query,
        'variables' => $variables
      ]);

      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_POST, true);
      curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
      curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
      ]);
      // Handle local dev environment SSL issues proactively
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

      $response = curl_exec($ch);
      $error = curl_error($ch);
      //curl_close($ch);

      if ($error) {
        throw new \Exception("AniList API cURL Error: " . $error);
      }

      $data = json_decode($response, true);

      if (json_last_error() !== JSON_ERROR_NONE) {
        throw new \Exception("JSON decode error: " . json_last_error_msg());
      }

      // Log GraphQL errors if present
      if (isset($data['errors'])) {
        error_log("AniList GraphQL Errors: " . json_encode($data['errors']));
        // Optional: return partial data if present
      }

      return $data ?? [];
    } catch (\Throwable $e) {
      error_log("AniList API Exception: " . $e->getMessage());
      return []; // Return empty array on failure
    }
  });
}

function anilist_queryy(string $query, array $variables = [], string $cache_key = '', int $ttl = 3600): array
{
  $key = empty($cache_key) ? $query . serialize($variables) : $cache_key;

  return cache_remember("anilist_" . $key, $ttl, function () use ($query, $variables) {
    $url = 'https://graphql.anilist.co';

    $payload = json_encode([
      'query' => $query,
      'variables' => $variables
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
      'Content-Type: application/json',
      'Accept: application/json'
    ]);
    // Handle local dev environment SSL issues proactively
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    //curl_close($ch);

    if ($error) {
      error_log("AniList API Error: " . $error);
      die("AniList API Error: " . $error);
    }

    return json_decode($response, true) ?? [];
  });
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
          idMal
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

  $result = anilist_query($query, ['page' => $page, 'perPage' => $perPage], "trending_p{$page}_{$perPage}", 10800); // cache for 3 hours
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
          idMal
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
    'page' => $page,
    'perPage' => $perPage,
    'search' => $filters['q'] ?? null,
    'genre' => $filters['genre'] ?? null,
    'year' => isset($filters['year']) ? (int)$filters['year'] : null,
    'format' => $filters['format'] ?? null,
    'status' => $filters['status'] ?? null,
    'sort' => $filters['sort'] ?? ['POPULARITY_DESC']
  ];

  // Clean null variables
  $variables = array_filter($variables, fn($v) => !is_null($v));

  $cacheKey = "search_v2_" . md5(serialize($variables));
  $result = anilist_query($query, $variables, $cacheKey, 3600);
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
        nextAiringEpisode{
          episode
          timeUntilAiring
        }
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

/*
function anilist_get_complete_details(int $id): ?array
{
  $details = anilist_get_details($id);
  if (!$details) return null;

  // Resolve Kitsu ID for episodes if not already present
  // We use the romaji title for better matching on Kitsu
  $title = $details['title']['romaji'] ?? $details['title']['english'] ?? '';

  if (!empty($title)) {
    $details['kitsu_id'] = cache_remember("kitsu_id_map_{$id}", 86400 * 30, function () use ($title) {
      return kitsu_resolve_id($title);
    });
  }

  return $details;
}*/

function anilist_get_complete_details(int $id): ?array
{
  $details = anilist_get_details($id);
  if (!$details) return null;

  // Ensure MAL ID exists (needed for Jikan episodes)
  $details['mal_id'] = $details['idMal'] ?? null;

  // Optional: fallback resolver if AniList didn't provide MAL ID
  if (!$details['mal_id']) {
    $title = $details['title']['romaji'] ?? $details['title']['english'] ?? '';

    // if (!empty($title)) {
    //   $details['mal_id'] = cache_remember("mal_id_map_{$id}", 86400 * 30, function () use ($title) {
    //     return jikan_resolve_mal_id($title);
    //   });
    // }
  }

  return $details;
}
