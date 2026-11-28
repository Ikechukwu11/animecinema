package com.nativephp.biometric

import android.os.Handler
import android.os.Looper
import android.util.Log
import androidx.biometric.BiometricManager
import androidx.biometric.BiometricPrompt
import androidx.core.content.ContextCompat
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.utils.NativeActionCoordinator

/**
 * Functions related to biometric authentication
 * Namespace: "Biometric.*"
 */
object BiometricFunctions {

    /**
     * Prompt for biometric authentication (Face ID, Fingerprint, etc.)
     */
    class Prompt(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String ?: "biometric:completed"

            Log.d("Biometric.Prompt", "🔐 Launching biometric prompt")

            Handler(Looper.getMainLooper()).post {
                try {
                    val biometricManager = BiometricManager.from(activity)
                    val status = biometricManager.canAuthenticate(
                        BiometricManager.Authenticators.BIOMETRIC_STRONG or
                        BiometricManager.Authenticators.BIOMETRIC_WEAK
                    )

                    if (status != BiometricManager.BIOMETRIC_SUCCESS) {
                        Log.w("Biometric", "⚠️ Biometric not available: $status")
                        NativeActionCoordinator.dispatchEvent(activity, event, """{"success": false}""")
                        return@post
                    }

                    val executor = ContextCompat.getMainExecutor(activity)
                    val biometricPrompt = BiometricPrompt(
                        activity,
                        executor,
                        object : BiometricPrompt.AuthenticationCallback() {
                            override fun onAuthenticationSucceeded(result: BiometricPrompt.AuthenticationResult) {
                                super.onAuthenticationSucceeded(result)
                                val payload = org.json.JSONObject().apply {
                                    put("success", true)
                                    if (id != null) put("id", id)
                                }
                                NativeActionCoordinator.dispatchEvent(activity, event, payload.toString())
                            }

                            override fun onAuthenticationFailed() {
                                super.onAuthenticationFailed()
                                val payload = org.json.JSONObject().apply {
                                    put("success", false)
                                    if (id != null) put("id", id)
                                }
                                NativeActionCoordinator.dispatchEvent(activity, event, payload.toString())
                            }

                            override fun onAuthenticationError(code: Int, msg: CharSequence) {
                                super.onAuthenticationError(code, msg)
                                val payload = org.json.JSONObject().apply {
                                    put("success", false)
                                    if (id != null) put("id", id)
                                }
                                NativeActionCoordinator.dispatchEvent(activity, event, payload.toString())
                            }
                        }
                    )

                    val promptInfo = BiometricPrompt.PromptInfo.Builder()
                        .setTitle("Verify Identity")
                        .setSubtitle("Biometric authentication required")
                        .setNegativeButtonText("Cancel")
                        .build()

                    biometricPrompt.authenticate(promptInfo)
                } catch (e: Exception) {
                    Log.e("Biometric.Prompt", "❌ Error: ${e.message}", e)
                }
            }

            return emptyMap()
        }
    }
}
