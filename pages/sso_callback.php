<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/audit.php';

if (!SSO_ENABLED) {
    http_response_code(404);
    exit;
}
$email = strtolower(trim($_POST['email'] ?? ''));
$nama  = trim($_POST['nama'] ?? '');
$ticket = trim($_POST['ticket'] ?? '');
$sig   = $_POST['sig'] ?? '';

if (!$email || !$nama || !$ticket || $sig !== hash('sha256', SSO_FAKE_SHARED_SECRET)) {
    flash_set('app', 'SSO gagal: parameter tidak valid', 'danger');
    redirect('index.php?page=login');
}

// Cari user, jika tidak ada → buat user role default "dosen"
$st = $pdo->prepare("SELECT * FROM users WHERE email=?");
$st->execute([$email]);
$u = $st->fetch();
if (!$u) {
    $pdo->prepare("INSERT INTO users (email,password_hash,nama_lengkap,roles,is_active) VALUES (?,?,?,?,1)")
        ->execute([$email, password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT), $nama, 'dosen']);
    $uid = (int)$pdo->lastInsertId();
    audit_log($pdo, 'sso.create_user', 'users', $uid, null, ['email' => $email, 'roles' => 'dosen']);
    $st = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $st->execute([$uid]);
    $u = $st->fetch();
}

if ((int)$u['is_active'] !== 1) {
    flash_set('app', 'Akun tidak aktif', 'danger');
    redirect('index.php?page=login');
}

// Login
$_SESSION['user'] = [
    'id' => (int)$u['id'],
    'email' => $u['email'],
    'nama_lengkap' => $u['nama_lengkap'],
    'roles' => $u['roles']
];
audit_log($pdo, 'sso.login', 'users', $u['id'], null, ['ticket' => $ticket]);
redirect('index.php?page=dashboard');
