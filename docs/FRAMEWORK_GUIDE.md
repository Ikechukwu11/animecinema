# Framework Usage Guide (Web & API)

This is a zero-dependency, procedural PHP framework with SPA capabilities. It has no classes, no ORM objects - everything is plain PHP functions.

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Getting Started](#getting-started)
3. [Web (Pages, Layouts, SPA)](#web-pages-layouts-spa)
4. [Components & SDUI](#components--sdui)
5. [Routing (Pages & Dynamic Routes)](#routing-pages--dynamic-routes)
6. [Middleware](#middleware)
7. [Authentication (Multi-Guard)](#authentication-multi-guard)
8. [API Layer (REST)](#api-layer-rest)
9. [Database & Models](#database--models)
10. [Caching](#caching)
11. [SPA Client & Events](#spa-client--events)
12. [Security (CORS, CSRF, XSS, Headers)](#security-cors-csrf-xss-headers)
13. [Assets, Tailwind, PWA](#assets-tailwind-pwa)
14. [CLI (konsole)](#cli-konsole)
15. [Configuration & Environment](#configuration--environment)
16. [Error Handling & Debugging](#error-handling--debugging)
17. [Common Patterns & Examples](#common-patterns--examples)

---

## Architecture Overview

- **Boot**: `public/index.php` → `bootstrap.php` → loads `core/` and `app/helpers/`
- **Routing**: File-based + dynamic `[param].php` in `routes/pages/` and `routes/api/`
- **Rendering**: Layouts in `resources/layouts/`, pages in `routes/pages/`, content injected into layout
- **SPA**: Custom `spa.js` intercepts clicks/forms; full-page load for non-SPA; same routes reused
- **Components**: SDUI components in `resources/components/` with `_state/_render/_action` pattern, HMAC checksum
- **No build step required** for PHP; optional Tailwind build via CLI

Directory structure:

```
app/
  actions/        # Business logic/actions
  config/         # Configuration arrays
  helpers/        # App-specific helpers (autoloaded)
  models/         # Model functions (DB queries)
bootstrap.php
core/             # Framework core (autoloaded)
database/
  migrate.php
  migrations/     # Migration files (001_*.php)
docs/
konsole           # CLI entry
lib/
  vendor/         # Dependencies if any
public/
  assets/         # CSS/JS/images
  index.php       # Front controller
resources/
  components/     # SDUI components
  layouts/        # Page layouts
routes/
  api/            # API endpoints
  pages/          # Web page routes
storage/
  cache/          # Cache files/DB
  logs/           # Logs
  uploads/        # Uploaded files
  templates/      # Templates
  thumbs/         # Thumbnails
tailwind.config.js
```

---

## Getting Started

1. **Install/Setup**: Point web server document root to `public/`. All requests must rewrite to `public/index.php`.

   Apache (`public/.htaccess`):
   ```apache
   RewriteEngine On
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteRule ^ index.php [QSA,L]
   ```

2. **Environment**: Copy `.env.example` to `.env`, set `APP_NAME`, `APP_KEY`, `APP_URL`, `APP_DEBUG`, DB config, etc.

3. **Generate app key**: `php konsole key:generate`

4. **Database**: Configure `app/config/database.php`, write migrations in `database/migrations/`, run `php konsole migrate`

5. **Assets** (optional): `php konsole watch` (dev) or `php konsole build` (prod). Also `php konsole tailwind:watch`/`php konsole tailwind:build`.

6. **Run**: Access via browser at configured host.

---

## Web (Pages, Layouts, SPA)

### Page Routes
Pages live in `routes/pages/`. File-based mapping mirrors URL:
- `/` → `routes/pages/index.php`
- `/about` → `routes/pages/about.php`
- `/delegates/list` → `routes/pages/delegates/list.php`
- Dynamic: `/posts/[id]` → `routes/pages/posts/[id].php` (param available as `$params['id']` or from `$_GET['id']` via router)

Each page can optionally declare:
```php
<?php
$layout = 'app';                // defaults to 'app'
$seo = ['title' => 'Page Title', 'description' => '...'];
$page_name = 'unique-page-key'; // for SPA tracking
?>
<h1>Hello</h1>
```

The page output becomes `$content` injected into the chosen layout.

### Layouts
Layouts in `resources/layouts/` (e.g. `app.php`). Must include:
- `<main id="main-content">...</main>` (where SPA swaps content)
- Load assets: CSS/JS as needed; SPA assets auto-injected

Layout receives variables: `$content`, `$seo`, `$page_name`, `$page_scripts`, `$page_styles`.

Example:
```php
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($seo['title'] ?? env('APP_NAME')) ?></title>
  <?= stack_styles() ?>
</head>
<body>
  <nav>...</nav>
  <main id="main-content"><?= $content ?></main>
  <?= stack_scripts() ?>
</body>
</html>
```

### SPA Behavior
- `spa.js` intercepts internal links (`data-navigate` or same-origin) and form submissions; performs `fetch` with `X-SPA: true`.
- Server returns JSON for SPA requests: `{ html, layout, seo, config, page_name, scripts, styles, events }`. Client swaps `#main-content` and updates title/URL.
- Full page load on external links, anchors to `#`, `target="_blank"`, downloads, or when `data-spa="false"`.
- Events emitted via `spa_event()` are returned and executed by SPA (`toast`, `validation_errors`, etc.).

---

## Components & SDUI

Components live in `resources/components/` (flat or folders). Naming: `forms.input` or `forms/input` maps to `forms/input.php` or `forms/input/index.php`. Prefix becomes `forms_input_`.

Required structure (convention):
- `forms_input_state(array $props = []): array` - initial/derived state (merges props)
- `forms_input_render(array $state): string` - HTML output (can include `<form data-component="forms.input" data-action="submit">`)
- `forms_input_action(string $action, array $state, array $input): array` - handles actions via SPA; returns new state (or may call `spa_event`, redirect)

Resolve component: `component_resolve('forms.input')`. Render: `component_render('forms.input', $state, $lazy = false)`. Lazy defers rendering.

Actions flow (SPA):
1. Form inside component has `data-component` and `data-action`
2. SPA posts to current page URL with `X-SPA-ACTION: true`, body `{ component, action, state, input, checksum }`
3. Server runs middleware for the page, then executes component action (verifies checksum)
4. Returns updated HTML/state/events; SPA re-renders component anchor

Checksum: HMAC over `{name,state,sid}` using `APP_KEY` + session binding (`component_binding`) - prevents cross-session replay and cross-component reuse.

Example (minimal):
```php
// resources/components/counter.php
function counter_state(array $props = []): array {
  return array_merge(['count' => 0], $props);
}
function counter_render(array $state): string {
  $count = (int)$state['count'];
  return '<div data-component="counter">
    <button data-action="inc">+</button>
    <span>'.$count.'</span>
    <button data-action="dec">-</button>
  </div>';
}
function counter_action(string $action, array $state, array $input): array {
  if ($action==='inc') return ['count' => $state['count']+1];
  if ($action==='dec') return ['count' => $state['count']-1];
  return $state;
}
```
Use in page: `<?= component_render('counter', ['count'=>5]) ?>`

---

## Routing (Pages & Dynamic Routes)

### Page Routing
`router_dispatch()` determines URI (handles `APP_BASE_URL` subdirectory), normalizes to `/...`. For SPA POST actions with `X-SPA-ACTION: true`, it resolves the owning page to run its middleware before executing action.

Dynamic resolution via `router_resolve_dynamic($uri, &$params, $is_api)`. Rules:
- Traverse segments; try exact dir/file
- Try dynamic dir `[param]` → sets `$params[$name] = segment`
- Try dynamic file `[param].php` → sets param
- If ends at dir with `index.php`, return it

Examples:
- `/users/123` → `routes/pages/users/[id].php`, `$params['id']='123'`
- `/blog/category/tech/post/5` → match nested dynamic dirs/files as defined
- API same, under `routes/api/`

Inside resolved page, `$params` is available (populated by router). Also query strings remain accessible via `$_GET`.

### API Routing
API routes under `routes/api/*`. Middleware at `routes/api/_middleware.php` runs for all API routes (auth + write-method CSRF). Each file is an endpoint by path.

Example: `routes/api/delegates.php` handles `/api/delegates` (methods via `$_SERVER['REQUEST_METHOD']`). Dynamic: `routes/api/items/[id].php` for `/api/items/5`.

---

## Middleware

- **Directory middleware**: `_middleware.php` in any directory under `routes/pages/` or `routes/api/` runs top-down from root of that tree to the target file’s directory (before page/action). Use `require_once` semantics.
- **API global**: `routes/api/_middleware.php` applies to all API routes. By default requires authenticated `user` session; write methods (POST/PUT/PATCH/DELETE) require same-origin Origin/Referer. Some public prefixes whitelisted (e.g. `/api/pwa_assets`).
- **Pages**: add `_middleware.php` in `routes/pages/protected/` with `auth_require('user');` etc.

Example page middleware:
```php
<?php // routes/pages/admin/_middleware.php
auth_require('user'); // redirect to /login if not authed
// or guard checks, role checks
```

---

## Authentication (Multi-Guard)

Config: `app/config/auth.php` defines guards (model file + resolver functions). Default `user` guard.

Functions:
- `auth_attempt($guard, $email, $password): bool` - verify password via `password_verify`, logs in on success
- `auth_login($guard, $user_data): void` - sets session, rotates session ID, strips `password`
- `auth_check($guard): bool` - checks session
- `auth_user($guard): ?array` - returns user data from session (no password)
- `auth_logout($guard): void` - clears guard; if none left, destroys session and clears cookie
- `auth_require($guard, $login_url = '/login'): void` - redirects to login if not authed, stores intended URL in `$_SESSION['auth_intended_url']`

Session hardening: secure cookie flags set in `public/index.php` (HttpOnly, SameSite=Lax, Secure if HTTPS), regeneration on login.

Models must provide resolver functions (e.g. `user_find_by_id`, `user_find_by_email`) per config. Example model in `app/models/user.php`.

Login flow example (page/action):
```php
// routes/pages/login.php (form posts)
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $email = input_get('email'); $pass = input_get('password');
  if (auth_attempt('user',$email,$pass)) {
    $to = $_SESSION['auth_intended_url'] ?? '/dashboard';
    unset($_SESSION['auth_intended_url']);
    router_redirect($to);
  }
  spa_event('toast',['type'=>'error','message'=>'Invalid credentials']);
}
```

Logout: `auth_logout('user'); router_redirect('/login');`

---

## API Layer (REST)

### API Auth Modes (`API_AUTH_MODE`)

The global API middleware (`routes/api/_middleware.php`) supports three auth modes,
set via `API_AUTH_MODE` in `.env`:

| Value | Meaning | Use case |
|-------|---------|----------|
| `session` | Cookie/session auth only. Writes require same-origin `Origin`/`Referer`. | Web SPA (browser) |
| `token` | Bearer token only (JWT or opaque). Skips same-origin CSRF. | NativePHP mobile / external clients |
| `both` | Accept either session or token. | Mixed web + mobile |

Default: `session`. Set `API_AUTH_MODE=token` for mobile-first deployments.

**Public routes** (no auth required) are listed in `$publicPrefixes` in the middleware.
By default: `/api/pwa_assets` and `/api/auth/login`.

**How auth is resolved** (in order):
1. `Authorization: Bearer <token>` header — JWT (`api_jwt_resolve`) or opaque token
   (`api_opaque_token_resolve`)
2. Cookie/session (`auth_check('user')`) — web SPA

Token-authenticated write requests skip the same-origin check (mobile apps have no
browser same-origin concept). Session-based writes still require matching `Origin`/`Referer` host.

### API -> Action -> Model Pattern

API routes in `routes/api/` should follow the `api -> action -> model` architecture:

- **Models** (`app/models/`): Interact directly with the database via `db()`, `model_find()`,
  `model_create()`, `model_update()`, etc. They own all SQL.

- **Actions** (`app/actions/`): Call model functions, add business logic, publish realtime events,
  and invalidate cache. Each action is a single entry point for its domain.

  *Example:* `app/actions/delegates_actions.php` — contains `delegate_action_paginate()`,
  `markasprinted()`, `delegate_action_checkin()`, etc. Each calls the corresponding
  `app/models/delegate.php` function.

- **API routes** (`routes/api/`): Load and use action functions. The route file should
  `load_files([...])` the relevant actions, then call the action function rather than
  calling model functions directly.

  *Example:* `routes/api/delegates.php` loads `app/actions/delegates_actions.php` and calls
  `delegate_action_paginate()` — it does not call `model_delegate_paginate()` directly.

### API Endpoints (this project)

| Endpoint | Method | Auth | Description |
|----------|--------|------|-------------|
| `/api/auth/login` | POST | Public | Email/password login, returns JWT Bearer token |
| `/api/auth/me` | GET | Session or Token | Current user profile |
| `/api/auth/logout` | POST | Session or Token | Revoke token + clear session |
| `/api/delegates` | GET | Session or Token | Paginated list (`?page`, `?per_page`, `?search`, `?checkin=1\|0`, `?category`, `?pass_type=summit\|premium\|executive`) with check-in status + counters; detail by `?id` (adds check-in + print totals) |
| `/api/checkin` | POST | Session or Token | Check a delegate in (`{id}`). Idempotent — re-checking in is a no-op; first check-in records `checkin.checkin_by` audit actor (`id,name,email,source`) |
| `/api/alphabet` | GET | Session or Token | Alphabet/boxed check-in snapshot (`?box`, `?search`) — rows, box labels, numbering and window metadata |
| `/api/attendance` | GET | Session or Token | Checked-in delegates only (paginated) |
| `/api/printing` | GET | Session or Token | Delegate printing list + stats (`?filter=printed\|unprinted`) |
| `/api/print` | GET/POST | Session or Token | Print history list + record print event. POST accepts optional `actor: {user_id, user_name, email, device_id}` (offline PrintSync identity) and `action_id` idempotency key — replaying an `action_id` returns the original result instead of duplicating a row; `printing.printed_by` records the print actor. GET returns `printed_by` + `action_id` per row |
| `/api/staff` | GET/POST | Admin role | Paginated staff list (`?role`, `?status`, `?search`) or create (`{name, email, password, role, status}`) |
| `/api/staff/{id}` | GET/PATCH | Admin role | Single staff user, or partial update (`{name?, email?, role?, status?, password?}`). `{status:"inactive"}` suspends; `"active"` reactivates |
| `/api/admin/debug` | GET | Admin role | System/debug info |
| `/api/admin/problematic` | GET | Admin role | Problematic delegate list |
| `/api/stats/overview` | GET | Session or Token | At-a-glance statistics (KPIs) |
| `/api/stats/export/catalog` | GET | Admin role | Export datasets, column groups/defaults and row counts for the Exports form |
| `/api/stats/export` | GET | Admin role | Stream a CSV export (`?dataset=delegates\|checkins\|printed\|print_events`, `?from`, `?to`, `?columns=a,b,c`) |
| `/api/pwa_assets` | GET | Public | PWA precache manifest |
| `/api/sync` | GET | Admin role | Trigger upstream data sync |

### NativePHP Mobile Usage

1. Set `API_AUTH_MODE=token` in `.env` (or `both`).
2. Add your mobile app's origin to `CORS_ALLOWED_ORIGINS` if it makes cross-origin requests.
3. **Login**: `POST /api/auth/login` with `{email, password}` → returns `token` (JWT).
4. **Authenticated calls**: include `Authorization: Bearer <token>` on every request.
5. **Logout**: `POST /api/auth/logout` with `Authorization: Bearer <token>` to revoke.

Example (JavaScript/fetch from NativePHP mobile):

```js
// Login
const res = await fetch('https://api.example.com/api/auth/login', {
  method: 'POST',
  headers: {'Content-Type': 'application/json'},
  body: JSON.stringify({email, password}),
});
const {token, user} = await res.json();

// Subsequent calls
const me = await fetch('https://api.example.com/api/auth/me', {
  headers: {'Authorization': 'Bearer ' + token},
});

// Logout
await fetch('https://api.example.com/api/auth/logout', {
  method: 'POST',
  headers: {'Authorization': 'Bearer ' + token},
});
```

### Mobile Web Client (`routes/mobile/`)

`routes/mobile/` is a **pure static** HTML + CSS + JavaScript client. It is not
registered with the PHP router and contains no PHP. Every screen calls `/api/*`
with a Bearer token; nothing is rendered or queried on the server.

- **Routing**: there is none. The files are plain `.html` pages with relative
  asset paths. The framework's root `.htaccess` rewrites non-`public/` paths to
  `public/index.php`, so serve the folder with a separate static server or a
  web-server alias (see `routes/mobile/README.md`).
- **No framework coupling**: no layout, no components, no Tailwind, no SPA
  runtime. Per-screen CSS/JS live beside the HTML under `css/` and `js/`.
- **Auth**: client-side token guard. `js/api.js` stores the JWT in
  `localStorage` (`nes32.mobile.token`) and sends `Authorization: Bearer <token>`.
  A `401` clears the session and redirects to `login.html`.
- **Config**: `js/config.js` holds `apiBase` (empty = auto-detect when served
  under a `/routes/mobile/` path). The API origin must be in
  `CORS_ALLOWED_ORIGINS` when the client is on a different origin.
- **Screens**: Login, Logout, My profile, Check-in (all / Summit / Premium /
  Executive), Alphabet check-in, Attendance, Printing, Stats, and Admin Area
  (Staff create/edit/suspend, Problematic).
- **Suspension**: PATCHing a staff account to `status: "inactive"` blocks new
  logins and invalidates existing tokens on the next request.

### JWT Helpers (`core/api.php`)

- `api_jwt_sign($payload, $guard='user'): string` — HS256 JWT signed with `APP_KEY`,
  adds `iat`, `exp` (from `JWT_TTL`), `guard`
- `api_jwt_verify($token): ?array` — validates signature + expiry
- `api_jwt_resolve($token, $expected_guard='user'): ?array` — verifies, checks
  `jwt_blacklist` by token hash, resolves user via guard
- `api_jwt_revoke($token): void` — inserts token hash into `jwt_blacklist`
- `api_jwt_blacklist_prune(): int` — deletes expired JWT blacklist rows
- `api_jwt_blacklist_prune_if_large(int $maxRows = 10000): int` — prunes only when
  row count exceeds threshold

Blacklisted JWTs are rejected on resolve. Call `api_jwt_blacklist_prune()` periodically
(e.g. via cron / konsole) to keep the blacklist table small:

```bash
# Example cron entry (daily):
0 3 * * * php /path/to/konsole jwt:blacklist:prune
```

### CORS

Handled in `core/cors.php` with strict origin allowlist from `CORS_ALLOWED_ORIGINS`
(comma-separated). Exact trusted origins get `Access-Control-Allow-Credentials: true`;
`*` only for non-credentialed; preflight `OPTIONS` answered and exits.

### Konsole Commands (API)

- `php konsole token:generate <user_id> [name]` — generate an opaque API token
- `php konsole token:list <user_id>` — list opaque API tokens for a user
- `php konsole jwt:blacklist:prune` — remove expired JWTs from DB
- `php konsole make:api-route <name>` — scaffold a new protected API route


---

## Database & Models

### Connections
Config in `app/config/database.php`. Named connections (default shown). Supported: SQLite, MySQL, PostgreSQL. Framework adapts SQL between drivers for DDL in many cases.

Get connection: `db($name='default'): PDO`.

Query helpers (from `core/database.php`):
- `db_query($sql, array $params = [], string $conn = 'default')` - prepared statement, returns `PDOStatement`
- `db_exec($sql, string $conn = 'default')` - executes statement(s) (DDL-aware, may split)
- `db_insert($table, array $data, string $conn = 'default'): int` - insert associative data, returns last insert ID
- `db_find($table, $id, string $pk = 'id', string $conn = 'default'): ?array` - fetch row
- `db_first($sql, array $params = [], string $conn = 'default'): ?array`

Transactions: use PDO via `db()->beginTransaction()`, `commit()`, `rollBack()`.

### Models
Models in `app/models/*.php` expose domain functions. Use `model_*` helpers if available (common pattern in this app). Also use direct DB helpers.

Example:
```php
<?php // app/models/delegate.php
function delegate_find(int $id): ?array {
  return db_find('delegates',$id);
}
function delegate_all(int $limit=100): array {
  $stmt = db_query('SELECT * FROM delegates ORDER BY name LIMIT ?', [$limit]);
  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
```

### Migrations
Write in `database/migrations/` as `NNN_description.php` (numeric prefix). Migration files run sequentially. Use MySQL-style DDL typically; `db_exec()` adapts to driver.

Example:
```php
<?php // database/migrations/001_create_users.php
db_exec("CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(50) DEFAULT 'user',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");
```

CLI:
- `php konsole migrate` - run pending
- `MIGRATE_FORCE=1 php konsole migrate` - drops app tables and re-runs (dangerous; dev only)

Migrations ledger: `migrations` table tracks applied filenames/checksums.

---

## Caching

`core/cache.php` provides simple cache. Default driver from `CACHE_DRIVER` (env). Keys namespaced. TTL in seconds (0 or null may mean no expiry depending on driver).

Functions:
- `cache_get(string $key, mixed $default = null)`
- `cache_set(string $key, mixed $value, int $ttl = 0): bool`
- `cache_has(string $key): bool`
- `cache_forget(string $key): bool`
- `cache_remember(string $key, callable $callback, int $ttl = 0)` - get or compute+set
- `cache_flush(): bool` (driver-dependent)
- `cache_ttl(string $key): ?int`

Drivers: `file` (default), `sqlite_cache` (separate SQLite DB at `storage/cache/cache.sqlite` in this app), `array` (request-only). Isolated from app DB; never use `database` driver for cache.

Examples:
```php
// remember expensive query
$stats = cache_remember('delegate:stats', function() {
  // compute...
  return $computed;
}, 300); // 5 min

// invalidate on write
db_insert('delegates', [...]);
cache_forget('delegate:stats');
cache_forget('delegate:alphabet');
```

---

## SPA Client & Events

`spa.js` handles navigation and component actions.

Features:
- Intercepts clicks on same-origin links (`<a href>` not `target`, not download, not SPA-disabled)
- Intercepts forms (`method=GET` navigates, `method=POST` does SPA action POST with JSON body)
- Progress bar/spinner configurable via `window.SPA_CONFIG` (from layout injection)
- Emits browser `spa:navigated` after successful navigation/content swap
- Handles redirects, toasts, validation errors, modals, etc. via events

Page can push assets per request: `push_script('/assets/js/page.js')`, `push_style('/assets/css/page.css')`. Stacked in layout via `stack_scripts()`, `stack_styles()`. SPA injects them on navigation.

Flash toasts: set in session as `_flash_toasts`, rendered once on next render via `spa_event('toast', ...)`.

Validation errors: `validate()` helper may emit `validation_errors` and redirect back (works in both full and SPA flows as appropriate).

Custom SPA events: `spa_event('custom', $payload)` - any event name; SPA client handles known ones.

---

## Security (CORS, CSRF, XSS, Headers)

### CORS
`core/cors.php` runs at bootstrap (before routing). 
- Only allows explicit origins from `CORS_ALLOWED_ORIGINS` (comma-separated). 
- Exact match: echoes origin + `Access-Control-Allow-Credentials: true`. 
- Wildcard `*`: echoes `*`, no credentials. 
- Preflight `OPTIONS` returns 204 and exits immediately. 
- Methods/headers restricted; browser blocks if not allowlisted.

### CSRF
- **Web forms (non-SPA)**: use CSRF token. `csrf_token()` returns token stored in `$_SESSION['_csrf']`. Include hidden field `csrf_token` or `X-CSRF-Token` header. Verify with `csrf_verify($token)`. 
- **SPA component actions**: checksum HMAC binds component+state+session (prevents replay). 
- **API write requests**: same-origin check on Origin/Referer (middleware). Also relies on CORS policy.

### XSS
- Escape output: use `h($value)` (alias of `htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8')`) in HTML.
- JSX parser available (`jsx_parse`) sanitizes/normalizes JSX-like syntax.
- CSP not configured by default; add headers in layout/server as needed.

### Sessions & Cookies
- Session cookie params set before `session_start()` with HttpOnly, SameSite=Lax, Secure (if HTTPS), path set to `APP_BASE_URL` or `/`. 
- Login rotates session ID (`session_regenerate_id(true)`). 
- Logout clears all auth or full session teardown. 
- Session fixation defense on privilege change.

### AuthZ
- `auth_require($guard, ...)` for page access. 
- API middleware requires auth by default. 
- Role checks implemented in app code (e.g. check `auth_user('user')['role']`).

### Headers & Hardening
- Error display controlled by `APP_DEBUG`. 
- Exception/shutdown handlers log to `storage/logs/errors.txt` with rotation (5MB). 
- API errors return generic messages in non-debug contexts. 
- Input validation via `validate()` helper.

---

## Assets, Tailwind, PWA

### Asset helpers
- `push_script($src)`, `push_style($src)` - queue per page/request
- `stack_scripts()`, `stack_styles()` - render in layout

### Tailwind
Config: `tailwind.config.js`. Build via CLI:
- `php konsole tailwind:watch` - watch mode (polls)
- `php konsole tailwind:build` - production build

Output typically to `public/assets/css/app.css`. Layout includes it.

### PWA
Manifest/routes: `routes/api/pwa_assets.php` serves precache manifest (whitelisted in API middleware). Service worker files in `public/sw.js`, `public/pwa-sw.js` etc. Layout may include PWA registration script.

---

## CLI (konsole)

Entry: `php konsole <command> [args...]`

Common commands (from `core/boot_cli.php` and app commands):
- `migrate` - run migrations
- `migrate:status` - show applied migrations
- `key:generate` - generate `APP_KEY`
- `tailwind:watch`, `tailwind:build` - Tailwind
- `watch`, `build` - general build/watch
- `cache:clear` - clear cache (if implemented)
- `db:seed` - seed data (if implemented)

Example: `php konsole key:generate` outputs key and updates `.env`.

---

## Configuration & Environment

- `.env` loaded via `load_env()` in bootstrap (never overwrites existing env). 
- `env($key, $default = null): mixed` helper. 
- `config($key, $default = null)` loads `app/config/*.php` by dot notation (cached). Example: `config('auth.guards.user.model')`, `config('spa.show_progress')`.
- `APP_BASE_URL` computed from script directory (supports subdirectory hosting).
- `APP_DEBUG` controls error display. 
- `APP_KEY` required for HMAC/checksums/JWT signing.

Config files: `app/config/*.php` return arrays.

---

## Error Handling & Debugging

- `dd(...$args)` - colored dump and die (dev utility)
- Exceptions caught by global handler in `public/index.php`: logs to `storage/logs/errors.txt`, returns generic 500 for non-debug (API/non-HTML requests return JSON). 
- Fatal errors caught by shutdown handler. 
- Log rotation when >5MB. 
- Set `APP_DEBUG=true` locally to see detailed errors.

---

## Common Patterns & Examples

### Page with auth protection
```php
<?php // routes/pages/dashboard.php
auth_require('user');
$layout = 'app';
$seo = ['title'=>'Dashboard'];
$user = auth_user('user');
?>
<h1>Welcome, <?= h($user['name'] ?? '') ?></h1>
```

### SPA form submission (component action)
See Components section. Also regular forms: add `data-spa="true"` or rely on SPA interception.

### API endpoint with validation
```php
<?php // routes/api/register.php
$method=$_SERVER['REQUEST_METHOD'];
if ($method!=='POST') api_error('Method',405);
$input=api_input();
$errors=[];
if (empty($input['email'])) $errors['email']='Required';
if (!filter_var($input['email'],FILTER_VALIDATE_EMAIL)) $errors['email']='Invalid';
if (count($errors)) api_response(['errors'=>$errors],422);
```

### Model pagination
```php
$res = model_paginate('delegates', page:1, perPage:15, search:'john', searchColumns:['name','email'], filters:['status'=>'active'], orderBy:'name ASC');
foreach ($res['items'] as $d) { ... }
$meta = $res['meta']; // has page/total/pages/perPage
```

### Caching expensive work
```php
function delegates_count(): int {
  return (int) cache_remember('delegates:count', fn()=>db_first('SELECT COUNT(*) c FROM delegates')['c']??0, 600);
}
```

---

## Notes

- All code is procedural; no autoloading of classes (PSR-4 not used). Files loaded via `load_files`, `load_dir`, `load_recursive`.
- Request dispatch runs middleware top-down; API write methods blocked cross-origin by design.
- SPA uses same routes - write once for both full load and SPA.
- Component state is HMAC-signed per session; don’t put secrets in component state.
- `APP_KEY` must be kept secret and stable.