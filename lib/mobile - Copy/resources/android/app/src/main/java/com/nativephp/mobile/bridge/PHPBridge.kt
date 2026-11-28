@file:Suppress("DEPRECATION")

package com.nativephp.mobile.bridge

import android.content.Context
import android.util.Log
import android.webkit.CookieManager
import org.json.JSONObject
import java.util.concurrent.ConcurrentHashMap
import com.nativephp.mobile.network.PHPRequest
import com.nativephp.mobile.security.LaravelCookieStore

class PHPBridge(private val context: Context) {
    private val postDataByPath = ConcurrentHashMap<String, java.util.concurrent.ConcurrentLinkedQueue<String>>()
    private val requestDataMap = ConcurrentHashMap<String, String>()
    private val phpExecutor = java.util.concurrent.Executors.newSingleThreadExecutor()

    private val nativePhpScript: String
        get() = "${getLaravelPath()}/public/index.php"

    private val persistentBootstrapScript: String
        get() = "${getLaravelPath()}/bootstrap_mobile.php"

    private val workerBootstrapScript: String
        get() = "${getLaravelPath()}/public/index.php"

    external fun nativeExecuteScript(filename: String): String
    external fun nativeSetEnv(name: String, value: String, overwrite: Int): Int
    external fun runArtisanCommand(command: String): String
    external fun initialize()
    external fun setRequestInfo(method: String, uri: String, postData: String?)
    external fun getLaravelPublicPath(): String
    external fun getLaravelRootPath(): String
    external fun shutdown()
    external fun nativeRuntimeInit()
    external fun nativeRuntimeShutdown()
    external fun nativeHandleRequest(
        method: String,
        uri: String,
        postData: String?,
        scriptPath: String
    ): String
    external fun nativeHandleRequestOnce(
        method: String,
        uri: String,
        postData: String?,
        scriptPath: String
    ): String

    // Persistent runtime JNI methods
    external fun nativePersistentBoot(bootstrapPath: String): Int
    external fun nativePersistentDispatch(
        method: String,
        uri: String,
        postData: String?,
        scriptPath: String
    ): String
    external fun nativePersistentArtisan(command: String): String
    external fun nativePersistentShutdown()

    // Worker (background queue) JNI methods — runs on a separate thread with its own TSRM context
    external fun nativeWorkerBoot(bootstrapPath: String): Int
    external fun nativeWorkerArtisan(command: String): String
    external fun nativeWorkerShutdown()
    external fun nativeSanitizeHeaders()

    // Ephemeral runtime JNI methods — generic background TSRM context for plugin use
    external fun nativeEphemeralBoot(bootstrapPath: String): Int
    external fun nativeEphemeralArtisan(command: String): String
    external fun nativeEphemeralShutdown()

    @Volatile
    private var runtimeInitialized = false

    @Volatile
    private var persistentMode = false

    @Volatile
    private var persistentBooted = false

    fun ensureRuntimeInitialized() {
        if (!runtimeInitialized) {
            nativeRuntimeInit()
            runtimeInitialized = true
            Log.i(TAG, "PHP runtime initialized (persistent)")
        }
    }

    companion object {
        private const val TAG = "PHPBridge"
        private const val MAX_REQUEST_AGE = 5 * 60 * 1000L

        init {
            System.loadLibrary("php_wrapper")
        }
    }

    /**
     * Boot the persistent PHP runtime. Call once during app startup.
     * PHP interpreter stays alive — no init/shutdown per request.
     */
    fun bootPersistentRuntime(): Boolean {
        val future = phpExecutor.submit<Boolean> {
            val start = System.currentTimeMillis()

            // Set up env vars needed for bootstrap
            ensureRuntimeInitialized()

            val result = nativePersistentBoot(persistentBootstrapScript)
            val elapsed = System.currentTimeMillis() - start

            if (result == 0) {
                persistentBooted = true
                persistentMode = true
                Log.i(TAG, "Persistent runtime booted in ${elapsed}ms")
                true
            } else {
                Log.e(TAG, "Persistent runtime boot FAILED (code=$result) after ${elapsed}ms")
                false
            }
        }
        return future.get()
    }

    /**
     * Shut down the persistent runtime. Called before hot reload reboot or app destroy.
     */
    fun shutdownPersistentRuntime() {
        if (!persistentBooted) return
        val future = phpExecutor.submit<Unit> {
            nativePersistentShutdown()
            persistentBooted = false
            Log.i(TAG, "Persistent runtime shut down")
        }
        future.get()
    }

    /**
     * Run an artisan command through the persistent interpreter (no boot/shutdown per command).
     */
    fun runPersistentArtisan(command: String): String {
        if (!persistentBooted) {
            Log.w(TAG, "Persistent runtime not booted, falling back to classic artisan")
            return runArtisanCommand(command)
        }
        val future = phpExecutor.submit<String> {
            nativePersistentArtisan(command)
        }
        return future.get()
    }

    fun isPersistentMode(): Boolean = persistentMode && persistentBooted

    /**
     * Boot the worker PHP runtime on a dedicated TSRM context.
     * Does NOT use phpExecutor — no contention with UI requests.
     */
    fun bootWorkerRuntime(): Boolean {
        ensureRuntimeInitialized()
        val result = nativeWorkerBoot(workerBootstrapScript)
        if (result == 0) {
            Log.i(TAG, "Worker runtime booted")
        } else {
            Log.e(TAG, "Worker runtime boot FAILED (code=$result)")
        }
        return result == 0
    }

    /**
     * Run an artisan command through the worker interpreter.
     * Runs on the caller's thread — no phpExecutor involvement.
     */
    fun runWorkerArtisan(command: String): String {
        return nativeWorkerArtisan(command)
    }

    /**
     * Shut down the worker runtime.
     */
    fun shutdownWorkerRuntime() {
        nativeWorkerShutdown()
        Log.i(TAG, "Worker runtime shut down")
    }

    fun handleLaravelRequest(request: PHPRequest): String {
        val requestStart = System.currentTimeMillis()

        val future = phpExecutor.submit<String> {
            val prepStart = System.currentTimeMillis()

            // Robust isolation: Clear all HTTP_ headers from the C environment
            // BEFORE setting the headers for the current request.
            if (request.uri.contains("_t=")) {
                Log.i("PHP-Native", "🛡️ Bridge: Cache-bust timestamp detected, performing hard environment sanitization")
                nativeSanitizeHeaders()
                // Also force the known survivors to false
                nativeSetEnv("HTTP_X_SPA", "", 1)
                nativeSetEnv("HTTP_X_SPA_ACTION", "", 1)
            }

            // Standard sanitization (always run for safety)
            nativeSanitizeHeaders()

            // Explicitly force SPA headers to false by default for this request
            nativeSetEnv("HTTP_X_SPA", "", 1)
            nativeSetEnv("HTTP_X_SPA_ACTION", "", 1)

            request.headers.forEach { (key, value) ->
                val envKey = "HTTP_" + key.replace("-", "_").uppercase()
                Log.d("PHP-Native", "📲 HEADER_SET: $envKey = $value")
                nativeSetEnv(envKey, value, 1)
            }

            val cookieHeader = LaravelCookieStore.asCookieHeader()
            nativeSetEnv("HTTP_COOKIE", cookieHeader, 1)

            val prepTime = System.currentTimeMillis() - prepStart
            val jniStart = System.currentTimeMillis()

            val output = if (persistentMode && persistentBooted) {
                // Persistent mode: dispatch through the already-running interpreter
                nativePersistentDispatch(
                    request.method,
                    request.uri,
                    request.body,
                    nativePhpScript
                )
            } else {
                // Classic mode: full init/shutdown per request
                ensureRuntimeInitialized()
                nativeHandleRequest(
                    request.method,
                    request.uri,
                    request.body,
                    nativePhpScript
                )
            }

            val jniTime = System.currentTimeMillis() - jniStart
            val processStart = System.currentTimeMillis()
            val isReload = request.uri.contains("_t=")
            val processedOutput = processRawPHPResponse(output, isReload)

            val processTime = System.currentTimeMillis() - processStart
            val mode = if (persistentMode && persistentBooted) "PERSISTENT" else "CLASSIC"
            Log.d("PerfTiming", "BRIDGE[$mode] [${request.uri}] prep=${prepTime}ms jni=${jniTime}ms process=${processTime}ms")

            processedOutput
        }

        val result = future.get()
        val totalTime = System.currentTimeMillis() - requestStart
        Log.d("PerfTiming", "BRIDGE_TOTAL [${request.uri}] ${totalTime}ms")
        return result
    }

    fun storePostData(url: String, data: String) {
        val path = android.net.Uri.parse(url).path ?: url
        val queue = postDataByPath.getOrPut(path) { java.util.concurrent.ConcurrentLinkedQueue() }
        queue.add(data)
        Log.d(TAG, "Queued POST data for $path (length=${data.length}, queue size=${queue.size})")
    }

    fun consumePostData(url: String): String? {
        val path = android.net.Uri.parse(url).path ?: url
        val queue = postDataByPath[path]

        // Try immediate poll
        var data = queue?.poll()

        // If empty, the JS bridge may not have fired yet — wait briefly
        if (data == null) {
            for (i in 1..10) {
                Thread.sleep(5)
                data = (postDataByPath[path] ?: queue)?.poll()
                if (data != null) {
                    Log.d(TAG, "POST data for $path arrived after ${i * 5}ms wait")
                    break
                }
            }
        }

        if (data != null) {
            Log.d(TAG, "Consumed POST data for $path (length=${data.length})")
        } else {
            Log.w(TAG, "No POST data for $path after 50ms — request may have no body")
        }
        return data
    }

    fun getLaravelPath(): String {
        val storageDir = context.getDir("storage", Context.MODE_PRIVATE)
        return "${storageDir.absolutePath}/laravel"
    }

    fun processRawPHPResponse(response: String, isReload: Boolean = false): String {
        val trimmed = response.trimStart()
        Log.d("PHP-Native", "Processing raw PHP response: $trimmed") 
        
        // 1. If it already starts with HTTP/1.x, it's a full response from the C bridge (Classic or Persistent)
        // We pass it through exactly as-is so the WebViewClient can parse it.
        if (trimmed.startsWith("HTTP/")) {
            return response 
        }

        // 2. If it's a JSON string without headers, wrap it for the requester
        if (trimmed.startsWith("{") && trimmed.endsWith("}")) {
            // Force HTML if this is a reload request, even if it looks like JSON
            if (isReload) {
                return "HTTP/1.1 200 OK\r\nContent-Type: text/html\r\n\r\n$response"
            }
            
            // Check for CSRF token mismatch in the JSON
            if (trimmed.contains("CSRF token mismatch", ignoreCase = true)) {
                return "HTTP/1.1 419 Page Expired\r\nContent-Type: application/json\r\nX-CSRF-Error: true\r\n\r\n$response"
            }
            return "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\n\r\n$response"
        }

        // 3. Fallback for mixed or legacy content
        if (response.contains("Set-Cookie:", ignoreCase = true) || response.contains("Content-Type:", ignoreCase = true)) {
            return if (response.startsWith("HTTP/")) response else "HTTP/1.1 200 OK\r\n$response"
        }

        // 4. Default: Wrap as HTML
        return "HTTP/1.1 200 OK\r\nContent-Type: text/html\r\n\r\n$response"
    }

    // All native bridge methods have been migrated to god method pattern
    // See BridgeFunctionRegistry.kt and bridge/functions/* for implementations
}
