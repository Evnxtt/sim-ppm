<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin']);

$user_id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

$errors = [];

// Validation
if ($user_id <= 0) {
    $errors[] = 'ID pengguna tidak valid.';
}

if (!in_array($action, ['activate', 'deactivate'])) {
    $errors[] = 'Aksi tidak valid.';
}

// Check if user exists
$stmt = $pdo->prepare("SELECT id, nama_lengkap FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) {
    $errors[] = 'Pengguna tidak ditemukan.';
}

if ($errors) {
    flash_set('app', implode('<br>', $errors), 'danger');
    redirect('index.php?page=users_index');
}

try {
    $is_active = ($action === 'activate') ? 1 : 0;
    $stmt = $pdo->prepare("UPDATE users SET is_active = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$is_active, $user_id]);
    
    $message = ($action === 'activate') ? 'Pengguna berhasil diaktifkan.' : 'Pengguna berhasil dinonaktifkan.';
    flash_set('app', $message, 'success');
} catch (Exception $e) {
    flash_set('app', 'Gagal memperbarui status pengguna: ' . $e->getMessage(), 'danger');
}

redirect('index.php?page=users_index');