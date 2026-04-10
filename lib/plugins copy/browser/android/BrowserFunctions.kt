package com.nativephp.browser

import android.content.Intent
import android.net.Uri
import android.util.Log
import androidx.browser.customtabs.CustomTabsIntent
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeError
import com.nativephp.mobile.bridge.BridgeFunction

/**
 * Functions related to opening URLs in browsers
 * Namespace: "Browser.*"
 */
object BrowserFunctions {

    class Open(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val url = parameters["url"] as? String
                ?: throw BridgeError.InvalidParameters("url is required")

            return try {
                val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url))
                intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                activity.startActivity(intent)
                mapOf("success" to true)
            } catch (e: Exception) {
                throw BridgeError.ExecutionFailed("Failed to open URL: ${e.message}")
            }
        }
    }

    class OpenInApp(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val url = parameters["url"] as? String
                ?: throw BridgeError.InvalidParameters("url is required")

            return try {
                val builder = CustomTabsIntent.Builder()
                val customTabsIntent = builder.build()
                customTabsIntent.launchUrl(activity, Uri.parse(url))
                mapOf("success" to true)
            } catch (e: Exception) {
                return try {
                    val intent = Intent(Intent.ACTION_VIEW, Uri.parse(url))
                    activity.startActivity(intent)
                    mapOf("success" to true)
                } catch (fallbackError: Exception) {
                    throw BridgeError.ExecutionFailed("Failed to open URL: ${fallbackError.message}")
                }
            }
        }
    }

    class OpenAuth(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val url = parameters["url"] as? String
                ?: throw BridgeError.InvalidParameters("url is required")

            return try {
                val builder = CustomTabsIntent.Builder()
                val customTabsIntent = builder.build()
                customTabsIntent.launchUrl(activity, Uri.parse(url))
                mapOf("success" to true)
            } catch (e: Exception) {
                throw BridgeError.ExecutionFailed("Failed to open auth URL: ${e.message}")
            }
        }
    }
}
