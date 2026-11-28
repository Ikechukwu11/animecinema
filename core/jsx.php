<?php
declare(strict_types=1);

/**
 * Ludoria JSX-like Parser
 * Transforms <component_name /> tags into component_render() calls.
 */

function jsx_resolve_variable(string $expression, array $scope)
{
    $expression = trim($expression);
    if (!str_starts_with($expression, '$')) {
        return $expression;
    }

    $expression = ltrim($expression, '$');
    $parts = explode('[', str_replace([']', '"', "'"], '', $expression));

    $value = $scope;
    foreach ($parts as $part) {
        if (is_array($value) && array_key_exists($part, $value)) {
            $value = $value[$part];
        } else {
            return null;
        }
    }
    return $value;
}

/**
 * Legacy Regex-based JSX parser.
 * Preserved for reference. Known issues with nested components and eval().
 */
function jsx_parse_legacy(string $html, array $scope = []): string
{
    // Regex to match <ComponentName prop="val" :dynamic="$var" />
    $pattern = '/<([a-zA-Z0-9_]+)\s*([^>]*)\/?>/i';

    return preg_replace_callback($pattern, function ($matches) use ($scope) {
        $component = $matches[1];
        $attrString = $matches[2];

        // Skip standard HTML tags
        $standardTags = [
            'div',
            'span',
            'a',
            'img',
            'h1',
            'h2',
            'h3',
            'h4',
            'h5',
            'h6',
            'p',
            'br',
            'hr',
            'input',
            'button',
            'select',
            'form',
            'label',
            'ul',
            'li',
            'ol',
            'section',
            'header',
            'footer',
            'main',
            'nav',
            'aside',
            'article',
            'canvas',

            // SVG
            'svg',
            'g',
            'defs',
            'symbol',
            'use',
            'switch',
            'view',
            'path',
            'rect',
            'circle',
            'ellipse',
            'line',
            'polyline',
            'polygon',
            'image',
            'foreignObject',
            'text',
            'tspan',
            'textPath',
            'linearGradient',
            'radialGradient',
            'stop',
            'pattern',
            'solidcolor',
            'clipPath',
            'mask',
            'marker',
            'filter',
            'feBlend',
            'feColorMatrix',
            'feComponentTransfer',
            'feComposite',
            'feConvolveMatrix',
            'feDiffuseLighting',
            'feDisplacementMap',
            'feDistantLight',
            'feDropShadow',
            'feFlood',
            'feFuncA',
            'feFuncB',
            'feFuncG',
            'feFuncR',
            'feGaussianBlur',
            'feImage',
            'feMerge',
            'feMergeNode',
            'feMorphology',
            'feOffset',
            'fePointLight',
            'feSpecularLighting',
            'feSpotLight',
            'feTile',
            'feTurbulence',
            'animate',
            'animateMotion',
            'animateTransform',
            'set',
            'mpath',
            'discard',
            'title',
            'desc',
            'metadata',

            // Remaining HTML
            'option',
            'optgroup',
            'textarea',
            'table',
            'tr',
            'td',
            'th',
            'thead',
            'tbody',
            'tfoot',
            'script',
            'style',
            'head',
            'body',
            'html',
            'meta',
            'link',
            'strong',
            'em',
            'b',
            'i',
            'u',
            's',
            'q',
            'blockquote',
            'code',
            'pre',
            'iframe',
            'video',
            'audio',
            'source',
            'track',
            'picture',
            'map',
            'area',
            'object',
            'param',
            'embed',
            'progress',
            'meter',
            'details',
            'summary',
            'dialog',
            'template',
            'slot',
            'small',
            'figure',
            'figcaption',
            'colgroup',
            'col',
            'caption',
        ];
        if (in_array(strtolower($component), $standardTags)) {
            return $matches[0];
        }

        $props = [];
        $attrPattern = '/([:a-zA-Z0-9_-]+)(?:="([^"]*)")?/';
        preg_match_all($attrPattern, $attrString, $attrMatches, PREG_SET_ORDER);

        foreach ($attrMatches as $am) {
            $key = $am[1];
            $val = $am[2] ?? true;

            if (str_starts_with($key, ':')) {
                $propKey = substr($key, 1);
                $value = null;

                if (str_starts_with((string) $val, '$')) {
                    $varName = substr((string) $val, 1);
                    $value = $scope[$varName] ?? null;
                } else {
                    try {
                        extract($scope);
                        eval ("\$value = $val;");
                    } catch (\Throwable $e) {
                    }
                }
                $props[$propKey] = $value;
            } else {
                $props[$key] = $val;
            }
        }

        return component_render($component, $props);
    }, $html);
}

/**
 * Procedural Tokenizer JSX Parser.
 * Accurately parses nested components without using regex for structural matching or eval() for props.
 */
function jsx_parse(string $html, array $scope = []): string
{
    $standardTags = [
        'div',
        'span',
        'a',
        'img',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'p',
        'br',
        'hr',
        'input',
        'button',
        'select',
        'form',
        'label',
        'ul',
        'li',
        'ol',
        'section',
        'header',
        'footer',
        'main',
        'nav',
        'aside',
        'article',
        'canvas',

        // SVG
        'svg',
        'g',
        'defs',
        'symbol',
        'use',
        'switch',
        'view',
        'path',
        'rect',
        'circle',
        'ellipse',
        'line',
        'polyline',
        'polygon',
        'image',
        'foreignObject',
        'text',
        'tspan',
        'textPath',
        'linearGradient',
        'radialGradient',
        'stop',
        'pattern',
        'solidcolor',
        'clipPath',
        'mask',
        'marker',
        'filter',
        'feBlend',
        'feColorMatrix',
        'feComponentTransfer',
        'feComposite',
        'feConvolveMatrix',
        'feDiffuseLighting',
        'feDisplacementMap',
        'feDistantLight',
        'feDropShadow',
        'feFlood',
        'feFuncA',
        'feFuncB',
        'feFuncG',
        'feFuncR',
        'feGaussianBlur',
        'feImage',
        'feMerge',
        'feMergeNode',
        'feMorphology',
        'feOffset',
        'fePointLight',
        'feSpecularLighting',
        'feSpotLight',
        'feTile',
        'feTurbulence',
        'animate',
        'animateMotion',
        'animateTransform',
        'set',
        'mpath',
        'discard',
        'title',
        'desc',
        'metadata',

        // Remaining HTML
        'option',
        'optgroup',
        'textarea',
        'table',
        'tr',
        'td',
        'th',
        'thead',
        'tbody',
        'tfoot',
        'script',
        'style',
        'head',
        'body',
        'html',
        'meta',
        'link',
        'strong',
        'em',
        'b',
        'i',
        'u',
        's',
        'q',
        'blockquote',
        'code',
        'pre',
        'iframe',
        'video',
        'audio',
        'source',
        'track',
        'picture',
        'map',
        'area',
        'object',
        'param',
        'embed',
        'progress',
        'meter',
        'details',
        'summary',
        'dialog',
        'template',
        'slot',
        'small',
        'figure',
        'figcaption',
        'colgroup',
        'col',
        'caption',
    ];

    $result = '';
    $length = strlen($html);
    $i = 0;

    while ($i < $length) {
        $startTag = strpos($html, '<', $i);
        if ($startTag === false) {
            $result .= substr($html, $i);
            break;
        }

        $result .= substr($html, $i, $startTag - $i);
        $i = $startTag;

        // Check if it's a closing tag
        if ($html[$i + 1] === '/') {
            $endTag = strpos($html, '>', $i);
            if ($endTag === false) {
                $result .= substr($html, $i);
                break;
            }
            $result .= substr($html, $i, $endTag - $i + 1);
            $i = $endTag + 1;
            continue;
        }

        // Extract tag name
        preg_match('/^<([a-zA-Z0-9_]+)/', substr($html, $i), $matches);
        if (empty($matches)) {
            $result .= '<';
            $i++;
            continue;
        }

        $tagName = $matches[1];
        $isComponent = !in_array(strtolower($tagName), $standardTags);

        if (!$isComponent) {
            $endTag = strpos($html, '>', $i);
            if ($endTag === false) {
                $result .= substr($html, $i);
                break;
            }
            $result .= substr($html, $i, $endTag - $i + 1);
            $i = $endTag + 1;
            continue;
        }

        // Find end of the component opening tag
        $inQuotes = false;
        $quoteChar = '';
        $tagEndPos = -1;
        $selfClosing = false;

        for ($j = $i + 1; $j < $length; $j++) {
            $char = $html[$j];
            if ($inQuotes) {
                if ($char === $quoteChar)
                    $inQuotes = false;
            } else {
                if ($char === '"' || $char === "'") {
                    $inQuotes = true;
                    $quoteChar = $char;
                } else if ($char === '>' || ($char === '/' && isset($html[$j + 1]) && $html[$j + 1] === '>')) {
                    $tagEndPos = $j;
                    $selfClosing = ($char === '/');
                    if ($selfClosing)
                        $tagEndPos++; // point to >
                    break;
                }
            }
        }

        if ($tagEndPos === -1) {
            $result .= substr($html, $i);
            break;
        }

        // Extract attributes string
        $attrStrStart = $i + strlen($tagName) + 1;
        $attrStrEnd = $selfClosing ? $tagEndPos - 2 : $tagEndPos - 1;
        $attrString = trim(substr($html, $attrStrStart, max(0, $attrStrEnd - $attrStrStart + 1)));

        // Parse attributes
        $props = [];
        if ($attrString !== '') {
            $attrPattern = '/([:a-zA-Z0-9_-]+)(?:=([\'"])(.*?)\2)?/';
            preg_match_all($attrPattern, $attrString, $attrMatches, PREG_SET_ORDER);

            foreach ($attrMatches as $am) {
                $key = $am[1];
                $val = $am[3] ?? true;

                if (str_starts_with($key, ':')) {
                    $propKey = substr($key, 1);
                    $props[$propKey] = jsx_resolve_variable((string) $val, $scope);
                } else {
                    $props[$key] = $val;
                }
            }
        }

        $childrenHtml = '';
        $nextPos = $tagEndPos + 1;

        if (!$selfClosing) {
            // Find matching closing tag
            $nestLevel = 1;
            $k = $nextPos;
            $childrenEndPos = -1;

            while ($k < $length) {
                $nextOpen = strpos($html, '<', $k);
                if ($nextOpen === false) {
                    break;
                }

                if (str_starts_with(substr($html, $nextOpen), "</$tagName>")) {
                    $nestLevel--;
                    if ($nestLevel === 0) {
                        $childrenEndPos = $nextOpen;
                        $nextPos = $nextOpen + strlen("</$tagName>");
                        break;
                    }
                } else if (preg_match('/^<' . $tagName . '[\s>]/i', substr($html, $nextOpen)) || preg_match('/^<' . $tagName . '$/i', substr($html, $nextOpen, strlen($tagName) + 1))) {
                    $nestLevel++;
                }
                $k = $nextOpen + 1;
            }

            if ($childrenEndPos !== -1) {
                $childrenHtml = substr($html, $tagEndPos + 1, $childrenEndPos - ($tagEndPos + 1));
            } else {
                $nextPos = $length;
                $childrenHtml = substr($html, $tagEndPos + 1);
            }
        }

        if ($childrenHtml !== '') {
            $props['children'] = jsx_parse($childrenHtml, $scope);
        }

        $isLazy = false;
        if (isset($props['lazy'])) {
            $isLazy = filter_var($props['lazy'], FILTER_VALIDATE_BOOLEAN);
            unset($props['lazy']);
        }

        $result .= component_render($tagName, $props, $isLazy);
        $i = $nextPos;
    }

    return $result;
}
