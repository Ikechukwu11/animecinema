package com.kekesmovic.animecinema.bridge.plugins

import android.content.Context
import androidx.fragment.app.FragmentActivity
import com.kekesmovic.animecinema.bridge.BridgeFunctionRegistry
import com.kekesmovic.animecinema.plugins.device.DeviceFunctions
import com.kekesmovic.animecinema.plugins.dialog.DialogFunctions

// AUTO-GENERATED FILE - DO NOT EDIT
// Generated via 'php m plugins'

fun registerPluginBridgeFunctions(activity: FragmentActivity, context: Context) {
    val registry = BridgeFunctionRegistry.shared

    registry.register("Haptics.Vibrate", DeviceFunctions.Vibrate(activity))
    registry.register("Haptics.Impact", DeviceFunctions.Impact(activity))
    registry.register("Network.IsOnline", DeviceFunctions.IsOnline(activity))
    registry.register("Device.GetId", DeviceFunctions.GetId(activity))
    registry.register("Device.GetInfo", DeviceFunctions.GetInfo(activity))
    registry.register("Device.GetBatteryInfo", DeviceFunctions.GetBatteryInfo(activity))
    registry.register("Dialog.Toast", DialogFunctions.Toast(activity))
    registry.register("Dialog.Alert", DialogFunctions.Alert(activity))
}

fun registerContextOnlyBridgeFunctions(context: Context) {
    val registry = BridgeFunctionRegistry.shared
}