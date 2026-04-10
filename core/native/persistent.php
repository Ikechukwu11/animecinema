<?php

require_once __DIR__ . '/../../bootstrap.php';

function native_persistent_dispatch()
{
    // Forcefully map Kotlin's nativeSetEnv HTTP_COOKIE into $_COOKIE
    // because zend_eval_string skips the SAPI cookie reader.
    $cookieEnv = getenv('HTTP_COOKIE');
    if ($cookieEnv) {
        foreach (explode(';', $cookieEnv) as $pair) {
            $parts = explode('=', $pair, 2);
            if (count($parts) === 2) {
                $_COOKIE[trim($parts[0])] = urldecode(trim($parts[1]));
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
        if (session_status() === PHP_SESSION_NONE) {
            $sname = session_name();
            if (!empty($_COOKIE[$sname])) {
                session_id($_COOKIE[$sname]);
            }
            session_start();
        }

        // Procedural router dispatcher. It naturally acts upon $_SERVER modifications
        // made by the Android JVM C environment prior to executing this function.
        router_dispatch($_SERVER);

    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Internal Server Error',
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        error_log("Procedural Native Dispatch Error: " . $e->getMessage());
    }

    $content = ob_get_clean();
    $code = http_response_code() ?: 200;

    $statusTexts = [
        200 => 'OK', 201 => 'Created', 204 => 'No Content',
        301 => 'Moved Permanently', 302 => 'Found',
        400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden', 404 => 'Not Found', 419 => 'Page Expired',
        500 => 'Internal Server Error'
    ];
    $status = $statusTexts[$code] ?? 'OK';

    // Extract internal PHP headers before manually echoing output
    $headers = headers_list();
    
    // Crucial for persistent memory runtime loop isolation.
    // Must be called before any echo.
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
    
    // Explicitly write and close the session to free locks and persist data
    // before the C bridge closes the request thread
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

function native_persistent_artisan($command)
{
    // Minimal artisan fallback since the procedural framework does not rely on Artisan.
    return "Procedural environment runtime artisan shim. Command caught: " . $command;
}

function native_persistent_shutdown()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}
