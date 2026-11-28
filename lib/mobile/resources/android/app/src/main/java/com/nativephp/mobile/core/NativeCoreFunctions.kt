package com.nativephp.mobile.core

import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.hardware.camera2.CameraCharacteristics
import android.hardware.camera2.CameraManager
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.net.Uri
import android.os.*
import android.provider.Settings
import android.util.Log
import android.view.View
import androidx.browser.customtabs.CustomTabsIntent
import androidx.core.content.FileProvider
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeError
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeFunctionRegistry
import com.nativephp.mobile.utils.NativeActionCoordinator
import com.google.android.material.snackbar.Snackbar
import org.json.JSONArray
import org.json.JSONObject
import java.io.File

/**
 * Integrated Core Functions that are baked directly into the NativePHP Mobile engine.
 * These replace the separate plugins for Device, Dialog, Browser, and Share.
 */
object NativeCoreFunctions {

    fun registerAll(registry: BridgeFunctionRegistry, activity: FragmentActivity) {
        // Device Functions
        registry.register("Device.vibrate", DeviceFunctions.Vibrate(activity))
        registry.register("Device.impact", DeviceFunctions.Impact(activity))
        registry.register("Device.isOnline", DeviceFunctions.IsOnline(activity))
        registry.register("Device.toggleFlashlight", DeviceFunctions.ToggleFlashlight(activity))
        registry.register("Device.getId", DeviceFunctions.GetId(activity))
        registry.register("Device.getInfo", DeviceFunctions.GetInfo(activity))
        registry.register("Device.getBatteryInfo", DeviceFunctions.GetBatteryInfo(activity))
        registry.register("Device.status", DeviceFunctions.Status(activity))
        registry.register("Device.openAppSettings", DeviceFunctions.OpenAppSettings(activity))

        // Dialog Functions
        registry.register("Dialog.alert", DialogFunctions.Alert(activity))
        registry.register("Dialog.toast", DialogFunctions.Toast(activity))

        // Browser Functions
        registry.register("Browser.open", BrowserFunctions.Open(activity))
        registry.register("Browser.openInApp", BrowserFunctions.OpenInApp(activity))
        registry.register("Browser.openAuth", BrowserFunctions.OpenAuth(activity))

        // Share Functions
        registry.register("Share.url", ShareFunctions.Url(activity))
        registry.register("Share.file", ShareFunctions.File(activity))

        // SecureStorage Functions (Now integrated into Core)
        registry.register("SecureStorage.get", SecureStorageFunctions.Get(activity))
        registry.register("SecureStorage.set", SecureStorageFunctions.Set(activity))
        registry.register("SecureStorage.delete", SecureStorageFunctions.Delete(activity))
    }

    // --- DEVICE LOGIC ---
    object DeviceFunctions {
        private var flashlightState = false

        class Vibrate(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val vibrator = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                    val manager = activity.getSystemService(Context.VIBRATOR_MANAGER_SERVICE) as? VibratorManager
                    manager?.defaultVibrator
                } else {
                    @Suppress("DEPRECATION")
                    activity.getSystemService(Context.VIBRATOR_SERVICE) as? Vibrator
                }
                vibrator?.vibrate(VibrationEffect.createOneShot(200, VibrationEffect.DEFAULT_AMPLITUDE))
                return mapOf("success" to (vibrator != null))
            }
        }

        class Impact(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val vibrator = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                    val manager = activity.getSystemService(Context.VIBRATOR_MANAGER_SERVICE) as? VibratorManager
                    manager?.defaultVibrator
                } else {
                    @Suppress("DEPRECATION")
                    activity.getSystemService(Context.VIBRATOR_SERVICE) as? Vibrator
                }
                vibrator?.let {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                        it.vibrate(VibrationEffect.createPredefined(VibrationEffect.EFFECT_CLICK))
                    } else {
                        @Suppress("DEPRECATION") it.vibrate(50)
                    }
                }
                return mapOf("success" to (vibrator != null))
            }
        }

        class IsOnline(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val cm = activity.getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
                val nw = cm.activeNetwork ?: return mapOf("online" to false)
                val actNw = cm.getNetworkCapabilities(nw) ?: return mapOf("online" to false)
                return mapOf("online" to (actNw.hasTransport(NetworkCapabilities.TRANSPORT_WIFI) || 
                                       actNw.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) ||
                                       actNw.hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET)))
            }
        }

        class ToggleFlashlight(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                return try {
                    val cameraManager = activity.getSystemService(Context.CAMERA_SERVICE) as CameraManager
                    val cameraId = cameraManager.cameraIdList.firstOrNull {
                        cameraManager.getCameraCharacteristics(it).get(CameraCharacteristics.FLASH_INFO_AVAILABLE) == true
                    }
                    if (cameraId != null) {
                        flashlightState = !flashlightState
                        cameraManager.setTorchMode(cameraId, flashlightState)
                        mapOf("success" to true, "state" to flashlightState)
                    } else mapOf("success" to false, "error" to "Flashlight not available")
                } catch (e: Exception) { mapOf("success" to false, "error" to (e.message ?: "Error")) }
            }
        }

        class GetId(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> =
                mapOf("id" to (Settings.Secure.getString(activity.contentResolver, Settings.Secure.ANDROID_ID) ?: "unknown"))
        }

        class GetInfo(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val info = JSONObject().apply {
                    put("name", "${Build.MANUFACTURER} ${Build.MODEL}")
                    put("model", Build.MODEL)
                    put("platform", "android")
                    put("operatingSystem", "Android")
                    put("osVersion", Build.VERSION.RELEASE)
                    put("androidSDKVersion", Build.VERSION.SDK_INT)
                    put("manufacturer", Build.MANUFACTURER)
                    put("language", java.util.Locale.getDefault().toLanguageTag())
                }
                return mapOf("info" to info.toString())
            }
        }

        class GetBatteryInfo(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val filter = IntentFilter(Intent.ACTION_BATTERY_CHANGED)
                val batteryStatus = activity.registerReceiver(null, filter)
                val level = batteryStatus?.getIntExtra(BatteryManager.EXTRA_LEVEL, -1) ?: -1
                val scale = batteryStatus?.getIntExtra(BatteryManager.EXTRA_SCALE, -1) ?: -1
                val status = batteryStatus?.getIntExtra(BatteryManager.EXTRA_STATUS, -1) ?: -1
                val info = JSONObject().apply {
                    put("batteryLevel", if (level != -1 && scale != -1) level / scale.toFloat() else -1f)
                    put("isCharging", status == BatteryManager.BATTERY_STATUS_CHARGING || status == BatteryManager.BATTERY_STATUS_FULL)
                }
                return mapOf("info" to info.toString())
            }
        }

        class Status(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val cm = activity.getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
                val nw = cm.activeNetwork
                val cap = cm.getNetworkCapabilities(nw)
                val type = when {
                    cap == null -> "none"
                    cap.hasTransport(NetworkCapabilities.TRANSPORT_WIFI) -> "wifi"
                    cap.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) -> "cellular"
                    else -> "other"
                }
                return mapOf("connected" to (cap != null), "type" to type)
            }
        }

        class OpenAppSettings(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val intent = Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS).apply {
                    data = Uri.fromParts("package", activity.packageName, null)
                    addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                }
                activity.startActivity(intent)
                return mapOf("success" to true)
            }
        }
    }

    // --- DIALOG LOGIC ---
    object DialogFunctions {
        class Alert(private val context: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val title = parameters["title"] as? String ?: ""
                val message = parameters["message"] as? String ?: ""
                val buttons = (parameters["buttons"] as? List<*>)?.filterIsInstance<String>() ?: listOf("OK")
                val event = parameters["event"] as? String ?: "Native\\Mobile\\Events\\Alert\\ButtonPressed"
                
                Handler(Looper.getMainLooper()).post {
                    NativeActionCoordinator.install(context).launchAlert(title, message, buttons.toTypedArray(), parameters["id"] as? String, event)
                }
                return emptyMap()
            }
        }

        class Toast(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val message = parameters["message"] as? String ?: throw BridgeError.InvalidParameters("message required")
                val duration = if (parameters["duration"] == "short") Snackbar.LENGTH_SHORT else Snackbar.LENGTH_LONG
                
                Handler(Looper.getMainLooper()).post {
                    val rootView = activity.findViewById<View>(android.R.id.content)
                    if (rootView != null) {
                        val snackbar = Snackbar.make(rootView, message, duration)
                        val insets = ViewCompat.getRootWindowInsets(rootView)
                        val bottomOffset = maxOf((56 * activity.resources.displayMetrics.density).toInt(), insets?.getInsets(WindowInsetsCompat.Type.ime())?.bottom ?: 0)
                        val view = snackbar.view
                        val params = view.layoutParams as android.view.ViewGroup.MarginLayoutParams
                        params.setMargins(params.leftMargin, params.topMargin, params.rightMargin, params.bottomMargin + bottomOffset)
                        view.layoutParams = params
                        snackbar.show()
                    }
                }
                return mapOf("success" to true)
            }
        }
    }

    // --- BROWSER LOGIC ---
    object BrowserFunctions {
        class Open(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val url = parameters["url"] as? String ?: throw BridgeError.InvalidParameters("url required")
                val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url)).apply { addFlags(Intent.FLAG_ACTIVITY_NEW_TASK) }
                activity.startActivity(intent)
                return mapOf("success" to true)
            }
        }

        class OpenInApp(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val url = parameters["url"] as? String ?: throw BridgeError.InvalidParameters("url required")
                return try {
                    CustomTabsIntent.Builder().build().launchUrl(activity, Uri.parse(url))
                    mapOf("success" to true)
                } catch (e: Exception) {
                    activity.startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
                    mapOf("success" to true)
                }
            }
        }

        class OpenAuth(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val url = parameters["url"] as? String ?: throw BridgeError.InvalidParameters("url required")
                CustomTabsIntent.Builder().build().launchUrl(activity, Uri.parse(url))
                return mapOf("success" to true)
            }
        }
    }

    // --- SHARE LOGIC ---
    object ShareFunctions {
        class Url(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val url = parameters["url"] as? String ?: return mapOf("error" to "url required")
                val text = parameters["text"] as? String ?: ""
                val intent = Intent(Intent.ACTION_SEND).apply {
                    type = "text/plain"
                    putExtra(Intent.EXTRA_TEXT, if (text.isNotEmpty()) "$text\n\n$url" else url)
                }
                activity.startActivity(Intent.createChooser(intent, "Share").apply { addFlags(Intent.FLAG_ACTIVITY_NEW_TASK) })
                return emptyMap()
            }
        }

        class File(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val path = parameters["filePath"] as? String ?: return mapOf("error" to "path required")
                val file = File(path)
                if (!file.exists()) return mapOf("error" to "file not found")
                
                val uri = FileProvider.getUriForFile(activity, "${activity.packageName}.fileprovider", file)
                val intent = Intent(Intent.ACTION_SEND).apply {
                    type = activity.contentResolver.getType(uri) ?: "*/*"
                    putExtra(Intent.EXTRA_STREAM, uri)
                    addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                }
                activity.startActivity(Intent.createChooser(intent, "Share File").apply { addFlags(Intent.FLAG_ACTIVITY_NEW_TASK) })
                return emptyMap()
            }
        }
    }

    // --- SECURE STORAGE LOGIC ---
    object SecureStorageFunctions {
        class Get(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val key = parameters["key"] as? String ?: throw BridgeError.InvalidParameters("key is required")
                val value = com.nativephp.mobile.utils.CoreStorage.get(activity, key) ?: ""
                return mapOf("value" to value)
            }
        }

        class Set(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val key = parameters["key"] as? String ?: throw BridgeError.InvalidParameters("key is required")
                val value = parameters["value"] as? String
                com.nativephp.mobile.utils.CoreStorage.set(activity, key, value)
                return mapOf("success" to true)
            }
        }

        class Delete(private val activity: FragmentActivity) : BridgeFunction {
            override fun execute(parameters: Map<String, Any>): Map<String, Any> {
                val key = parameters["key"] as? String ?: throw BridgeError.InvalidParameters("key is required")
                com.nativephp.mobile.utils.CoreStorage.delete(activity, key)
                return mapOf("success" to true)
            }
        }
    }
}
