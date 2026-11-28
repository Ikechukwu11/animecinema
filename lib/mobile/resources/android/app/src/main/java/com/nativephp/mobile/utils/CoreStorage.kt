@file:Suppress("DEPRECATION")
package com.nativephp.mobile.utils

import android.content.Context
import android.util.Log
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey

/**
 * Core internal persistence for framework-level settings.
 * This replaces the dependency on the SecureStorage plugin for critical state like Theme.
 */
object CoreStorage {
    private const val PREFS_NAME = "com.nativephp.mobile_core_settings"
    private const val KEY_THEME = "framework_theme"
    private const val KEY_THEME_CONFIG = "com.nativephp.mobile_theme_config"

    private fun getEncryptedPrefs(context: Context): EncryptedSharedPreferences {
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
     * Get a string value securely
     */
    fun get(context: Context, key: String, defaultValue: String? = null): String? {
        return try {
            getEncryptedPrefs(context).getString(key, defaultValue)
        } catch (e: Exception) {
            Log.e("CoreStorage", "Failed to get $key: ${e.message}")
            defaultValue
        }
    }

    /**
     * Set a string value securely
     */
    fun set(context: Context, key: String, value: String?) {
        try {
            val prefs = getEncryptedPrefs(context)
            if (value == null) {
                prefs.edit().remove(key).apply()
            } else {
                prefs.edit().putString(key, value).apply()
            }
        } catch (e: Exception) {
            Log.e("CoreStorage", "Failed to set $key: ${e.message}")
        }
    }

    /**
     * Delete a key securely
     */
    fun delete(context: Context, key: String) {
        set(context, key, null)
    }

    /**
     * Get the current master theme from core storage
     */
    fun getTheme(context: Context): String {
        return get(context, KEY_THEME, "dark") ?: "dark"
    }

    /**
     * Set the master theme in core storage
     */
    fun setTheme(context: Context, theme: String) {
        set(context, KEY_THEME, theme)
        Log.d("CoreStorage", "✅ Master theme persisted: $theme")
    }

    /**
     * Persist the full theme configuration
     */
    fun setThemeConfig(context: Context, configJson: String) {
        set(context, KEY_THEME_CONFIG, configJson)
        Log.d("CoreStorage", "🎨 Theme config persisted")
    }

    /**
     * Retrieve the persisted theme configuration
     */
    fun getThemeConfig(context: Context): String? {
        return get(context, KEY_THEME_CONFIG)
    }
}
