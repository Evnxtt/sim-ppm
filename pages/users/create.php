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

$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? '');
$nidn = trim($_POST['nidn'] ?? '');
$npp = trim($_POST['npp'] ?? '');
$jurusan_id = (int)($_POST['homebase_jurusan_id'] ?? 0);
$prodi_id = (int)($_POST['prodi_id'] ?? 0);
$password = $_POST['password'] ?? '';
$is_active = isset($_POST['is_active']) ? 1 : 0;

$errors = [];

// Validation
if (empty($nama_lengkap)) {
    $errors[] = 'Nama lengkap wajib diisi.';
}

if (empty($email)) {
    $errors[] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
} else {
    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = 'Email sudah terdaftar.';
    }
}

if (empty($password) || strlen($password) < 6) {
    $errors[] = 'Password minimal 6 karakter.';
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

if ($errors) {
    flash_set('app', implode('<br>', $errors), 'danger');
    redirect('index.php?page=users_index');
}

try {
    $pdo->beginTransaction();
    
    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert user
    $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, nama_lengkap, nidn, npp, homebase_jurusan_id, prodi_id, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([
        $email,
        $password_hash,
        $nama_lengkap,
        $nidn ?: null,
        $npp ?: null,
        $jurusan_id ?: null,
        $prodi_id ?: null,
        $is_active
    ]);
    
    $user_id = $pdo->lastInsertId();
    
    $pdo->commit();
    
    flash_set('app', 'Pengguna berhasil ditambahkan.', 'success');
} catch (Exception $e) {
    $pdo->rollback();
    flash_set('app', 'Gagal menambahkan pengguna: ' . $e->getMessage(), 'danger');
}

redirect('index.php?page=users_index');