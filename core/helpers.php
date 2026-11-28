<?php

if (!function_exists('dd')) {
    function dd(...$args)
    {
        $styles = [
            'pre' => 'background:#1e1e1e;color:#ecf0f1;padding:16px;border-radius:8px;font-size:14px;line-height:1.5;font-family:Menlo,Consolas,monospace;',
            'string' => 'color:#2ecc71;',
            'integer' => 'color:#3498db;',
            'double' => 'color:#9b59b6;',
            'boolean' => 'color:#e67e22;',
            'NULL' => 'color:#95a5a6;',
            'array' => 'color:#f1c40f;',
            'object' => 'color:#e74c3c;',
            'resource' => 'color:#1abc9c;',
            'default' => 'color:#bdc3c7;',
        ];

        $output = "<pre style=\"{$styles['pre']}\">";

        foreach ($args as $i => $arg) {
            $output .= "\n<span style=\"color:#e74c3c;\">--- [dd #" . ($i + 1) . "] ---</span>\n";
            $output .= parse_colored_var($arg, $styles) . "\n";
        }

        $output .= '</pre>';
        die($output);
    }

    function parse_colored_var($var, $styles, $depth = 0, $maxDepth = 10)
    {
        if ($depth >= $maxDepth) {
            return "<span style=\"{$styles['default']}\">*MAX DEPTH*</span>";
        }

        $indent = str_repeat('  ', $depth);

        switch (gettype($var)) {
            case 'string':
                return "<span style=\"{$styles['string']}\">\"" . htmlspecialchars($var) . "\"</span>";
            case 'integer':
                return "<span style=\"{$styles['integer']}\">$var</span>";
            case 'double':
                return "<span style=\"{$styles['double']}\">$var</span>";
            case 'boolean':
                return "<span style=\"{$styles['boolean']}\">" . ($var ? 'true' : 'false') . "</span>";
            case 'NULL':
                return "<span style=\"{$styles['NULL']}\">null</span>";
            case 'array':
                $result = "<span style=\"{$styles['array']}\">array</span> (\n";
                foreach ($var as $key => $value) {
                    $result .= $indent . "  [$key] => "
                        . parse_colored_var($value, $styles, $depth + 1, $maxDepth)
                        . "\n";
                }
                return $result . $indent . ")";
            case 'object':
                $class = get_class($var);
                $result = "<span style=\"{$styles['object']}\">object($class)</span> (\n";
                foreach ((array) $var as $key => $value) {
                    $result .= $indent . "  [$key] => "
                        . parse_colored_var($value, $styles, $depth + 1, $maxDepth)
                        . "\n";
                }
                return $result . $indent . ")";
            default:
                return "<span style=\"{$styles['default']}\">"
                    . htmlspecialchars(print_r($var, true))
                    . "</span>";
        }
    }
}

if (!function_exists('update_query_params')) {
    function update_query_params(array $params)
    {
        $current = $_GET;
        unset($current['id']); // Ensure router params don't leak into query string
        $merged = array_merge($current, $params);
        return '?' . http_build_query($merged);
    }
}

if (!function_exists('active_class')) {
    function active_class($condition, $active = 'active', $inactive = '')
    {
        return $condition ? $active : $inactive;
    }
}

function image_to_base64(string $url): ?string
{
    if (!$url)
        return null;
    if (str_starts_with($url, 'data:'))
        return $url;
    $raw = null;
    if (preg_match('#^https?://#i', $url)) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $raw = curl_exec($ch);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: '';
        curl_close($ch);
        if ($raw === false || $raw === null)
            return null;
        $mime = $contentType ?: 'image/png';
        $b64 = base64_encode($raw);
        return 'data:' . $mime . ';base64,' . $b64;
    }
    $path = $url;
    if (str_starts_with($url, '/')) {
        $path = __DIR__ . '/../../public' . $url;
        if (!file_exists($path)) {
            $alt = __DIR__ . '/../../' . ltrim($url, '/');
            if (file_exists($alt))
                $path = $alt;
        }
    } elseif (!preg_match('#^[a-zA-Z]:\\\\#', $url)) {
        $path = __DIR__ . '/../../' . $url;
    }
    if (!is_file($path))
        return null;
    $mime = function_exists('mime_content_type') ? mime_content_type($path) : 'image/png';
    $raw = file_get_contents($path);
    if ($raw === false)
        return null;
    return 'data:' . $mime . ';base64,' . base64_encode($raw);
}

if (!function_exists('asset_version')) {
    /**
     * Content-derived cache-buster for a file under public/.
     * Stable while the file is unchanged, changes when it is rebuilt.
     */
    function asset_version(string $publicPath, string $fallback = '1'): string
    {
        $relative = '/' . ltrim($publicPath, '/');
        $abs = ROOT . '/public' . $relative;
        if (is_file($abs)) {
            $mtime = @filemtime($abs);
            $size = @filesize($abs);
            if ($mtime !== false && $size !== false) {
                return substr(md5($mtime . '|' . $size), 0, 12);
            }
        }
        return (string) env('APP_VERSION', $fallback);
    }
}

if (!function_exists('core_assets')) {
    function core_assets(string $type = 'all'): string
    {
        $html = '';

        if ($type === 'css' || $type === 'all') {
            $html .= '<link rel="stylesheet" href="/assets/css/app.css?ver=' . asset_version('/assets/css/app.css') . '">' . "\n";
        }

        if ($type === 'js' || $type === 'all') {
            $html .= '<script src="/assets/js/spa.js?ver=' . asset_version('/assets/js/spa.js') . '"></script>' . "\n";
        }

        return $html;
    }
}

if (!function_exists('flash_toast')) {
    function flash_toast(string $type, string $message)
    {
        if (!isset($_SESSION['_flash_toasts'])) {
            $_SESSION['_flash_toasts'] = [];
        }
        $_SESSION['_flash_toasts'][] = ['type' => $type, 'message' => $message];
    }
}
if (!function_exists('alert')) {
    function alert(?string $message, string $type = 'info'): string
    {
        if (!$message) {
            return '';
        }

        $styles = [
            'success' => [
                'classes' => 'bg-green-500/20 border-green-400/40 text-green-400',
                'icon' => '
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M5 13l4 4L19 7"/>
                </svg>
            ',
            ],

            'error' => [
                'classes' => 'bg-red-500/20 border-red-400/40 text-red-400',
                'icon' => '
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" d="M12 8v4"/>
                    <path stroke-linecap="round" d="M12 16h.01"/>
                </svg>
            ',
            ],

            'info' => [
                'classes' => 'bg-blue-500/20 border-blue-400/40 text-blue-400',
                'icon' => '
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" d="M12 11v5"/>
                    <path stroke-linecap="round" d="M12 8h.01"/>
                </svg>
            ',
            ],
        ];

        $style = $styles[$type] ?? $styles['info'];

        return '
        <div class="mb-4 p-3 ' . $style['classes'] . ' border rounded text-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                ' . $style['icon'] . '

                <span>
                    ' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '
                </span>
            </div>

            <button
                type="button"
                class="cursor-pointer shrink-0 opacity-70 hover:opacity-100"
                onclick="this.closest(\'div\').remove()"
                aria-label="Dismiss"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" d="M6 6l12 12"/>
                    <path stroke-linecap="round" d="M18 6L6 18"/>
                </svg>
            </button>
        </div>
    ';
    }

}

if (!function_exists('form_loading_overlay')) {
    function form_loading_overlay(
        string $label = 'Processing request',
        string $bg = '',
        string $text = ''
    ): void {
        $label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $bg = trim($bg);
        $text = trim($text);

        $isStyle = static fn(string $val): bool => $val !== ''
            && (str_starts_with($val, '#')
                || str_starts_with($val, 'rgb')
                || str_starts_with($val, 'hsl')
                || str_starts_with($val, 'var(')
                || str_contains($val, ':'));

        $bgClass = 'bg-white/90';
        $bgStyle = 'background: rgba(255,255,255,0);';
        if ($bg !== '') {
            if ($isStyle($bg)) {
                $bgClass = '';
                $bgStyle = str_contains($bg, ':')
                    ? rtrim($bg, ';') . ';'
                    : 'background: ' . htmlspecialchars($bg, ENT_QUOTES, 'UTF-8') . ';';
            } else {
                $bgClass = htmlspecialchars($bg, ENT_QUOTES, 'UTF-8');
                $bgStyle = '';
            }
        }

        $svgTextClass = 'text-primary';
        $labelTextClass = 'text-primary';
        $textStyle = '';
        if ($text !== '') {
            if ($isStyle($text)) {
                $svgTextClass = '';
                $labelTextClass = '';
                $textStyle = str_contains($text, ':')
                    ? rtrim($text, ';') . ';'
                    : 'color: ' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . ';';
            } else {
                $safeText = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
                $svgTextClass = $safeText;
                $labelTextClass = $safeText;
            }
        }

        echo <<<HTML
        <div
            class="data-loading-show form-loading-overlay absolute inset-0 {$bgClass} backdrop-blur-[2px] z-10 flex flex-col items-center justify-center gap-2"
            style="display: none; {$bgStyle} backdrop-filter: blur(1px);"
        >
            <svg
                class="w-8 h-8 animate-spin {$svgTextClass}"
                style="{$textStyle}"
                viewBox="0 0 24 24"
                fill="none"
                aria-hidden="true"
            >
                <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="9"
                    stroke="currentColor"
                    stroke-width="3"
                />
                <path
                    class="opacity-90"
                    fill="currentColor"
                    d="M21 12a9 9 0 0 0-9-9v3a6 6 0 0 1 6 6h3Z"
                />
            </svg>

            <span class="text-md {$labelTextClass}" style="{$textStyle}">
                {$label}
            </span>
        </div>
        HTML;
    }
}


if (!function_exists('form_loading_spinner')) {
    function form_loading_spinner(string $type = 'spinner'): void
    {
        $type = strtolower($type);

        switch ($type) {
            case 'circle':
            case 'spinner':
            default:
                $spinner = <<<SVG
                <svg
                    class="w-4 h-4 animate-spin"
                    viewBox="0 0 24 24"
                    fill="none"
                    aria-hidden="true"
                >
                    <circle
                        class="opacity-25"
                        cx="12"
                        cy="12"
                        r="9"
                        stroke="currentColor"
                        stroke-width="3"
                    />
                    <path
                        class="opacity-90"
                        fill="currentColor"
                        d="M21 12a9 9 0 0 0-9-9v3a6 6 0 0 1 6 6h3Z"
                    />
                </svg>
                SVG;
                break;
        }

        echo <<<HTML
        <span class="data-loading-show" style="display: none;">
            {$spinner}
        </span>
        HTML;
    }
}

