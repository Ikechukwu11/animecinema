package com.nativephp.share

import android.content.Context
import android.content.Intent
import android.util.Log
import androidx.core.content.FileProvider
import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import java.io.File

/**
 * Functions related to native share sheet
 * Namespace: "Share.*"
 */
object ShareFunctions {

    class Url(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val title = parameters["title"] as? String ?: ""
            val text = parameters["text"] as? String ?: ""
            val url = parameters["url"] as? String ?: ""

            if (url.isEmpty()) {
                return mapOf("error" to "URL parameter is required")
            }

            try {
                val intent = Intent(Intent.ACTION_SEND).apply {
                    type = "text/plain"
                    if (title.isNotEmpty()) {
                        putExtra(Intent.EXTRA_SUBJECT, title)
                    }
                    val shareText = if (text.isNotEmpty()) "$text\n\n$url" else url
                    putExtra(Intent.EXTRA_TEXT, shareText)
                }

                val chooser = Intent.createChooser(intent, title.ifEmpty { "Share" })
                chooser.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                activity.startActivity(chooser)
            } catch (e: Exception) {
                return mapOf("error" to (e.message ?: "Unknown error"))
            }

            return emptyMap()
        }
    }

    class File(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val title = parameters["title"] as? String ?: ""
            val message = parameters["message"] as? String ?: ""
            val filePath = parameters["filePath"] as? String

            try {
                cleanupOldShareFiles(activity)

                val intent = Intent(Intent.ACTION_SEND).apply {
                    if (!filePath.isNullOrEmpty()) {
                        val file = File(filePath)

                        if (file.exists()) {
                            val fileToShare = if (file.absolutePath.contains("app_storage")) {
                                val shareDir = File(activity.cacheDir, "share")
                                shareDir.mkdirs()
                                val tempFile = File(shareDir, file.name)
                                file.inputStream().use { input ->
                                    tempFile.outputStream().use { output ->
                                        input.copyTo(output)
                                    }
                                }
                                tempFile
                            } else {
                                file
                            }

                            val uri = FileProvider.getUriForFile(
                                activity,
                                "${activity.packageName}.fileprovider",
                                fileToShare
                            )

                            val mimeType = getMimeTypeFromExtension(file.extension)
                            type = mimeType
                            putExtra(Intent.EXTRA_STREAM, uri)
                            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)

                            if (title.isNotEmpty()) putExtra(Intent.EXTRA_SUBJECT, title)
                            if (message.isNotEmpty()) putExtra(Intent.EXTRA_TEXT, message)
                        } else {
                            type = "text/plain"
                            putExtra(Intent.EXTRA_SUBJECT, title)
                            putExtra(Intent.EXTRA_TEXT, message)
                        }
                    } else {
                        type = "text/plain"
                        putExtra(Intent.EXTRA_SUBJECT, title)
                        putExtra(Intent.EXTRA_TEXT, message)
                    }
                }

                val chooser = Intent.createChooser(intent, title)
                chooser.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                activity.startActivity(chooser)
            } catch (e: Exception) {
                return mapOf("error" to (e.message ?: "Unknown error"))
            }

            return emptyMap()
        }

        private fun getMimeTypeFromExtension(extension: String): String {
            return when (extension.lowercase()) {
                "m4a", "aac" -> "audio/mp4"
                "mp3" -> "audio/mpeg"
                "wav" -> "audio/wav"
                "ogg" -> "audio/ogg"
                "mp4", "m4v" -> "video/mp4"
                "mov" -> "video/quicktime"
                "jpg", "jpeg" -> "image/jpeg"
                "png" -> "image/png"
                "gif" -> "image/gif"
                "webp" -> "image/webp"
                "pdf" -> "application/pdf"
                "txt" -> "text/plain"
                else -> "*/*"
            }
        }

        private fun cleanupOldShareFiles(context: Context) {
            try {
                val shareDir = File(context.cacheDir, "share")
                if (!shareDir.exists()) return
                val oneHourAgo = System.currentTimeMillis() - (60 * 60 * 1000)
                shareDir.listFiles()?.forEach { file ->
                    if (file.lastModified() < oneHourAgo) file.delete()
                }
            } catch (_: Exception) {}
        }
    }
}
