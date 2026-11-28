package com.nativephp.mobile.utils

import android.content.ContentValues
import android.content.Context
import android.media.MediaRecorder
import android.net.Uri
import android.os.Build
import android.provider.MediaStore
import android.util.Log
import java.io.File
import java.io.IOException

/**
 * MicrophoneRecorder manages audio recording functionality for NativePHP
 * Handles recording state, file management, and MediaRecorder lifecycle
 */
class MicrophoneRecorder(
    private val context: Context,
    private val enableBackgroundRecording: Boolean = false
) {

    companion object {
        private const val TAG = "MicrophoneRecorder"
    }

    private var mediaRecorder: MediaRecorder? = null
    private var currentRecordingUri: Uri? = null
    private var recordingState: RecordingState = RecordingState.IDLE
    private var lastRecordingPath: String? = null
    private var currentFileDescriptor: android.os.ParcelFileDescriptor? = null

    enum class RecordingState {
        IDLE,
        RECORDING,
        PAUSED
    }

    /**
     * Start a new audio recording
     * @return true if recording started successfully, false otherwise
     */
    fun start(): Boolean {
        if (recordingState != RecordingState.IDLE) {
            Log.w(TAG, "⚠️ Cannot start recording - current state: $recordingState")
            return false
        }

        return try {
            val resolver = context.contentResolver

            // Create audio file in MediaStore (device's Music/Recordings directory)
            val audioUri = resolver.insert(
                MediaStore.Audio.Media.EXTERNAL_CONTENT_URI,
                ContentValues().apply {
                    put(MediaStore.Audio.Media.DISPLAY_NAME, "Recording_${System.currentTimeMillis()}.m4a")
                    put(MediaStore.Audio.Media.MIME_TYPE, "audio/mp4")
                    put(MediaStore.Audio.Media.RELATIVE_PATH, "Music/Recordings")
                }
            ) ?: run {
                Log.e(TAG, "❌ Failed to create audio URI in MediaStore")
                return false
            }

            currentRecordingUri = audioUri
            Log.d(TAG, "🎤 Audio URI created: $currentRecordingUri")

            // Get ParcelFileDescriptor - store it so we can close it later
            currentFileDescriptor = resolver.openFileDescriptor(audioUri, "w")
                ?: run {
                    Log.e(TAG, "❌ Failed to get file descriptor")
                    cleanup()
                    return false
                }

            // Initialize MediaRecorder
            mediaRecorder = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                MediaRecorder(context)
            } else {
                @Suppress("DEPRECATION")
                MediaRecorder()
            }

            mediaRecorder?.apply {
                setAudioSource(MediaRecorder.AudioSource.MIC)
                setOutputFormat(MediaRecorder.OutputFormat.MPEG_4)
                setAudioEncoder(MediaRecorder.AudioEncoder.AAC)
                setAudioEncodingBitRate(128000)
                setAudioSamplingRate(44100)
                setOutputFile(currentFileDescriptor!!.fileDescriptor)

                prepare()
                start()
            }

            recordingState = RecordingState.RECORDING
            Log.d(TAG, "🎤 Recording started successfully")
            true
        } catch (e: Exception) {
            Log.e(TAG, "❌ Exception starting recording", e)
            cleanup()
            false
        }
    }

    /**
     * Stop the current recording
     * @return absolute path to the recorded file, or null if no recording or error
     */
    fun stop(): String? {
        if (recordingState == RecordingState.IDLE) {
            Log.w(TAG, "⚠️ Cannot stop recording - no active recording")
            return null
        }

        return try {
            mediaRecorder?.apply {
                if (recordingState == RecordingState.PAUSED && Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
                    resume()
                }
                stop()
                release()
            }
            mediaRecorder = null

            // Get the actual file path from the MediaStore URI
            val filePath = currentRecordingUri?.let { getAudioPathFromUri(it) }
            lastRecordingPath = filePath
            recordingState = RecordingState.IDLE

            Log.d(TAG, "⏹️ Recording stopped: $filePath")
            filePath
        } catch (e: Exception) {
            Log.e(TAG, "❌ Exception stopping recording", e)
            cleanup()
            null
        }
    }

    private fun getAudioPathFromUri(uri: Uri): String? {
        return try {
            val cacheFile = File(context.cacheDir, "audio_${System.currentTimeMillis()}.m4a")
            context.contentResolver.openInputStream(uri)?.use { input ->
                cacheFile.outputStream().buffered(64 * 1024).use { output ->
                    input.copyTo(output)
                }
            }
            try {
                context.contentResolver.delete(uri, null, null)
            } catch (e: Exception) {}
            cacheFile.absolutePath
        } catch (e: Exception) {
            Log.e(TAG, "❌ Error copying audio from URI: ${e.message}", e)
            null
        }
    }

    fun pause() {
        if (recordingState != RecordingState.RECORDING) return
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
            try {
                mediaRecorder?.pause()
                recordingState = RecordingState.PAUSED
                Log.d(TAG, "⏸️ Recording paused")
            } catch (e: Exception) {}
        }
    }

    fun resume() {
        if (recordingState != RecordingState.PAUSED) return
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
            try {
                mediaRecorder?.resume()
                recordingState = RecordingState.RECORDING
                Log.d(TAG, "▶️ Recording resumed")
            } catch (e: Exception) {}
        }
    }

    fun getStatus(): String {
        return when (recordingState) {
            RecordingState.IDLE -> "idle"
            RecordingState.RECORDING -> "recording"
            RecordingState.PAUSED -> "paused"
        }
    }

    fun getLastRecording(): String? = lastRecordingPath

    private fun cleanup() {
        try { mediaRecorder?.release() } catch (e: Exception) {}
        mediaRecorder = null
        try { currentFileDescriptor?.close() } catch (e: Exception) {}
        currentFileDescriptor = null
        recordingState = RecordingState.IDLE
    }

    fun release() {
        cleanup()
        currentRecordingUri = null
        lastRecordingPath = null
    }
}
