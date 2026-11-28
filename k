#!/usr/bin/env php
<?php

$command = $argv[1] ?? null;


// Helper function: recursively add folder to zip
function addFolderToZip($zip, $folder, $basePath, $excludes = [])
{
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($files as $file) {
        $relativePath = str_replace($basePath . DIRECTORY_SEPARATOR, '', $file->getPathname());

        // Check excludes
        $skip = false;
        foreach ($excludes as $pattern) {
            if (fnmatch($pattern, $relativePath)) {
                $skip = true;
                break;
            }
        }
        if ($skip) continue;

        if ($file->isDir()) {
            $zip->addEmptyDir($relativePath);
        } else {
            $zip->addFile($file->getPathname(), $relativePath);
        }
    }
}

switch ($command) {

    case 'tailwind:watch':
        echo "Starting Tailwind CSS watch...\n";
        passthru("tailwindcssv3 -i lib/tailwindcss/input.css -o public/assets/css/app.css --config lib/tailwindcss/tailwind.config.js --watch");
        break;

    case 'js:watch':
        echo "Starting JS watch (esbuild)...\n";
        passthru("esbuild lib/js/*.js --bundle --minify --outdir=public/assets/js --watch");
        break;

    case 'watch':
        echo "Starting Tailwind + JS watch in a single terminal...\n";

        $commands = [
            "Tailwind CSS" => "tailwindcssv3 -i lib/tailwindcss/input.css -o public/assets/css/app.css --config lib/tailwindcss/tailwind.config.js --watch",
            "JS Watch" => "esbuild lib/js/*.js --bundle --minify --outdir=public/assets/js --watch"
        ];

        foreach ($commands as $name => $cmd) {
            echo "Starting $name...\n";

            $descriptors = [
                0 => ["pipe", "r"],  // stdin
                1 => ["pipe", "w"],  // stdout
                2 => ["pipe", "w"],  // stderr
            ];

            $process = proc_open($cmd, $descriptors, $pipes);

            if (is_resource($process)) {
                // Non-blocking read from stdout and stderr
                stream_set_blocking($pipes[1], false);
                stream_set_blocking($pipes[2], false);

                // Save process info for later
                $processes[$name] = [
                    "process" => $process,
                    "stdout" => $pipes[1],
                    "stderr" => $pipes[2],
                ];
            } else {
                echo "Failed to start $name\n";
            }
        }

        // Main loop to read outputs
        while (true) {
            foreach ($processes as $name => $data) {
                $out = stream_get_contents($data["stdout"]);
                $err = stream_get_contents($data["stderr"]);

                if ($out) echo "[$name] $out";
                if ($err) echo "[$name][ERR] $err";
            }

            usleep(100000); // 0.1s delay
        }

        break;

    case 'tailwind:build':
        echo "Building Tailwind CSS for production...\n";
        passthru("tailwindcssv3 -i lib/tailwindcss/input.css -o public/assets/css/app.css --config lib/tailwindcss/tailwind.config.js --minify");
        break;

    case 'js:build':
        echo "Building JS for production...\n";
        passthru("esbuild lib/js/*.js --bundle --minify --outdir=public/assets/js");
        break;

    case 'build':
        echo "Building CSS + JS for production...\n";
        passthru("bash lib/scripts/build-prod.sh");
        break;

    case 'migrate':
        echo "=== Running database migrations ===\n";
        // $ret = 0;
        // passthru('php database/migrate.php', $ret);
        // if ($ret !== 0) {
        //     echo "Migration script failed with exit code $ret\n";
        //     exit($ret);
        // }
        // echo "Migrations completed successfully.\n";

        try {
            require __DIR__ . '/database/migrate.php';
            echo "Migrations completed successfully.\n";
        } catch (Throwable $e) {
            echo "Migration failed: " . $e->getMessage() . "\n";
            error_log($e->getMessage());
            return;
        }
        break;

    case 'migrate-force':
        echo "=== Running database migrations with force ===\n";
        putenv('MIGRATE_FORCE=1');
        $ret = 0;
        passthru('php database/migrate.php', $ret);
        if ($ret !== 0) {
            echo "Forced migration script failed with exit code $ret\n";
            exit($ret);
        }
        echo "Forced migrations completed successfully.\n";
        break;

    case 'zip':
        echo "Creating project zip...\n";

        $zipFile = __DIR__ . "/project-" . date("Ymd-His") . ".zip";
        $zip = new ZipArchive();

        if ($zip->open($zipFile, ZipArchive::CREATE) !== TRUE) {
            die("Cannot open <$zipFile>\n");
        }

        $basePath = realpath(__DIR__);

        $excludes = [
            'lib/tailwindcss/',
            'lib/js/',
            'public/storage/avatars/',
            '.env',
            '*.git*',
            '*.DS_Store',
            '*.zip',
            '*.bat',
            '*.sh',
            '*.log',
            'errors.txt',
            '*.sqlite',
            'database/seeders/',
            '.trae/',
            'k',

        ];

        $rii = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($basePath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($rii as $file) {
            $filePath = $file->getPathname();
            $relativePath = str_replace($basePath . DIRECTORY_SEPARATOR, '', $filePath);
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath); // <--- normalize

            // Skip excluded paths
            $skip = false;
            foreach ($excludes as $pattern) {
                if (substr($pattern, -1) === '/') {
                    if (strpos($relativePath . '/', $pattern) === 0) {
                        $skip = true;
                        break;
                    }
                } else {
                    if (fnmatch($pattern, $relativePath)) {
                        $skip = true;
                        break;
                    }
                }
            }
            if ($skip) continue;

            if ($file->isDir()) {
                $zip->addEmptyDir($relativePath);
            } else {
                $zip->addFile($filePath, $relativePath);
            }
        }

        $zip->close();
        echo "Project zipped successfully: $zipFile\n";
        break;



    default:
        echo "Usage:\n";
        echo "  php k tailwind:watch     # Tailwind CSS watch\n";
        echo "  php k js:watch           # JS watch\n";
        echo "  php k watch              # Tailwind + JS watch in parallel\n";
        echo "  php k tailwind:build     # Tailwind production build\n";
        echo "  php k js:build           # JS production build\n";
        echo "  php k build              # Build CSS + JS for production\n";
        echo "  php k migrate            # Run database migrations\n";

        break;
}
