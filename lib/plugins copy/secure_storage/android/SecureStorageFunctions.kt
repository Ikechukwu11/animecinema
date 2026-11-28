@file:Suppress("DEPRECATION")
package com.nativephp.secure_storage

import android.content.Context
import android.util.Log
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import com.nativephp.mobile.bridge.BridgeError
import com.nativephp.mobile.bridge.BridgeFunction

/**
 * Functions related to secure storage (Android EncryptedSharedPreferences)
 * Namespace: "SecureStorage.*"
 */
object SecureStorageFunctions {

    private const val PREFS_NAME = "nativephp_secure_storage"

    class Set(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val key = parameters["key"] as? String ?: throw BridgeError.InvalidParameters("key is required")
            val value = parameters["value"] as? String

            return try {
                val prefs = getSecurePrefs(context)
                if (value == null) {
                    prefs.edit().remove(key).apply()
                } else {
                    prefs.edit().putString(key, value).apply()
                }
                mapOf("success" to true)
            } catch (e: Exception) {
                Log.e("SecureStorage.Set", "❌ Error: ${e.message}", e)
                throw BridgeError.ExecutionFailed("Failed to store secure value")
            }
        }
    }

    class Get(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val key = parameters["key"] as? String ?: throw BridgeError.InvalidParameters("key is required")

            return try {
                val prefs = getSecurePrefs(context)
                val value = prefs.getString(key, null)
                mapOf("value" to (value ?: ""))
            } catch (e: Exception) {
                Log.e("SecureStorage.Get", "❌ Error: ${e.message}", e)
                throw BridgeError.ExecutionFailed("Failed to retrieve secure value")
            }
        }
    }

    class Delete(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val key = parameters["key"] as? String ?: throw BridgeError.InvalidParameters("key is required")

            return try {
                val prefs = getSecurePrefs(context)
                prefs.edit().remove(key).apply()
                mapOf("success" to true)
            } catch (e: Exception) {
                Log.e("SecureStorage.Delete", "❌ Error: ${e.message}", e)
                throw BridgeError.ExecutionFailed("Failed to delete secure value")
            }
        }
    }

    private fun getSecurePrefs(context: Context): EncryptedSharedPreferences {
        val masterKey = MasterKey.Builder(context)
            .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
            .build()

        return EncryptedSharedPreferences.create(
            context,
            PREFS_NAME,
            masterKey,
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
        ) as EncryptedSharedPreferences
    }

    /**
     * Internal Kotlin helper to get the saved theme
     */
    fun getTheme(context: Context): String {
        return try {
            getSecurePrefs(context).getString("app_theme", "dark") ?: "dark"
        } catch (e: Exception) {
            "dark"
        }
    }

    /**
     * Internal Kotlin helper to set the saved theme
     */
    fun setTheme(context: Context, theme: String) {
        try {
            getSecurePrefs(context).edit().putString("app_theme", theme).apply()
        } catch (e: Exception) {
            Log.e("SecureStorage", "Failed to save theme: ${e.message}")
        }
    }
}
