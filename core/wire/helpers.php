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
