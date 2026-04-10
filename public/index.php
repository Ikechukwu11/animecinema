<?php
ob_start(); // MUST be first, no whitespace above
date_default_timezone_set('UTC');
$path = getenv('SESSION_SAVE_PATH') ?: __DIR__ . '/../storage/sessions';

if (!is_dir($path)) {
    mkdir($path, 0777, true);
}
ini_set('session.save_path', $path);
if (is_writable($path)) {
    session_save_path($path);
}

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', getenv('LOG_FILE') ?: __DIR__ . '/../logs/errors.txt');
set_error_handler(function ($severity, $message, $file, $line) {
    // Convert ALL PHP errors into exceptions
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// set_exception_handler(function ($e) {

//     $safeState = $_REQUEST ?? [];

//     // Avoid leaking sensitive fields
//     if (isset($safeState['password'])) {
//         unset($safeState['password']);
//     }

//     $debug = [
//         'message' => $e->getMessage(),
//         'file'    => $e->getFile(),
//         'line'    => $e->getLine(),
//         'trace'   => $e->getTrace(),
//         'request' => $safeState,
//     ];

//     // Automatically logs (uses your ini_set error_log config)
//     error_log(json_encode($debug));

//     // Output response (API or browser)
//     if (php_sapi_name() !== 'cli') {
//         http_response_code(500);
//         header('Content-Type: application/json');
//         echo json_encode([
//             'error' => 'Internal Server Error',
//             'debug' => $debug // remove in production
//         ], JSON_PRETTY_PRINT);
//     } else {
//         echo "💥 ERROR:\n";
//         echo json_encode($debug, JSON_PRETTY_PRINT) . "\n";
//     }
// });
require __DIR__ . '/../bootstrap.php';


// Dispatch router with injected dependencies based on SOLID
router_dispatch($_SERVER);

ob_end_flush();
