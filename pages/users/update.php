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

$user_id = (int)($_POST['id'] ?? 0);
$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? '');
$nidn = trim($_POST['nidn'] ?? '');
$npp = trim($_POST['npp'] ?? '');
$jurusan_id = (int)($_POST['homebase_jurusan_id'] ?? 0);
$prodi_id = (int)($_POST['prodi_id'] ?? 0);
$is_active = isset($_POST['is_active']) ? 1 : 0;

$errors = [];

// Validation
if ($user_id <= 0) {
    $errors[] = 'ID pengguna tidak valid.';
}

if (empty($nama_lengkap)) {
    $errors[] = 'Nama lengkap wajib diisi.';
}

if (empty($email)) {
    $errors[] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
} else {
    // Check if email already exists for another user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        $errors[] = 'Email sudah terdaftar oleh pengguna lain.';
    }
}

if ($jurusan_id > 0) {
    $stmt = $pdo->prepare("SELECT id FROM jurusan WHERE id = ?");
    $stmt->execute([$jurusan_id]);
    if (!$stmt->fetch()) {
        $errors[] = 'Jurusan tidak valid.';
    }
}

if ($prodi_id > 0) {
    $stmt = $pdo->prepare("SELECT id FROM prodi WHERE id = ?");
    $stmt->execute([$prodi_id]);
    if (!$stmt->fetch()) {
        $errors[] = 'Prodi tidak valid.';
    }
}

// Check if user exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
if (!$stmt->fetch()) {
    $errors[] = 'Pengguna tidak ditemukan.';
}

if ($errors) {
    flash_set('app', implode('<br>', $errors), 'danger');
    redirect('index.php?page=users_index');
}

try {
    // Update user
    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, email = ?, nidn = ?, npp = ?, homebase_jurusan_id = ?, prodi_id = ?, is_active = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([
        $nama_lengkap,
        $email,
        $nidn ?: null,
        $npp ?: null,
        $jurusan_id ?: null,
        $prodi_id ?: null,
        $is_active,
        $user_id
    ]);
    
    flash_set('app', 'Data pengguna berhasil diperbarui.', 'success');
} catch (Exception $e) {
    flash_set('app', 'Gagal memperbarui data pengguna: ' . $e->getMessage(), 'danger');
}

redirect('index.php?page=users_index');