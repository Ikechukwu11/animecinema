<?php

declare(strict_types=1);

/**
 * Renders a specific page file, extracting its requested layout if any.
 */
function view_render_page(string $file, bool $is_spa)
{
    // Isolate variables from the rest of the application
    $render = function () use ($file) {
        $layout = 'wire'; // Default layout (Wire method)
        $seo = ['title' => env('APP_NAME', 'AnimeCinema')]; // Default SEO
        $page_name = '';
        ob_start();
        require $file;
        $content = ob_get_clean();
        return [$content, $layout, $seo, $page_name];
    };

    list($content, $layout_name, $seo, $page_name) = $render();

    $spa_config = config('spa') ?? [];

    if ($is_spa) {
        return [
            'html' => $content,
            'layout' => $layout_name,
            'seo' => $seo,
            'config' => $spa_config,
            'page_name' => $page_name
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
    $layout_file = __DIR__ . '/../../layouts/' . $layout_name . '.php';
    if (!file_exists($layout_file)) {
        $layout_file = __DIR__ . '/../../layouts/wire.php';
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

        echo $final_html;
    } else {
        echo $config_script . $content . $loader_html;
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
