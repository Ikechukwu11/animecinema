package com.nativephp.location

import android.Manifest
import android.content.pm.PackageManager
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.util.Log
import androidx.activity.result.contract.ActivityResultContracts
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONObject

/**
 * Functions related to device geolocation
 * Namespace: "Geolocation.*"
 */
object LocationFunctions {

    class LocationCoordinatorFragment : Fragment() {
        private var pendingId: String? = null
        private var pendingEvent: String? = null
        private var pendingFineAccuracy: Boolean = false

        private val requestPermissionLauncher = registerForActivityResult(ActivityResultContracts.RequestMultiplePermissions()) { permissions ->
            val granted = permissions.entries.any { it.value }
            if (granted) proceedWithLocation()
        }

        fun requestLocation(fineAccuracy: Boolean, id: String?, event: String?) {
            pendingFineAccuracy = fineAccuracy
            pendingId = id
            pendingEvent = event

            val perms = arrayOf(Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION)
            if (perms.any { ContextCompat.checkSelfPermission(requireContext(), it) != PackageManager.PERMISSION_GRANTED }) {
                requestPermissionLauncher.launch(perms)
                return
            }
            proceedWithLocation()
        }

        private fun proceedWithLocation() {
            try {
                val fusedLocationClient = com.google.android.gms.location.LocationServices.getFusedLocationProviderClient(requireActivity())
                
                // Check permissions again just to satisfy Lint/Compiler
                if (androidx.core.content.ContextCompat.checkSelfPermission(requireContext(), android.Manifest.permission.ACCESS_FINE_LOCATION) != android.content.pm.PackageManager.PERMISSION_GRANTED && 
                    androidx.core.content.ContextCompat.checkSelfPermission(requireContext(), android.Manifest.permission.ACCESS_COARSE_LOCATION) != android.content.pm.PackageManager.PERMISSION_GRANTED) {
                    dispatchError("Permission not granted")
                    return
                }

                val priority = if (pendingFineAccuracy) 
                    com.google.android.gms.location.Priority.PRIORITY_HIGH_ACCURACY 
                else 
                    com.google.android.gms.location.Priority.PRIORITY_BALANCED_POWER_ACCURACY

                fusedLocationClient.getCurrentLocation(priority, null)
                    .addOnSuccessListener { location: android.location.Location? ->
                        if (location != null) {
                            val event = pendingEvent ?: "location:received"
                            val payload = JSONObject().apply {
                                put("latitude", location.latitude)
                                put("longitude", location.longitude)
                                put("accuracy", location.accuracy.toDouble())
                                put("altitude", location.altitude)
                                put("provider", location.provider)
                                if (pendingId != null) put("id", pendingId)
                            }
                            NativeActionCoordinator.dispatchEvent(requireActivity(), event, payload.toString())
                        } else {
                            dispatchError("Location returned null")
                        }
                    }
                    .addOnFailureListener { e ->
                        dispatchError("Failed to get location: ${e.message}")
                    }
            } catch (e: Exception) {
                dispatchError("Location error: ${e.message}")
            }
        }

        private fun dispatchError(message: String) {
            val event = pendingEvent ?: "location:received"
            val payload = JSONObject().apply {
                put("error", message)
                if (pendingId != null) put("id", pendingId)
            }
            NativeActionCoordinator.dispatchEvent(requireActivity(), event, payload.toString())
        }

        fun checkPermissions(id: String?, event: String?) {
            val status = if (ContextCompat.checkSelfPermission(requireContext(), Manifest.permission.ACCESS_FINE_LOCATION) == PackageManager.PERMISSION_GRANTED) 
                "granted" else "denied"
            val payload = JSONObject().apply {
                put("status", status)
                if (id != null) put("id", id)
            }
            // Ensure event is non-nullable for the static dispatch call
            NativeActionCoordinator.dispatchEvent(requireActivity(), event ?: "location:permission_status", payload.toString())
        }

        companion object {
            fun install(activity: FragmentActivity): LocationCoordinatorFragment =
                activity.supportFragmentManager.findFragmentByTag("LocationCoordinatorFragment") as? LocationCoordinatorFragment
                    ?: LocationCoordinatorFragment().also {
                        activity.supportFragmentManager.beginTransaction().add(it, "LocationCoordinatorFragment").commitNow()
                    }
        }
    }

    class GetCurrentPosition(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val fineAccuracy = parameters["fineAccuracy"] as? Boolean ?: false
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String
            Handler(Looper.getMainLooper()).post {
                LocationCoordinatorFragment.install(activity).requestLocation(fineAccuracy, id, event)
            }
            return emptyMap()
        }
    }

    class CheckPermissions(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String ?: "location:permission_status"
            Handler(Looper.getMainLooper()).post {
                LocationCoordinatorFragment.install(activity).checkPermissions(id, event)
            }
            return emptyMap()
        }
    }

    class RequestPermissions(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String ?: "location:permission_result"
            Handler(Looper.getMainLooper()).post {
                LocationCoordinatorFragment.install(activity).requestLocation(false, id, event)
            }
            return emptyMap()
        }
    }
}
