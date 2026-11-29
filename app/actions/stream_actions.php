<?php
declare(strict_types=1);

/**
 * Stream server catalog and embed URL builders.
 *
 * Every server is an iframe embed that accepts an AniList id directly, so the
 * app never needs to resolve an internal catalog id:
 *
 *   AnimeEmbed  https://animeembed.com/embed/ani/{anilist}/{ep}?track=sub
 *   MegaPlay    https://megaplay.buzz/stream/ani/{anilist}/{ep}/{lang}
 *   TryEmbed    https://tryembed.us.cc/embed/anime/{anilist}/{ep}/{lang}
 *   VidNest     https://vidnest.fun/anime/{anilist}/{ep}/{lang}
 *
 * Servers are enabled through STREAM_SERVERS (comma-separated) and the default
 * is VID_PLAYER. Unknown keys are ignored so a stale .env cannot break a page.
 */

function stream_server_catalog(): array
{
    return [
        'aniembed' => [
            'label' => 'AniEmbed',
            'languages' => ['dub', 'sub'],
            'supports_start' => true,
            'docs' => 'https://aniembed.se/',
        ],
        'animeembed' => [
            'label' => 'AnimeEmbed',
            'languages' => ['sub', 'dub'],
            'supports_start' => true,
            'docs' => 'https://animeembed.com/#documentation',
        ],
        'megaplay' => [
            'label' => 'MegaPlay',
            'languages' => ['sub', 'dub'],
            'supports_start' => true,
            'docs' => 'https://megaplay.buzz/',
        ],
        'tryembed' => [
            'label' => 'TryEmbed',
            'languages' => ['sub', 'dub'],
            'supports_start' => true,
            'docs' => 'https://tryembed.us.cc/',
        ],
        'vidnest' => [
            'label' => 'VidNest',
            'languages' => ['sub', 'dub', 'hindi'],
            'supports_start' => true,
            'docs' => 'https://vidnest.fun/',
        ],
    ];
}

/**
 * Enabled servers, preserving the order configured in STREAM_SERVERS.
 *
 * @return array<string, array<string, mixed>>
 */
function stream_enabled_servers(): array
{
    $catalog = stream_server_catalog();
    $configured = array_filter(
        array_map('trim', explode(',', (string) env('STREAM_SERVERS', ''))),
        static fn(string $value): bool => $value !== ''
    );

    if (empty($configured)) {
        return $catalog;
    }

    $enabled = [];
    foreach ($configured as $key) {
        if (isset($catalog[$key])) {
            $enabled[$key] = $catalog[$key];
        }
    }

    return $enabled ?: $catalog;
}

function stream_default_server(): string
{
    $enabled = stream_enabled_servers();
    $configured = strtolower(trim((string) env('VID_PLAYER', 'aniembed')));

    return isset($enabled[$configured]) ? $configured : (string) array_key_first($enabled);
}

/**
 * Clamp a language to one the server understands.
 */
function stream_normalize_language(string $lang, string $server): string
{
    $lang = strtolower(trim($lang));
    $catalog = stream_server_catalog();
    $allowed = $catalog[$server]['languages'] ?? ['dub', 'sub'];

    return in_array($lang, $allowed, true) ? $lang : 'dub';
}

/**
 * Build a single iframe URL.
 *
 * @param array{title?: string, autoplay?: bool, hasPrev?: bool, hasNext?: bool} $options
 */
function stream_build_url(
    string $server,
    int $anilistId,
    int $episode,
    string $lang = 'dub',
    int $start = 0,
    array $options = []
): ?string {
    if ($anilistId <= 0 || $episode <= 0) {
        return null;
    }

    $lang = stream_normalize_language($lang, $server);
    $start = max(0, $start);
    $title = trim((string) ($options['title'] ?? ''));
    $autoplay = !empty($options['autoplay']);

    switch ($server) {
        case 'aniembed':
            $query = [
                'lang' => $lang,
                'autoplay' => $autoplay ? 1 : 0,
                'hasPrev' => !empty($options['hasPrev']) ? 1 : 0,
                'hasNext' => !empty($options['hasNext']) ? 1 : 0,
            ];
            if ($start > 0) {
                $query['t'] = $start;
            }
            return 'https://aniembed.se/e/' . $anilistId . '/' . $episode
                . '?' . http_build_query($query);

        case 'animeembed':
            $query = [
                'track' => $lang,
                'autoPlay' => $autoplay ? 1 : 0,
                'autoSkip' => 1,
                'autoNext' => 0,
                'accent' => 'cc97ff',
                'captionBg' => 1,
            ];
            if ($start > 0) {
                $query['start'] = $start;
            }
            if ($title !== '') {
                $query['title'] = $title;
            }
            return 'https://animeembed.com/embed/ani/' . $anilistId . '/' . $episode
                . '?' . http_build_query($query);

        case 'megaplay':
            $url = 'https://megaplay.buzz/stream/ani/' . $anilistId . '/' . $episode . '/' . $lang;
            // MegaPlay does not document resume params; this is a best-effort
            // hint used by the legacy player and is harmless when ignored.
            if ($start > 0) {
                $url .= '?progress=' . $start;
            }
            return $url;

        case 'tryembed':
            $query = [
                'autoplay' => $autoplay ? 'true' : 'false',
                'autoSkip' => 'true',
                'autoNext' => 'false',
                'skin' => 'silicon',
            ];
            if ($start > 0) {
                $query['startAt'] = $start;
            }
            return 'https://tryembed.us.cc/embed/anime/' . $anilistId . '/' . $episode . '/' . $lang
                . '?' . http_build_query($query);

        case 'vidnest':
            $url = 'https://vidnest.fun/anime/' . $anilistId . '/' . $episode . '/' . $lang;
            if ($start > 0) {
                $url .= '?startAt=' . $start;
            }
            return $url;
    }

    return null;
}

/**
 * Build URLs for every enabled server.
 *
 * @param array{title?: string, autoplay?: bool} $options
 * @return array<string, array<string, mixed>>
 */
function stream_build_all(
    int $anilistId,
    int $episode,
    string $lang = 'dub',
    int $start = 0,
    array $options = []
): array {
    $servers = [];

    foreach (stream_enabled_servers() as $key => $server) {
        $url = stream_build_url($key, $anilistId, $episode, $lang, $start, $options);
        if ($url === null) {
            continue;
        }

        $servers[$key] = [
            'key' => $key,
            'label' => $server['label'],
            'languages' => $server['languages'],
            'supports_start' => (bool) ($server['supports_start'] ?? false),
            'url' => $url,
        ];
    }

    return $servers;
}
