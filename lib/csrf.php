<?php
// lib/csrf.php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    $t = csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . e($t) . '">';
}

function csrf_verify(string $token): bool
{
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}
