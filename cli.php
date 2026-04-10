<?php
// core/cli.php – procedural wrapper to invoke the CLI script (k)

/**
 * Execute a CLI command defined in the `k` script.
 * Returns the captured output as a string.
 */
function run_cli(string $command): string
{
    $cliPath = __DIR__ . '/k';
    if (!file_exists($cliPath)) {
        return "CLI script not found at $cliPath\n";
    }

    // Run it as a real process
    $descriptors = [
        0 => ['pipe', 'r'], // stdin
        1 => ['pipe', 'w'], // stdout
        2 => ['pipe', 'w'], // stderr
    ];

    $process = proc_open("php " . escapeshellarg($cliPath) . " " . $command, $descriptors, $pipes);

    if (!is_resource($process)) {
        return "Failed to start CLI process\n";
    }

    // Capture stdout and stderr
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);

    fclose($pipes[0]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    proc_close($process);

    return $output . ($error ? "\n[ERR] $error" : '');
}
