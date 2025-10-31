<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin']);

if (!is_post()) {
    redirect('index.php?page=users_index');
}

$user_id = (int)($_POST['user_id'] ?? 0);
$roles = $_POST['roles'] ?? [];

$errors = [];

// Validation
if ($user_id <= 0) {
    $errors[] = 'ID pengguna tidak valid.';
}

// Check if user exists
$stmt = $pdo->prepare("SELECT id, nama_lengkap FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if (!$user) {
    $errors[] = 'Pengguna tidak ditemukan.';
}

// Validate roles
$valid_roles = [];
if ($roles) {
    $placeholders = str_repeat('?,', count($roles) - 1) . '?';
    $stmt = $pdo->prepare("SELECT id FROM roles WHERE id IN ($placeholders)");
    $stmt->execute($roles);
    $valid_roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Check for invalid roles
foreach ($roles as $role_id) {
    if (!in_array($role_id, $valid_roles)) {
        $errors[] = 'Peran tidak valid.';
        break;
    }
}

if ($errors) {
    flash_set('app', implode('<br>', $errors), 'danger');
    redirect('index.php?page=users_index');
}

try {
    $pdo->beginTransaction();
    
    // Delete existing roles for this user
    $stmt = $pdo->prepare("DELETE FROM user_role WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // Insert new roles
    if ($valid_roles) {
        $stmt = $pdo->prepare("INSERT INTO user_role (user_id, role_id) VALUES (?, ?)");
        foreach ($valid_roles as $role_id) {
            $stmt->execute([$user_id, $role_id]);
        }
    }
    
    $pdo->commit();
    
    flash_set('app', 'Peran pengguna berhasil diperbarui.', 'success');
} catch (Exception $e) {
    $pdo->rollback();
    flash_set('app', 'Gagal memperbarui peran pengguna: ' . $e->getMessage(), 'danger');
}

redirect('index.php?page=users_index');