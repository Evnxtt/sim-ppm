<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/flash.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/audit.php';
require_once __DIR__ . '/../lib/auth.php'; // Include auth functions to get user roles
require_once __DIR__ . '/../lib/csrf.php'; // Include CSRF library for verification

if (!SSO_ENABLED) {
    http_response_code(404);
    exit;
}
$email = strtolower(trim($_POST['email'] ?? ''));
$nama  = trim($_POST['nama'] ?? '');
$ticket = trim($_POST['ticket'] ?? '');
$sig   = $_POST['sig'] ?? '';
$csrf_token = $_POST['csrf_token'] ?? '';

// Verify CSRF token in addition to other validations
if (!$email || !$nama || !$ticket || $sig !== hash('sha256', SSO_FAKE_SHARED_SECRET) || !csrf_verify($csrf_token)) {
    flash_set('app', 'SSO gagal: parameter tidak valid atau CSRF token salah', 'danger');
    redirect('index.php?page=login');
}

// Cari user, jika tidak ada → buat user 
$st = $pdo->prepare("SELECT * FROM users WHERE email=?");
$st->execute([$email]);
$u = $st->fetch();
if (!$u) {
    // Insert user without roles column since it doesn't exist
    $pdo->prepare("INSERT INTO users (email,password_hash,nama_lengkap,is_active) VALUES (?,?,?,1)")
        ->execute([$email, password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT), $nama]);
    $uid = (int)$pdo->lastInsertId();
    
    // Assign default role "dosen" to the new user
    $role_stmt = $pdo->prepare("SELECT id FROM roles WHERE name = ?");
    $role_stmt->execute(['dosen']);
    $role = $role_stmt->fetch();
    
    if ($role) {
        $pdo->prepare("INSERT INTO user_role (user_id, role_id) VALUES (?, ?)")
            ->execute([$uid, $role['id']]);
        audit_log($pdo, 'sso.create_user', 'users', $uid, null, ['email' => $email, 'role_assigned' => 'dosen']);
    } else {
        audit_log($pdo, 'sso.create_user', 'users', $uid, null, ['email' => $email, 'role_assignment_error' => 'dosen role not found']);
    }
    
    $st = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $st->execute([$uid]);
    $u = $st->fetch();
}

if ((int)$u['is_active'] !== 1) {
    flash_set('app', 'Akun tidak aktif', 'danger');
    redirect('index.php?page=login');
}

// Get user roles using the auth function
$userRoles = auth_get_user_roles($pdo, (int)$u['id']);

// Login
$_SESSION['user'] = [
    'id' => (int)$u['id'],
    'email' => $u['email'],
    'name' => $u['nama_lengkap'],  // Use 'name' to match the existing format
    'roles' => $userRoles
];
audit_log($pdo, 'sso.login', 'users', $u['id'], null, ['ticket' => $ticket]);
redirect('index.php?page=dashboard');
