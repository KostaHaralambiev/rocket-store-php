<?php
declare(strict_types=1);

function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    return $_SESSION['csrf_token'] ?? '';
}

function verify_csrf(?string $token): bool {
    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// Базови валидации
function str_not_empty(?string $v): bool {
    return is_string($v) && trim($v) !== '';
}

function is_positive_int($v): bool {
    if ($v === null || $v === '') return false;
    if (!ctype_digit((string)$v)) return false;
    return (int)$v > 0;
}

function is_valid_price($v): bool {
    if (!is_numeric($v)) return false;
    return (float)$v >= 0.01;
}
