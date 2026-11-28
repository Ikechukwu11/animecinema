package com.nativephp.device

import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.hardware.camera2.CameraCharacteristics
import android.hardware.camera2.CameraManager
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import android.os.BatteryManager
import android.os.Build
import android.os.Debug
import android.os.VibrationEffect
import android.os.Vibrator
import android.os.VibratorManager
import android.net.Uri
import android.provider.Settings
import android.webkit.WebView
import androidx.annotation.RequiresApi
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeError
import org.json.JSONObject

/**
 * Functions related to device hardware operations
 * Namespace: "Device.*"
 */
object DeviceFunctions {

    private var flashlightState = false

    /**
     * Vibrate the device
     */
    class Vibrate(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val vibrator = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                    val manager = activity.getSystemService(Context.VIBRATOR_MANAGER_SERVICE) as? VibratorManager
                    manager?.defaultVibrator
                } else {
                    @Suppress("DEPRECATION")
                    activity.getSystemService(Context.VIBRATOR_SERVICE) as? Vibrator
                }

                if (vibrator != null) {
                    val effect = VibrationEffect.createOneShot(200, VibrationEffect.DEFAULT_AMPLITUDE)
                    vibrator.vibrate(effect)
                    mapOf("success" to true)
                } else {
                    mapOf("success" to false)
                }
            } catch (e: Exception) {
                mapOf("success" to false, "error" to (e.message ?: "Unknown error"))
            }
        }
    }

    /**
     * Trigger a haptic impact feedback
     */
    class Impact(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val vibrator = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                    val manager = activity.getSystemService(Context.VIBRATOR_MANAGER_SERVICE) as? VibratorManager
                    manager?.defaultVibrator
                } else {
                    @Suppress("DEPRECATION")
                    activity.getSystemService(Context.VIBRATOR_SERVICE) as? Vibrator
                }

                if (vibrator != null) {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                        vibrator.vibrate(VibrationEffect.createPredefined(VibrationEffect.EFFECT_CLICK))
                    } else {
                        @Suppress("DEPRECATION")
                        vibrator.vibrate(50)
                    }
                    mapOf("success" to true)
                } else {
                    mapOf("success" to false)
                }
            } catch (e: Exception) {
                mapOf("success" to false)
            }
        }
    }

    /**
     * Check if the device is currently online
     */
    class IsOnline(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val connectivityManager = activity.getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
                val nw = connectivityManager.activeNetwork ?: return mapOf("online" to false)
                val actNw = connectivityManager.getNetworkCapabilities(nw) ?: return mapOf("online" to false)
                val isOnline = when {
                    actNw.hasTransport(NetworkCapabilities.TRANSPORT_WIFI) -> true
                    actNw.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) -> true
                    actNw.hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET) -> true
                    actNw.hasTransport(NetworkCapabilities.TRANSPORT_BLUETOOTH) -> true
                    else -> false
                }
                mapOf("online" to isOnline)
            } catch (e: Exception) {
                mapOf("online" to false)
            }
        }
    }

    /**
     * Toggle the device flashlight on/off
     */
    class ToggleFlashlight(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val cameraManager = activity.getSystemService(Context.CAMERA_SERVICE) as CameraManager
                val cameraId = cameraManager.cameraIdList.firstOrNull {
                    cameraManager.getCameraCharacteristics(it)
                        .get(CameraCharacteristics.FLASH_INFO_AVAILABLE) == true
                }

                if (cameraId != null) {
                    flashlightState = !flashlightState
                    cameraManager.setTorchMode(cameraId, flashlightState)
                    mapOf("success" to true, "state" to flashlightState)
                } else {
                    mapOf("success" to false, "error" to "Flashlight not available")
                }
            } catch (e: Exception) {
                mapOf("success" to false, "error" to (e.message ?: "Unknown error"))
            }
        }
    }

    /**
     * Get the unique device ID
     */
    class GetId(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val androidId = Settings.Secure.getString(activity.contentResolver, Settings.Secure.ANDROID_ID)
                val deviceId = androidId ?: "unknown"
                mapOf("id" to deviceId)
            } catch (e: Exception) {
                mapOf("id" to "unknown")
            }
        }
    }

    /**
     * Get detailed device information
     */
    class GetInfo(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val deviceInfo = JSONObject().apply {
                    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N_MR1) {
                        try {
                            val deviceName = Settings.Global.getString(activity.contentResolver, "device_name")
                                ?: Settings.Secure.getString(activity.contentResolver, "bluetooth_name")
                                ?: "${Build.MANUFACTURER} ${Build.MODEL}"
                            put("name", deviceName)
                        } catch (e: Exception) {
                            put("name", "${Build.MANUFACTURER} ${Build.MODEL}")
                        }
                    } else {
                        put("name", "${Build.MANUFACTURER} ${Build.MODEL}")
                    }
                    put("model", Build.MODEL)
                    put("platform", "android")
                    put("operatingSystem", "Android")
                    put("osVersion", Build.VERSION.RELEASE)
                    put("androidSDKVersion", Build.VERSION.SDK_INT)
                    put("manufacturer", Build.MANUFACTURER)
                    put("language", java.util.Locale.getDefault().toLanguageTag())
                }
                mapOf("info" to deviceInfo.toString())
            } catch (e: Exception) {
                mapOf("info" to "{\"error\": \"${e.message}\"}")
            }
        }
    }

    /**
     * Get battery information
     */
    class GetBatteryInfo(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val batteryIntentFilter = IntentFilter(Intent.ACTION_BATTERY_CHANGED)
                val batteryStatus = activity.registerReceiver(null, batteryIntentFilter)

                val level = batteryStatus?.getIntExtra(BatteryManager.EXTRA_LEVEL, -1) ?: -1
                val scale = batteryStatus?.getIntExtra(BatteryManager.EXTRA_SCALE, -1) ?: -1
                val batteryLevel = if (level != -1 && scale != -1) level / scale.toFloat() else -1f

                val status = batteryStatus?.getIntExtra(BatteryManager.EXTRA_STATUS, -1) ?: -1
                val isCharging = status == BatteryManager.BATTERY_STATUS_CHARGING ||
                                status == BatteryManager.BATTERY_STATUS_FULL

                val batteryInfo = JSONObject().apply {
                    put("batteryLevel", batteryLevel)
                    put("isCharging", isCharging)
                }

                mapOf("info" to batteryInfo.toString())
            } catch (e: Exception) {
                mapOf("info" to "{\"error\": \"${e.message}\"}")
            }
        }
    }

    /**
     * Get the current network connection status
     */
    class Status(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val connectivityManager = activity.getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
                val network = connectivityManager.activeNetwork
                val capabilities = connectivityManager.getNetworkCapabilities(network)

                val isConnected = capabilities != null
                var connectionType = "unknown"
                var isExpensive = false

                if (capabilities != null) {
                    connectionType = when {
                        capabilities.hasTransport(NetworkCapabilities.TRANSPORT_WIFI) -> "wifi"
                        capabilities.hasTransport(NetworkCapabilities.TRANSPORT_CELLULAR) -> "cellular"
                        capabilities.hasTransport(NetworkCapabilities.TRANSPORT_ETHERNET) -> "ethernet"
                        else -> "unknown"
                    }
                    isExpensive = !capabilities.hasCapability(NetworkCapabilities.NET_CAPABILITY_NOT_METERED)
                }

                mapOf(
                    "connected" to isConnected,
                    "type" to connectionType,
                    "isExpensive" to isExpensive,
                    "isConstrained" to false
                )
            } catch (e: Exception) {
                mapOf("connected" to false, "type" to "error", "error" to (e.message ?: "Unknown error"))
            }
        }
    }

    /**
     * Open the app's settings screen
     */
    class OpenAppSettings(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            return try {
                val intent = Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS).apply {
                    data = Uri.fromParts("package", activity.packageName, null)
                    addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                }
                activity.startActivity(intent)
                mapOf("success" to true)
            } catch (e: Exception) {
                mapOf("success" to false, "error" to (e.message ?: "Unknown error"))
            }
        }
    }
}
