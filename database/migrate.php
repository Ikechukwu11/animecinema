<?php
require_once __DIR__ . '/../core/autoload.php';
load_env();
require_once __DIR__ . '/../core/main/database.php';

if (!function_exists('run_migrations')) {
    function run_migrations()
    {
        $folder = __DIR__ . '/migrations';

        if (!is_dir($folder)) {
            echo "❌ Migrations directory not found at: $folder\n";
            return;
        }

        echo "🚀 Starting Migration Sequence...\n";

        $files = glob($folder . '/*.php');

        if (empty($files)) {
            echo "⚠️ No migration files found.\n";
            return;
        }

        sort($files);

        foreach ($files as $file) {
            $filename = basename($file);

            echo "\n➡️ Running: $filename\n";

            try {
                call_user_func(function () use ($file) {
                    require $file;
                });

                echo "✅ Success: $filename\n";
            } catch (Throwable $e) {

                echo "❌ FAILED: $filename\n";
                echo "------------------------------------\n";

                echo "💥 Error: " . $e->getMessage() . "\n";
                echo "📄 File: " . $e->getFile() . "\n";
                echo "📍 Line: " . $e->getLine() . "\n";

                echo "\n🔎 Trace:\n";
                echo $e->getTraceAsString() . "\n";

                echo "------------------------------------\n";
                error_log(json_encode([
                    "Error: " . $e->getMessage(),
                    "File: " . $e->getFile(),
                    "Line: " . $e->getLine(),
                    "Trace: " . $e->getTraceAsString()
                ]));

                // Stop execution on first failure (recommended for migrations)
                exit(1);
            }
        }

        echo "\n====================================\n";
        echo "🎉 All database migrations successfully executed!\n";
    }
}

run_migrations();
