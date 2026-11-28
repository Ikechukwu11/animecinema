# Framework & Web Application

This is a custom procedural PHP framework heavily inspired by modern component-based JavaScript frameworks (like Next.js) and PHP tools like Laravel Livewire. It brings reactivity, component encapsulation, and Single Page Application (SPA) architecture to plain, class-less PHP.

For the complete technical reference, see **[framework.md](framework.md)**.

---

## Core Philosophy

1. **Purely Procedural:** No Object-Oriented Programming (classes). Everything is based on pure functions and data structures (arrays).
2. **Zero External Dependencies:** No Composer packages or external libraries required. PHP >= 8.1 + PDO only.
3. **Component-Driven Reusability:** Views are built using interactive, reusable PHP components (SDUI pattern).

---

## Architecture

### 1. File-Based Routing

Like Next.js, URLs automatically map to PHP files in `routes/pages/` and `routes/api/`.

- `/` → `routes/pages/index.php`
- `/users/123` → `routes/pages/users/[id].php`
- `/api/game` → `routes/api/game.php`

### 2. Livewire-style Interactive Components

Located in `resources/components/`. Each component is a set of procedural functions:

- `[name]_state(array $props)`: Defines initial state from props.
- `[name]_skeleton(array $state)`: Returns the lazy-loading placeholder HTML.
- `[name]_render(array $state)`: Returns the main component HTML.
- `[name]_action_[actionName](array &$state, ...$args)`: Mutates state in response to frontend interactions.

### 3. Native JSX Parser Engine

The framework parses view files for pseudo-JSX syntax via a tokenizer (no `eval()`). The page renderer automatically runs `jsx_parse()` on all output, so you can use `<component_name />` syntax natively inside PHP page files.

- Example: `<component_name prop="value" :dynamic="$var" />`
- Supports nested components, lazy loading (`lazy="true"`), and children slots.

### 4. SPA Navigation

When navigating or triggering actions, the frontend sends requests with `X-SPA: true` or `X-SPA-ACTION: true` headers. The framework intercepts these and returns JSON (HTML snippets and state updates) instead of full page reloads.

### 5. Dependency Management

Dependencies (Models, Actions, Helpers) are loaded strictly on-demand using `load_files(['path/to/file.php'])`. App helpers are the only things auto-loaded at boot via `load_recursive()`.

### 6. Dynamic Multi-Guard Authentication

Supports both **session-based auth** (`core/auth.php`) for web pages and **API token auth** (`core/api.php`) for mobile/headless clients.

- Guards (e.g. `user`, `admin`, `staff`) are defined in `app/config/auth.php`.
- API supports JWT (HS256) and opaque tokens, with guard type embedded in each.
- Unified resolver `api_get_current_user()` auto-detects token type from `Authorization` header.

### 7. Multi-Driver Cache

`cache_remember()` provides a unified caching API over file, database, or Redis backends, configurable per-environment via `CACHE_DRIVER` in `.env`.

---

## Directory Structure

- `app/`: Application domain logic.
  - `models/`: Database interaction functions.
  - `actions/`: Business logic and component action handlers.
  - `helpers/`: Global utility functions (auto-loaded at boot).
  - `config/`: Configuration files (`auth.php`, `database.php`, `cache.php`, `spa.php`).
- `core/`: The framework engine (Router, DB, JSX parser, View engine, Auth, API, Cache, Events, CORS).
- `public/`: Web root (`index.php` and compiled static assets).
- `routes/`: File-based routing (`pages/` and `api/`).
- `resources/`: View layouts (`layouts/`) and interactive components (`components/`).
- `lib/`: Frontend source (`js/` SPA engine, `tailwindcss/` styles).
- `database/`: Migration runner and migration files.
- `storage/`: Logs and file cache.

---

## Getting Started

1. Copy the framework skeleton (`core/`, `bootstrap.php`, `public/`, `lib/`, `database/`, `konsole`).
2. Set up your `.env` file with `APP_KEY`, `APP_NAME`, `DB_*` variables.
3. Define database connections in `app/config/database.php`.
4. Define authentication guards in `app/config/auth.php`.
5. Run migrations: `php konsole migrate`
6. Point your web server (Apache/Nginx) to the `public/` directory.
7. Build frontend assets: `php konsole watch` (dev) or `php konsole build` (production).
8. Access the app in your browser. Use `/api_tester` to simulate headless API requests.

See **[framework.md](framework.md)** for the complete API reference.
