<?php

declare(strict_types=1);

/**
 * Renders a specific page file, extracting its requested layout if any.
 */
function view_render_page(string $file, bool $is_spa)
{
    // Isolate variables from the rest of the application
    $render = function () use ($file) {
        $layout = 'app'; // Default layout
        $seo = ['title' => env('APP_NAME', 'AnimeCinema')]; // Default SEO
        ob_start();
        require $file;
        $content = ob_get_clean();
        return [$content, $layout, $seo];
    };

    list($content, $layout_name, $seo) = $render();

    if ($is_spa) {
        return [
            'html' => $content,
            'layout' => $layout_name,
            'seo' => $seo
        ];
    }

    // Full page load routing
    $layout_file = __DIR__ . '/../layouts/' . $layout_name . '.php';
    if (!file_exists($layout_file)) {
        $layout_file = __DIR__ . '/../layouts/app.php';
    }

    if (file_exists($layout_file)) {
        require $layout_file;
    } else {
        echo $content;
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
