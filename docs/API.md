# AnimeCinema API

Version **1**. Base path: `/api`. All responses are JSON and include the
`X-API-Version: 1` response header.

- Machine-readable catalog: `GET /api/docs`
- Human-readable page: `/api-docs`
- Liveness probe: `GET /api/health`

## Authentication

The API accepts two credential types, controlled by `API_AUTH_MODE`
(`session`, `token`, or `both`; this project ships with `both`).

### Bearer token (mobile / third-party clients)

1. Call `POST /api/auth/login` (or `POST /api/auth/register`).
2. Send the returned token on every protected request:

```http
Authorization: Bearer <token>
```

Tokens are opaque, stored server-side in `api_tokens`, and expire after
`API_TOKEN_TTL` seconds (30 days by default). JWT tokens are also accepted by
the same header when they carry two dots (`header.payload.signature`).

### Session cookie (same-origin browser)

After a normal web login the session cookie authenticates API calls. Because
cookies are ambient credentials, state-changing requests (`POST`, `PUT`,
`PATCH`, `DELETE`) must be same-origin (or listed in `CORS_ALLOWED_ORIGINS`).
Bearer-token requests skip the origin check.

## Response shape

Success:

```json
{ "...": "endpoint-specific payload" }
```

Error:

```json
{ "error": true, "message": "Human readable reason", "status": 422 }
```

Common status codes: `200`, `201`, `401`, `403`, `404`, `405`, `409`, `422`,
`500`, `503`.

## Endpoints

### Meta

| Method | Path | Auth | Description |
| --- | --- | --- | --- |
| GET | `/api` | public | API index |
| GET | `/api/health` | public | Health + database check |
| GET | `/api/docs` | public | Endpoint catalog (JSON) |

### Auth

| Method | Path | Auth | Body |
| --- | --- | --- | --- |
| POST | `/api/auth/login` | public | `email`, `password` |
| POST | `/api/auth/register` | public | `email`, `password`, `username?` |
| GET | `/api/auth/me` | user | — |
| POST | `/api/auth/logout` | user | — |

`login` / `register` return:

```json
{
  "token": "<opaque token>",
  "token_type": "Bearer",
  "expires_in": 2592000,
  "expires_at": "2026-12-28T00:00:00+00:00",
  "user": { "id": 1, "username": "demo", "email": "user@example.com", "theme": "dark", "auto_play": true }
}
```

### User

| Method | Path | Auth | Body |
| --- | --- | --- | --- |
| GET | `/api/user/profile` | user | — |
| PATCH | `/api/user/profile` | user | `username?`, `email?` |
| PATCH | `/api/user/password` | user | `current_password`, `new_password` |
| GET | `/api/user/settings` | user | — |
| PATCH | `/api/user/settings` | user | `theme` (`dark`/`light`), `auto_play` (bool) |

Changing the password revokes every existing token for that user and returns a
fresh token.

### Anime (public)

| Method | Path | Query |
| --- | --- | --- |
| GET | `/api/anime/trending` | `page`, `per_page` |
| GET | `/api/anime/popular` | `page`, `per_page` |
| GET | `/api/anime/upcoming` | `page`, `per_page` |
| GET | `/api/anime/search` | `q`, `genre`, `year`, `format`, `status`, `sort`, `page`, `per_page` |
| GET | `/api/anime/{id}` | — (AniList media id) |
| GET | `/api/anime/{id}/episodes` | `page`, `limit`, `mal_id?` |

`sort` accepts: `POPULARITY_DESC`, `TRENDING_DESC`, `SCORE_DESC`,
`START_DATE_DESC`, `START_DATE`, `TITLE_ROMAJI`, `TITLE_ENGLISH`,
`EPISODES_DESC`.

Episode metadata comes from [AniZip](https://api.ani.zip) and is keyed by the
AniList id in the path. Pass `mal_id` to query a MyAnimeList id instead. The
response includes `episodes` (each with `number`, `title`, `overview`, `image`,
`air_date`, `runtime`, `tvdb_id`), plus `episode_count`, `special_count`,
`total`, `page`, `limit` and `has_more`. Regular episodes only; specials are
reported via `special_count`. Results are cached for 24 hours.

### Watchlist

| Method | Path | Body / Query |
| --- | --- | --- |
| GET | `/api/watchlist` | `category?` |
| POST | `/api/watchlist` | `anime_id`, `title`, `cover_image`, `category` |
| DELETE | `/api/watchlist` | — (clear all) |
| GET | `/api/watchlist/{anime_id}` | — |
| PATCH | `/api/watchlist/{anime_id}` | `category`, `title?`, `cover_image?` |
| DELETE | `/api/watchlist/{anime_id}` | — |
| GET | `/api/watchlist/{anime_id}/status` | — |

Categories: `plan_to_watch`, `watching`, `completed`, `on_hold`, `dropped`.

### History

| Method | Path | Body / Query |
| --- | --- | --- |
| GET | `/api/history` | `limit?` (1–200, default 50) |
| DELETE | `/api/history` | — (clear all) |
| POST | `/api/history/sync` | `anime_id`, `episode`, `progress`, `timestamp`, `title?`, `cover_image?` |
| GET | `/api/history/{anime_id}` | — |
| DELETE | `/api/history/{anime_id}` | — |

`progress` is a percentage (`0`–`100`); `timestamp` is the playback position in
seconds. Re-syncing the same `(user, anime, episode)` updates the existing row.

## Examples

```bash
# Login
curl -X POST http://localhost:8099/api/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"user@example.com","password":"secret"}'

# Current user
curl http://localhost:8099/api/auth/me \
  -H 'Authorization: Bearer <token>'

# Add to watchlist
curl -X POST http://localhost:8099/api/watchlist \
  -H 'Authorization: Bearer <token>' \
  -H 'Content-Type: application/json' \
  -d '{"anime_id":21,"title":"One Piece","cover_image":"","category":"watching"}'

# Sync progress
curl -X POST http://localhost:8099/api/history/sync \
  -H 'Authorization: Bearer <token>' \
  -H 'Content-Type: application/json' \
  -d '{"anime_id":21,"episode":12,"progress":100,"timestamp":480,"title":"One Piece"}'
```

## Configuration

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_KEY` | — | JWT signing + component checksums (required) |
| `API_AUTH_MODE` | `both` | `session`, `token`, or `both` |
| `API_TOKEN_TTL` | `2592000` | Opaque token lifetime (seconds) |
| `JWT_TTL` | `86400` | JWT lifetime (seconds) |
| `CORS_ALLOWED_ORIGINS` | `*` | Comma-separated origin allowlist |

Run migrations after upgrading so the `api_tokens` and `jwt_blacklist` tables
exist:

```bash
php database/migrate.php
```
