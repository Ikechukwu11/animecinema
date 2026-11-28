<?php

declare(strict_types=1);

function push_script(string|array $src): void
{
    global $__page_scripts;
    if (!isset($__page_scripts))
        $__page_scripts = [];
    $sources = is_array($src) ? $src : [$src];
    foreach ($sources as $s) {
        if (!in_array($s, $__page_scripts))
            $__page_scripts[] = $s;
    }
}

function push_style(string|array $src): void
{
    global $__page_styles;
    if (!isset($__page_styles))
        $__page_styles = [];
    $sources = is_array($src) ? $src : [$src];
    foreach ($sources as $s) {
        if (!in_array($s, $__page_styles))
            $__page_styles[] = $s;
    }
}

function stack_scripts(): string
{
    global $page_scripts;
    $html = '';
    foreach ($page_scripts ?? [] as $js) {
        $html .= '<script src="' . htmlspecialchars($js) . '" data-page-asset></script>' . "\n";
    }
    return $html;
}

function stack_styles(): string
{
    global $page_styles;
    $html = '';
    foreach ($page_styles ?? [] as $css) {
        $html .= '<link rel="stylesheet" href="' . htmlspecialchars($css) . '" data-page-asset>' . "\n";
    }
    return $html;
}

/**
 * Renders a specific page file, extracting its requested layout if any.
 */
function view_render_page(string $file, bool $is_spa)
{
    if (!empty($_SESSION['_flash_toasts'])) {
        foreach ($_SESSION['_flash_toasts'] as $toast) {
            spa_event('toast', $toast);
        }
        unset($_SESSION['_flash_toasts']);
    }

    // Isolate variables from the rest of the application
    $render = function () use ($file) {
        $layout = 'app'; // Default layout
        $seo = ['title' => env('APP_NAME', '')]; // Default SEO
        $page_name = '';
        ob_start();
        require $file;
        $content = ob_get_clean();

        // Allow pages to natively use JSX syntax
        if (function_exists('jsx_parse')) {
            $content = jsx_parse($content);
        }

        global $__page_scripts, $__page_styles;
        $page_scripts = $__page_scripts ?? [];
        $page_styles = $__page_styles ?? [];
        $__page_scripts = [];
        $__page_styles = [];

        return [$content, $layout, $seo, $page_name, $page_scripts, $page_styles];
    };

    list($content, $layout_name, $seo, $page_name, $page_scripts, $page_styles) = $render();

    $spa_config = config('spa') ?? [];

    if ($is_spa) {
        $html = $content;
        if (APP_BASE_URL !== '') {
            $html = preg_replace('/(href|src|action)=["\']\/(?![\/])([^"\']*)["\']/i', '$1="' . APP_BASE_URL . '/$2"', $html);
        }
        return [
            'html' => $html,
            'layout' => $layout_name,
            'seo' => $seo,
            'config' => $spa_config,
            'page_name' => $page_name,
            'scripts' => $page_scripts,
            'styles' => $page_styles
        ];
    }

    $spa_config_json = json_encode($spa_config, JSON_HEX_TAG);
    $config_script = "<script id=\"spa-config-script\">window.SPA_CONFIG = {$spa_config_json};</script>\n";

    $loader_html = "";
    if ($spa_config['show_progress'] ?? true) {
        $loader_html .= "<div id=\"spa-progress\"></div>\n";
    }
    if ($spa_config['show_spinner'] ?? true) {
        $s_type = htmlspecialchars($spa_config['spinner_type'] ?? 'spin');
        $loader_html .= "<div id=\"spa-spinner\"><div class=\"spinner-{$s_type}\"></div></div>\n";
    }

    // Full page load routing
    $layout_file = __DIR__ . '/../resources/layouts/' . $layout_name . '.php';
    if (!file_exists($layout_file)) {
        $layout_file = __DIR__ . '/../resources/layouts/app.php';
    }

    if (file_exists($layout_file)) {
        ob_start();
        require $layout_file;
        $final_html = ob_get_clean();

        // Inject config script before </head> so it's globally available
        if (strpos($final_html, '</head>') !== false) {
            $final_html = str_replace('</head>', $config_script . '</head>', $final_html);
        } else {
            $final_html = $config_script . $final_html;
        }

        // Inject loader elements before </body>
        if ($loader_html !== "") {
            if (strpos($final_html, '</body>') !== false) {
                $final_html = str_replace('</body>', $loader_html . '</body>', $final_html);
            } else {
                $final_html .= $loader_html;
            }
        }

        if (APP_BASE_URL !== '') {
            $final_html = preg_replace('/(href|src|action)=["\']\/(?![\/])([^"\']*)["\']/i', '$1="' . APP_BASE_URL . '/$2"', $final_html);
        }

        echo $final_html;
    } else {
        $final_html = $config_script . $content . $loader_html;
        if (APP_BASE_URL !== '') {
            $final_html = preg_replace('/(href|src|action)=["\']\/(?![\/])([^"\']*)["\']/i', '$1="' . APP_BASE_URL . '/$2"', $final_html);
        }
        echo $final_html;
    }
}

/**
 * Error renderer.
 */
function view_render_error(int $code, string $message)
{
    echo "<div style=\"text-align: center; padding: 50px;\">";
    echo "<h1>{$code}</h1>";
    echo "<p>{$message}</p>";
    echo "</div>";
}
