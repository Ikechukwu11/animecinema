package com.nativephp.microphone

import android.Manifest
import android.content.Context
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
import com.nativephp.mobile.utils.MicrophoneRecorder
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONObject

/**
 * Functions related to microphone recording operations
 * Namespace: "Microphone.*"
 */
object MicrophoneFunctions {

    private var recorder: MicrophoneRecorder? = null

    class MicrophoneCoordinatorFragment : Fragment() {
        private var pendingId: String? = null
        private var pendingEvent: String? = null

        private val requestPermissionLauncher = registerForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
            if (granted) proceedWithStart()
        }

        fun startRecording(id: String?, event: String?) {
            pendingId = id
            pendingEvent = event
            
            if (ContextCompat.checkSelfPermission(requireContext(), Manifest.permission.RECORD_AUDIO) != PackageManager.PERMISSION_GRANTED) {
                requestPermissionLauncher.launch(Manifest.permission.RECORD_AUDIO)
                return
            }
            proceedWithStart()
        }

        private fun proceedWithStart() {
            if (recorder == null) recorder = MicrophoneRecorder(requireContext())
            if (recorder?.start() == true) {
                // Recording started
            }
        }

        fun stopRecording() {
            val path = recorder?.stop()
            if (path != null) {
                val event = pendingEvent ?: "microphone:recorded"
                val payload = JSONObject().apply {
                    put("path", path)
                    put("mimeType", "audio/m4a")
                    if (pendingId != null) put("id", pendingId)
                }
                NativeActionCoordinator.dispatchEvent(requireActivity(), event, payload.toString())
            }
        }

        companion object {
            fun install(activity: FragmentActivity): MicrophoneCoordinatorFragment =
                activity.supportFragmentManager.findFragmentByTag("MicrophoneCoordinatorFragment") as? MicrophoneCoordinatorFragment
                    ?: MicrophoneCoordinatorFragment().also {
                        activity.supportFragmentManager.beginTransaction().add(it, "MicrophoneCoordinatorFragment").commitNow()
                    }
        }
    }

    class Start(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String
            Handler(Looper.getMainLooper()).post {
                MicrophoneCoordinatorFragment.install(activity).startRecording(id, event)
            }
            return emptyMap()
        }
    }

    class Stop(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            Handler(Looper.getMainLooper()).post {
                MicrophoneCoordinatorFragment.install(activity).stopRecording()
            }
            return emptyMap()
        }
    }

    class Pause(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            recorder?.pause()
            return emptyMap()
        }
    }

    class Resume(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            recorder?.resume()
            return emptyMap()
        }
    }

    class GetStatus(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val status = recorder?.getStatus() ?: "idle"
            return mapOf("status" to status)
        }
    }

    class GetRecording(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val path = recorder?.getLastRecording()
            return mapOf("path" to (path ?: ""))
        }
    }
}
