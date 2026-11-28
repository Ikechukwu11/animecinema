package com.kekesmovic.animecinema.bridge

import android.content.Context
import androidx.fragment.app.FragmentActivity
import com.kekesmovic.animecinema.bridge.functions.EdgeFunctions
import com.kekesmovic.animecinema.bridge.plugins.registerPluginBridgeFunctions

/**
 * Register all bridge functions with the registry
 * Call this once during app initialization
 */
fun registerBridgeFunctions(activity: FragmentActivity, context: Context) {
    val registry = BridgeFunctionRegistry.shared

    registry.register("Edge.Set", EdgeFunctions.Set())

    // Register Integrated Core Functions (Device, Dialog, Browser, Share)
    com.kekesmovic.animecinema.core.NativeCoreFunctions.registerAll(registry, activity)

    // Register plugin bridge functions
    registerPluginBridgeFunctions(activity, context)
}