# AnimeCinema Android — Improvement Roadmap

> Based on full audit of the current Kotlin + PHP native bridge architecture.

---

## 🗺️ Where We Are Right Now

Your architecture is already surprisingly advanced for a PHP-backed native app:

| Layer                       | Status                                              |
| --------------------------- | --------------------------------------------------- |
| Jetpack Compose UI shell    | ✅ Active — `MainScreen`, `Scaffold`, `ModalDrawer` |
| Native BottomNav (Compose)  | ✅ Driven by PHP JSON response                      |
| Native TopBar (Compose)     | ✅ Driven by PHP JSON response                      |
| Native FAB (Compose)        | ✅ Driven by PHP JSON response                      |
| Native SideDrawer (Compose) | ✅ Driven by PHP JSON response                      |
| Splash Screen (Compose)     | ✅ Exists — basic black box + drawable fallback     |
| WebView (content rendering) | ✅ Still the primary content layer                  |
| PHP Bridge (JNI/C)          | ✅ Persistent runtime via `PHPBridge.kt`            |
| `NativeUIState` singleton   | ✅ Reactive Compose state (`mutableStateOf`)        |
| Theme sync (dark/light)     | ✅ Cookie ↔ Compose bidirectional                   |

---

## 1. 🎬 Animated Splash Screen — Upgrade Now

**Current state**: Basic `SplashScreen()` composable shows a static drawable or "Loading…" text. Fades out with `tween(300)` when `showSplash = false`.

**What to build**:

### Option A — Compose Animated Splash (Recommended, already in place)

Upgrade the existing `SplashScreen()` composable to use Compose animations:

```kotlin
@Composable
private fun SplashScreen() {
    // Lottie animation OR custom Compose animation
    var logoVisible by remember { mutableStateOf(false) }

    LaunchedEffect(Unit) {
        delay(100)
        logoVisible = true
    }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(Brush.verticalGradient(
                listOf(Color(0xFF0D0D0D), Color(0xFF1A0A2E))
            )),
        contentAlignment = Alignment.Center
    ) {
        AnimatedVisibility(
            visible = logoVisible,
            enter = scaleIn(
                initialScale = 0.6f,
                animationSpec = spring(dampingRatio = Spring.DampingRatioMediumBouncy)
            ) + fadeIn(tween(600))
        ) {
            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                Image(
                    painter = painterResource(R.drawable.splash_logo),
                    modifier = Modifier.size(120.dp)
                )
                Spacer(Modifier.height(16.dp))
                Text("AnimeCinema", style = MaterialTheme.typography.headlineMedium, color = Color.White)
            }
        }
    }
}
```

### Option B — Android 12+ Native SplashScreen API

Use `androidx.core:core-splashscreen` — a one-line install that shows before `setContent` is even called (true OS-level splash):

```kotlin
// In build.gradle.kts
implementation("androidx.core:core-splashscreen:1.0.1")

// In themes.xml
<style name="Theme.AndroidPHP.Splash" parent="Theme.SplashScreen">
    <item name="windowSplashScreenBackground">@color/splash_bg</item>
    <item name="windowSplashScreenAnimatedIcon">@drawable/splash_logo</item>
    <item name="postSplashScreenTheme">@style/Theme.AndroidPHP</item>
</style>

// In MainActivity.onCreate — BEFORE super.onCreate
installSplashScreen().setKeepOnScreenCondition { showSplash }
```

> [!TIP]  
> **Best approach**: Use **both**. The Android 12+ Splash API shows instantly (before PHP boot), then your Compose branded screen appears while PHP initializes. The `showSplash = false` triggers removal of both.

---

## 2. 🧩 Expanding Native Jetpack Compose UI

You already have the pipeline working: PHP outputs JSON → `AndroidBridge.updateUI()` → `NativeUIState` → Compose recomposes.

**The key insight**: Every Compose component you add means less HTML that needs to render in WebView.

### Native Components You Can Add Today (PHP drives them)

#### A. Native Loading / Progress Indicator

Replace the WebView's HTML loading spinner with a real native one:

```kotlin
// In NativeUIState.kt — add loading state
private val _isLoading = mutableStateOf(false)
val isLoading: State<Boolean> = _isLoading
fun setLoading(loading: Boolean) { _isLoading.value = loading }

// In WebViewManager.kt — hook into page loading
override fun onPageStarted(...) { NativeUIState.setLoading(true) }
override fun onPageFinished(...) { NativeUIState.setLoading(false) }

// In MainScreen — overlay the LinearProgressIndicator
if (isLoading) {
    LinearProgressIndicator(
        modifier = Modifier.fillMaxWidth().align(Alignment.TopCenter).zIndex(10f),
        color = MaterialTheme.colorScheme.primary
    )
}
```

#### B. Native Snackbar / Toast

Add a PHP-controllable native snackbar instead of HTML toasts:

```php
// PHP: native_snackbar("Saved to watchlist!", "success")
// → AndroidBridge.showSnackbar(message, type)
```

```kotlin
// In NativeUIState.kt
data class SnackbarEvent(val message: String, val type: String, val id: Long = System.currentTimeMillis())
private val _pendingSnackbar = mutableStateOf<SnackbarEvent?>(null)

// In MainScreen — add SnackbarHost to Scaffold
val snackbarHostState = remember { SnackbarHostState() }
LaunchedEffect(pendingSnackbar) {
    pendingSnackbar?.let { snackbarHostState.showSnackbar(it.message) }
}
```

#### C. Native Modal / Bottom Sheet

For popovers like "Add to watchlist", PHP sends a native bottom sheet descriptor:

```kotlin
data class BottomSheetData(
    val title: String,
    val items: List<BottomSheetItem>
)

// ModalBottomSheet composable reads from NativeUIState.bottomSheetData
```

#### D. Native Video Player Controls

Since AnimeCinema shows anime, a native `ExoPlayer` overlay composable (controllable from PHP) would be a massive UX win for your video pages.

---

## 3. 🌐 Migrating OUT of WebView — The Realistic Path

> [!IMPORTANT]
> **Full WebView elimination is not realistic for your architecture** — PHP generates HTML. The question is: how much surface area can we strip from WebView?

### The Hybrid Migration Strategy (Recommended)

Think of it as a spectrum. You're already at ~30% native. Here's the path forward:

```
[Current]               [Achievable Now]              [Long-term]
──────────────────────────────────────────────────────────────────▶
WebView 80% + Native   WebView 50% + Native          WebView 10% +
chrome 20%             components 50%                Native screens 90%
```

### Level 1 — Already Done ✅

- TopBar, BottomNav, FAB, SideDrawer are fully native Compose

### Level 2 — Port "Frame" pages to Compose

Pages that are mostly chrome (login, settings, profile) can be written in Compose directly. PHP returns JSON data, Compose renders:

```kotlin
// Instead of: webView.loadUrl("http://127.0.0.1/settings")
// PHP returns: { "type": "settings_page", "data": { "theme": "dark", "username": "..." } }
// Compose renders it natively
```

Add a new page type system to `NativeUIState`:

```kotlin
sealed class NativePageResult {
    object UseWebView : NativePageResult()        // default — shows WebView
    data class NativePage(val type: String, val data: JsonElement) : NativePageResult()
}
```

PHP can signal in the response header or JSON body:

```php
// In any PHP page
native_page('settings_page', ['theme' => 'dark', 'username' => 'ikee']);
// Kotlin reads X-Native-Page header, routes to Compose instead of WebView
```

### Level 3 — Native Navigation Graph (Advanced)

Replace `webView.loadUrl()` with a proper Compose Navigation graph:

```kotlin
// Map PHP routes → Compose destinations
val nativeRoutes = mapOf(
    "/settings" to "settings_screen",
    "/profile"  to "profile_screen",
    "/login"    to "login_screen"
)
```

When `PHPWebViewClient` intercepts a navigation:

1. Check if route has a native equivalent
2. If yes → navigate to Compose screen (skip WebView entirely)
3. If no → let WebView handle it as normal

---

## 4. 🔧 Other High-Impact Improvements

### A. Predictive Back Gesture (Android 13+)

```kotlin
// Replace current back handler with predictive gesture support
val onBackPressedCallback = object : OnBackPressedCallback(true) {
    override fun handleOnBackProgressed(backEvent: BackEventCompat) {
        // Animate WebView scale/position as user swipes back
    }
    override fun handleOnBackPressed() { ... }
}
```

### B. PHP Composable "Directive" System

Instead of `AndroidBridge.updateUI()` only on page load, let PHP push native UI updates mid-session:

```php
// PHP can call this from any action/response
native_push('snackbar', ['message' => 'Episode added!', 'type' => 'success']);
native_push('badge',    ['id' => 'watchlist', 'count' => 5]);
native_push('navigate', ['url' => '/home', 'screen' => 'native']);
```

The `NativeActionCoordinator` already has event dispatch infrastructure — we just extend it.

### C. Native Image Loading (Coil)

Replace `<img>` tags in WebView with native Compose `AsyncImage` for cover art:

```kotlin
// Add to build.gradle.kts
implementation("io.coil-kt.coil3:coil-compose:3.1.0")

// PHP sends image URLs in JSON → Compose renders natively
AsyncImage(model = coverUrl, contentDescription = animeName)
```

This is a massive performance win — WebView image loading is notoriously slow.

### D. Offline / Cache Layer

Add a native `OkHttp` cache in front of PHP bridge requests:

```kotlin
// In PHPRequest.kt — add response caching
// Cache anime list/detail pages for 5 minutes locally
```

---

## 5. 🎯 Recommended Implementation Order

| Priority | Task                                         | Effort | Impact                   |
| -------- | -------------------------------------------- | ------ | ------------------------ |
| 🔴 **1** | Animated splash (Compose + SplashScreen API) | 2h     | 🔥 First impression      |
| 🔴 **2** | Native loading progress bar in Scaffold      | 1h     | 🔥 Perceived performance |
| 🟡 **3** | Native Snackbar system (PHP-driven)          | 3h     | ⚡ Replaces HTML toasts  |
| 🟡 **4** | Lottie/animated logo in splash               | 2h     | ✨ Polish                |
| 🟡 **5** | Native BottomSheet (PHP-driven)              | 4h     | 🧩 Big UX upgrade        |
| 🟢 **6** | Native Settings screen in Compose            | 1 day  | 🚀 WebView reduction     |
| 🟢 **7** | `X-Native-Page` header routing system        | 1 day  | 🚀 Migration gateway     |
| 🔵 **8** | Coil image loading for thumbnails            | 3h     | ⚡ Performance           |
| 🔵 **9** | Predictive back gesture                      | 2h     | ✨ Polish                |

---

## 🧠 Key Architectural Truth

> WebView is **not your enemy** — it's what makes PHP rendering possible without rewriting everything in Kotlin.  
> The goal is to push **all chrome and system UI** to Compose, and let WebView handle only the **content body** that PHP generates.  
> Your `NativeUIState` + `AndroidBridge.updateUI()` pattern is exactly the right abstraction for this.

The ideal end-state is: **WebView renders only the main content area** (anime grids, video pages, detail pages). Everything else — navigation, headers, overlays, toasts, modals — is native Compose driven by PHP JSON.
