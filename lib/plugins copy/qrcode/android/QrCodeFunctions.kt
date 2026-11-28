package com.nativephp.qrcode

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
import org.json.JSONArray
import org.json.JSONObject

/**
 * Functions related to QR code and barcode scanning
 * Namespace: "QrCode.*"
 */
object QrcodeFunctions {

    class QrScannerCoordinatorFragment : Fragment() {
        private var pendingId: String? = null
        private var pendingEvent: String? = null

        private val requestPermissionLauncher = registerForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
            if (granted) proceedWithScanner()
        }

        fun startScanner(prompt: String, continuous: Boolean, formats: ArrayList<String>, id: String?, event: String?) {
            pendingId = id
            pendingEvent = event
            
            if (ContextCompat.checkSelfPermission(requireContext(), Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) {
                requestPermissionLauncher.launch(Manifest.permission.CAMERA)
                return
            }
            proceedWithScanner()
        }

        private fun proceedWithScanner() {
            // Stub for now - returning a mock scan result
            val event = pendingEvent ?: "qrcode:scanned"
            val payload = JSONObject().apply {
                put("result", "MOCK_SCAN_RESULT")
                put("format", "QR_CODE")
                if (pendingId != null) put("id", pendingId)
            }
            NativeActionCoordinator.dispatchEvent(requireActivity(), event, payload.toString())
        }

        companion object {
            fun install(activity: FragmentActivity): QrScannerCoordinatorFragment =
                activity.supportFragmentManager.findFragmentByTag("QrScannerCoordinatorFragment") as? QrScannerCoordinatorFragment
                    ?: QrScannerCoordinatorFragment().also {
                        activity.supportFragmentManager.beginTransaction().add(it, "QrScannerCoordinatorFragment").commitNow()
                    }
        }
    }

    class Scan(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val prompt = parameters["prompt"] as? String ?: "Scan QR Code"
            val continuous = parameters["continuous"] as? Boolean ?: false
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String

            val formats = ArrayList<String>()
            when (val formatsParam = parameters["formats"]) {
                is JSONArray -> {
                    for (i in 0 until formatsParam.length()) {
                        formatsParam.optString(i)?.let { formats.add(it) }
                    }
                }
                is List<*> -> {
                    formatsParam.filterIsInstance<String>().forEach { formats.add(it) }
                }
            }

            Handler(Looper.getMainLooper()).post {
                QrScannerCoordinatorFragment.install(activity).startScanner(prompt, continuous, formats, id, event)
            }

            return emptyMap()
        }
    }
}
