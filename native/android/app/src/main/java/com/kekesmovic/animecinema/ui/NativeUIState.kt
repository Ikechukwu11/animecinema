package com.kekesmovic.animecinema.ui

import android.content.Context
import android.util.Log
import android.webkit.CookieManager
import androidx.compose.material3.DrawerState
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.State
import com.kekesmovic.animecinema.utils.CoreStorage
import com.kekesmovic.animecinema.utils.NativeActionCoordinator
import com.google.gson.JsonParser
import kotlinx.coroutines.CoroutineScope
import org.json.JSONArray
import org.json.JSONObject
import com.google.gson.JsonObject

/**
 * Singleton to manage NativeUI state from Laravel responses
 */
object NativeUIState {
    private const val TAG = "NativeUIState"
    private const val KEY_THEME_CONFIG = "com.kekesmovic.animecinema_theme_config"
    
    private var applicationContext: Context? = null
    
    // Dynamic brand colors synced from backend
    private val _themeConfig = mutableStateOf<Map<String, Any>>(emptyMap())

    private val _components = mutableStateOf<List<NativeComponent>>(emptyList())
    val components: State<List<NativeComponent>> = _components

    private val _bottomNavData = mutableStateOf<BottomNavData?>(null)
    val bottomNavData: State<BottomNavData?> = _bottomNavData

    private val _sideNavData = mutableStateOf<SideNavData?>(null)
    val sideNavData: State<SideNavData?> = _sideNavData

    private val _fabData = mutableStateOf<FabData?>(null)
    val fabData: State<FabData?> = _fabData

    private val _topBarData = mutableStateOf<TopBarData?>(null)
    val topBarData: State<TopBarData?> = _topBarData

    private val _statusBarData = mutableStateOf<StatusBarData?>(null)
    val statusBarData: State<StatusBarData?> = _statusBarData

    // Master theme state (Source of Truth)
    private val _masterTheme = mutableStateOf("dark")
    val masterTheme: State<String> = _masterTheme

    // Keyboard visibility state - used to hide bottom nav when keyboard is open
    private val _isKeyboardVisible = mutableStateOf(false)
    val isKeyboardVisible: State<Boolean> = _isKeyboardVisible

    // Drawer state for side nav - accessible globally to open/close drawer
    var drawerState: DrawerState? = null
    var drawerScope: CoroutineScope? = null

    /**
     * Initial boot synchronization
     */
    fun init(context: Context) {
        this.applicationContext = context.applicationContext
        val savedTheme = CoreStorage.getTheme(context)
        _masterTheme.value = savedTheme
        Log.d(TAG, "🚀 Native UI State initialized with theme: $savedTheme")
        
        // Load persisted theme configuration if available
        CoreStorage.getThemeConfig(context)?.let { configJson ->
            try {
                val root = JsonParser.parseString(configJson).asJsonObject
                val map = mutableMapOf<String, Any>()
                if (root.has("dark")) map["dark"] = root.getAsJsonObject("dark")
                if (root.has("light")) map["light"] = root.getAsJsonObject("light")
                if (map.isNotEmpty()) {
                    _themeConfig.value = map
                    Log.d(TAG, "🎨 Persisted theme configuration loaded")
                }
            } catch (e: Exception) {
                Log.e(TAG, "Failed to load persisted theme config: ${e.message}")
            }
        }

        // Ensure webview cookies match our master theme on boot
        syncToCookies(context, null)
    }

    /**
     * Update keyboard visibility state
     */
    fun setKeyboardVisible(visible: Boolean) {
        _isKeyboardVisible.value = visible
    }

    /**
     * Update UI state from Edge component data (JSON string or parsed object)
     */
    fun updateFromJson(json: Any?) {
        if (json == null) {
            Log.d(TAG, "No Native UI data in response")
            clearAll()
            return
        }

        // Extract components and theme configuration from the root object
        var parsedComponents: List<NativeComponent>? = null
        var themeConfig: Map<String, Any> = emptyMap()

        when (json) {
            is String -> {
                if (json.isBlank()) {
                    clearAll()
                    return
                }
                Log.d(TAG, "Parsing Native UI JSON string")
                val root = try { JsonParser.parseString(json).asJsonObject } catch(e: Exception) { null }
                if (root != null) {
                    if (root.has("components")) {
                        parsedComponents = NativeUIParser.parseFromObject(root.get("components"))
                    }
                    if (root.has("theme_config")) {
                        val configObj = root.get("theme_config")
                        if (!configObj.isJsonNull) {
                            val map = mutableMapOf<String, Any>()
                            val dark = configObj.asJsonObject.getAsJsonObject("dark")
                            val light = configObj.asJsonObject.getAsJsonObject("light")
                            if (dark != null) map["dark"] = dark
                            if (light != null) map["light"] = light
                            themeConfig = map
                        }
                    }
                } else {
                    // Try parsing as raw array
                    parsedComponents = NativeUIParser.parse(json)
                }
            }
            is JSONObject -> {
                Log.d(TAG, "Parsing Native UI from JSONObject wrapper")
                if (json.has("components")) {
                    parsedComponents = NativeUIParser.parseFromObject(json.get("components"))
                }
                if (json.has("theme_config")) {
                    val themeConfigObj = json.optJSONObject("theme_config")
                    if (themeConfigObj != null) {
                        val map = mutableMapOf<String, Any>()
                        val dark = themeConfigObj.optJSONObject("dark")
                        val light = themeConfigObj.optJSONObject("light")
                        if (dark != null) map["dark"] = dark
                        if (light != null) map["light"] = light
                        themeConfig = map
                    }
                }
            }
            is com.google.gson.JsonObject -> {
                Log.d(TAG, "Parsing Native UI from GSON JsonObject")
                if (json.has("components")) {
                    parsedComponents = NativeUIParser.parseFromObject(json.get("components"))
                }
                if (json.has("theme_config")) {
                    val configObj = json.get("theme_config")
                    if (configObj != null && !configObj.isJsonNull) {
                        val map = mutableMapOf<String, Any>()
                        val dark = configObj.asJsonObject.getAsJsonObject("dark")
                        val light = configObj.asJsonObject.getAsJsonObject("light")
                        if (dark != null) map["dark"] = dark
                        if (light != null) map["light"] = light
                        themeConfig = map
                    }
                }
            }
            else -> {
                Log.d(TAG, "Parsing Native UI from unknown object type: ${json?.javaClass?.name}")
                // As a fallback, try to parse the object itself as a component list
                val fallback = NativeUIParser.parseFromObject(json)
                if (fallback.isNotEmpty()) parsedComponents = fallback
            }
        }

        // Apply Component Updates only if present
        if (parsedComponents != null) {
            _components.value = parsedComponents
            
            // Extract UI components
            _bottomNavData.value = parsedComponents.firstOrNull { it.type == "bottom_nav" }?.let { 
                NativeUIParser.parseBottomNavData(it.data) 
            }
            
            _sideNavData.value = parsedComponents.firstOrNull { it.type == "side_nav" }?.let { 
                NativeUIParser.parseSideNavData(it.data) 
            }
            
            _fabData.value = parsedComponents.firstOrNull { it.type == "fab" }?.let { 
                NativeUIParser.parseFabData(it.data) 
            }
            
            _topBarData.value = parsedComponents.firstOrNull { it.type == "top_bar" }?.let { 
                NativeUIParser.parseTopBarData(it.data) 
            }

            // Extract Status Bar
            parsedComponents.firstOrNull { it.type == "status_bar" }?.let { statusBar ->
                val data = NativeUIParser.parseStatusBarData(statusBar.data)
                val effectiveStyle = if (data?.style == "auto") {
                    if (_masterTheme.value == "dark") "light" else "dark"
                } else {
                    data?.style
                }
                _statusBarData.value = data?.copy(style = effectiveStyle)
            }
        }

        // Update theme config if provided (ADDITIVE update to prevent loss)
        if (themeConfig.isNotEmpty()) {
            val mergedConfig = _themeConfig.value.toMutableMap()
            mergedConfig.putAll(themeConfig)
            _themeConfig.value = mergedConfig
            
            try {
                val persistObj = JsonObject()
                mergedConfig.forEach { (key, value) ->
                    if (value is JsonObject) persistObj.add(key, value)
                    else if (value is JSONObject) persistObj.add(key, JsonParser.parseString(value.toString()))
                }
                applicationContext?.let { ctx ->
                    CoreStorage.setThemeConfig(ctx, persistObj.toString())
                }
            } catch (e: Exception) {
                Log.e(TAG, "Failed to persist theme config: ${e.message}")
            }
            Log.d(TAG, "🎨 Theme configuration updated and persisted")
        }
    }

    /**
     * Toggle the theme natively with immediate feedback and cookie sync
     */
    fun toggleTheme(context: Context, url: String? = null, overrideBg: String? = null) {
        val nextTheme = if (_masterTheme.value == "dark") "light" else "dark"
        _masterTheme.value = nextTheme
        
        Log.d(TAG, "🌓 Toggling theme to: $nextTheme (OverrideBg: $overrideBg)")
        
        CoreStorage.setTheme(context, nextTheme)
        syncToCookies(context, url)
        val bgColor = updateOptimisticTheme(nextTheme, overrideBg)
        
        val payload = JSONObject().apply { 
            put("theme", nextTheme) 
            put("bg", bgColor ?: "") 
        }
        dispatchEvent(context as androidx.fragment.app.FragmentActivity, "theme:changed", payload.toString())
    }

    /**
     * Synchronize the current theme to the WebView cookie store
     */
    private fun syncToCookies(context: Context, url: String?) {
        val theme = _masterTheme.value
        val targetUrl = url ?: "http://localhost" 
        CookieManager.getInstance().apply {
            setCookie(targetUrl, "theme=$theme; path=/")
            flush()
        }
        Log.d(TAG, "🍪 Synced '$theme' theme to CookieManager for $targetUrl")
    }

    private fun updateOptimisticTheme(theme: String, overrideBg: String? = null): String? {
        val config = _themeConfig.value
        val themeConfig = if (theme == "dark") config["dark"] else config["light"]
        
        var themeColor: String? = overrideBg
        var statusBarStyle: String? = null

        when (themeConfig) {
            is JSONObject -> {
                if (themeColor == null) themeColor = themeConfig.optString("color", null)
                statusBarStyle = themeConfig.optString("status_bar_style", null)
            }
            is JsonObject -> {
                if (themeColor == null) themeColor = themeConfig.get("color")?.asString
                statusBarStyle = themeConfig.get("status_bar_style")?.asString
            }
        }
        
        val finalThemeColor = themeColor ?: getColorsForTheme(theme).first
        val finalStatusBarStyle = statusBarStyle ?: (if (theme == "dark") "light" else "dark")

        _statusBarData.value = _statusBarData.value?.copy(
            style = finalStatusBarStyle,
            color = finalThemeColor
        ) ?: StatusBarData(finalThemeColor, finalStatusBarStyle)
        
        _topBarData.value = _topBarData.value?.let { currentTopBar ->
             val updatedChildren = currentTopBar.children?.map { child ->
                 if (child.data.id == "theme_toggle_btn") {
                     val oppositeTheme = if (theme == "dark") "light" else "dark"
                     val oppositeColor = (if (oppositeTheme == "dark") _themeConfig.value["dark"] else _themeConfig.value["light"])?.let { config ->
                         when (config) {
                             is JSONObject -> config.optString("color", getColorsForTheme(oppositeTheme).first)
                             is JsonObject -> config.get("color")?.asString ?: getColorsForTheme(oppositeTheme).first
                             else -> getColorsForTheme(oppositeTheme).first
                         }
                     } ?: getColorsForTheme(oppositeTheme).first

                     val nextPayload = JsonObject().apply {
                         addProperty("bg", oppositeColor ?: "")
                     }

                     child.copy(data = child.data.copy(
                         icon = if (theme == "dark") "light_mode" else "dark_mode",
                         payload = nextPayload
                     ))
                 } else child
             }
             currentTopBar.copy(children = updatedChildren, backgroundColor = finalThemeColor)
        }
        
        return finalThemeColor
    }

    private fun getColorsForTheme(theme: String): Pair<String?, String?> = Pair(null, null)

    private fun dispatchEvent(activity: androidx.fragment.app.FragmentActivity, event: String, payloadJson: String) {
        NativeActionCoordinator.dispatchEvent(activity, event, payloadJson)
    }

    fun setBottomNavActiveOptimistic(url: String) {
        _bottomNavData.value = _bottomNavData.value?.let { current ->
            current.copy(children = current.children?.map { child ->
                child.copy(data = child.data.copy(active = child.data.url == url))
            })
        }
    }

    fun clearAll() {
        _components.value = emptyList()
        _bottomNavData.value = null
        _sideNavData.value = null
        _fabData.value = null
        _topBarData.value = null
        _statusBarData.value = null
    }

    fun hasBottomNav(): Boolean = _bottomNavData.value?.children?.isNotEmpty() == true
    fun hasSideNav(): Boolean = _sideNavData.value?.children?.isNotEmpty() == true
    fun hasFab(): Boolean = _fabData.value != null
}
