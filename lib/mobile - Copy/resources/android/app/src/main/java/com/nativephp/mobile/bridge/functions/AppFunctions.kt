package com.nativephp.mobile.bridge.functions

import android.util.Log
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.ui.MainActivity

/**
 * Functions related to App-wide configuration
 * Namespace: "App.*"
 */
object AppFunctions {

    /**
     * Set status bar color and style
     * Parameters:
     *   - color: (optional) string - Hex color code (e.g. "#FF0000")
     *   - style: (optional) string - "light", "dark", or "auto"
     *   - overlay: (optional) boolean - Whether to overlay content (default: true)
     */
    class SetStatusBar : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val color = parameters["color"] as? String
            val style = parameters["style"] as? String
            val overlay = parameters["overlay"] as? Boolean ?: true

            Log.d("AppFunctions", "SetStatusBar called: color=$color, style=$style, overlay=$overlay")

            val activity = MainActivity.instance
            if (activity != null) {
                activity.updateStatusBar(color, style, overlay)
                return mapOf("success" to true)
            } else {
                Log.e("AppFunctions", "❌ MainActivity instance not found")
                return mapOf("error" to "MainActivity not found")
            }
        }
    }
}
