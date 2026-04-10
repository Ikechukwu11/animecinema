# Modular Native Plugin System

The `php/lite` framework uses a procedural, manifest-driven plugin system to manage native Android bridge interactions.

## 📁 File Structure

Plugins are located in `lib/plugins/` and follow a strict directory naming convention:

```text
lib/plugins/
└── {plugin_name}/
    ├── plugin.php       # Procedural PHP wrappers
    ├── plugin.json       # Manifest (permissions & bridge info)
    └── android/         # (Optional) Kotlin bridge source code (.kt files)
```

## 📜 Plugin Manifest (`plugin.json`)

The manifest tells the framework how to compile the plugin into the Android project.

```json
{
    "name": "device",
    "description": "Short description",
    "permissions": [
        "android.permission.VIBRATE"
    ],
    "bridge": {
        "kotlin_namespace": "com.nativephp.device",
        "functions": [
            "Haptics.Vibrate",
            "Device.GetId"
        ]
    }
}
```

- **permissions**: Array of Android manifest permissions to inject.
- **kotlin_namespace**: The package where the native bridge functions are defined.
- **functions**: The specific `Domain.Method` calls exported by this plugin.

## 🛠️ Compilation

To sync your plugins with the Android codebase, use the `m` CLI:

```powershell
php m plugins
```

This command performs three automated tasks:
1. **Manifest Injection**: Merges `<uses-permission>` tags into `AndroidManifest.xml`.
2. **Kotlin Sync**: Copies any `.kt` files from the plugin's `android/` folder to the Android project (`app/src/main/java/{package}/plugins/{plugin}`).
3. **Bridge Registration**: Re-generates `PluginBridgeFunctionRegistration.kt` with all plugin functions correctly mapped based on the manifest.

## 🚀 Loading

Plugins are automatically discovered and loaded by `core/native/native_plugins_loader.php`. When adding a new plugin, simply create the folder and it will be available globally.

## 🛡️ Best Practices
- **Namespace Consistency**: Always prefix plugin functions with `native_{plugin}_` (e.g., `native_dialog_toast`).
- **Bridge Mapping**: Ensure the functions in `nativephp.json` match the exact string expected by your Android BridgeRouter.
- **Permission Tracking**: Explicitly list all required permissions in the manifest to ensure they are added during compilation.
