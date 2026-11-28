# The Framework — Complete Reference

The framework is a **zero-dependency, purely procedural PHP framework** for building server-driven, SPA-capable web applications. There are no Composer packages, no classes, and no ORM objects — everything is plain PHP functions and arrays.

---

## Table of Contents

1. [Core Philosophy](#core-philosophy)
2. [Directory Structure](#directory-structure)
3. [Boot Sequence](#boot-sequence)
4. [Environment & Configuration](#environment--configuration)
5. [Autoloader](#autoloader)
6. [Routing](#routing)
7. [Views & Layouts](#views--layouts)
8. [Components (SDUI)](#components-sdui)
9. [JSX Parser](#jsx-parser)
10. [Database](#database)
11. [Authentication (Session/Cookie)](#authentication-sessioncookie)
12. [API Layer](#api-layer)
13. [Cache](#cache)
14. [SPA Event Queue](#spa-event-queue)
15. [CORS](#cors)
16. [Helpers & Debug](#helpers--debug)
17. [CLI Tool (`konsole`)](#cli-tool-konsole)
18. [Frontend Build Pipeline](#frontend-build-pipeline)
19. [SPA Client (`spa.js`)](#spa-client-spajs)
20. [Getting Started in a New Project](#getting-started-in-a-new-project)

---

## Core Philosophy

| Principle                       | Detail                                                                                          |
| ------------------------------- | ----------------------------------------------------------------------------------------------- |
| **Purely Procedural**           | No classes anywhere. All logic lives in named functions and arrays.                             |
| **Zero External Dependencies**  | No Composer, no npm packages. PHP >= 8.1 + PDO is all you need server-side.                     |
| **Component-Driven UI**         | Reusable, interactive UI components rendered server-side (SDUI pattern).                        |
| **SPA without a JS Framework**  | The custom `spa.js` engine handles navigation and component updates via `fetch()`.              |
| **Explicit Dependency Loading** | Files are loaded on-demand via `load_files()`, not auto-discovered, keeping memory predictable. |

---

## Directory Structure

```
project-root/
├── public/             # Web root — point your server here
│   ├── index.php       # Front controller (entry point)
│   ├── assets/         # Compiled CSS, JS, images
│   └── .htaccess
├── bootstrap.php       # Framework boot: defines ROOT, APP_BASE_URL, loads core
├── core/               # Framework engine (DO NOT modify per-app)
│   ├── autoload.php    # load_dir(), load_recursive(), load_files(), env()
│   ├── config.php      # config() dot-notation accessor
│   ├── cors.php        # CORS middleware (runs at bootstrap)
│   ├── router.php      # router_dispatch(), router_redirect()
│   ├── view.php        # view_render_page(), view_render_error()
│   ├── component.php   # component_render(), component_handle_action()
│   ├── jsx.php         # jsx_parse() — JSX-like component tag transformer
│   ├── database.php    # db(), db_query(), model_*() helpers
│   ├── auth.php        # Session-based auth: auth_attempt(), auth_check(), etc.
│   ├── api.php         # API helpers: JWT, opaque tokens, session-API bridge
│   ├── cache.php       # cache_remember() — file/db/redis backends
│   ├── events.php      # spa_event(), spa_events_get()
│   └── helpers.php     # dd(), update_query_params(), active_class()
├── app/
│   ├── config/         # Per-app config files (auth, database, cache, spa)
│   ├── models/         # DB query functions (loaded on demand)
│   ├── actions/        # Business logic (loaded on demand)
│   └── helpers/        # Global utility functions (auto-loaded at boot)
├── routes/
│   ├── pages/          # File-based page routes (Next.js style)
│   └── api/            # File-based API routes
├── resources/
│   ├── layouts/        # HTML shell layouts (app.php, guest.php, etc.)
│   └── components/     # Interactive SDUI components
├── database/
│   ├── migrate.php     # Migration runner
│   └── migrations/     # Ordered migration files (001_*, 002_*, ...)
├── lib/
│   ├── js/             # JS source files (spa.js, extensions.js)
│   └── tailwindcss/    # Tailwind config + input.css
├── storage/
│   └── cache/          # File cache store
└── konsole              # CLI tool (php konsole <command>)
```

---

## Boot Sequence

`public/index.php` -> `bootstrap.php` -> `core/autoload.php` -> all `core/*.php` -> `app/helpers/**`

**`public/index.php`**

```php
ob_start(); // Must be first line
date_default_timezone_set('UTC');
session_start();
require __DIR__ . '/../bootstrap.php';
router_dispatch($_SERVER);
ob_end_flush();
```

**`bootstrap.php`** (automatically executed by the above):

1. Defines `ROOT` (absolute project root) and `APP_BASE_URL` (subdirectory prefix, e.g. `/myapp`).
2. Requires `core/autoload.php` which provides `load_dir()`, `load_files()`, etc.
3. Requires `core/cors.php` (CORS headers applied immediately on every request).
4. Calls `load_dir(ROOT . '/core')` — loads **all** framework core files.
5. Calls `load_recursive(ROOT . '/app/helpers')` — auto-loads all application helpers.

---

## Environment & Configuration

### `.env` File

Parsed by `load_env()` in `core/autoload.php`. Supported boolean values: `true`/`false`/`null` are cast automatically.

```ini
APP_ENV=local
APP_DEBUG=true
APP_KEY=base64:your-secret-here
APP_NAME=MyApp
CORS_ALLOWED_ORIGINS=*
JWT_TTL=3600

DB_CONNECTION=sqlite        # sqlite | mysql | pgsql
DB_DATABASE=database/db.sqlite

# MySQL
MYSQL_HOST=127.0.0.1
MYSQL_PORT=3306
MYSQL_DATABASE=myapp_db
MYSQL_USERNAME=root
MYSQL_PASSWORD=

# PostgreSQL
PGSQL_HOST=127.0.0.1
PGSQL_PORT=5432
PGSQL_DATABASE=myapp_db
PGSQL_USERNAME=postgres
PGSQL_PASSWORD=

CACHE_DRIVER=file           # file | database | redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### `env()` Helper

```php
$value = env('APP_KEY');                  // null if missing
$value = env('APP_DEBUG', false);         // with default
$value = env('SOME_FLAG');                // 'true' string is cast to bool true
```

### `config()` Helper

Reads files from `app/config/`. Uses dot notation; results are statically cached.

```php
config('auth.guards.user')       // app/config/auth.php -> ['guards']['user']
config('spa.show_spinner')       // app/config/spa.php  -> show_spinner
config('database')               // returns entire database.php array
config('missing.key', 'default') // returns 'default' if not found
```

**Available config files:**

| File                      | Purpose                          |
| ------------------------- | -------------------------------- |
| `app/config/auth.php`     | Authentication guard definitions |
| `app/config/database.php` | Named PDO connection configs     |
| `app/config/cache.php`    | Cache driver + store settings    |
| `app/config/spa.php`      | SPA UI loader settings           |

---

## Autoloader

Located in `core/autoload.php`. Provides file-loading utilities.

```php
// Load all *.php files in a flat directory (non-recursive)
load_dir('/path/to/dir');

// Recursively load all *.php files in a directory tree
load_recursive('/path/to/dir');

// Load a single file (no-op if not found)
load_once('/path/to/file.php');

// Load an array of paths relative to ROOT
load_files(['app/models/user.php', 'app/models/game.php']);
```

> **Best practice**: Use `load_files()` at the top of components or API routes to load only what they need. Never rely on global auto-loading for models/actions.

---

## Routing

Located in `core/router.php`. Dispatched by `router_dispatch($_SERVER)`.

### File-Based Routing

URLs map directly to files in `routes/pages/` (pages) and `routes/api/` (APIs).

| URL            | File                                    |
| -------------- | --------------------------------------- |
| `/`            | `routes/pages/index.php`                |
| `/dashboard`   | `routes/pages/dashboard.php`            |
| `/users/123`   | `routes/pages/users/[id].php` (dynamic) |
| `/api/games`   | `routes/api/games.php`                  |
| `/api/games/5` | `routes/api/games/[id].php` (dynamic)   |

Dynamic segments are extracted into `$_GET` automatically:

```php
// routes/pages/users/[id].php
$userId = $_GET['id']; // "123" from /users/123
```

### Request Dispatch Logic

```
Request arrives at public/index.php
|
+-- HTTP_X_SPA_ACTION = 'true' (POST) -> component_handle_action()
|
+-- URI starts with /api/ -> require routes/api/....php (direct execution)
|
+-- Page route -> view_render_page()
    +-- HTTP_X_SPA = 'true' -> JSON response (html + title + events)
    +-- Full request         -> HTML layout + injected page content
```

### Redirect

```php
// SPA-aware redirect (returns JSON if inside SPA fetch, normal Location header otherwise)
router_redirect('/login');

// Force a hard full-page reload even during SPA navigation
router_redirect('/login', force: true);
```

---

## Views & Layouts

Located in `core/view.php` and `resources/layouts/`.

### Page File Contract

A page file in `routes/pages/` should set `$layout` and `$seo`, then output its HTML:

```php
<?php
// routes/pages/dashboard.php
$layout = 'app';     // uses resources/layouts/app.php
$seo = ['title' => 'Dashboard'];

load_files(['app/models/user.php']);
$user = auth_user('user');
?>
<h1>Welcome, <?= htmlspecialchars($user['name']) ?></h1>
```

### Layout Files

Layouts wrap page content. They have access to `$content`, `$seo`, and `$page_name`:

```php
<!-- resources/layouts/app.php -->
<!DOCTYPE html>
<html>
<head>
    <title><?= htmlspecialchars($seo['title'] ?? 'App') ?></title>
</head>
<body>
    <nav>...</nav>
    <main id="main-content">
        <?= $content ?>
    </main>
</body>
</html>
```

> **Important**: The `id="spa-root"` on the main container is required for `spa.js` to patch SPA navigation updates into the correct DOM node.

### Page-Specific Assets

You can inject specific CSS and JS files for a given page or component. These assets are **intelligently deduplicated** and handled natively during SPA navigation.

In your page or component file:

```php
<?php
// Push a single asset
push_script('/assets/js/demo_chart.js');

// Or push multiple assets via array
push_style([
    '/assets/css/demo.css',
    'https://fonts.googleapis.com/css2?family=Oswald'
]);
?>
```

In your layout files, use the `core_assets()` and stack helpers to define where these are injected:

```php
<head>
    <?= core_assets('css') ?>
    <?= stack_styles() ?>
    <script>window.currentLayout = "app";</script>
</head>
<body>
    <main id="spa-root">
        <?= $content ?>
    </main>
    <?= core_assets('js') ?>
    <?= stack_scripts() ?>
</body>
```

- `core_assets('css')` and `core_assets('js')` inject the base framework CSS (`app.css`) and JS (`spa.js`).
- `stack_styles()` and `stack_scripts()` inject the assets you pushed for the current page.

### Injected Assets (Automatic)

The view engine automatically injects into every full-page HTML response:

- `window.SPA_CONFIG` script (before `</head>`) — SPA behavior configuration.
- `#spa-progress` bar and/or `#spa-spinner` elements (before `</body>`) — controlled by `app/config/spa.php`.

### `APP_BASE_URL` Rewriting

If `APP_BASE_URL` is non-empty (subdirectory hosting), all `href`, `src`, and `action` attributes with root-relative paths (`/foo`) are automatically prefixed.

---

## Components (SDUI)

Located in `core/component.php`. Components live in `resources/components/<name>.php`.

### Component File Structure

Each component is a PHP file defining functions with the `<name>_` prefix:

```php
<?php
// resources/components/user_card.php

// 1. STATE — merges defaults with incoming props
function user_card_state(array $props): array {
    return [
        'user_id'    => $props['user_id'] ?? null,
        'show_email' => $props['show_email'] ?? false,
    ];
}

// 2. SKELETON — shown while lazy-loading
function user_card_skeleton(array $state): void {
    echo '<div class="skeleton-card">Loading...</div>';
}

// 3. RENDER — main HTML output
function user_card_render(array $state): void {
    load_files(['app/models/user.php']);
    $user = user_find_by_id($state['user_id']);
    ?>
    <div>
        <h2><?= htmlspecialchars($user['name']) ?></h2>
        <?php if ($state['show_email']): ?>
            <p><?= htmlspecialchars($user['email']) ?></p>
        <?php endif; ?>
    </div>
    <?php
}

// 4. ACTIONS — mutate state in response to frontend events
function user_card_action_toggle_email(array &$state): void {
    $state['show_email'] = !$state['show_email'];
}
```

### Rendering Components in PHP

```php
// Eager render (immediate HTML)
echo component_render('user_card', ['user_id' => 42]);

// Lazy render (shows skeleton, then loads via AJAX)
echo component_render('user_card', ['user_id' => 42], lazy: true);
// Shorthand:
echo component_render_lazy('user_card', ['user_id' => 42]);
```

### Component HTML Output

The engine wraps every component in a `<div>` with attributes that the SPA client uses:

```html
<div data-component="user_card" data-state='{"user_id":42,...}' data-checksum="hash_here">
  <!-- rendered HTML -->
</div>
```

> [!IMPORTANT]
> Because state is serialized to the DOM, it is visible to the user. **However**, the `data-checksum` prevents tampering. If a user modifies the `data-state` JSON, the server will reject the action with a `403 Forbidden` error because the HMAC signature (generated via `APP_KEY`) will not match.

Special wrapper attributes:

- `data-lazy` — added if component was lazy-loaded.
- `data-url-sync` — added if state has `'url-sync' => true`; the SPA client syncs state keys to URL query string.

### Frontend Component Interactions (HTML data-\* attributes)

These attributes in component HTML are handled automatically by `spa.js`:

| Attribute                            | Behavior                                                        |
| ------------------------------------ | --------------------------------------------------------------- |
| `data-click="actionName"`            | Fires `actionName` action on click                              |
| `data-change="actionName"`           | Fires action on `change` event (for selects/checkboxes)         |
| `data-model="key"`                   | Two-way binds input value to `state[key]`                       |
| `data-input-debounce.500ms="action"` | Debounced input binding — fires action 500ms after typing stops |
| `data-args='["val1","val2"]'`        | JSON array of arguments passed to the action function           |
| `data-navigate="/path"`              | SPA link — navigates without full reload                        |

### Action Function Signatures

```php
// No args
function my_component_action_submit(array &$state): void { ... }

// With args (from data-args JSON array)
function my_component_action_go_to_page(array &$state, string $page): void {
    $state['page'] = (int) $page;
}

// With model binding (data-model values are merged into $state BEFORE action runs)
function my_component_action_search(array &$state): void {
    // $state['q'] already contains the bound input value
    $state['page'] = 1;
}
```

---

## JSX Parser

Located in `core/jsx.php`.

The JSX parser transforms pseudo-JSX component tags into `component_render()` calls. It runs automatically on all page and component output buffers.

### Syntax

```html
<!-- Self-closing -->
<user_card user_id="42" />

<!-- With dynamic props (value resolved from $state or scope array) -->
<user_card :user_id="$user_id" />

<!-- Lazy loading -->
<game_list lazy="true" />

<!-- With children (passed as 'children' prop) -->
<card_wrapper title="Info">
  <p>Inner content here</p>
</card_wrapper>
```

### Rules

- Tag names that don't match standard HTML tags are treated as components.
- The `:` prefix on an attribute name means the value is a **dynamic variable** resolved from the current scope array, not a string literal.
- `lazy="true"` (string) is handled specially — it is stripped from props and passed as the `$lazy` boolean argument to `component_render()`.

### Parser Functions

```php
// Main tokenizer-based parser — no eval(), handles nesting correctly (USE THIS)
jsx_parse(string $html, array $scope = []): string

// Legacy regex parser — deprecated, kept for reference only
jsx_parse_legacy(string $html, array $scope = []): string
```

---

## Database

Located in `core/database.php`. Supports **SQLite**, **MySQL**, and **PostgreSQL** via PDO. Multiple named connections are supported.

### Getting a PDO Instance

```php
$pdo = db();           // 'default' connection
$pdo = db('games');    // named connection
```

SQLite connections are automatically configured with WAL mode:

```sql
PRAGMA journal_mode=WAL;
PRAGMA synchronous=NORMAL;
PRAGMA busy_timeout = 5000;
```

### Executing Queries

```php
// Execute raw DDL (CREATE TABLE, etc.) — applies dialect adaptations automatically
db_exec("CREATE TABLE IF NOT EXISTS ...");
db_exec($sql, 'games');          // on named connection

// Prepared statement — returns PDOStatement
$stmt = db_query("SELECT * FROM users WHERE id = ?", [$id]);
$user  = $stmt->fetch();         // single row (assoc array or false)
$users = $stmt->fetchAll();      // all rows

// Named connection
$stmt = db_query("SELECT * FROM games LIMIT 10", [], 'games');
```

### Model Helper Functions

```php
// Get all rows from a table
$users = model_all('users');
$users = model_all('users', 'name ASC');
$users = model_all('users', 'id DESC', 'default');

// Find by column value (defaults to 'id')
$user = model_find('users', 42);
$user = model_find('users', 'alice@example.com', 'email');

// Insert a row — returns new row ID (int)
$id = model_create('users', ['name' => 'Alice', 'email' => 'a@b.com']);

// Update a row by ID — returns ID
model_update('users', 42, ['name' => 'Alice Updated']);
```

### Cross-Driver Dialect Adaptation

`db_adapt_sql()` is called automatically by `db_query()` and `db_exec()`. Write migrations in **SQLite dialect** — they run correctly on all drivers.

| SQLite                              | MySQL                                     | PostgreSQL           |
| ----------------------------------- | ----------------------------------------- | -------------------- |
| `INTEGER PRIMARY KEY AUTOINCREMENT` | `INT NOT NULL AUTO_INCREMENT PRIMARY KEY` | `SERIAL PRIMARY KEY` |
| `INTEGER` (non-PK)                  | `INT`                                     | `INT`                |
| `DATETIME`                          | _(unchanged)_                             | `TIMESTAMP`          |
| `CREATE INDEX IF NOT EXISTS`        | `CREATE INDEX`                            | _(unchanged)_        |

### Multiple Connections

Defined in `app/config/database.php`. The key is the connection name:

```php
return [
    'default'   => [...],  // primary app DB
    'games'     => [...],  // read-only game library DB
    'analytics' => [...],  // separate analytics DB
];
```

---

## Authentication (Session/Cookie)

Located in `core/auth.php`. Manages web session-based authentication with named **guards**.

### Guards

Defined in `app/config/auth.php`:

```php
return [
    'guards' => [
        'user' => [
            'model'    => 'app/models/user.php',   // loaded on demand via load_files()
            'by_id'    => 'user_find_by_id',        // function(int $id): ?array
            'by_email' => 'user_find_by_email',     // function(string $email): ?array
        ],
        'admin' => [
            'model'    => 'app/models/admin.php',
            'by_id'    => 'admin_find_by_id',
            'by_email' => 'admin_find_by_email',
        ],
    ]
];
```

### Auth Functions

```php
// Attempt login — verifies password, starts session on success
$ok = auth_attempt('user', $email, $password);  // returns bool

// Manually login (e.g. after registration) — strips 'password' from session
auth_login('user', $userArray);

// Check if a guard is authenticated
if (auth_check('user')) { ... }

// Get the cached user array for a guard (from session)
$user = auth_user('user');   // null if not authenticated

// Logout a specific guard
auth_logout('user');

// Protect a page — saves intended URL, redirects to login if not authenticated
auth_require('user');
auth_require('admin', '/admin/login');
```

### Session Storage Layout

```
$_SESSION['auth']['user']       = $user['id']    // guard key -> user ID
$_SESSION['auth_user']['user']  = $userArray     // guard key -> cached user data (no password)
$_SESSION['auth_intended_url']  = '/dashboard'   // redirect target after login
```

---

## API Layer

Located in `core/api.php`. Provides a unified authentication and response system for `routes/api/` files.

### Basic Response Helpers

```php
api_response(['data' => $items]);           // 200 JSON response, exits
api_response(['id' => $id], 201);           // custom status code
api_error('Not found', 404);               // error JSON shape, exits
$input = api_input();                       // parse JSON request body -> array
```

### Authentication — Three Strategies

All strategies use the same guard config from `app/config/auth.php`.

#### 1. JWT Tokens

```php
// Issue a JWT (guard type is embedded in payload)
$token = api_jwt_sign(['sub' => $user['id']], guard: 'user');

// Verify + resolve user (checks expiry, guard match, blacklist)
$user = api_jwt_resolve($token, expected_guard: 'user');  // null if invalid

// Revoke (add to blacklist table)
api_jwt_revoke($token);
```

- Algorithm: `HS256` | Secret: `APP_KEY` env var | TTL: `JWT_TTL` seconds
- Blacklist stored in `jwt_blacklist` table (`token_hash`, `expires_at`)
- Prune expired entries: `php konsole jwt:blacklist:prune`

#### 2. Opaque Tokens

```php
// Create a named token for a user
$token = api_opaque_token_create($userId, name: 'mobile-app', guard: 'user');

// Resolve user from token string
$user = api_opaque_token_resolve($token, expected_guard: 'user');

// Revoke
api_opaque_token_revoke($token);
```

Stored in `api_tokens` table: `user_id`, `name`, `token`, `guard`, `expires_at`, `last_used_at`.

#### 3. Session + CSRF

```php
$user = api_session_resolve(expected_guard: 'user');
```

Requires `X-CSRF-Token` header (or `csrf_token` POST field) matching `$_SESSION['csrf_token']`.

```php
// Generate/retrieve CSRF token for embedding in frontend
$csrf = api_csrf_token();
```

### Unified Middleware

```php
// Auto-detects: Bearer JWT -> Bearer Opaque Token -> Session+CSRF
$user = api_get_current_user('user');    // null if unauthenticated

// Middleware shorthand — exits with 401 JSON if not authenticated
$user = api_auth_middleware('user');     // returns user array or exits
$user = api_auth_middleware('admin');    // checks admin guard
```

**Resolution order in `api_get_current_user()`:**

1. `Authorization: Bearer <token>` header (or `REDIRECT_HTTP_AUTHORIZATION`)
   - Detected as JWT (contains 2 dots) or opaque token
2. Cookie session with CSRF validation

### Example API Route

```php
<?php
// routes/api/games/[id].php

$user = api_auth_middleware('user');  // 401 if not authenticated

$id = (int) $_GET['id'];
load_files(['app/models/game.php']);

$game = game_find_by_id($id);
if (!$game) api_error('Not found', 404);

api_response($game);
```

---

## Cache

Located in `core/cache.php`. Configured in `app/config/cache.php`.

### Usage

```php
$data = cache_remember('unique-cache-key', ttl: 300, resolver: function() {
    // Expensive operation — only runs on cache miss
    return db_query("SELECT * FROM games")->fetchAll();
});
```

The `$resolver` callable only executes on a cache miss. Data is stored/restored via JSON.

### Drivers

| Driver     | Config key              | Notes                                                                                 |
| ---------- | ----------------------- | ------------------------------------------------------------------------------------- |
| `file`     | `stores.file.path`      | Default. MD5-keyed `.json` files in `storage/cache/`.                                 |
| `database` | `stores.database.table` | Requires a `cache` table (`key`, `value`, `expiration`). Falls back to file on error. |
| `redis`    | `stores.redis.*`        | Requires PHP `Redis` extension. Falls back to file if extension missing.              |

### Config Example

```php
// app/config/cache.php
return [
    'default' => env('CACHE_DRIVER', 'file'),
    'stores' => [
        'file'     => ['driver' => 'file', 'path' => __DIR__ . '/../storage/cache'],
        'database' => ['driver' => 'database', 'connection' => 'default', 'table' => 'cache'],
        'redis'    => ['driver' => 'redis', 'host' => env('REDIS_HOST', '127.0.0.1'), 'port' => env('REDIS_PORT', 6379), 'password' => env('REDIS_PASSWORD', null)],
    ]
];
```

---

## SPA Event Queue

Located in `core/events.php`. Allows server-side PHP to dispatch named events to the frontend SPA after an action.

```php
// Emit an event from inside an action or API handler
spa_event('toast', ['message' => 'Game added to wishlist!', 'type' => 'success']);
spa_event('refresh_sidebar');
spa_event('navigate', '/dashboard');

// Retrieve and clear all pending events (called automatically by router/component on JSON responses)
$events = spa_events_get();
```

Events are included in every JSON response under the `events` key. `spa.js` dispatches them as `CustomEvent` on `window`.

---

## CORS

Located in `core/cors.php`. Runs automatically during bootstrap on every request.

```ini
# .env
CORS_ALLOWED_ORIGINS=*                                        # Allow all
CORS_ALLOWED_ORIGINS=https://app.com,https://staging.app.com  # Whitelist
```

Handles `OPTIONS` preflight requests with `204 No Content` and sets:

```
Access-Control-Allow-Origin: <origin>
Access-Control-Allow-Methods: GET,POST,PUT,DELETE,OPTIONS
Access-Control-Allow-Headers: Content-Type,Authorization,X-CSRF-Token
Access-Control-Allow-Credentials: true
```

---

## Helpers & Debug

Located in `core/helpers.php`. Auto-loaded at boot.

```php
// dd() — syntax-highlighted dump and die
dd($variable);
dd($var1, $var2, $var3);

// update_query_params() — merge params into current URL query string
$url = update_query_params(['page' => 2, 'genre' => 'Action']);
// Returns: "?page=2&genre=Action" (merged with current $_GET, strips 'id')

// active_class() — conditional CSS class helper
$class = active_class($condition);               // 'active' or ''
$class = active_class($condition, 'selected');   // 'selected' or ''
$class = active_class($condition, 'on', 'off');  // custom active/inactive values
```

---

## CLI Tool (`konsole`)

```bash
php konsole <command>
```

| Command                           | Description                                        |
| --------------------------------- | -------------------------------------------------- |
| `tailwind:watch`                  | Start Tailwind CSS in watch mode                   |
| `js:watch`                        | Start esbuild JS bundler in watch mode             |
| `watch`                           | Run Tailwind + JS watchers in parallel             |
| `tailwind:build`                  | Compile and minify Tailwind for production         |
| `js:build`                        | Bundle and minify JS for production                |
| `build`                           | Full production build (CSS + JS)                   |
| `migrate`                         | Run all migration files in `database/migrations/`  |
| `migrate-force`                   | Force-run migrations (`MIGRATE_FORCE=1`)           |
| `token:generate <user_id> [name]` | Create an opaque API token for a user              |
| `token:list <user_id>`            | List all opaque tokens for a user                  |
| `jwt:blacklist:prune`             | Delete expired JWT blacklist entries from DB       |
| `make:api-route <name>`           | Scaffold a new protected API route file            |
| `key:generate`                    | Generate a secure APP_KEY in the `.env` file       |
| `db:optimize-games`               | Add performance indices to the games database      |
| `db:export-games [type] [conn]`   | Export games DB: `sql`, `mysql`, or `pgsql` format |
| `zip`                             | Create a timestamped deployment zip of the project |

---

## Frontend Build Pipeline

Source files live in `lib/`. Output goes to `public/assets/`.

```
lib/
├── js/
│   ├── spa.js                   # Core SPA engine
│   └── extensions.js    # App-specific SPA hooks/extensions
└── tailwindcss/
    ├── input.css                # Tailwind entry (with @import, @layer, etc.)
    └── tailwind.config.js       # Tailwind configuration
```

**Output:**

```
public/assets/
├── css/app.css   # Compiled + minified Tailwind CSS
└── js/           # Bundled + minified JS (one file per lib/js/*.js entry)
```

---

## SPA Client (`spa.js`)

`spa.js` is the browser-side SPA engine. Key behaviours:

- Intercepts `[data-navigate]` link clicks and `fetch()`es with `X-SPA: true` header instead of a full page reload.
- Patches `#main-content` with the returned HTML from JSON response.
- Updates `<title>` from `response.title`.
- Dispatches `response.events` as `CustomEvent` on `window`.
- Wires component interactions: `data-click`, `data-change`, `data-model`, `data-input-debounce.*` on all `[data-component]` containers.
- Handles `data-url-sync` components — syncs state keys to URL query string without navigation.
- Handles redirect responses (`redirectUrl` key in JSON).

### SPA Config (`app/config/spa.php`)

```php
return [
    'show_progress' => true,    // Top progress bar during navigation
    'show_spinner'  => true,    // Loading spinner overlay
    'spinner_type'  => 'spin',  // 'spin' | 'pulse' | 'pulse-1' | 'pulse-2' | 'bars'
];
```

---

## Getting Started in a New Project

1. **Copy the framework skeleton** — `core/`, `bootstrap.php`, `public/`, `lib/`, `database/migrate.php`, `database/migrations/`, `konsole`.

2. **Set up `.env`** — copy `.env.example`, set `APP_KEY`, `APP_NAME`, `DB_*`.

3. **Create `app/config/database.php`** — define your named connections.

4. **Create `app/config/auth.php`** — define guards pointing to model functions.

5. **Write migrations** in `database/migrations/` using SQLite dialect, then run:

   ```bash
   php konsole migrate
   ```

   ```php
   // database/migrations/001_create_users.php
   db_exec("CREATE TABLE IF NOT EXISTS users (
       id INTEGER PRIMARY KEY AUTOINCREMENT,
       email TEXT NOT NULL UNIQUE,
       password TEXT NOT NULL,
       created_at DATETIME DEFAULT CURRENT_TIMESTAMP
   )");
   ```

6. **Create a model** in `app/models/user.php`:

   ```php
   function user_find_by_id(int $id): ?array {
       return model_find('users', $id);
   }
   function user_find_by_email(string $email): ?array {
       return model_find('users', $email, 'email');
   }
   ```

7. **Create page routes** in `routes/pages/`:

   ```php
   // routes/pages/index.php
   $layout = 'app';
   $seo = ['title' => 'Home'];
   ?>
   <h1>Welcome</h1>
   ```

8. **Create components** in `resources/components/`.

9. **Create a layout** in `resources/layouts/app.php` — ensure the main content area has `id="main-content"`.

10. **Point your web server** to `public/`. All requests must rewrite to `public/index.php`.

    Apache `.htaccess` (already provided in `public/`):

    ```apache
    RewriteEngine On
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [QSA,L]
    ```

11. **Build assets**:
    ```bash
    php konsole watch    # dev mode
    php konsole build    # production
    ```
