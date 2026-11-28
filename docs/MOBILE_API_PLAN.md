# AnimeCinema — Mobile API & Engine Upgrade Plan

> **Status**: Planning  
> **Target**: NativePHP v4 Mobile App  
> **Date**: 2026-08-29

---

## Table of Contents

1. [Current State: Engine Audit](#1-current-state-engine-audit)
2. [Bugs & Issues Found](#2-bugs--issues-found)
3. [Engine Gaps vs Latest Ludoria](#3-engine-gaps-vs-latest-ludoria)
4. [Mobile API Strategy](#4-mobile-api-strategy)
5. [What NativePHP v4 Needs From Our API](#5-what-nativephp-v4-needs-from-our-api)
6. [Proposed API Endpoint Design](#6-proposed-api-endpoint-design)
7. [Data Caching Strategy for Mobile](#7-data-caching-strategy-for-mobile)
8. [Auth Strategy for Mobile](#8-auth-strategy-for-mobile)
9. [Implementation Phases](#9-implementation-phases)
10. [Open Questions & Decisions](#10-open-questions--decisions)

---

## 1. Current State: Engine Audit

AnimeCinema runs on an **older fork of the Ludoria engine** that predates several key improvements. Here is what it has vs. what the current engine (Ludoria) has:

### Directory Layout Comparison

| Concern | AnimeCinema (old) | Ludoria (current) |
|---------|-------------------|--------------------|
| Components | `/components/` (root) | `/resources/components/` |
| Actions | `/actions/` (root) | `/app/actions/` |
| Config | `/config/` (root) | `/app/config/` |
| Routes | `/pages/` (root) | `/routes/pages/` |
| API routes | `/api/` (root) | `/routes/api/` |
| App helpers | ❌ (not auto-loaded) | `/app/helpers/` (auto-loaded via `load_recursive`) |
| JSX parser | ❌ missing entirely | `core/jsx.php` |
| `api.php` module | ❌ missing entirely | `core/api.php` |
| Multi-connection DB | Partial | Full (`db_exec`, `db_adapt_sql`, dialect rewriting) |
| `APP_KEY` in .env | ❌ missing | Present (needed for JWT signing) |
| `config()` helper | Present (reads `/config/`) | Present (reads `/app/config/`) |

### Bootstrap Difference

AnimeCinema `bootstrap.php` **does NOT call `load_recursive`** on any helpers directory. Every action file must be manually `load_files()`'d in every page and component that needs it. This is fragile and inconsistent — some components load their own actions, some don't.

Also: `load_env()` is called but is defined as a standalone call (no path argument), whereas current Ludoria's `bootstrap.php` calls `load_env()` via the autoload directly.

### Database Module Gaps

`core/database.php` in AnimeCinema is **missing**:
- `db_exec()` — required for DDL
- `db_adapt_sql()` — the cross-driver SQL dialect adapter
- Both are in the current Ludoria `database.php`

This means migrations use `db('default')->exec()` directly which bypasses dialect adaptation and won't work on MySQL/PostgreSQL without rewriting every migration.

---

## 2. Bugs & Issues Found

### 🔴 Critical

**1. Plaintext Passwords**
`core/auth.php` line 18:
```php
if ($user && $user['password'] === $password) { // plain text match just for demo!
```
Passwords are stored and compared in plaintext. `auth_actions.php` also writes them plaintext:
```php
'password' => $state['password'],   // No password_hash()!
```
And `auth_action_update_password` compares plaintext too:
```php
if ($user['password'] !== $current) { ... }
db_query("UPDATE users SET password = ? ...", [$newPass, ...]); // still plaintext
```
**This must be fixed before any API is exposed.** The current `core/auth.php` in Ludoria uses `password_verify()` correctly.

**2. No `APP_KEY` — JWT Cannot Work**
The `.env` has no `APP_KEY`. The Ludoria `api.php` JWT functions use `env('APP_KEY', 'secret')` as the HMAC signing key. If we port `api.php` over, it will fall back to `'secret'` which is insecure. Must add `APP_KEY` to `.env` before exposing any JWT-protected endpoints.

**3. Duplicate Migration Files (`08_*`)**
There are two files starting with `08_`:
- `08_update_schema_v2.php`
- `08_update_users_table.php`

The migration runner uses `sort()` on filenames, so both will run. If both are valid and add columns, one of them will fail silently. This needs a naming audit.

**4. `curl_close()` Never Called**
In `anilist_actions.php` and `jikan_actions.php`, `curl_close($ch)` is commented out on every cURL call. This leaks cURL handles on every request. On high traffic, this will exhaust connection resources. Uncomment or add explicit cleanup.

**5. `api/index.php` is Empty**
The file exists but has zero content. The router will happily serve it as a valid route (`/api`) but return nothing. This should either have a manifest/health-check response or be removed.

### 🟡 Significant Issues

**6. No JSX Parser**
`core/jsx.php` does not exist in AnimeCinema. This means you can't use `<component_name />` JSX-style syntax in page files. All component rendering must be done via explicit `component_render()` calls. This is a missing quality-of-life feature from the current engine.

**7. No Dedicated API Authentication Module**
`core/api.php` from Ludoria is completely absent. There are no JWT, opaque token, or CSRF-session functions. To open a mobile API, the entire API auth layer needs to be ported in.

**8. `auth_require()` Hardcodes to `/login`**
`auth_require('user')` redirects to `/login` but `router_redirect()` will respond with a JSON redirect if it detects an `X-SPA` header. For an API consumer (mobile), this redirect won't work at all — it needs a proper 401 JSON response. The mobile API routes must **not** use `auth_require()` — they must use the new `api_auth_middleware()` pattern.

**9. `watch_action_sync_progresso()` — Typo Duplicate**
There are two functions doing nearly the same thing:
- `watch_action_sync_progresso()` (typo + old approach: SELECT then INSERT/UPDATE)
- `watch_action_sync_progress()` (correct: uses `INSERT ... ON CONFLICT ... DO UPDATE`)

The old `sync_progresso` function should be removed. Only `sync_progress` should remain.

**10. `anilist_query1()` and `anilist_queryy()` — Dead Code**
`anilist_actions.php` contains three variants of the same query function:
- `anilist_query()` — the production version (used by all other functions)
- `anilist_query1()` — an experiment
- `anilist_queryy()` — another experiment with `die()` on error

Only `anilist_query()` is used. The other two are dead code and should be removed.

**11. `anime/[id].php` references `$anime['malId']` but struct uses `idMal`**
Line 113 in `pages/anime/[id].php`:
```php
'mal_id' => $anime['malId'] ?? $id,
```
But the AniList GraphQL response uses `idMal` (not `malId`) — as correctly mapped in `anilist_get_complete_details()`:
```php
$details['mal_id'] = $details['idMal'] ?? null;
```
So `$anime['malId']` will always be `null` and fall back to `$id` (the AniList ID, not the MAL ID). Episodes from Jikan may fail silently. The fix is `$anime['mal_id']` (from the pre-processed struct).

**12. `config/database.php` — `DB_Password` Case Typo**
Line 22:
```php
'password' => env('DB_Password', '')
```
Should be `DB_PASSWORD` (uppercase). PHP's `env()` does a case-sensitive lookup on `$_ENV`, so the MySQL/PostgreSQL password will always silently default to `''`.

**13. `pages/anime/[id].php` — Description Rendered Unescaped**
Line 96:
```php
<?= $anime['description'] ?>
```
The AniList description contains HTML tags (italics etc.). This is intentional, but it's rendered without any sanitization. This is a potential XSS vector if AniList ever returns malicious content (unlikely but the sanitization should be explicit with an allowlist).

**14. No Rate Limiting on Component Actions**
The component action endpoint (`X-SPA-ACTION: true`) has no rate limiting. A user (or bot) could spam wishlist toggle, progress sync, etc. with thousands of requests per second. With the mobile API opening up, this becomes more pressing.

### 🟢 Minor / Technical Debt

**15. `bootstrap.php` has no CORS middleware**
`core/cors.php` does not exist in AnimeCinema. For the mobile API, CORS headers must be set. The NativePHP mobile app is a native app so it won't be affected by CORS itself, but any web-based API testing tools or future web consumers will be blocked.

**16. `watch_get_history()` uses correlated subquery**
The history query uses a correlated subquery to get the latest `updated_at` per anime. This works fine but on large datasets can be slow. A `GROUP BY` + `MAX()` approach or a separate `latest_episode` column would be faster.

**17. `storage/` directory**
There is no guaranteed `storage/cache/` directory creation in AnimeCinema. The file cache driver in `cache.php` does `mkdir($dir, 0777, true)` on cache miss, which handles this — but the directory must be writable by the web server. This should be documented.

---

## 3. Engine Gaps vs Latest Ludoria

These are features in the current Ludoria engine that AnimeCinema does NOT have and should be ported before or alongside the mobile API work:

| Feature | Priority | Notes |
|---------|----------|-------|
| `core/api.php` (JWT + opaque tokens + unified resolver) | 🔴 Critical | Required for mobile auth |
| `core/cors.php` | 🔴 Critical | Required for API consumers |
| `core/jsx.php` (tokenizer JSX parser) | 🟡 High | Quality of life for page development |
| `db_exec()` + `db_adapt_sql()` | 🟡 High | Needed for cross-driver migrations |
| `password_hash()` / `password_verify()` in auth | 🔴 Critical | Security bug fix |
| `APP_KEY` in `.env` | 🔴 Critical | Required for JWT |
| `load_recursive('app/helpers')` in bootstrap | 🟢 Low | Reduces boilerplate `load_files()` calls |
| Multi-guard config-driven auth (`app/config/auth.php`) | 🟡 High | Needed for clean API guard separation |

---

## 4. Mobile API Strategy

### The Question

> Should we focus only on Wishlist + Auth, then build normal anime query actions and cache directly to mobile — or do something broader?

### Recommendation: **Thin API, Fat Client Caching**

The AnimeCinema backend should expose a **thin, focused API** that handles only what requires a trusted server:

1. **Auth** — login, register, token refresh
2. **User data** — wishlist CRUD, watch history sync
3. **Anime proxy** — the app should NOT call AniList/Jikan directly (rate limits, API keys hidden server-side, caching)

The mobile app (NativePHP v4) should **cache aggressively on-device** using its local SQLite. The server is the source of truth only for user-specific data.

### Why NOT direct AniList from mobile?

- AniList has rate limits (90 requests/minute per IP). A mobile app with many users would quickly get rate-limited.
- AniList doesn't require an API key for public queries, but that could change.
- Server-side caching (already implemented) means the backend serves cached JSON in milliseconds — much faster than the mobile app hitting AniList directly each time.
- The app would need to re-implement the same AniList GraphQL queries that already exist server-side.

### API Surface Summary

| Domain | Mobile needs | Approach |
|--------|-------------|----------|
| Auth | Login, Register, Logout, Token refresh | Opaque tokens (simple) or JWT (expiring) |
| Anime Browse | Trending, Popular, Upcoming, Search | Server proxies AniList — returns normalized JSON |
| Anime Detail | Details + Episodes | Server proxies AniList + Jikan — cached 24h |
| Watchlist | Get all, Add/Update/Remove | Authenticated — server as source of truth |
| Watch History | Get, Sync progress | Authenticated — server as source of truth |
| User Profile | Get, Update username/password/settings | Authenticated |

---

## 5. What NativePHP v4 Needs From Our API

Based on the NativePHP v4 documentation:

### Token-Based Auth (No Sessions)
NativePHP mobile apps **cannot use session cookies** — they connect to your API over HTTPS. The app must:
1. POST credentials to `/api/auth/login`
2. Receive a token (opaque or JWT)
3. Store it in **SecureStorage** (native keychain/keystore)
4. Include it as `Authorization: Bearer <token>` on every subsequent request

### Network Status
The app can use `Native\Mobile\Facades\Network::status()` to detect offline state. The API should return consistent error shapes so the app can handle offline gracefully.

### Recommended Token Strategy: **Opaque Tokens with TTL**
- Simpler than JWT for this use case (no blacklist table needed for expiry-based revocation)
- Token stored in `api_tokens` table with `expires_at`
- Token TTL: 30 days (re-login feels annoying for an anime app)
- On token expiry: 401 response → app prompts re-login
- No refresh token needed for a 30-day TTL (simplicity wins)

**Alternative: JWT** — use if you want stateless auth (no DB lookup per request). Requires `APP_KEY`, blacklist table for logout, and shorter TTLs with a refresh flow.

**Decision needed**: Opaque (simpler) vs JWT (stateless)?

### Local SQLite Caching on Device
NativePHP v4 supports SQLite on-device. The mobile app can:
- Cache trending/popular anime lists locally (expire after 6h)
- Cache anime details locally (expire after 24h)
- Store user's watchlist locally for offline browsing
- Sync watch progress to server when connectivity returns

This means our API doesn't need to worry about offline — the app handles that. But our API responses must be **predictable and stable in shape** (no format changes without versioning).

---

## 6. Proposed API Endpoint Design

All endpoints live under `/api/` and are handled by the existing router.

### Authentication Endpoints (No auth required)

```
POST /api/auth/login
Body: { "email": "...", "password": "..." }
Returns: { "token": "...", "user": { "id", "username", "email", "theme" }, "expires_at": "..." }

POST /api/auth/register
Body: { "username": "...", "email": "...", "password": "..." }
Returns: { "token": "...", "user": { ... } }

POST /api/auth/logout
Header: Authorization: Bearer <token>
Returns: { "success": true }
```

### User Endpoints (Auth required)

```
GET /api/user/profile
Returns: { "id", "username", "email", "theme", "auto_play" }

PATCH /api/user/profile
Body: { "username": "..." }
Returns: { "success": true, "user": { ... } }

PATCH /api/user/password
Body: { "current_password": "...", "new_password": "..." }
Returns: { "success": true }

PATCH /api/user/settings
Body: { "theme": "dark|light", "auto_play": true|false }
Returns: { "success": true }
```

### Anime Endpoints (No auth required — public data, server caches AniList)

```
GET /api/anime/trending?page=1&per_page=20
Returns: { "media": [...], "pageInfo": { ... } }

GET /api/anime/popular?page=1&per_page=20
Returns: { "media": [...] }

GET /api/anime/upcoming?page=1&per_page=20
Returns: { "media": [...] }

GET /api/anime/search?q=naruto&genre=Action&year=2024&format=TV&sort=POPULARITY_DESC&page=1
Returns: { "media": [...], "pageInfo": { ... } }

GET /api/anime/[id]
Returns: full anime detail object (title, cover, banner, description, genres, episodes count, score, status, relations, mal_id)

GET /api/anime/[id]/episodes
Returns: [ { "mal_id_ep": ..., "title": "...", "episode": 1, "aired": "..." }, ... ]
```

### Watchlist Endpoints (Auth required)

```
GET /api/watchlist?category=watching
Returns: [ { "anime_id", "title", "cover_image", "category", "created_at" }, ... ]

POST /api/watchlist
Body: { "anime_id": 123, "title": "...", "cover_image": "...", "category": "plan_to_watch" }
Returns: { "success": true }

PATCH /api/watchlist/[anime_id]
Body: { "category": "completed" }
Returns: { "success": true }

DELETE /api/watchlist/[anime_id]
Returns: { "success": true }

GET /api/watchlist/[anime_id]/status
Returns: { "in_list": true, "category": "watching" }
```

### Watch History / Progress Endpoints (Auth required)

```
GET /api/history?limit=20
Returns: [ { "anime_id", "title", "cover_image", "episode", "progress", "timestamp", "updated_at" }, ... ]

POST /api/history/sync
Body: { "anime_id": 123, "episode": 5, "progress": 67, "timestamp": 1234, "title": "...", "cover_image": "..." }
Returns: { "success": true }

DELETE /api/history/[anime_id]
Returns: { "success": true }

DELETE /api/history
Returns: { "success": true }  (clear all)
```

### API Response Shape (All Endpoints)

```json
// Success
{ "data": <payload>, "meta": { "page": 1, "last_page": 5 } }

// Error
{ "error": true, "message": "Unauthorized", "code": 401 }
```

> **Note**: We can keep the simpler `api_response()` / `api_error()` shapes from `core/api.php` — no need for a complex envelope unless the mobile team prefers it.

---

## 7. Data Caching Strategy for Mobile

### Server-Side (Already Working)
AnimeCinema already caches AniList/Jikan responses via `cache_remember()`:

| Data | Current TTL | Recommended mobile TTL |
|------|-------------|------------------------|
| Trending | 3 hours | 3 hours (keep as is) |
| Popular | 12 hours | 12 hours (keep as is) |
| Upcoming | 12 hours | 12 hours (keep as is) |
| Search results | 1 hour | 1 hour (keep as is) |
| Anime details | 24 hours | 24 hours (keep as is) |
| Episodes (Jikan) | 24 hours | 24 hours (keep as is) |

The mobile API just needs to expose these already-cached server responses. **No new caching infrastructure needed server-side.**

### Client-Side (NativePHP SQLite on device)
The mobile app should implement its own local cache table:

```sql
CREATE TABLE api_cache (
    key TEXT PRIMARY KEY,
    data TEXT,          -- JSON
    expires_at INTEGER  -- unix timestamp
);
```

Suggested TTLs for on-device caching:

| Data | On-Device TTL |
|------|--------------|
| Trending list | 2 hours |
| Popular/Upcoming | 6 hours |
| Search results | 30 minutes |
| Anime details | 24 hours |
| Episode list | 24 hours |
| Watchlist | Invalidate on mutation |
| Watch history | Invalidate on sync |
| User profile | Until logout |

### Offline-First Behavior
- Show cached data immediately (even if stale)
- Refresh in background when online
- Watchlist and history reads from local cache
- Watchlist and history writes queue for sync when offline

---

## 8. Auth Strategy for Mobile

### Chosen Approach: **Opaque Token with 30-day TTL**

Reasons:
- No JWT blacklist table maintenance needed
- Simple: one DB row per token, easy to revoke
- 30-day TTL is appropriate for an anime streaming app (users don't want to re-login constantly)
- The existing `api_tokens` table schema and `api_opaque_token_*` functions in Ludoria's `core/api.php` can be ported directly
- Logout = `DELETE FROM api_tokens WHERE token = ?` — simple and instant

### Token Flow

```
1. App shows login form
2. POST /api/auth/login { email, password }
3. Server returns { token, user, expires_at }
4. App stores token in SecureStorage (native keychain)
5. All subsequent requests: Authorization: Bearer <token>
6. Server calls api_auth_middleware() -> api_opaque_token_resolve()
7. On 401 response: App clears token, shows login
8. On logout: POST /api/auth/logout -> server deletes token
```

### Required DB Table (`api_tokens`)

```sql
CREATE TABLE IF NOT EXISTS api_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    name TEXT DEFAULT 'mobile',
    token TEXT NOT NULL UNIQUE,
    guard TEXT DEFAULT 'user',
    expires_at DATETIME,
    last_used_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### Auth Config (`app/config/auth.php` — new file needed)

```php
return [
    'guards' => [
        'user' => [
            'model'    => 'actions/auth_actions.php',  // already loads user functions
            'by_id'    => 'user_find_by_id',
            'by_email' => 'user_find_by_email',
        ]
    ]
];
```

This requires adding `user_find_by_id()` and `user_find_by_email()` functions (they don't exist yet — auth currently uses `model_find()` inline).

### Password Hashing Fix (Required Before Any API)

```php
// Registration:
'password' => password_hash($state['password'], PASSWORD_BCRYPT)

// Login:
if ($user && password_verify($password, $user['password']))

// Password change:
db_query("UPDATE users SET password = ? WHERE id = ?", [
    password_hash($newPass, PASSWORD_BCRYPT), $user['id']
]);
```

> ⚠️ Existing users have plaintext passwords. After deploying the hash fix, existing users' passwords will no longer work. Options:
> 1. Force all users to reset passwords (send email)
> 2. Migrate transparently: on login, detect plaintext, re-hash and save if `password_verify` fails but `===` succeeds (one-time migration)
> 3. Since this is presumably a small user base, just clear all passwords and require reset

---

## 9. Implementation Phases

### Phase 1 — Security Fixes (Do First, No New Features)
- [ ] Fix plaintext password bug: add `password_hash()` on register/update, `password_verify()` on login
- [ ] Add `APP_KEY` to `.env`
- [ ] Rename duplicate `08_*` migrations to avoid collision
- [ ] Uncomment `curl_close()` in `anilist_actions.php` and `jikan_actions.php`
- [ ] Remove `anilist_query1()` and `anilist_queryy()` dead code
- [ ] Fix `anime/[id].php` — change `$anime['malId']` to `$anime['mal_id']`
- [ ] Fix `config/database.php` — change `DB_Password` to `DB_PASSWORD`
- [ ] Add `APP_KEY` to `.env`

### Phase 2 — Port API Engine
- [ ] Port `core/api.php` from Ludoria (JWT + opaque token + unified resolver)
- [ ] Port `core/cors.php` from Ludoria
- [ ] Create `app/config/auth.php` with user guard
- [ ] Add `user_find_by_id()` and `user_find_by_email()` functions
- [ ] Create `api_tokens` migration
- [ ] Create `cache` table migration (if not already present — check `06_create_cache_table.php`)
- [ ] Port `db_exec()` and `db_adapt_sql()` into `core/database.php`

### Phase 3 — Auth API Routes
- [ ] `routes/api/auth/login.php`
- [ ] `routes/api/auth/register.php`
- [ ] `routes/api/auth/logout.php`
- [ ] Test with Postman / `api_tester`

### Phase 4 — User API Routes
- [ ] `routes/api/user/profile.php` (GET + PATCH)
- [ ] `routes/api/user/password.php` (PATCH)
- [ ] `routes/api/user/settings.php` (PATCH)

### Phase 5 — Anime API Routes (Public)
- [ ] `routes/api/anime/trending.php`
- [ ] `routes/api/anime/popular.php`
- [ ] `routes/api/anime/upcoming.php`
- [ ] `routes/api/anime/search.php`
- [ ] `routes/api/anime/[id].php`
- [ ] `routes/api/anime/[id]/episodes.php`

### Phase 6 — Watchlist API Routes
- [ ] `routes/api/watchlist/index.php` (GET all, POST add)
- [ ] `routes/api/watchlist/[anime_id].php` (PATCH update category, DELETE remove)
- [ ] `routes/api/watchlist/[anime_id]/status.php` (GET status check)

### Phase 7 — History API Routes
- [ ] `routes/api/history/index.php` (GET list, DELETE clear all)
- [ ] `routes/api/history/sync.php` (POST sync progress)
- [ ] `routes/api/history/[anime_id].php` (DELETE single)

### Phase 8 — Polish & Hardening
- [ ] Add rate limiting to auth endpoints (simple: track attempts in DB or cache)
- [ ] Add `X-API-Version: 1` header to all responses
- [ ] Write `api/manifest.php` — returns API version, feature flags
- [ ] Port `core/jsx.php` for future page development improvements
- [ ] Update `.htaccess` to ensure API routes don't require CORS preflight issues
- [ ] Test end-to-end with a basic NativePHP fetch flow

---

## 10. Open Questions & Decisions

### Q1: Opaque Token vs JWT?
**Recommendation**: Opaque tokens (simpler, already coded in Ludoria).  
Choose JWT only if you want completely stateless auth (no DB lookup per request).

### Q2: Should the web app and mobile API share the same auth session or be completely separate?
**Recommendation**: Completely separate. Web = session cookies (existing). Mobile = `api_tokens` table. The Ludoria `api_get_current_user()` unified resolver handles this naturally.

### Q3: Password migration strategy for existing users?
**Options**:
- A) Transparent migration on first login (detect plaintext, re-hash)
- B) Force password reset for all existing users
- C) Wipe users table (if user base is small / dev environment)

### Q4: Should episodes come from Jikan (MAL) or should we look for another source?
Jikan depends on MAL IDs. AniList's `idMal` field is sometimes null. If `idMal` is null, `jikan_get_episodes()` will return nothing. Consider: fallback to AniList's own episode count when Jikan fails, or investigate a different episode source (e.g., AniZip API which provides episode data by AniList ID directly).

### Q5: Video Player for Mobile?
The current web player uses `megaplay` / `vidsrc` / `videasy` (iframes). Mobile NativePHP can load these in a WebView. No change needed to the backend for this — the mobile app just navigates to the same watch URL or loads the embed URL directly in a native WebView.

### Q6: Should we version the API?
**Recommendation**: Add `X-API-Version` response header now. Don't add URL versioning (`/api/v1/`) yet — the overhead isn't worth it for a single client. If a second client appears (e.g., a TV app), introduce versioning then.

### Q7: Do we port the full Ludoria directory structure to AnimeCinema?
Porting the full structure (moving `/components/` to `/resources/components/`, etc.) is a large refactor. **Recommendation**: Don't do it as part of the mobile API work. Keep the existing structure and only port the missing *core* modules. The directory layout can be normalized in a separate refactoring sprint.
