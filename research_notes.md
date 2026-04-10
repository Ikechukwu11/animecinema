# Procedural SPA & Native Mobile Architecture Reference

This document serves as the foundational reference detailing how the custom PHP SPA framework and NativePHP mobile bridge operate. It is explicitly designed entirely free of Object-Oriented magic (no classes, interfaces, or autoloader overhead), optimizing memory footprints for local persistent mobile execution.

---

## Part 1: How the PHP Framework Works (Flow & Engine)

The core web ecosystem relies on a lightweight, procedural, Livewire-like Server-Driven UI structure, driven by the `core/main` engine.

### 1. Bootstrapping & Routing
- **Entry Point (`public/index.php`)**: Manages session lifetimes and passes standard HTTP environment variables to `bootstrap.php`.
- **Environment Selection (`bootstrap.php`)**: Dynamically sets the operating engine (`spa` via `core/main` or `wire` via `core/wire`). It automatically caches and loads the procedural files using `load_dir()`.
- **Page Resolution (`router.php`)**: 
  - Iterates dynamically through the `/pages/` directory to match paths.
  - Sub-directories named with brackets (e.g. `[id]`) are parsed as dynamic properties injected straight into the global `$_GET` array.

### 2. Component System (`component.php`)
Every UI block is isolated gracefully into functional silos:
- **`{$name}_state()`**: Initial payload logic. Merges inputs bounds to `data-model` from incoming requests.
- **`{$name}_action_{$type}()`**: The Action mutator. It takes `array &$state` as a reference. This enables mutating component memory natively before the view re-renders. 
- **`{$name}_render()`**: Evaluates the state buffers to generate raw HTML out.

### 3. Action Trapping (The "Main" SPA Loop)
Unlike the centralized `/wire/update` logic, the **`core/main`** engine intercepts inputs seamlessly under the immediate URI.
- **Trigger**: The JavaScript layer detecting `data-click` or `data-submit` broadcasts a POST ping to the *exact same URL* with the header `HTTP_X_SPA_ACTION: true`.
- **Interception**: `router.php` traps the header, strips the JSON body request, and instantly diverts it off to `component_handle_action()`. 
- **Response**: The mutations run sequentially, `ob_start()` catches the updated component block, and streams a fresh JSON block back to the `spa.js` frontend layer.

### 4. DOM Morphing (`spa.js` & `wire.js`)
- The client receives the JSON output. 
- A custom functional diffing loop (`I(a, r)`) compares the incoming HTML nodes against the active client nodes.
- It morphs exact `ELEMENT_NODE` and `TEXT_NODE` changes natively. Crucially, because it replaces nodes surgically, focused inputs and dynamically updated states are totally preserved during DOM regeneration. 
- Global notifications are emitted via `spa_event()` and resolved in the console/alert layer without writing complex JS.

---

## Part 2: How the Native Mobile Part Supposedly Works

The mobile wrapper leverages a natively bootstrapped instance of a PHP 8.4 engine running locally inside Android OS over a Kotlin/C++ bridge.

### 1. Build and Scaffolding CLI (`m` & `k`)
The architecture leverages procedural task runners instead of NPM:
- **`php k build` / `watch`**: Rapidly fires parallel asynchronous watchers (`proc_open`) natively managing your `esbuild` interactions and `tailwindcssv3` compilers.
- **`php m install`**: Fetches the required NativePHP pre-compiled binaries from the cloud, injects `.so` C++ headers into `/lib/mobile/resources/android/app/src/main/jniLibs`, and recursively prepares your Android Manifest and App Names.
- **`php m build`**: Wraps the procedural web source safely into `laravel_bundle.zip` (ignoring unneeded files), drops it into the Android `assets/`, triggers `gradlew assembleDebug`, and allows direct testing by jumping Android intents via `adb`.

### 2. The Kotlin Environment (`LaravelEnvironment.kt`)
On Android Application Boot:
- Extract arrays unspool `laravel_bundle.zip` from your bundled `.apk` out into an isolated private internal `persisted_data` directory.
- Dissects the `.env` settings to isolate `NATIVEPHP_START_URL`.
- Creates specialized storage, log, and caches strictly allocated with Android POSIX permissions.

### 3. The Kotlin <-> C++ Bridge (`PHPBridge.kt` & `php_bridge.c`)
- **HTTP Proxy via WebView**: Any page interaction or fetch requests fired in your `spa.js` natively trigger the Kotlin `PHPWebViewClient.kt` interception point.
- **JNI Translation (`PHPBridge.kt`)**: The JVM strips incoming headers/payloads arrays, passing strings to bindings handled internally by native JNI calls (`external fun nativeHandleRequest...`).
- **PHP Engine Evaluation (`php_bridge.c`)**:
  - Contains heavily shielded `zend_eval_string()` instances tied to the embedded thread lifecycle.
  - **The Hook Update**: The bridge ignores old object-oriented Laravel endpoints entirely. Instead, it utilizes `native_persistent_dispatch()` found within `bootstrap_mobile.php`.
  - The local persistent thread runs the Procedural `router_dispatch($_SERVER)` sequentially and echoes standard HTTP status/header texts exactly as a SAPI proxy would, completely tricking the JVM into thinking an external, full-scaled web server serviced the request!
