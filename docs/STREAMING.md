# Streaming servers

The watch page (`/watch/{anilist_id}?ep={episode}`) embeds a third-party player.
Every supported provider accepts an AniList id directly, so no internal catalog
mapping is needed.

## Configuration

Two `.env` keys control the player:

| Key | Default | Description |
| --- | --- | --- |
| `STREAM_SERVERS` | `animeembed,megaplay,tryembed,vidnest` | Comma-separated, ordered list of enabled servers. Unknown names are ignored. |
| `VID_PLAYER` | `animeembed` | Default server. Must be one of `STREAM_SERVERS`; otherwise the first enabled server is used. |

Changing either key only requires a page reload (the values are read per
request).

## Supported servers

| Key | Label | Languages | URL |
| --- | --- | --- | --- |
| `animeembed` | AnimeEmbed | `sub`, `dub` | `https://animeembed.com/embed/ani/{anilist}/{episode}?track={lang}&autoPlay=0|1&start={seconds}` |
| `megaplay` | MegaPlay | `sub`, `dub` | `https://megaplay.buzz/stream/ani/{anilist}/{episode}/{lang}` |
| `tryembed` | TryEmbed | `sub`, `dub` | `https://tryembed.us.cc/embed/anime/{anilist}/{episode}/{lang}?autoplay=false&startAt={seconds}` |
| `vidnest` | VidNest | `sub`, `dub`, `hindi` | `https://vidnest.fun/anime/{anilist}/{episode}/{lang}?startAt={seconds}` |

`animeembed` also receives `autoSkip=1`, `autoNext=0`, `accent=cc97ff`,
`captionBg=1` and the anime title. `tryembed` receives `autoSkip=true`,
`autoNext=false` and `skin=silicon`. These extras are cosmetic and safe to drop.

## Watch page query parameters

| Parameter | Default | Description |
| --- | --- | --- |
| `ep` | `1` | Episode number. |
| `server` | `VID_PLAYER` | Server key. Invalid values fall back to the default. |
| `lang` | `sub` | `sub`, `dub` or `hindi`. Clamped to a language the selected server supports. |

Switching the server updates the iframe, the URL and all episode/audio links
without a full page reload. The selected server and audio track are carried over
to the next/previous episode.

## Resume position

For signed-in users, the last saved timestamp for the episode is passed to the
player as `start` (AnimeEmbed) or `startAt` (TryEmbed, VidNest). MegaPlay does
not document a resume parameter; a best-effort `progress` hint is appended and
ignored by the player when unsupported.

## Progress reporting

`resources/components/watch_sync.php` listens for `postMessage` events from the
active iframe and forwards them to `POST /api/history/sync` (or the equivalent
component action) at most once per minute / 60 seconds of progress.

| Provider | Message shape |
| --- | --- |
| AnimeEmbed | `{ channel: "animeembed", version: 1, event, data }` |
| MegaPlay | `{ channel: "megacloud", event: "time", time, duration }` or `{ type: "watching-log", currentTime, duration }` |
| TryEmbed | `{ type: "PLAYER_EVENT", data: { event, currentTime, duration } }` |
| VidNest | `{ type: "PLAYER_EVENT", data: { event, currentTime, duration } }` or `{ type: "MEDIA_DATA", data: { progress: { watched, duration } } }` |

Only messages from the active iframe and the provider origins listed in the
component are accepted. `ended`/`complete` advances to the next episode when a
next episode exists.

## Adding a server

1. Add an entry to `stream_server_catalog()` in `app/actions/stream_actions.php`
   with `label`, `languages` and `supports_start`.
2. Add a `case` to `stream_build_url()` that returns the embed URL.
3. If the provider emits `postMessage` events, teach `readPayload()` in
   `resources/components/watch_sync.php` the new message shape and add its
   origin to `allowedOrigins`.
4. Add the key to `STREAM_SERVERS` in `.env`.
