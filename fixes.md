# NativePHP Procedural Engine & Bridge Fixes

The following document outlines the critical modifications made to stabilize the NativePHP mobile architecture for the purely procedural `lite` framework. The core overarching problem was that routing traditional PHP requests directly through a continuous C-embedded JNI loop completely bypasses normal Apache/Nginx web server initializations, leading to severe environment variable and session memory loss.

## File Breakdown & Patches

### 1. `core/native/persistent.php` & `bootstrap_native.php`

- **Issue 1:** Sessions continuously regenerating on every page tap.
- **Issue 2:** URL query parameters (`?id=5`) completely empty or ignored inside the app.
- **Reason:** Because Android executes PHP code locally via `php_execute_script` inside a C-thread, the script bypasses PHP's native SAPI `RINIT` (Request Initialization). This meant PHP failed to automatically parse CGI environment variables (like `HTTP_COOKIE` or `QUERY_STRING`) into its superglobals, leaving `$_COOKIE`, `$_GET`, and `$_REQUEST` entirely barren.
- **Fixes Applied:**
  - **Global Mappings:** Injected an interceptor straight to the top of both files that violently extracts `getenv('HTTP_COOKIE')` and `getenv('QUERY_STRING')`, applies parsing algorithms (`parse_str` / `explode`), and structurally locks them into `$_COOKIE`, `$_GET`, and `$_REQUEST` before any framework code runs.
  - **Session Persistence:** Manually mapped the extracted Android `PHPSESSID` string straight into `session_id($_COOKIE[$sname])` prior to invoking `session_start()`.
  - **File Locking:** Included a `session_write_close()` hook at the final EOF so PHP unlocks the persistence file cleanly before shutting down the Android request hook.
  - **Header Output:** Rearranged the `header_remove()` mechanism to execute strictly before echoing mocked TCP response strings to eliminate "Headers already sent" warnings.

### 2. `lib/mobile/resources/android/app/src/main/cpp/php_bridge.c`

- **Issue:** Application fatal crashing (SIGSEGV) during login, combined with total Android cookie loss (`Set-Cookie` tracking).
- **Reason:** The `php_embed` module initialization was actively overriding PHP's internal mechanics with `sapi_module.header_handler = android_header_handler`. This C-bridge hijack prevented `Set-Cookie` outputs from being stored in SAPI's `headers_list()`. Later down the line, attempting to invoke `header_remove()` in PHP triggered a catastrophic null-pointer memory dereference.
- **Fixes Applied:**
  - **Removed SAPI Hijack:** Completely deleted the assignment of `android_header_handler` across all boot methodologies, allowing standard SAPI queues to securely harbor the cookies so `bootstrap_native.php` could safely dump them back into Kotlin.

### 3. `lib/mobile/resources/android/app/src/main/java/com/nativephp/mobile/bridge/PHPBridge.kt`

- **Issue:** Navigating within the application caused a total white screen dumping raw JSON code payload instead of morphing HTML.
- **Reason:** The Single Page Application (SPA) mechanism uses C-OS environment strings like `HTTP_X_SPA=true`. However, because `nativeSetEnv` leverages C threads that persist over several Android intent lifecycles, subsequent clicks inherently inherited the leftover `true` toggle, falsely making PHP think it was permanently answering AJAX events forever.
- **Fixes Applied:**
  - **Environment Scrubbing:** Updated `handleLaravelRequest` to explicitly loop through and wipe `HTTP_X_SPA` and `HTTP_X_SPA_ACTION` to empty values millisecond prior to the worker bootstrapping the newest PHP process constraint.
  - **Header Trusting:** Implemented payload checks verifying if a raw output strictly matched `HTTP/`. When verified, the Kotlin parser trusts the pre-formatted headers injected by `persistent.php` completely instead of improperly padding them.

### 4. `bootstrap_mobile.php` & `bootstrap.php`

- **Issue:** Decoupling NativePHP from heavy dependency graphs (Laravel extraction).
- **Reason:** The mobile runtime required an extremely lightweight execution footprint devoid of `use Illuminate\...` classes.
- **Fixes Applied:**
  - Clean runtime isolation pathways configured so `bootstrap_mobile.php` can effectively verify `SESSION_SAVE_PATH` properties and spawn the infinite procedural loops without ever accidentally traversing up to object-oriented kernels.
 
### 5. `lib/plugins/location/android/LocationFunctions.kt`

- **Issue:** Location plugin returned mock `0.0, 0.0` data and had a Kotlin type mismatch.
- **Reason:** The initial implementation was a stub, and Kotlin 1.9+ enforced stricter null-checks on parameters passed to `dispatchEvent`.
- **Fixes Applied:**
  - **Real GPS Integration:** Refactored `LocationCoordinatorFragment` to use `FusedLocationProviderClient` for fresh, high-accuracy GPS fixes.
  - **Dependency Automation:** Added `play-services-location` to `plugin.json`. Updated the `m` CLI (`core/native/m/plugins.php`) to automatically inject this into the Android `build.gradle.kts`.
  - **Type Safety:** Updated `checkPermissions` to handle nullable event strings with an Elvis operator fallback.

### 6. Dynamic Status Bar Restoration (Edge-to-Edge)

- **Issue:** Standard `statusBarColor` is ignored on Android 15+ due to enforced edge-to-edge transparency, leaving the status bar "stuck" or unreadable.
- **Fixes Applied:**
  - **Simulated Background:** Added a Compose `Spacer` in `MainActivity.kt` that tracks the `WindowInsets.statusBars` height and applies a dynamic color from `NativeUIState`.
  - **Dynamic Icon Styling:** Updated `configureStatusBar()` to observe `NativeUIState` and toggle icon contrast (Light/Dark) via `WindowInsetsControllerCompat` in real-time.
  - **TopBar Coordination:** Adjusted `NativeTopBar.kt` to use `windowInsets = WindowInsets.statusBars` so its background color perfectly unified with the status bar area.
