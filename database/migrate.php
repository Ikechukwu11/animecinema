<?php
// Formally map dependencies accurately for CLI execution contexts bypassing webserver roots
require_once __DIR__ . '/../core/autoload.php';
load_env(__DIR__ . '/../.env');
require_once __DIR__ . '/../core/database.php';

function run_migrations() {
    $folder = __DIR__ . '/migrations';
    if (!is_dir($folder)) {
        echo "Migrations directory not found at $folder\n";
        return;
    }
    
    echo "Starting Migration Sequence...\n";
    
    $files = glob($folder . '/*.php');
    if (empty($files)) {
        echo "No migration files found.\n";
        return;
    }
    
    // Process files ascending sequentially enforcing schema relational orders natively
    sort($files);
    
    foreach ($files as $file) {
        echo "Running: " . basename($file) . "...\n";
        // Safely isolate each script locally inside callback contexts preventing variable clashes
        call_user_func(function() use ($file) {
            require $file;
        });
    }
    
    echo "====================================\n";
    echo "All database migrations successfully executed!\n";
}

run_migrations();
