package com.nativephp.camera

import android.Manifest
import android.content.ContentValues
import android.content.Context
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.provider.MediaStore
import android.util.Log
import androidx.activity.result.PickVisualMediaRequest
import androidx.activity.result.contract.ActivityResultContracts
import androidx.core.content.ContextCompat
import androidx.fragment.app.Fragment
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.utils.NativeActionCoordinator
import org.json.JSONArray
import org.json.JSONObject
import java.io.File

/**
 * Functions related to camera operations
 * Namespace: "Camera.*"
 */
object CameraFunctions {

    class CameraCoordinatorFragment : Fragment() {
        private var pendingPhotoUri: Uri? = null
        private var pendingPhotoId: String? = null
        private var pendingPhotoEvent: String? = null

        private val cameraLauncher = registerForActivityResult(ActivityResultContracts.TakePicture()) { success ->
            val context = context ?: return@registerForActivityResult
            val event = pendingPhotoEvent ?: "camera:photo_taken"
            
            if (success && pendingPhotoUri != null) {
                val dst = File(context.cacheDir, "captured_${System.currentTimeMillis()}.jpg")
                try {
                    context.contentResolver.openInputStream(pendingPhotoUri!!)!!.use { input ->
                        dst.outputStream().use { output -> input.copyTo(output) }
                    }
                    val payload = JSONObject().apply {
                        put("path", dst.absolutePath)
                        put("mimeType", "image/jpeg")
                        if (pendingPhotoId != null) put("id", pendingPhotoId)
                    }
                    NativeActionCoordinator.dispatchEvent(requireActivity(), event, payload.toString())
                } catch (e: Exception) {
                    Log.e("CameraCoordinator", "Error processing photo: ${e.message}")
                }
            }
            pendingPhotoUri = null
        }

        private val galleryLauncher = registerForActivityResult(ActivityResultContracts.PickMultipleVisualMedia()) { uris ->
            val event = pendingPhotoEvent ?: "gallery:media_selected"
            if (uris.isNotEmpty()) {
                val files = JSONArray()
                uris.forEach { uri ->
                    files.put(JSONObject().apply { put("uri", uri.toString()) })
                }
                val payload = JSONObject().apply {
                    put("success", true)
                    put("files", files)
                    put("count", uris.size)
                    if (pendingPhotoId != null) put("id", pendingPhotoId)
                }
                NativeActionCoordinator.dispatchEvent(requireActivity(), event, payload.toString())
            }
        }

        fun launchCamera(id: String?, event: String?) {
            pendingPhotoId = id
            pendingPhotoEvent = event
            
            if (ContextCompat.checkSelfPermission(requireContext(), Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) {
                requestPermissionLauncher.launch(Manifest.permission.CAMERA)
                return
            }
            proceedWithCamera()
        }

        private val requestPermissionLauncher = registerForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
            if (granted) proceedWithCamera()
        }

        private fun proceedWithCamera() {
            val resolver = requireContext().contentResolver
            val uri = resolver.insert(MediaStore.Images.Media.EXTERNAL_CONTENT_URI, ContentValues().apply {
                put(MediaStore.Images.Media.TITLE, "NativePHP_${System.currentTimeMillis()}")
                put(MediaStore.Images.Media.MIME_TYPE, "image/jpeg")
            }) ?: return
            pendingPhotoUri = uri
            cameraLauncher.launch(uri)
        }

        fun launchGallery(multiple: Boolean, id: String?, event: String?) {
            pendingPhotoId = id
            pendingPhotoEvent = event
            galleryLauncher.launch(PickVisualMediaRequest(ActivityResultContracts.PickVisualMedia.ImageAndVideo))
        }

        companion object {
            fun install(activity: FragmentActivity): CameraCoordinatorFragment =
                activity.supportFragmentManager.findFragmentByTag("CameraCoordinatorFragment") as? CameraCoordinatorFragment
                    ?: CameraCoordinatorFragment().also {
                        activity.supportFragmentManager.beginTransaction().add(it, "CameraCoordinatorFragment").commitNow()
                    }
        }
    }

    class GetPhoto(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String
            Handler(Looper.getMainLooper()).post {
                CameraCoordinatorFragment.install(activity).launchCamera(id, event)
            }
            return emptyMap()
        }
    }

    class RecordVideo(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            // Video recording stub for now
            return emptyMap()
        }
    }

    class PickMedia(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val multiple = parameters["multiple"] as? Boolean ?: false
            val id = parameters["id"] as? String
            val event = parameters["event"] as? String
            Handler(Looper.getMainLooper()).post {
                CameraCoordinatorFragment.install(activity).launchGallery(multiple, id, event)
            }
            return emptyMap()
        }
    }
}
