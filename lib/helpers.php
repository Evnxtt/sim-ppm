<?php
// lib/helpers.php
declare(strict_types=1);

function e(?string $str): string
{
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    $url = rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    header("Location: {$url}");
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $path = str_replace(dirname($script), '', $uri);
    return strtok($path, '?') ?: '/';
}

function require_login(): void
{
    if (empty($_SESSION['user'])) {
        redirect('pages/login.php');
    }
}

function has_role(string ...$roles): bool
{
    $user = $_SESSION['user'] ?? null;
    if (!$user) return false;
    if (empty($user['roles'])) return false;
    $userRoles = $user['roles'];
    foreach ($roles as $r) {
        if (in_array($r, $userRoles, true)) return true;
    }
    return false;
}

function require_any_role(array $roles): void
{
    if (!has_role(...$roles)) {
        // tampilkan 403 lalu exit
        require __DIR__ . '/../pages/error/403.php';
        exit;
    }
}

function can_manage_proposal(array $proposal): bool
{
    // Admin/manajer/verifikator selalu boleh
    if (has_role('admin', 'manajer_skema', 'verifikator')) return true;

    // Dosen ketua boleh jika status draft/revisi
    $user = $_SESSION['user'] ?? null;
    if (!$user) return false;
    $editable = in_array($proposal['status'], ['draft', 'revisi'], true);
    return $editable && ((int)$proposal['dosen_ketua_id'] === (int)$user['id']);
}

function currency_idr(float $n): string
{
    return number_format($n, 0, ',', '.');
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}
