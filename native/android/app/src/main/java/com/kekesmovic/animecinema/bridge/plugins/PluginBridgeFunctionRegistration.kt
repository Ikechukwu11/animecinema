package com.kekesmovic.animecinema.bridge.plugins

import android.content.Context
import androidx.fragment.app.FragmentActivity
import com.kekesmovic.animecinema.bridge.BridgeFunctionRegistry
import com.kekesmovic.animecinema.plugins.biometric.BiometricFunctions
import com.kekesmovic.animecinema.plugins.camera.CameraFunctions
import com.kekesmovic.animecinema.plugins.file.FileFunctions
import com.kekesmovic.animecinema.plugins.location.LocationFunctions
import com.kekesmovic.animecinema.plugins.microphone.MicrophoneFunctions
import com.kekesmovic.animecinema.plugins.qrcode.QrcodeFunctions

// AUTO-GENERATED FILE - DO NOT EDIT
// Generated via 'php m plugins'

fun registerPluginBridgeFunctions(activity: FragmentActivity, context: Context) {
    val registry = BridgeFunctionRegistry.shared

    registry.register("Biometric.Prompt", BiometricFunctions.Prompt(activity))
    registry.register("Camera.GetPhoto", CameraFunctions.GetPhoto(activity))
    registry.register("Camera.RecordVideo", CameraFunctions.RecordVideo(activity))
    registry.register("Camera.PickMedia", CameraFunctions.PickMedia(activity))
    registry.register("File.Move", FileFunctions.Move(activity))
    registry.register("File.Copy", FileFunctions.Copy(activity))
    registry.register("Geolocation.GetCurrentPosition", LocationFunctions.GetCurrentPosition(activity))
    registry.register("Geolocation.CheckPermissions", LocationFunctions.CheckPermissions(activity))
    registry.register("Geolocation.RequestPermissions", LocationFunctions.RequestPermissions(activity))
    registry.register("Microphone.Start", MicrophoneFunctions.Start(activity))
    registry.register("Microphone.Stop", MicrophoneFunctions.Stop(activity))
    registry.register("Microphone.Pause", MicrophoneFunctions.Pause(activity))
    registry.register("Microphone.Resume", MicrophoneFunctions.Resume(activity))
    registry.register("Microphone.GetStatus", MicrophoneFunctions.GetStatus(activity))
    registry.register("Microphone.GetRecording", MicrophoneFunctions.GetRecording(activity))
    registry.register("QrCode.Scan", QrcodeFunctions.Scan(activity))
}

fun registerContextOnlyBridgeFunctions(context: Context) {
    val registry = BridgeFunctionRegistry.shared
}