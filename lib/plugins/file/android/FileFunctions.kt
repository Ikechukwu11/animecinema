package com.nativephp.file

import androidx.fragment.app.FragmentActivity
import com.nativephp.mobile.bridge.BridgeFunction
import java.io.File

/**
 * Functions related to file operations
 * Namespace: "File.*"
 */
object FileFunctions {

    class Move(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val from = parameters["from"] as? String
            val to = parameters["to"] as? String

            if (from.isNullOrEmpty() || to.isNullOrEmpty()) {
                return mapOf("success" to false, "error" to "Parameters 'from' and 'to' are required")
            }

            return try {
                val sourceFile = File(from)
                val destFile = File(to)

                if (!sourceFile.exists()) {
                    return mapOf("success" to false, "error" to "Source file does not exist")
                }

                destFile.parentFile?.mkdirs()

                val success = sourceFile.renameTo(destFile)
                if (success) {
                    mapOf("success" to true)
                } else {
                    // Fallback to copy + delete if rename fails
                    sourceFile.inputStream().use { input ->
                        destFile.outputStream().use { output ->
                            input.copyTo(output)
                        }
                    }
                    sourceFile.delete()
                    mapOf("success" to true)
                }
            } catch (e: Exception) {
                mapOf("success" to false, "error" to (e.message ?: "Unknown error"))
            }
        }
    }

    class Copy(private val activity: FragmentActivity) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val from = parameters["from"] as? String
            val to = parameters["to"] as? String

            if (from.isNullOrEmpty() || to.isNullOrEmpty()) {
                return mapOf("success" to false, "error" to "Parameters 'from' and 'to' are required")
            }

            return try {
                val sourceFile = File(from)
                val destFile = File(to)

                if (!sourceFile.exists()) {
                    return mapOf("success" to false, "error" to "Source file does not exist")
                }

                destFile.parentFile?.mkdirs()

                sourceFile.inputStream().use { input ->
                    destFile.outputStream().use { output ->
                        input.copyTo(output)
                    }
                }
                mapOf("success" to true)
            } catch (e: Exception) {
                mapOf("success" to false, "error" to (e.message ?: "Unknown error"))
            }
        }
    }
}
