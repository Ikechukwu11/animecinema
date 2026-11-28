<?php
// bootstrap_native.php — Specialized bootstrap for classic PHP interpreter mode (per-request instance).

require_once __DIR__ . '/bootstrap.php';

// Forcefully map Kotlin's nativeSetEnv HTTP_COOKIE into $_COOKIE
// because php_execute_script doesn't have a SAPI cookie reader attached.
$cookieEnv = getenv('HTTP_COOKIE') ?: (isset($_SERVER['HTTP_COOKIE']) ? $_SERVER['HTTP_COOKIE'] : '');
$parsedCookies = [];

if ($cookieEnv) {
    foreach (explode(';', $cookieEnv) as $pair) {
        $parts = explode('=', $pair, 2);
        if (count($parts) === 2) {
            $k = trim($parts[0]);
            $v = urldecode(trim($parts[1]));
            $_COOKIE[$k] = $v;
            $parsedCookies[$k] = $v;
        }
    }
}

// Forcefully map Kotlin's nativeSetEnv QUERY_STRING into $_GET
$queryEnv = getenv('QUERY_STRING') ?: (isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '');
if ($queryEnv) {
    parse_str($queryEnv, $parsedGet);
    $_GET = array_merge($_GET ?? [], $parsedGet);
    $_REQUEST = array_merge($_REQUEST ?? [], $parsedGet);
}

ob_start();

try {
    $path = getenv('SESSION_SAVE_PATH') ?: __DIR__ . '/storage/sessions';
    if (!is_dir($path)) {
        @mkdir($path, 0777, true);
    }
    ini_set('session.save_path', $path);

    if (session_status() === PHP_SESSION_NONE) {
        $sname = session_name();
        $injectedId = null;
        if (!empty($_COOKIE[$sname])) {
            $injectedId = $_COOKIE[$sname];
            session_id($injectedId);
        }
        session_start();

        // Debugging dump
        $log = "[" . date('H:i:s') . "] METHOD: " . getenv('REQUEST_METHOD') . " URI: " . getenv('REQUEST_URI') . "\n";
        $log .= "Raw HTTP_COOKIE env: " . ($cookieEnv ?: 'EMPTY') . "\n";
        $log .= "Parsed cookies: " . json_encode($parsedCookies) . "\n";
        $log .= "Session Name: " . $sname . "\n";
        $log .= "Injected ID: " . ($injectedId ?: 'NONE') . "\n";
        $log .= "Active Session ID: " . session_id() . "\n";
        $log .= str_repeat('-', 40) . "\n";
        //@file_put_contents(__DIR__ . '/storage/session_debug.txt', $log, FILE_APPEND);
    }

    // Procedural router dispatcher. It naturally acts upon $_SERVER modifications
    // made by the Android JVM C environment prior to executing this script.
    router_dispatch($_SERVER);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Internal Server Error',
        'message' => $e->getMessage()
    ]);
    error_log("Procedural Native Dispatch Error (Classic): " . $e->getMessage());
}

$content = ob_get_clean();
$code = http_response_code() ?: 200;

$statusTexts = [
    200 => 'OK',
    201 => 'Created',
    204 => 'No Content',
    301 => 'Moved Permanently',
    302 => 'Found',
    400 => 'Bad Request',
    401 => 'Unauthorized',
    403 => 'Forbidden',
    404 => 'Not Found',
    419 => 'Page Expired',
    500 => 'Internal Server Error'
];
$status = $statusTexts[$code] ?? 'OK';

// Extract headers before clearing them
$headers = headers_list();

//@file_put_contents(__DIR__ . '/storage/session_debug.txt', "OUTBOUND HEADERS: " . json_encode($headers) . "\n\n", FILE_APPEND);

// Crucial for persistent memory runtime loop isolation.
header_remove();

// The Kotlin implementation expects these exactly.
echo "HTTP/1.1 {$code} {$status}\r\n";
foreach ($headers as $header) {
    echo $header . "\r\n";
}

// Two blank lines signifies end of headers.
echo "\r\n";

// Dump actual content.
echo $content;

// Explicitly write and close the session to persist data locally
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
