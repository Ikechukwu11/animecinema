<?php
declare(strict_types=1);

/**
 * Security, Sanitization & Validation Helpers
 */

/**
 * XSS Protection Alias
 */
function h(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize and retrieve input from $_GET or $_POST
 */
function input_get(string $key, mixed $default = null): mixed {
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    if (is_string($value)) {
        return trim($value);
    }
    return $value;
}

/**
 * Basic Validation Engine
 */
function validate(array $data, array $rules): array {
    $errors = [];
    foreach ($rules as $field => $fieldRules) {
        $value = $data[$field] ?? null;
        $ruleList = explode('|', $fieldRules);

        foreach ($ruleList as $rule) {
            if ($rule === 'required' && empty($value)) {
                $errors[$field] = ucfirst($field) . " is required.";
            }
            if ($rule === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$field] = "Invalid email format.";
            }
            if (str_starts_with($rule, 'min:')) {
                $min = (int)explode(':', $rule)[1];
                if (strlen((string)$value) < $min) {
                    $errors[$field] = ucfirst($field) . " must be at least $min characters.";
                }
            }
        }
    }

    if (!empty($errors)) {
        spa_event('validation_errors', $errors);
        router_redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }

    return $data;
}

/**
 * CSRF Protection
 */
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_verify(?string $token): bool {
    return !empty($token) && hash_equals($_SESSION['_csrf'] ?? '', $token);
}
