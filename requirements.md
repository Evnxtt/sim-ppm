Prototipe SIM-PPM (PHP Native + Bootstrap, XAMPP) yang selaras dengan skema database yang sudah kita bangun. Tahap awal ini fokus pada:
Kerangka proyek & konfigurasi

Autentikasi + Session (RBAC sederhana berbasis tabel roles/user_role)

Layout Bootstrap (navbar, flash message, CSRF, helper)

Dashboard ringkas (menggunakan view vw_dashboard_serapan, vw_review_summary, dll.)

A. Struktur Proyek
Letakkan folder proyek di htdocs XAMPP, misalnya C:\xampp\htdocs\simppm.
simppm/
├─ index.php # Front controller + mini router
├─ config/
│ ├─ config.php # Konfigurasi umum (BASE_URL, APP_NAME)
│ └─ db.php # Koneksi PDO (MySQL)
├─ lib/
│ ├─ auth.php # Login, logout, cek role
│ ├─ csrf.php # CSRF token
│ ├─ flash.php # Flash message (session)
│ └─ helpers.php # Helper umum (sanitize, redirect, etc.)
├─ partials/
│ ├─ header.php # <head> + awal <body>
│ ├─ navbar.php # Navbar + menu kondisi role
│ └─ footer.php # Tutup body + CDN JS
├─ pages/
│ ├─ login.php # Form login
│ ├─ logout.php # Logout
│ ├─ dashboard.php # Dashboard eksekutif/ringkas
│ ├─ error/
│ │ └─ 403.php # Akses ditolak
│ └─ proposal/
│ └─ list.php # Placeholder (nanti diisi)
├─ public/
│ ├─ css/
│ │ └─ app.css # Tambahan style
│ └─ js/
│ └─ app.js # Tambahan JS
└─ .htaccess # Optional: forcing index.php (kalau pakai Apache rewrite)

Prasyarat:
XAMPP (PHP ≥ 8.1, MySQL 8+)

Database sim_ppm sudah dibuat dari skrip sebelumnya (schema v1.1).

Di tabel users sudah ada akun admin@polman.ac.id (dummy pada seed).

B. Konfigurasi
config/config.php

<?php
// config/config.php
declare(strict_types=1);

define('APP_NAME', 'SIM-PPM Prototype');
define('BASE_URL', 'http://localhost/simppm'); // sesuaikan dengan environment Anda
define('APP_ENV', 'local'); // local|production

// Session
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_name('simppm_sess');
session_start();

config/db.php
<?php
// config/db.php
declare(strict_types=1);

$DB_HOST = '127.0.0.1';
$DB_NAME = 'sim_ppm';
$DB_USER = 'root';         // sesuaikan dengan XAMPP Anda
$DB_PASS = '';             // sesuaikan
$DB_DSN  = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

try {
    $pdo = new PDO($DB_DSN, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    die('DB connection error: ' . htmlspecialchars($e->getMessage()));
}



C. Library (Auth, CSRF, Flash, Helpers)
lib/helpers.php
<?php
// lib/helpers.php
declare(strict_types=1);

function e(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    $url = rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    header("Location: {$url}");
    exit;
}

function is_post(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function current_path(): string {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $path = str_replace(dirname($script), '', $uri);
    return strtok($path, '?') ?: '/';
}

function require_login(): void {
    if (empty($_SESSION['user'])) {
        redirect('pages/login.php');
    }
}

function has_role(string ...$roles): bool {
    $user = $_SESSION['user'] ?? null;
    if (!$user) return false;
    if (empty($user['roles'])) return false;
    $userRoles = $user['roles'];
    foreach ($roles as $r) {
        if (in_array($r, $userRoles, true)) return true;
    }
    return false;
}


lib/flash.php
<?php
// lib/flash.php
declare(strict_types=1);

function flash_set(string $key, string $message, string $type='info'): void {
    $_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
}

function flash_get(string $key): ?array {
    if (!empty($_SESSION['flash'][$key])) {
        $data = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $data;
    }
    return null;
}


lib/csrf.php
<?php
// lib/csrf.php
declare(strict_types=1);

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    $t = csrf_token();
    return '<input type="hidden" name="csrf_token" value="'.e($t).'">';
}

function csrf_verify(string $token): bool {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}


lib/auth.php
<?php
// lib/auth.php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

function auth_find_user_by_email(PDO $pdo, string $email): ?array {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function auth_get_user_roles(PDO $pdo, int $userId): array {
    $sql = "SELECT r.name
            FROM user_role ur
            JOIN roles r ON r.id = ur.role_id
            WHERE ur.user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $roles = [];
    foreach ($stmt as $row) {
        $roles[] = $row['name'];
    }
    return $roles;
}

function auth_attempt(string $email, string $password): bool {
    global $pdo; // from db.php
    $user = auth_find_user_by_email($pdo, $email);
    if (!$user) return false;

    // Pada seed demo, password_hash dummy. Untuk prototipe, gunakan password verify jika hash valid.
    // Misal: if (!password_verify($password, $user['password_hash'])) return false;
    // Untuk memudahkan demo: izinkan login jika password == 'admin' (JANGAN di produksi).
    if (!password_verify($password, $user['password_hash'])) {
        // fallback demo
        if ($password !== 'admin') return false;
    }

    $roles = auth_get_user_roles($pdo, (int)$user['id']);
    $_SESSION['user'] = [
        'id'    => (int)$user['id'],
        'email' => $user['email'],
        'name'  => $user['nama_lengkap'],
        'roles' => $roles,
    ];
    return true;
}

function auth_logout(): void {
    unset($_SESSION['user']);
    session_regenerate_id(true);
}



D. Partials (Layout)
partials/header.php
<?php
// partials/header.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/flash.php';
require_once __DIR__ . '/../lib/helpers.php';
$user = $_SESSION['user'] ?? null;
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(APP_NAME) ?></title>
  <!-- Bootstrap 5 CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(BASE_URL) ?>/public/css/app.css" rel="stylesheet">
</head>
<body class="bg-light">

partials/navbar.php

<?php
// partials/navbar.php
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/index.php">SIM-PPM</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topnav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div id="topnav" class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if (!empty($_SESSION['user'])): ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/index.php?page=dashboard">Dashboard</a></li>

          <?php if (has_role('admin','manajer_skema','verifikator')): ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Master</a>
              <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="#">Jurusan (coming soon)</a></li>
                <li><a class="dropdown-item" href="#">Prodi (coming soon)</a></li>
                <li><a class="dropdown-item" href="#">Users & Roles (coming soon)</a></li>
              </ul>
            </li>
          <?php endif; ?>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">PPM</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="#">Kegiatan & Skema (coming soon)</a></li>
              <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=proposal_list">Proposal</a></li>
              <li><a class="dropdown-item" href="#">Review & Keputusan (coming soon)</a></li>
              <li><a class="dropdown-item" href="#">Kontrak & Keuangan (coming soon)</a></li>
              <li><a class="dropdown-item" href="#">Monev & Luaran (coming soon)</a></li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-auto">
        <?php if (!empty($_SESSION['user'])): ?>
          <li class="nav-item">
            <span class="navbar-text me-3">Halo, <?= e($_SESSION['user']['name']) ?></span>
          </li>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/pages/logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/pages/login.php">Login</a></li>
        <?php endif; ?>
      </ul>
    </div>

  </div>
</nav>
<div class="container">
  <?php if ($f = flash_get('app')): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
  <?php endif; ?>

partials/footer.php

<?php
// partials/footer.php
?>
</div><!-- /.container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/public/js/app.js"></script>
</body>
</html>

E. Halaman Login/Logout
pages/login.php

<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/flash.php';
require_once __DIR__ . '/../lib/csrf.php';
require_once __DIR__ . '/../lib/auth.php';

// Jika sudah login, langsung ke dashboard
if (!empty($_SESSION['user'])) {
  redirect('index.php?page=dashboard');
}

$error = null;
if (is_post()) {
  $email = trim($_POST['email'] ?? '');
  $password = (string)($_POST['password'] ?? '');
  $token = $_POST['csrf_token'] ?? '';

  if (!csrf_verify($token)) {
    $error = 'Invalid CSRF token.';
  } else {
    if (auth_attempt($email, $password)) {
      flash_set('app', 'Login berhasil', 'success');
      redirect('index.php?page=dashboard');
    } else {
      $error = 'Email atau password salah.';
    }
  }
}

include __DIR__ . '/../partials/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-header bg-white">
        <h5 class="mb-0">Login</h5>
      </div>
      <div class="card-body">
        <?php if ($error): ?>
          <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input name="email" type="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input name="password" type="password" class="form-control" required>
            <div class="form-text">Untuk demo seed, bisa pakai password: <code>admin</code></div>
          </div>
          <button class="btn btn-primary w-100" type="submit">Masuk</button>
        </form>
      </div>
    </div>
    <p class="text-muted mt-3 small">Prototype: <?= e(APP_NAME) ?></p>
  </div>
</div>
<?php include __DIR__ . '/../partials/footer.php'; ?>

pages/logout.php

<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/helpers.php';
require_once __DIR__ . '/../lib/auth.php';

auth_logout();
flash_set('app', 'Anda sudah logout', 'info');
redirect('../pages/login.php');



F. Dashboard (ringkas)
pages/dashboard.php
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';

require_login();

include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/navbar.php';

// Kartu ringkas
$stats = [
  'proposal_total' => 0,
  'proposal_diterima' => 0,
  'serapan_total' => 0.0,
  'luaran_total' => 0
];

// Hitung proposal total & diterima
$stmt = $pdo->query("SELECT COUNT(*) AS c FROM proposal");
$stats['proposal_total'] = (int)$stmt->fetch()['c'];

$stmt = $pdo->query("SELECT COUNT(*) AS c FROM proposal WHERE status='diterima' OR status='dikontrak' OR status='berjalan' OR status='monev' OR status='selesai'");
$stats['proposal_diterima'] = (int)$stmt->fetch()['c'];

// Serapan dari view
$stmt = $pdo->query("SELECT SUM(total_disbursement) AS total FROM vw_dashboard_serapan");
$stats['serapan_total'] = (float)($stmt->fetch()['total'] ?? 0);

// Luaran total
$stmt = $pdo->query("SELECT COUNT(*) AS c FROM luaran_proposal");
$stats['luaran_total'] = (int)$stmt->fetch()['c'];

// Top skema berdasarkan serapan (view)
$rowsSkema = $pdo->query("
  SELECT nama_skema, tahun_anggaran, total_disbursement
  FROM vw_dashboard_serapan
  ORDER BY total_disbursement DESC
  LIMIT 5
")->fetchAll();

// Ringkasan review (view)
$rowsReview = $pdo->query("
  SELECT kode, judul, jumlah_review, rerata_skor, vote_terima, vote_tolak, vote_revisi
  FROM vw_review_summary
  ORDER BY jumlah_review DESC, rerata_skor DESC
  LIMIT 5
")->fetchAll();
?>

<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Total Proposal</div>
        <div class="fs-3 fw-bold"><?= e((string)$stats['proposal_total']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Proposal Didanai/Proses</div>
        <div class="fs-3 fw-bold"><?= e((string)$stats['proposal_diterima']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Serapan (Rp)</div>
        <div class="fs-5 fw-bold"><?= number_format($stats['serapan_total'], 0, ',', '.') ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="text-muted small">Total Luaran</div>
        <div class="fs-3 fw-bold"><?= e((string)$stats['luaran_total']) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Top Skema berdasarkan Serapan</h6>
        <a class="small" href="#">Lihat semua</a>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr><th>Skema</th><th>Tahun</th><th>Serapan (Rp)</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rowsSkema as $row): ?>
              <tr>
                <td><?= e($row['nama_skema']) ?></td>
                <td><?= e((string)$row['tahun_anggaran']) ?></td>
                <td><?= number_format((float)$row['total_disbursement'], 0, ',', '.') ?></td>
              </tr>
            <?php endforeach; if (!$rowsSkema): ?>
              <tr><td colspan="3" class="text-muted">Belum ada data</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card shadow-sm h-100">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Ringkasan Review Terbanyak</h6>
        <a class="small" href="#">Lihat semua</a>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-sm align-middle">
            <thead>
              <tr>
                <th>Kode</th><th>Judul</th><th>Review</th><th>Rerata</th>
                <th>✔</th><th>✖</th><th>~</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($rowsReview as $row): ?>
              <tr>
                <td><?= e($row['kode']) ?></td>
                <td><?= e($row['judul']) ?></td>
                <td><?= e((string)$row['jumlah_review']) ?></td>
                <td><?= e(number_format((float)$row['rerata_skor'], 1)) ?></td>
                <td><?= e((string)$row['vote_terima']) ?></td>
                <td><?= e((string)$row['vote_tolak']) ?></td>
                <td><?= e((string)$row['vote_revisi']) ?></td>
              </tr>
            <?php endforeach; if (!$rowsReview): ?>
              <tr><td colspan="7" class="text-muted">Belum ada data</td></tr>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>

G. Placeholder Proposal List
pages/proposal/list.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();
if (!has_role('admin','manajer_skema','verifikator','dosen','reviewer','pimpinan','keuangan')) {
  include __DIR__ . '/../error/403.php'; exit;
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';

// Ambil daftar proposal ringkas
$sql = "SELECT p.id, p.kode, p.judul, p.status, u.nama_lengkap AS ketua, s.nama_skema
        FROM proposal p
        JOIN users u ON u.id = p.dosen_ketua_id
        JOIN skema_hibah s ON s.id = p.skema_hibah_id
        ORDER BY p.id DESC LIMIT 50";
$rows = $pdo->query($sql)->fetchAll();
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h6 class="mb-0">Daftar Proposal</h6>
    <a class="btn btn-sm btn-primary disabled" href="#">+ Buat Proposal (coming soon)</a>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle">
        <thead>
          <tr>
            <th>#</th><th>Kode</th><th>Judul</th><th>Skema</th><th>Ketua</th><th>Status</th><th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td style="max-width: 420px"><?= e($r['judul']) ?></td>
            <td><?= e($r['nama_skema']) ?></td>
            <td><?= e($r['ketua']) ?></td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td>
              <a class="btn btn-sm btn-outline-primary disabled" href="#">Detail</a>
              <a class="btn btn-sm btn-outline-success disabled" href="#">Unduh Proposal</a>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="7" class="text-muted">Belum ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/error/403.php

<?php
require_once __DIR__ . '/../../partials/header.php';
require_once __DIR__ . '/../../partials/navbar.php';
?>
<div class="alert alert-danger">
  <strong>403.</strong> Anda tidak memiliki akses ke halaman ini.
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

H. Front Controller & Routing Sederhana
index.php

<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/lib/helpers.php';

// Routing berbasis query string ?page=
$page = $_GET['page'] ?? '';

if (!$page) {
  // Jika belum login, arahkan ke login. Jika sudah, ke dashboard.
  if (empty($_SESSION['user'])) {
    redirect('pages/login.php');
  } else {
    redirect('index.php?page=dashboard');
  }
  exit;
}

switch ($page) {
  case 'dashboard':
    require __DIR__ . '/pages/dashboard.php';
    break;
  case 'proposal_list':
    require __DIR__ . '/pages/proposal/list.php';
    break;
  default:
    http_response_code(404);
    require __DIR__ . '/partials/header.php';
    require __DIR__ . '/partials/navbar.php';
    echo '<div class="alert alert-warning">Halaman tidak ditemukan.</div>';
    require __DIR__ . '/partials/footer.php';
}


I. Asset
public/css/app.css
/* public/css/app.css */
body { font-size: 0.95rem; }
.table td { vertical-align: middle; }

public/js/app.js
// public/js/app.js
document.addEventListener('DOMContentLoaded', () => {
  // placeholder script
});

.htaccess (opsional, bila ingin akses tanpa index.php)
# .htaccess
Options -Indexes
RewriteEngine On
RewriteBase /simppm/
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [QSA,L]



J. Cara Menjalankan (XAMPP)
Copy folder simppm ke C:\xampp\htdocs\.


Pastikan database sim_ppm sudah dibuat dari skrip SQL sebelumnya (schema v1.1 + dummy).


Edit config/db.php sesuai user/password MySQL lokal Anda.


Buka browser: http://localhost/simppm/ → login dengan email admin@polman.ac.id dan password admin (hanya untuk demo prototipe).


Anda akan melihat dashboard + menu.



K. Penutup
Ini adalah kerangka prototipe yang konsisten dengan database: roles, user_role, views dashboard, proposal, luaran, dsb. Setelah Anda mengecek dan siap melanjutkan, ketik “lanjutkan”.
Tahap berikutnya (sesuai prioritas implementasi bertahap):
CRUD Master: Jurusan, Prodi, Users & Role (form tambah/edit/hapus dengan CSRF & validasi).


Modul Kegiatan & Skema & Kuota (termasuk impor template, status buka/tutup)


Modul Proposal & Anggota & Mitra & RAB (form multi-step + validasi plafon via trigger/procedure yang sudah kita buat)


Penugasan Reviewer & Penilaian, Keputusan Pleno (pakai sp_finalisasi_keputusan)


Kontrak, Pencairan/Termin & SPJ (pakai sp_cair_termin)


Monev & Luaran (unggah dokumen via tabel dokumen)


Notifikasi & peningkatan keamanan (password hash beneran, 2FA opsional)
CRUD Master: Jurusan & Prodi 
(PHP Native + Bootstrap), lengkap dengan validasi server-side, CSRF, RBAC (akses: admin, manajer_skema, verifikator), dan prepared statements PDO. Tempatkan berkas sesuai struktur proyek yang sudah dibuat.
Akses halaman Master hanya untuk peran: admin, manajer_skema, atau verifikator.

1) Tambahan Helper (RBAC Guard)
lib/helpers.php (tambahkan di bagian bawah file)
function require_any_role(array $roles): void {
    if (!has_role(...$roles)) {
        // tampilkan 403 lalu exit
        require __DIR__ . '/../pages/error/403.php';
        exit;
    }
}


2) Perbarui Navbar (aktifkan menu Master)
partials/navbar.php (ganti bagian menu Master)
<?php if (has_role('admin','manajer_skema','verifikator')): ?>
  <li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Master</a>
    <ul class="dropdown-menu">
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_index">Jurusan</a></li>
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=prodi_index">Prodi</a></li>
      <li><a class="dropdown-item disabled" href="#">Users & Roles (coming soon)</a></li>
    </ul>
  </li>
<?php endif; ?>

3. Routing (Front Controller)
   index.php (tambahkan di switch)
   case 'jurusan_index': require **DIR** . '/pages/jurusan/index.php'; break;
   case 'jurusan_create': require **DIR** . '/pages/jurusan/create.php'; break;
   case 'jurusan_edit': require **DIR** . '/pages/jurusan/edit.php'; break;
   case 'jurusan_delete': require **DIR** . '/pages/jurusan/delete.php'; break;

case 'prodi_index': require **DIR** . '/pages/prodi/index.php'; break;
case 'prodi_create': require **DIR** . '/pages/prodi/create.php'; break;
case 'prodi_edit': require **DIR** . '/pages/prodi/edit.php'; break;
case 'prodi_delete': require **DIR** . '/pages/prodi/delete.php'; break;

4. CRUD Jurusan
Buat folder: pages/jurusan/
pages/jurusan/index.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';

// Pencarian sederhana
$q = trim($\_GET['q'] ?? '');
$params = [];
$sql = "SELECT id, kode, nama, created_at FROM jurusan";
if ($q !== '') {
  $sql .= " WHERE kode LIKE :kw OR nama LIKE :kw";
  $params[':kw'] = "%{$q}%";
}
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>

<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h6 class="mb-0">Master Jurusan</h6>
    <div>
      <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
        <input type="hidden" name="page" value="jurusan_index">
        <input class="form-control form-control-sm me-2" type="search" name="q" placeholder="Cari..." value="<?= e($q) ?>">
        <button class="btn btn-sm btn-outline-secondary" type="submit">Cari</button>
      </form>
      <a class="btn btn-sm btn-primary ms-2" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_create">+ Tambah</a>
    </div>
  </div>
  <div class="card-body">
    <?php if ($f = flash_get('app')): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endif; ?>
    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle">
        <thead>
          <tr><th>#</th><th>Kode</th><th>Nama</th><th>Created</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td><?= e($r['nama']) ?></td>
            <td><?= e($r['created_at']) ?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_edit&id=<?= (int)$r['id'] ?>">Edit</a>
              <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_delete&id=<?= (int)$r['id'] ?>"
                 onclick="return confirm('Hapus jurusan ini?')">Hapus</a>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="5" class="text-muted">Belum ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/jurusan/create.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$errors = [];
$kode = '';
$nama = '';

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    $errors[] = 'CSRF token tidak valid.';
  }
  $kode = strtoupper(trim($_POST['kode'] ?? ''));
  $nama = trim($_POST['nama'] ?? '');

  if ($kode === '' || !preg_match('/^[A-Z0-9]{2,10}$/', $kode)) {
    $errors[] = 'Kode wajib diisi (2-10 huruf/angka, kapital).';
  }
  if ($nama === '' || mb_strlen($nama) < 3) {
    $errors[] = 'Nama wajib diisi (min 3 karakter).';
  }

  // Cek unik
  if (!$errors) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM jurusan WHERE kode = ?");
    $stmt->execute([$kode]);
    if ((int)$stmt->fetch()['c'] > 0) {
      $errors[] = 'Kode jurusan sudah digunakan.';
    }
  }

  if (!$errors) {
    $stmt = $pdo->prepare("INSERT INTO jurusan (kode, nama) VALUES (?, ?)");
    $stmt->execute([$kode, $nama]);
    flash_set('app', 'Jurusan berhasil ditambahkan', 'success');
    redirect('index.php?page=jurusan_index');
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Tambah Jurusan</h6></div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul>
      </div>
    <?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Kode</label>
        <input name="kode" class="form-control" required maxlength="10" value="<?= e($kode) ?>" placeholder="mis. TI">
      </div>
      <div class="mb-3">
        <label class="form-label">Nama Jurusan</label>
        <input name="nama" class="form-control" required minlength="3" value="<?= e($nama) ?>" placeholder="Teknik Informatika">
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/jurusan/edit.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM jurusan WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { flash_set('app','Data tidak ditemukan','warning'); redirect('index.php?page=jurusan_index'); }

$errors = [];
$kode = $row['kode'];
$nama = $row['nama'];

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    $errors[] = 'CSRF token tidak valid.';
  }
  $kode = strtoupper(trim($_POST['kode'] ?? ''));
  $nama = trim($_POST['nama'] ?? '');

  if ($kode === '' || !preg_match('/^[A-Z0-9]{2,10}$/', $kode)) {
    $errors[] = 'Kode wajib diisi (2-10 huruf/angka, kapital).';
  }
  if ($nama === '' || mb_strlen($nama) < 3) {
    $errors[] = 'Nama wajib diisi (min 3 karakter).';
  }

  // Cek unik selain diri sendiri
  if (!$errors) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM jurusan WHERE kode = ? AND id <> ?");
    $stmt->execute([$kode, $id]);
    if ((int)$stmt->fetch()['c'] > 0) {
      $errors[] = 'Kode jurusan sudah digunakan.';
    }
  }

  if (!$errors) {
    $stmt = $pdo->prepare("UPDATE jurusan SET kode=?, nama=? WHERE id=?");
    $stmt->execute([$kode, $nama, $id]);
    flash_set('app', 'Perubahan disimpan', 'success');
    redirect('index.php?page=jurusan_index');
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Edit Jurusan</h6></div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul>
      </div>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Kode</label>
        <input name="kode" class="form-control" required maxlength="10" value="<?= e($kode) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label">Nama Jurusan</label>
        <input name="nama" class="form-control" required minlength="3" value="<?= e($nama) ?>">
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/jurusan/delete.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
try {
  // RESTRICT: jika ada prodi terkait, akan gagal karena FK
  $stmt = $pdo->prepare("DELETE FROM jurusan WHERE id = ?");
  $stmt->execute([$id]);
  if ($stmt->rowCount() > 0) {
    flash_set('app','Jurusan dihapus','success');
  } else {
    flash_set('app','Data tidak ditemukan / tidak dapat dihapus','warning');
  }
} catch (Throwable $e) {
  flash_set('app','Gagal menghapus: '. $e->getMessage(),'danger');
}
redirect('index.php?page=jurusan_index');



5) CRUD Prodi
Buat folder: pages/prodi/
pages/prodi/index.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT pr.id, pr.kode, pr.nama, pr.jenjang, j.nama AS jurusan
        FROM prodi pr
        JOIN jurusan j ON j.id = pr.jurusan_id";
if ($q !== '') {
  $sql .= " WHERE pr.kode LIKE :kw OR pr.nama LIKE :kw OR j.nama LIKE :kw";
  $params[':kw'] = "%{$q}%";
}
$sql .= " ORDER BY pr.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h6 class="mb-0">Master Prodi</h6>
    <div>
      <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
        <input type="hidden" name="page" value="prodi_index">
        <input class="form-control form-control-sm me-2" type="search" name="q" placeholder="Cari..." value="<?= e($q) ?>">
        <button class="btn btn-sm btn-outline-secondary" type="submit">Cari</button>
      </form>
      <a class="btn btn-sm btn-primary ms-2" href="<?= e(BASE_URL) ?>/index.php?page=prodi_create">+ Tambah</a>
    </div>
  </div>
  <div class="card-body">
    <?php if ($f = flash_get('app')): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endif; ?>
    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle">
        <thead><tr><th>#</th><th>Kode</th><th>Nama</th><th>Jenjang</th><th>Jurusan</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td><?= e($r['nama']) ?></td>
            <td><?= e($r['jenjang']) ?></td>
            <td><?= e($r['jurusan']) ?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=prodi_edit&id=<?= (int)$r['id'] ?>">Edit</a>
              <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=prodi_delete&id=<?= (int)$r['id'] ?>"
                 onclick="return confirm('Hapus prodi ini?')">Hapus</a>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="6" class="text-muted">Belum ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/prodi/create.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

// Ambil jurusan untuk dropdown
$jurusan = $pdo->query("SELECT id, nama FROM jurusan ORDER BY nama ASC")->fetchAll();

$errors = [];
$kode = '';
$nama = '';
$jenjang = 'D4';
$jurusan_id = '';

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';

  $kode = strtoupper(trim($_POST['kode'] ?? ''));
  $nama = trim($_POST['nama'] ?? '');
  $jenjang = $_POST['jenjang'] ?? 'D4';
  $jurusan_id = (int)($_POST['jurusan_id'] ?? 0);

  if ($kode === '' || !preg_match('/^[A-Z0-9]{2,10}$/', $kode)) $errors[] = 'Kode wajib (2-10 huruf/angka, kapital).';
  if ($nama === '' || mb_strlen($nama) < 3) $errors[] = 'Nama wajib (min 3 karakter).';
  if (!in_array($jenjang, ['D3','D4','S2','S3'], true)) $errors[] = 'Jenjang tidak valid.';
  if ($jurusan_id <= 0) $errors[] = 'Pilih jurusan.';

  if (!$errors) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM prodi WHERE kode = ?");
    $stmt->execute([$kode]);
    if ((int)$stmt->fetch()['c'] > 0) $errors[] = 'Kode prodi sudah digunakan.';
  }

  if (!$errors) {
    $stmt = $pdo->prepare("INSERT INTO prodi (jurusan_id, kode, nama, jenjang) VALUES (?,?,?,?)");
    $stmt->execute([$jurusan_id, $kode, $nama, $jenjang]);
    flash_set('app','Prodi berhasil ditambahkan','success');
    redirect('index.php?page=prodi_index');
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Tambah Prodi</h6></div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Kode</label>
          <input name="kode" class="form-control" required maxlength="10" value="<?= e($kode) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Jenjang</label>
          <select name="jenjang" class="form-select" required>
            <?php foreach (['D3','D4','S2','S3'] as $jj): ?>
              <option value="<?= e($jj) ?>" <?= $jenjang===$jj?'selected':'' ?>><?= e($jj) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Jurusan</label>
          <select name="jurusan_id" class="form-select" required>
            <option value="">-- Pilih --</option>
            <?php foreach ($jurusan as $j): ?>
              <option value="<?= (int)$j['id'] ?>" <?= ((int)$jurusan_id===(int)$j['id'])?'selected':'' ?>><?= e($j['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="mb-3 mt-3">
        <label class="form-label">Nama Prodi</label>
        <input name="nama" class="form-control" required minlength="3" value="<?= e($nama) ?>">
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=prodi_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/prodi/edit.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM prodi WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { flash_set('app','Data tidak ditemukan','warning'); redirect('index.php?page=prodi_index'); }

$jurusan = $pdo->query("SELECT id, nama FROM jurusan ORDER BY nama ASC")->fetchAll();

$errors = [];
$kode = $row['kode'];
$nama = $row['nama'];
$jenjang = $row['jenjang'];
$jurusan_id = (int)$row['jurusan_id'];

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';

  $kode = strtoupper(trim($_POST['kode'] ?? ''));
  $nama = trim($_POST['nama'] ?? '');
  $jenjang = $_POST['jenjang'] ?? 'D4';
  $jurusan_id = (int)($_POST['jurusan_id'] ?? 0);

  if ($kode === '' || !preg_match('/^[A-Z0-9]{2,10}$/', $kode)) $errors[] = 'Kode wajib (2-10 huruf/angka, kapital).';
  if ($nama === '' || mb_strlen($nama) < 3) $errors[] = 'Nama wajib (min 3 karakter).';
  if (!in_array($jenjang, ['D3','D4','S2','S3'], true)) $errors[] = 'Jenjang tidak valid.';
  if ($jurusan_id <= 0) $errors[] = 'Pilih jurusan.';

  if (!$errors) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM prodi WHERE kode = ? AND id <> ?");
    $stmt->execute([$kode, $id]);
    if ((int)$stmt->fetch()['c'] > 0) $errors[] = 'Kode prodi sudah digunakan.';
  }

  if (!$errors) {
    $stmt = $pdo->prepare("UPDATE prodi SET jurusan_id=?, kode=?, nama=?, jenjang=? WHERE id=?");
    $stmt->execute([$jurusan_id, $kode, $nama, $jenjang, $id]);
    flash_set('app','Perubahan disimpan','success');
    redirect('index.php?page=prodi_index');
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Edit Prodi</h6></div>
  <div class="card-body">
    <?php if ($errors): ?>
      <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Kode</label>
          <input name="kode" class="form-control" required maxlength="10" value="<?= e($kode) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Jenjang</label>
          <select name="jenjang" class="form-select" required>
            <?php foreach (['D3','D4','S2','S3'] as $jj): ?>
              <option value="<?= e($jj) ?>" <?= $jenjang===$jj?'selected':'' ?>><?= e($jj) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Jurusan</label>
          <select name="jurusan_id" class="form-select" required>
            <?php foreach ($jurusan as $j): ?>
              <option value="<?= (int)$j['id'] ?>" <?= ((int)$jurusan_id===(int)$j['id'])?'selected':'' ?>><?= e($j['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="mb-3 mt-3">
        <label class="form-label">Nama Prodi</label>
        <input name="nama" class="form-control" required minlength="3" value="<?= e($nama) ?>">
      </div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=prodi_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/prodi/delete.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
try {
  // Hapus akan ditolak jika ada referensi (skema_kuota, proposal, dsb.) sesuai FK
  $stmt = $pdo->prepare("DELETE FROM prodi WHERE id=?");
  $stmt->execute([$id]);
  if ($stmt->rowCount() > 0) {
    flash_set('app','Prodi dihapus','success');
  } else {
    flash_set('app','Data tidak ditemukan / tidak dapat dihapus','warning');
  }
} catch (Throwable $e) {
  flash_set('app','Gagal menghapus: '. $e->getMessage(),'danger');
}
redirect('index.php?page=prodi_index');



6) Catatan Implementasi & Uji Coba
Validasi unik: kode untuk Jurusan/Prodi dicek manual agar friendly, selain tetap ada constraint UNIQUE di DB.


RBAC: hanya peran admin/manajer_skema/verifikator yang bisa mengakses halaman Master.


Keberterimaan FK: Penghapusan jurusan/prodi akan gagal bila masih direferensikan; pesan error ditampilkan sebagai flash.


Keamanan: CSRF di semua form; escape output via e(); prepared statements PDO.

Modul Kegiatan & Skema & Kuota 
(CRUD lengkap) yang konsisten dengan struktur database yang sudah dibuat. Hak akses modul ini dibatasi untuk peran: admin, manajer_skema, verifikator.
Fokus deliverable kali ini:
Routing + menu


CRUD Kegiatan


CRUD Skema


Manajemen Kuota per Skema (per-prodi)


Jika sudah terpasang dan berjalan, ketik “lanjutkan” untuk beralih ke Modul Proposal (multi-step: identitas, anggota, mitra, RAB).
0) Update Menu & Routing
partials/navbar.php — aktifkan menu “Kegiatan & Skema”
<?php if (has_role('admin','manajer_skema','verifikator')): ?>
  <li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">PPM</a>
    <ul class="dropdown-menu">
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=kegiatan_index">Kegiatan</a></li>
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=skema_index">Skema & Kuota</a></li>
      <li><hr class="dropdown-divider"></li>
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=proposal_list">Proposal</a></li>
    </ul>
  </li>
<?php endif; ?>

index.php — tambahkan route baru
case 'kegiatan_index': require **DIR** . '/pages/kegiatan/index.php'; break;
case 'kegiatan_create': require **DIR** . '/pages/kegiatan/create.php'; break;
case 'kegiatan_edit': require **DIR** . '/pages/kegiatan/edit.php'; break;
case 'kegiatan_delete': require **DIR** . '/pages/kegiatan/delete.php'; break;

case 'skema_index': require **DIR** . '/pages/skema/index.php'; break;
case 'skema_create': require **DIR** . '/pages/skema/create.php'; break;
case 'skema_edit': require **DIR** . '/pages/skema/edit.php'; break;
case 'skema_delete': require **DIR** . '/pages/skema/delete.php'; break;

case 'skema_kuota': require **DIR** . '/pages/skema/kuota.php'; break; // manage kuota per skema

1. CRUD Kegiatan
Buat folder: pages/kegiatan/
pages/kegiatan/index.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$q = trim($\_GET['q'] ?? '');
$params = [];
$sql = "SELECT id, nama, tahun_anggaran, tanggal_mulai, tanggal_selesai, status, created_at
FROM kegiatan";
if ($q !== '') {
  $sql .= " WHERE nama LIKE :kw OR tahun_anggaran = :thn";
  $params[':kw'] = "%{$q}%";
if (preg_match('/^\d{4}$/', $q)) $params[':thn'] = $q; else $params[':thn'] = -1;
}
$sql .= " ORDER BY tahun_anggaran DESC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';
?>

<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h6 class="mb-0">Kegiatan PPM (Tahun Anggaran)</h6>
    <div>
      <form class="d-inline-flex" action="<?= e(BASE_URL) ?>/index.php" method="get">
        <input type="hidden" name="page" value="kegiatan_index">
        <input class="form-control form-control-sm me-2" name="q" placeholder="Cari nama/TA..." value="<?= e($q) ?>">
        <button class="btn btn-sm btn-outline-secondary">Cari</button>
      </form>
      <a class="btn btn-sm btn-primary ms-2" href="<?= e(BASE_URL) ?>/index.php?page=kegiatan_create">+ Tambah</a>
    </div>
  </div>
  <div class="card-body">
    <?php if ($f = flash_get('app')): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle">
        <thead>
          <tr><th>#</th><th>Nama</th><th>TA</th><th>Mulai</th><th>Selesai</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['nama']) ?></td>
            <td><?= e((string)$r['tahun_anggaran']) ?></td>
            <td><?= e($r['tanggal_mulai']) ?></td>
            <td><?= e($r['tanggal_selesai']) ?></td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=kegiatan_edit&id=<?= (int)$r['id'] ?>">Edit</a>
              <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=kegiatan_delete&id=<?= (int)$r['id'] ?>"
                 onclick="return confirm('Hapus kegiatan ini? Skema yang terkait juga ikut terpengaruh.')">Hapus</a>
            </td>
          </tr>
        <?php endforeach; if (!$rows): ?>
          <tr><td colspan="7" class="text-muted">Belum ada data</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/kegiatan/create.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$errors = [];
$nama = '';
$tahun = '';
$tgl_mulai = '';
$tgl_selesai = '';
$status = 'draft';

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';

  $nama = trim($_POST['nama'] ?? '');
  $tahun = trim($_POST['tahun_anggaran'] ?? '');
  $tgl_mulai = trim($_POST['tanggal_mulai'] ?? '');
  $tgl_selesai = trim($_POST['tanggal_selesai'] ?? '');
  $status = $_POST['status'] ?? 'draft';

  if ($nama === '' || mb_strlen($nama) < 3) $errors[] = 'Nama wajib (min 3 karakter).';
  if (!preg_match('/^\d{4}$/', $tahun)) $errors[] = 'Tahun anggaran harus 4 digit.';
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_mulai)) $errors[] = 'Tanggal mulai tidak valid (YYYY-MM-DD).';
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_selesai)) $errors[] = 'Tanggal selesai tidak valid (YYYY-MM-DD).';
  if (strtotime($tgl_mulai) && strtotime($tgl_selesai) && $tgl_mulai > $tgl_selesai) $errors[] = 'Tanggal selesai harus ≥ tanggal mulai.';
  if (!in_array($status, ['draft','dibuka','ditutup','arsip'], true)) $errors[] = 'Status tidak valid.';

  if (!$errors) {
    $stmt = $pdo->prepare("INSERT INTO kegiatan (nama, tahun_anggaran, tanggal_mulai, tanggal_selesai, status) VALUES (?,?,?,?,?)");
    $stmt->execute([$nama, $tahun, $tgl_mulai, $tgl_selesai, $status]);
    flash_set('app','Kegiatan berhasil ditambahkan','success');
    redirect('index.php?page=kegiatan_index');
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Tambah Kegiatan</h6></div>
  <div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Nama</label>
        <input name="nama" class="form-control" required minlength="3" value="<?= e($nama) ?>">
      </div>
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Tahun Anggaran</label>
          <input name="tahun_anggaran" class="form-control" required maxlength="4" value="<?= e($tahun) ?>" placeholder="2025">
        </div>
        <div class="col-md-4">
          <label class="form-label">Tanggal Mulai</label>
          <input type="date" name="tanggal_mulai" class="form-control" required value="<?= e($tgl_mulai) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Tanggal Selesai</label>
          <input type="date" name="tanggal_selesai" class="form-control" required value="<?= e($tgl_selesai) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['draft','dibuka','ditutup','arsip'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $status===$st?'selected':'' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kegiatan_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/kegiatan/edit.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM kegiatan WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { flash_set('app','Data tidak ditemukan','warning'); redirect('index.php?page=kegiatan_index'); }

$errors = [];
$nama = $row['nama'];
$tahun = (string)$row['tahun_anggaran'];
$tgl_mulai = $row['tanggal_mulai'];
$tgl_selesai = $row['tanggal_selesai'];
$status = $row['status'];

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
  $nama = trim($_POST['nama'] ?? '');
  $tahun = trim($_POST['tahun_anggaran'] ?? '');
  $tgl_mulai = trim($_POST['tanggal_mulai'] ?? '');
  $tgl_selesai = trim($_POST['tanggal_selesai'] ?? '');
  $status = $_POST['status'] ?? 'draft';

  if ($nama === '' || mb_strlen($nama) < 3) $errors[] = 'Nama wajib (min 3 karakter).';
  if (!preg_match('/^\d{4}$/', $tahun)) $errors[] = 'Tahun anggaran harus 4 digit.';
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_mulai)) $errors[] = 'Tanggal mulai tidak valid.';
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_selesai)) $errors[] = 'Tanggal selesai tidak valid.';
  if (strtotime($tgl_mulai) && strtotime($tgl_selesai) && $tgl_mulai > $tgl_selesai) $errors[] = 'Tanggal selesai harus ≥ tanggal mulai.';
  if (!in_array($status, ['draft','dibuka','ditutup','arsip'], true)) $errors[] = 'Status tidak valid.';

  if (!$errors) {
    $stmt = $pdo->prepare("UPDATE kegiatan SET nama=?, tahun_anggaran=?, tanggal_mulai=?, tanggal_selesai=?, status=? WHERE id=?");
    $stmt->execute([$nama, $tahun, $tgl_mulai, $tgl_selesai, $status, $id]);
    flash_set('app','Perubahan disimpan','success');
    redirect('index.php?page=kegiatan_index');
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Edit Kegiatan</h6></div>
  <div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Nama</label>
        <input name="nama" class="form-control" required minlength="3" value="<?= e($nama) ?>">
      </div>
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Tahun Anggaran</label>
          <input name="tahun_anggaran" class="form-control" required maxlength="4" value="<?= e($tahun) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Tanggal Mulai</label>
          <input type="date" name="tanggal_mulai" class="form-control" required value="<?= e($tgl_mulai) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Tanggal Selesai</label>
          <input type="date" name="tanggal_selesai" class="form-control" required value="<?= e($tgl_selesai) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['draft','dibuka','ditutup','arsip'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $status===$st?'selected':'' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kegiatan_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/kegiatan/delete.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
try {
  $stmt = $pdo->prepare("DELETE FROM kegiatan WHERE id=?");
  $stmt->execute([$id]);
  if ($stmt->rowCount()>0) flash_set('app','Kegiatan dihapus','success');
  else flash_set('app','Data tidak ditemukan / tidak dapat dihapus','warning');
} catch (Throwable $e) {
  flash_set('app','Tidak bisa menghapus: '.$e->getMessage(),'danger');
}
redirect('index.php?page=kegiatan_index');



2) CRUD Skema (terkait Kegiatan)
Buat folder: pages/skema/
pages/skema/index.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT s.id, s.nama_skema, s.jenis, s.pagu_total, s.plafon_maks, s.min_anggota, s.max_anggota, s.status,
               k.nama AS kegiatan, k.tahun_anggaran
        FROM skema_hibah s
        JOIN kegiatan k ON k.id = s.kegiatan_id";
if ($q !== '') {
  $sql .= " WHERE s.nama_skema LIKE :kw OR k.nama LIKE :kw OR k.tahun_anggaran = :thn";
  $params[':kw'] = "%{$q}%";
  $params[':thn'] = preg_match('/^\d{4}$/',$q)?$q:-1;
}
$sql .= " ORDER BY k.tahun_anggaran DESC, s.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h6 class="mb-0">Skema Hibah</h6>
    <div>
      <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
        <input type="hidden" name="page" value="skema_index">
        <input class="form-control form-control-sm me-2" name="q" placeholder="Cari skema/kegiatan/TA..." value="<?= e($q) ?>">
        <button class="btn btn-sm btn-outline-secondary">Cari</button>
      </form>
      <a class="btn btn-sm btn-primary ms-2" href="<?= e(BASE_URL) ?>/index.php?page=skema_create">+ Tambah</a>
    </div>
  </div>
  <div class="card-body">
    <?php if ($f = flash_get('app')): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endif; ?>
    <div class="table-responsive">
      <table class="table table-striped table-hover align-middle">
        <thead>
          <tr>
            <th>#</th><th>Skema</th><th>Jenis</th><th>Kegiatan (TA)</th>
            <th>Plafon</th><th>Pagu</th><th>Anggota</th><th>Status</th><th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['nama_skema']) ?></td>
            <td><?= e($r['jenis']) ?></td>
            <td><?= e($r['kegiatan']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
            <td><?= number_format((float)$r['plafon_maks'],0,',','.') ?></td>
            <td><?= number_format((float)$r['pagu_total'],0,',','.') ?></td>
            <td><?= (int)$r['min_anggota'] ?>–<?= (int)$r['max_anggota'] ?></td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td class="d-flex gap-2">
              <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=skema_edit&id=<?= (int)$r['id'] ?>">Edit</a>
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=skema_kuota&skema_id=<?= (int)$r['id'] ?>">Kuota</a>
              <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=skema_delete&id=<?= (int)$r['id'] ?>"
                 onclick="return confirm('Hapus skema ini? Data turunan (kuota) ikut terhapus.')">Hapus</a>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="9" class="text-muted">Belum ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/skema/create.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$kegiatan = $pdo->query("SELECT id, nama, tahun_anggaran FROM kegiatan ORDER BY tahun_anggaran DESC, nama")->fetchAll();

$errors = [];
$kegiatan_id = '';
$nama_skema = '';
$jenis = 'penelitian';
$pagu_total = '0';
$plafon_maks = '0';
$min_anggota = '2';
$max_anggota = '5';
$status = 'aktif';

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
  $kegiatan_id  = (int)($_POST['kegiatan_id'] ?? 0);
  $nama_skema   = trim($_POST['nama_skema'] ?? '');
  $jenis        = $_POST['jenis'] ?? 'penelitian';
  $pagu_total   = (string)($_POST['pagu_total'] ?? '0');
  $plafon_maks  = (string)($_POST['plafon_maks'] ?? '0');
  $min_anggota  = (int)($_POST['min_anggota'] ?? 1);
  $max_anggota  = (int)($_POST['max_anggota'] ?? 1);
  $status       = $_POST['status'] ?? 'aktif';

  if ($kegiatan_id<=0) $errors[] = 'Pilih kegiatan.';
  if ($nama_skema==='' || mb_strlen($nama_skema)<3) $errors[] = 'Nama skema min 3 karakter.';
  if (!in_array($jenis, ['penelitian','pengabdian'], true)) $errors[] = 'Jenis tidak valid.';
  if (!is_numeric($pagu_total) || $pagu_total<0) $errors[] = 'Pagu total tidak valid.';
  if (!is_numeric($plafon_maks) || $plafon_maks<0) $errors[] = 'Plafon maks tidak valid.';
  if ($min_anggota<1 || $max_anggota<$min_anggota) $errors[] = 'Rentang anggota tidak valid.';
  if (!in_array($status, ['aktif','nonaktif'], true)) $errors[] = 'Status tidak valid.';

  if (!$errors) {
    $stmt = $pdo->prepare("INSERT INTO skema_hibah (kegiatan_id,nama_skema,jenis,pagu_total,plafon_maks,min_anggota,max_anggota,status)
                           VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$kegiatan_id,$nama_skema,$jenis,$pagu_total,$plafon_maks,$min_anggota,$max_anggota,$status]);
    flash_set('app','Skema berhasil ditambahkan','success');
    redirect('index.php?page=skema_index');
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Tambah Skema</h6></div>
  <div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Kegiatan</label>
          <select name="kegiatan_id" class="form-select" required>
            <option value="">-- Pilih --</option>
            <?php foreach ($kegiatan as $k): ?>
              <option value="<?= (int)$k['id'] ?>" <?= ((int)$kegiatan_id===(int)$k['id'])?'selected':'' ?>>
                <?= e($k['nama']) ?> (<?= e((string)$k['tahun_anggaran']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Nama Skema</label>
          <input name="nama_skema" class="form-control" required minlength="3" value="<?= e($nama_skema) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Jenis</label>
          <select name="jenis" class="form-select">
            <?php foreach (['penelitian','pengabdian'] as $j): ?>
              <option value="<?= e($j) ?>" <?= $jenis===$j?'selected':'' ?>><?= e(ucfirst($j)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Plafon Maks (Rp)</label>
          <input name="plafon_maks" class="form-control" type="number" min="0" step="1000" value="<?= e($plafon_maks) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Pagu Total (Rp)</label>
          <input name="pagu_total" class="form-control" type="number" min="0" step="1000" value="<?= e($pagu_total) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Min Anggota</label>
          <input name="min_anggota" class="form-control" type="number" min="1" value="<?= e((string)$min_anggota) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Max Anggota</label>
          <input name="max_anggota" class="form-control" type="number" min="1" value="<?= e((string)$max_anggota) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['aktif','nonaktif'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $status===$st?'selected':'' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=skema_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/skema/edit.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM skema_hibah WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { flash_set('app','Data tidak ditemukan','warning'); redirect('index.php?page=skema_index'); }

$kegiatan = $pdo->query("SELECT id, nama, tahun_anggaran FROM kegiatan ORDER BY tahun_anggaran DESC, nama")->fetchAll();

$errors = [];
$kegiatan_id = (int)$row['kegiatan_id'];
$nama_skema = $row['nama_skema'];
$jenis = $row['jenis'];
$pagu_total = (string)$row['pagu_total'];
$plafon_maks = (string)$row['plafon_maks'];
$min_anggota = (int)$row['min_anggota'];
$max_anggota = (int)$row['max_anggota'];
$status = $row['status'];

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
  $kegiatan_id  = (int)($_POST['kegiatan_id'] ?? 0);
  $nama_skema   = trim($_POST['nama_skema'] ?? '');
  $jenis        = $_POST['jenis'] ?? 'penelitian';
  $plafon_maks  = (string)($_POST['plafon_maks'] ?? '0');
  $pagu_total   = (string)($_POST['pagu_total'] ?? '0');
  $min_anggota  = (int)($_POST['min_anggota'] ?? 1);
  $max_anggota  = (int)($_POST['max_anggota'] ?? 1);
  $status       = $_POST['status'] ?? 'aktif';

  if ($kegiatan_id<=0) $errors[] = 'Pilih kegiatan.';
  if ($nama_skema==='' || mb_strlen($nama_skema)<3) $errors[] = 'Nama skema min 3 karakter.';
  if (!in_array($jenis, ['penelitian','pengabdian'], true)) $errors[] = 'Jenis tidak valid.';
  if (!is_numeric($pagu_total) || $pagu_total<0) $errors[] = 'Pagu total tidak valid.';
  if (!is_numeric($plafon_maks) || $plafon_maks<0) $errors[] = 'Plafon maks tidak valid.';
  if ($min_anggota<1 || $max_anggota<$min_anggota) $errors[] = 'Rentang anggota tidak valid.';
  if (!in_array($status, ['aktif','nonaktif'], true)) $errors[] = 'Status tidak valid.';

  if (!$errors) {
    $stmt = $pdo->prepare("UPDATE skema_hibah
                           SET kegiatan_id=?, nama_skema=?, jenis=?, pagu_total=?, plafon_maks=?, min_anggota=?, max_anggota=?, status=?
                           WHERE id=?");
    $stmt->execute([$kegiatan_id, $nama_skema, $jenis, $pagu_total, $plafon_maks, $min_anggota, $max_anggota, $status, $id]);
    flash_set('app','Perubahan disimpan','success');
    redirect('index.php?page=skema_index');
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Edit Skema</h6></div>
  <div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Kegiatan</label>
          <select name="kegiatan_id" class="form-select" required>
            <?php foreach ($kegiatan as $k): ?>
              <option value="<?= (int)$k['id'] ?>" <?= ((int)$kegiatan_id===(int)$k['id'])?'selected':'' ?>>
                <?= e($k['nama']) ?> (<?= e((string)$k['tahun_anggaran']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Nama Skema</label>
          <input name="nama_skema" class="form-control" required minlength="3" value="<?= e($nama_skema) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Jenis</label>
          <select name="jenis" class="form-select">
            <?php foreach (['penelitian','pengabdian'] as $j): ?>
              <option value="<?= e($j) ?>" <?= $jenis===$j?'selected':'' ?>><?= e(ucfirst($j)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label">Plafon Maks (Rp)</label>
          <input name="plafon_maks" class="form-control" type="number" min="0" step="1000" value="<?= e($plafon_maks) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Pagu Total (Rp)</label>
          <input name="pagu_total" class="form-control" type="number" min="0" step="1000" value="<?= e($pagu_total) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Min Anggota</label>
          <input name="min_anggota" class="form-control" type="number" min="1" value="<?= e((string)$min_anggota) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Max Anggota</label>
          <input name="max_anggota" class="form-control" type="number" min="1" value="<?= e((string)$max_anggota) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <?php foreach (['aktif','nonaktif'] as $st): ?>
              <option value="<?= e($st) ?>" <?= $status===$st?'selected':'' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=skema_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/skema/delete.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
try {
  $stmt = $pdo->prepare("DELETE FROM skema_hibah WHERE id=?");
  $stmt->execute([$id]);
  if ($stmt->rowCount()>0) flash_set('app','Skema dihapus','success');
  else flash_set('app','Data tidak ditemukan / tidak dapat dihapus','warning');
} catch (Throwable $e) {
  flash_set('app','Tidak bisa menghapus: '.$e->getMessage(),'danger');
}
redirect('index.php?page=skema_index');



3) Manajemen Kuota per Skema
Kita kelola kuota per skema dan per prodi pada satu halaman.
 Route: index.php?page=skema_kuota&skema_id=ID.
pages/skema/kuota.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin','manajer_skema','verifikator']);

$skema_id = (int)($_GET['skema_id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, k.nama AS nama_kegiatan, k.tahun_anggaran
                       FROM skema_hibah s JOIN kegiatan k ON k.id=s.kegiatan_id WHERE s.id=?");
$stmt->execute([$skema_id]);
$skema = $stmt->fetch();
if (!$skema) { flash_set('app','Skema tidak ditemukan','warning'); redirect('index.php?page=skema_index'); }

// Ambil semua prodi untuk dropdown
$prodi = $pdo->query("SELECT pr.id, pr.kode, pr.nama, j.nama AS jurusan
                      FROM prodi pr JOIN jurusan j ON j.id=pr.jurusan_id
                      ORDER BY j.nama, pr.nama")->fetchAll();

// Ambil kuota yang ada
$stmt = $pdo->prepare("SELECT q.id, q.prodi_id, q.kuota, q.max_plafon_per_proposal,
                              pr.nama AS prodi, pr.kode, j.nama AS jurusan
                       FROM skema_kuota q
                       JOIN prodi pr ON pr.id=q.prodi_id
                       JOIN jurusan j ON j.id=pr.jurusan_id
                       WHERE q.skema_id=?
                       ORDER BY j.nama, pr.nama");
$stmt->execute([$skema_id]);
$kuota_rows = $stmt->fetchAll();

$action = $_POST['action'] ?? '';
$errors = [];

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';

  if ($action === 'add' && !$errors) {
    $prodi_id = (int)($_POST['prodi_id'] ?? 0);
    $kuota = (int)($_POST['kuota'] ?? 0);
    $max_plafon = (string)($_POST['max_plafon_per_proposal'] ?? '0');
    if ($prodi_id<=0) $errors[] = 'Pilih prodi.';
    if ($kuota<0) $errors[] = 'Kuota harus ≥ 0.';
    if (!is_numeric($max_plafon) || $max_plafon<0) $errors[] = 'Plafon per proposal tidak valid.';
    if (!$errors) {
      // upsert sederhana
      $stmt = $pdo->prepare("INSERT INTO skema_kuota (skema_id, prodi_id, kuota, max_plafon_per_proposal)
                             VALUES (?,?,?,?)
                             ON DUPLICATE KEY UPDATE kuota=VALUES(kuota), max_plafon_per_proposal=VALUES(max_plafon_per_proposal)");
      $stmt->execute([$skema_id, $prodi_id, $kuota, $max_plafon]);
      flash_set('app','Kuota disimpan','success');
      redirect('index.php?page=skema_kuota&skema_id='.$skema_id);
    }
  }

  if ($action === 'delete' && !$errors) {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM skema_kuota WHERE id=? AND skema_id=?");
    $stmt->execute([$id, $skema_id]);
    if ($stmt->rowCount()>0) flash_set('app','Kuota dihapus','success');
    else flash_set('app','Data tidak ditemukan','warning');
    redirect('index.php?page=skema_kuota&skema_id='.$skema_id);
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white">
    <h6 class="mb-0">Kelola Kuota — <?= e($skema['nama_skema']) ?> (<?= e($skema['nama_kegiatan']) ?>, TA <?= e((string)$skema['tahun_anggaran']) ?>)</h6>
  </div>
  <div class="card-body">
    <?php if ($f = flash_get('app')): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <form class="row g-3 align-items-end mb-4" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="col-md-5">
        <label class="form-label">Prodi</label>
        <select name="prodi_id" class="form-select" required>
          <option value="">-- Pilih --</option>
          <?php foreach ($prodi as $p): ?>
            <option value="<?= (int)$p['id'] ?>">
              <?= e($p['jurusan'].' — '.$p['nama'].' ('.$p['kode'].')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Kuota</label>
        <input name="kuota" type="number" class="form-control" min="0" value="0">
      </div>
      <div class="col-md-3">
        <label class="form-label">Plafon per Proposal (Rp)</label>
        <input name="max_plafon_per_proposal" type="number" class="form-control" min="0" step="1000" value="<?= e((string)$skema['plafon_maks']) ?>">
      </div>
      <div class="col-md-2">
        <button class="btn btn-primary w-100">Simpan/Update</button>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr><th>#</th><th>Jurusan</th><th>Prodi</th><th>Kuota</th><th>Plafon/Proposal</th><th>Aksi</th></tr>
        </thead>
        <tbody>
          <?php foreach ($kuota_rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['jurusan']) ?></td>
            <td><?= e($r['prodi'].' ('.$r['kode'].')') ?></td>
            <td><?= (int)$r['kuota'] ?></td>
            <td><?= number_format((float)$r['max_plafon_per_proposal'],0,',','.') ?></td>
            <td>
              <form method="post" onsubmit="return confirm('Hapus baris kuota ini?')" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Hapus</button>
              </form>
            </td>
          </tr>
          <?php endforeach; if (!$kuota_rows): ?>
            <tr><td colspan="6" class="text-muted">Belum ada kuota</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <a class="btn btn-secondary mt-3" href="<?= e(BASE_URL) ?>/index.php?page=skema_index">Kembali</a>

  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

4. Catatan Validasi & Konsistensi
   Enum status/jenis diselaraskan dengan DDL (kegiatan.status, skema_hibah.jenis/status).

Konsistensi aturan min/max anggota—form mengikuti CHECK constraint di DB.

Kuota mendukung upsert (UNIQUE (skema_id, prodi_id)) dan plafon khusus per prodi; ini akan dipakai saat submit proposal & trigger plafon yang sudah kita buat sebelumnya.

RBAC: hanya admin/manajer_skema/verifikator yang dapat mengelola Kegiatan/Skema/Kuota.

CSRF: seluruh form POST terlindungi.

FK Constraints: penghapusan skema akan gagal jika terdampak entitas turunan; pesan flash ditampilkan.

Modul Proposal
Wizard Multi-Step yang konsisten dengan skema & prosedur database sebelumnya. Fitur tahap ini:
Daftar & filter proposal

Step 1 — Identitas Proposal (buat/ubah proposal draft)

Step 2 — Anggota (dosen/mahasiswa; guard max_anggota)

Step 3 — Mitra (pilih/daftar mitra)

Step 4 — RAB (komponen, qty, harga; total tersinkron ke proposal.total_usulan)

Submit → panggil sp_proposal_submit (validasi min anggota, kewajiban mitra, plafon)

Status Log & Detail singkat

Akses:
Dosen: membuat & mengelola proposal miliknya (ketua) selama status draft|revisi.

Admin/Manajer/Verifikator: melihat semua, bisa bantu kelola (untuk prototipe ini kita izinkan juga mengedit).

Reviewer/Keuangan/Pimpinan hanya melihat daftar (nanti modulnya menyusul).

Catatan: Untuk ringkas, upload dokumen/anti-plagiarisme belum kita aktifkan di tahap ini.

0. Routing
   index.php — tambah route Proposal
   case 'proposal_index': require **DIR** . '/pages/proposal/index.php'; break;
   case 'proposal_create': require **DIR** . '/pages/proposal/create.php'; break; // step1 (buat baru)
   case 'proposal_edit': require **DIR** . '/pages/proposal/edit.php'; break; // step1 (edit)
   case 'proposal_members': require **DIR** . '/pages/proposal/members.php'; break; // step2
   case 'proposal_mitra': require **DIR** . '/pages/proposal/mitra.php'; break; // step3
   case 'proposal_rab': require **DIR** . '/pages/proposal/rab.php'; break; // step4
   case 'proposal_submit': require **DIR** . '/pages/proposal/submit.php'; break; // submit
   case 'proposal_view': require **DIR** . '/pages/proposal/view.php'; break; // detail + status log

partials/navbar.php — arahkan menu Proposal

<li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=proposal_index">Proposal</a></li>

1.  Helper tambahan (otorisasi proposal)
    lib/helpers.php — tambahkan di bawah fungsi lain
    function can_manage_proposal(array $proposal): bool {
    // Admin/manajer/verifikator selalu boleh
    if (has_role('admin','manajer_skema','verifikator')) return true;

        // Dosen ketua boleh jika status draft/revisi
        $user = $_SESSION['user'] ?? null;
        if (!$user) return false;
        $editable = in_array($proposal['status'], ['draft','revisi'], true);
        return $editable && ((int)$proposal['dosen_ketua_id'] === (int)$user['id']);

    }

function currency_idr(float $n): string {
    return number_format($n, 0, ',', '.');
}

2. Daftar Proposal + Filter
Buat folder pages/proposal/ bila belum ada.
pages/proposal/index.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();

$me = $_SESSION['user'];
$filter = $_GET['f'] ?? 'mine'; // mine|all|status:<status>
$q = trim($\_GET['q'] ?? '');

$params = [];
$sql = "SELECT p.id, p.kode, p.judul, p.status, p.total_usulan,
u.nama_lengkap AS ketua, s.nama_skema, k.tahun_anggaran
FROM proposal p
JOIN users u ON u.id = p.dosen_ketua_id
JOIN skema_hibah s ON s.id = p.skema_hibah_id
JOIN kegiatan k ON k.id = s.kegiatan_id
WHERE 1=1 ";

if ($q !== '') {
  $sql .= " AND (p.kode LIKE :kw OR p.judul LIKE :kw OR s.nama_skema LIKE :kw) ";
  $params[':kw'] = "%{$q}%";
}

if (strpos($filter, 'status:') === 0) {
  $st = substr($filter, 7);
$sql .= " AND p.status = :st ";
  $params[':st'] = $st;
} else {
  if ($filter === 'mine' && !has_role('admin','manajer_skema','verifikator')) {
$sql .= " AND p.dosen_ketua_id = :me ";
    $params[':me'] = $me['id'];
  } elseif ($filter === 'mine') {
$sql .= " AND p.dosen_ketua_id = :me ";
$params[':me'] = $me['id'];
} // 'all' -> no extra
}

$sql .= " ORDER BY k.tahun_anggaran DESC, p.id DESC LIMIT 100";
$stmt = $pdo->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-2">
  <h6 class="mb-0">Proposal</h6>
  <div class="d-flex gap-2">
    <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
      <input type="hidden" name="page" value="proposal_index">
      <input class="form-control form-control-sm me-2" name="q" placeholder="Cari kode/judul/skema..." value="<?= e($q) ?>">
      <select name="f" class="form-select form-select-sm me-2">
        <option value="mine" <?= $filter==='mine'?'selected':'' ?>>Milik Saya</option>
        <option value="all" <?= $filter==='all'?'selected':'' ?>>Semua</option>
        <?php foreach (['draft','submitted','lolos_adm','dinilai','revisi','ditolak','diterima','dikontrak','berjalan','monev','selesai'] as $st): ?>
          <option value="status:<?= e($st) ?>" <?= $filter==="status:$st"?'selected':'' ?>>Status: <?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-outline-secondary">Terapkan</button>
    </form>
    <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_create">+ Buat Proposal</a>
  </div>
</div>

<?php if ($f = flash_get('app')): ?>
  <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr>
          <th>#</th><th>Kode</th><th>Judul</th><th>Skema (TA)</th><th>Ketua</th>
          <th>Total (Rp)</th><th>Status</th><th>Aksi</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td style="max-width:460px"><?= e($r['judul']) ?></td>
            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
            <td><?= e($r['ketua']) ?></td>
            <td><?= currency_idr((float)$r['total_usulan']) ?></td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td class="d-flex flex-wrap gap-1">
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_edit&id=<?= (int)$r['id'] ?>">Edit</a>
              <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_members&id=<?= (int)$r['id'] ?>">Anggota</a>
              <a class="btn btn-sm btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=proposal_mitra&id=<?= (int)$r['id'] ?>">Mitra</a>
              <a class="btn btn-sm btn-outline-dark" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= (int)$r['id'] ?>">RAB</a>
              <a class="btn btn-sm btn-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_submit&id=<?= (int)$r['id'] ?>">Submit</a>
            </td>
          </tr>
        <?php endforeach; if (!$rows): ?>
          <tr><td colspan="8" class="text-muted">Belum ada data</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

3. Step 1 — Identitas Proposal (buat & edit)
pages/proposal/create.php — buat draft baru
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$me = $\_SESSION['user'];

// Skema aktif yang sedang "dibuka"
$skema = $pdo->query("
SELECT s.id, s.nama_skema, s.jenis, s.plafon_maks, k.tahun_anggaran
FROM skema_hibah s
JOIN kegiatan k ON k.id=s.kegiatan_id
WHERE s.status='aktif' AND k.status IN ('dibuka','draft')
ORDER BY k.tahun_anggaran DESC, s.nama_skema
")->fetchAll();

$errors = [];
$skema_id = '';
$judul = '';
$ringkasan = '';
$bidang = '';
$kata_kunci = '';
$mitra_required = 0;

// helper kode
function gen_kode(PDO $pdo, int $skema_id): string {
  $pref = 'PPM';
  $stmt = $pdo->prepare("SELECT jenis, kegiatan_id FROM skema_hibah WHERE id=?"); $stmt->execute([$skema_id]);
$s = $stmt->fetch();
  if ($s) $pref = ($s['jenis']==='pengabdian') ? 'PKM' : 'PEN';
$stmt = $pdo->prepare("SELECT k.tahun_anggaran FROM kegiatan k JOIN skema_hibah s ON s.kegiatan_id=k.id WHERE s.id=?");
  $stmt->execute([$skema_id]); $th = $stmt->fetchColumn() ?: date('Y');
  // cari running number
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM proposal WHERE skema_hibah_id=?");
  $stmt->execute([$skema_id]); $n = (int)$stmt->fetchColumn() + 1;
return sprintf('%s-%s-%03d', $pref, $th, $n);
}

if (is_post()) {
if (!csrf_verify($\_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';

$skema_id = (int)($\_POST['skema_hibah_id'] ?? 0);
$judul = trim($\_POST['judul'] ?? '');
$ringkasan = trim($\_POST['ringkasan'] ?? '');
$bidang = trim($\_POST['bidang'] ?? '');
$kata_kunci = trim($\_POST['kata_kunci'] ?? '');
$mitra_required = (int)($\_POST['mitra_required'] ?? 0);

if ($skema_id<=0) $errors[] = 'Pilih skema.';
  if ($judul==='' || mb_strlen($judul)<8) $errors[] = 'Judul minimal 8 karakter.';
  if ($ringkasan==='' || mb_strlen($ringkasan)<30) $errors[] = 'Ringkasan minimal 30 karakter.';

if (!$errors) {
    $kode = gen_kode($pdo, $skema_id);
    $stmt = $pdo->prepare("INSERT INTO proposal (kode, skema_hibah_id, dosen_ketua_id, judul, ringkasan, bidang, kata_kunci, tgl_usul, status, total_usulan, mitra_required, created_by)
                           VALUES (?,?,?,?,?,?,?,?, 'draft', 0, ?, ?)");
    $stmt->execute([$kode, $skema_id, $me['id'], $judul, $ringkasan, $bidang, $kata_kunci, date('Y-m-d'), $mitra_required, $me['id']]);
    $pid = (int)$pdo->lastInsertId();
// otomatis catat ketua sebagai anggota (opsional)
$pdo->prepare("INSERT IGNORE INTO proposal_anggota (proposal_id, user_id, peran, kontribusi_persen, pbl_tefa_flag)
                   VALUES (?,?,?,?,0)")->execute([$pid, $me['id'], 'anggota_dosen', 60]);
    flash_set('app','Draft proposal dibuat. Lanjut isi Anggota, Mitra, dan RAB.','success');
    redirect('index.php?page=proposal_edit&id='.$pid);
}
}

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';
?>

<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Buat Proposal (Step 1 — Identitas)</h6></div>
  <div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Skema</label>
          <select name="skema_hibah_id" class="form-select" required>
            <option value="">-- Pilih --</option>
            <?php foreach ($skema as $s): ?>
              <option value="<?= (int)$s['id'] ?>"><?= e($s['nama_skema']) ?> (<?= e(ucfirst($s['jenis'])) ?>, TA <?= e((string)$s['tahun_anggaran']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Judul</label>
          <input name="judul" class="form-control" required minlength="8" value="<?= e($judul) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Bidang</label>
          <input name="bidang" class="form-control" value="<?= e($bidang) ?>" placeholder="mis. AI-Manufaktur">
        </div>
        <div class="col-md-6">
          <label class="form-label">Kata Kunci (pisah koma)</label>
          <input name="kata_kunci" class="form-control" value="<?= e($kata_kunci) ?>" placeholder="AI,QC,Visi Komputer">
        </div>
        <div class="col-12">
          <label class="form-label">Ringkasan</label>
          <textarea name="ringkasan" class="form-control" rows="5" required><?= e($ringkasan) ?></textarea>
        </div>
        <div class="col-md-4">
          <label class="form-label">Wajib Mitra?</label>
          <select name="mitra_required" class="form-select">
            <option value="0">Tidak</option>
            <option value="1">Ya</option>
          </select>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary">Simpan & Lanjut</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/proposal/edit.php — ubah identitas draft/revisi

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM proposal WHERE id=?"); $stmt->execute([$id]);
$prop = $stmt->fetch();
if (!$prop) { flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=proposal_index'); }
if (!can_manage_proposal($prop)) { require __DIR__ . '/../error/403.php'; exit; }

$skema = $pdo->query("
  SELECT s.id, s.nama_skema, s.jenis, k.tahun_anggaran
  FROM skema_hibah s JOIN kegiatan k ON k.id=s.kegiatan_id
  WHERE s.status IN ('aktif','nonaktif') ORDER BY k.tahun_anggaran DESC, s.nama_skema
")->fetchAll();

$errors = [];
$skema_id = (int)$prop['skema_hibah_id'];
$judul = $prop['judul'];
$ringkasan = $prop['ringkasan'];
$bidang = $prop['bidang'];
$kata_kunci = $prop['kata_kunci'];
$mitra_required = (int)$prop['mitra_required'];

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
  $skema_id = (int)($_POST['skema_hibah_id'] ?? 0);
  $judul = trim($_POST['judul'] ?? '');
  $ringkasan = trim($_POST['ringkasan'] ?? '');
  $bidang = trim($_POST['bidang'] ?? '');
  $kata_kunci = trim($_POST['kata_kunci'] ?? '');
  $mitra_required = (int)($_POST['mitra_required'] ?? 0);

  if ($skema_id<=0) $errors[] = 'Pilih skema.';
  if ($judul==='' || mb_strlen($judul)<8) $errors[] = 'Judul minimal 8 karakter.';
  if ($ringkasan==='' || mb_strlen($ringkasan)<30) $errors[] = 'Ringkasan minimal 30 karakter.';

  if (!$errors) {
    $stmt = $pdo->prepare("UPDATE proposal
      SET skema_hibah_id=?, judul=?, ringkasan=?, bidang=?, kata_kunci=?, mitra_required=?, updated_at=NOW(), updated_by=?
      WHERE id=?");
    $stmt->execute([$skema_id, $judul, $ringkasan, $bidang, $kata_kunci, $mitra_required, $_SESSION['user']['id'], $id]);
    flash_set('app','Identitas proposal disimpan. Lanjut isi Anggota/Mitra/RAB.','success');
    redirect('index.php?page=proposal_members&id='.$id);
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white">
    <h6 class="mb-0">Edit Proposal (Step 1 — Identitas) — Kode: <?= e($prop['kode']) ?></h6>
  </div>
  <div class="card-body">
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Skema</label>
          <select name="skema_hibah_id" class="form-select" required>
            <?php foreach ($skema as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= $skema_id===(int)$s['id']?'selected':'' ?>>
                <?= e($s['nama_skema']) ?> (<?= e(ucfirst($s['jenis'])) ?>, TA <?= e((string)$s['tahun_anggaran']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Judul</label>
          <input name="judul" class="form-control" required minlength="8" value="<?= e($judul) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Bidang</label>
          <input name="bidang" class="form-control" value="<?= e($bidang) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Kata Kunci</label>
          <input name="kata_kunci" class="form-control" value="<?= e($kata_kunci) ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Ringkasan</label>
          <textarea name="ringkasan" class="form-control" rows="5" required><?= e($ringkasan) ?></textarea>
        </div>
        <div class="col-md-4">
          <label class="form-label">Wajib Mitra?</label>
          <select name="mitra_required" class="form-select">
            <option value="0" <?= $mitra_required===0?'selected':'' ?>>Tidak</option>
            <option value="1" <?= $mitra_required===1?'selected':'' ?>>Ya</option>
          </select>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit">Simpan & Lanjut</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_index">Kembali</a>
      </div>
    </form>
    <hr>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_members&id=<?= (int)$prop['id'] ?>">Step 2 — Anggota</a>
      <a class="btn btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=proposal_mitra&id=<?= (int)$prop['id'] ?>">Step 3 — Mitra</a>
      <a class="btn btn-outline-dark" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= (int)$prop['id'] ?>">Step 4 — RAB</a>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

4. Step 2 — Anggota
pages/proposal/members.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$pid = (int)($\_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, s.min_anggota, s.max_anggota, s.nama_skema
                       FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=?");
$stmt->execute([$pid]); $p = $stmt->fetch();
if (!$p) { flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=proposal_index'); }
if (!can_manage_proposal($p)) { require **DIR** . '/../error/403.php'; exit; }

// Ambil anggota saat ini
$anggota = $pdo->prepare("SELECT a.id, u.nama_lengkap, u.email, a.peran, a.kontribusi_persen, a.pbl_tefa_flag
                          FROM proposal_anggota a JOIN users u ON u.id=a.user_id WHERE a.proposal_id=? ORDER BY a.id ASC");
$anggota->execute([$pid]); $rows = $anggota->fetchAll();

// Daftar user dosen/mahasiswa sederhana untuk dropdown
$users = $pdo->query("SELECT id, nama_lengkap, email FROM users ORDER BY nama_lengkap")->fetchAll();

$errors = [];
if (is_post()) {
  if (!csrf_verify($\_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
$action = $\_POST['action'] ?? '';

if ($action === 'add' && !$errors) {
$uid = (int)($\_POST['user_id'] ?? 0);
$peran = $_POST['peran'] ?? 'anggota_dosen';
    $kontribusi = (float)($\_POST['kontribusi_persen'] ?? 0);
$pbl = (int)($\_POST['pbl_tefa_flag'] ?? 0);

    if ($uid<=0) $errors[] = 'Pilih pengguna.';
    if (!in_array($peran, ['anggota_dosen','mahasiswa','mitra'], true)) $errors[] = 'Peran tidak valid.';
    if ($kontribusi < 0 || $kontribusi > 100) $errors[] = 'Kontribusi 0–100.';

    if (!$errors) {
      try {
        $stmt = $pdo->prepare("INSERT INTO proposal_anggota (proposal_id,user_id,peran,kontribusi_persen,pbl_tefa_flag) VALUES (?,?,?,?,?)");
        $stmt->execute([$pid,$uid,$peran,$kontribusi,$pbl]);
        flash_set('app','Anggota ditambahkan','success');
        redirect('index.php?page=proposal_members&id='.$pid);
      } catch (Throwable $e) {
        $errors[] = 'Gagal menambah anggota: '.$e->getMessage();
      }
    }

}

if ($action === 'del' && !$errors) {
$aid = (int)($\_POST['anggota_id'] ?? 0);
$stmt = $pdo->prepare("DELETE FROM proposal_anggota WHERE id=? AND proposal_id=?");
    $stmt->execute([$aid,$pid]);
    flash_set('app','Anggota dihapus','success');
    redirect('index.php?page=proposal_members&id='.$pid);
}
}

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';
?>

<div class="card shadow-sm">
  <div class="card-header bg-white">
    <h6 class="mb-0">Step 2 — Anggota (Skema: <?= e($p['nama_skema']) ?>, Batas: <?= (int)$p['min_anggota'] ?>–<?= (int)$p['max_anggota'] ?>)</h6>
  </div>
  <div class="card-body">
    <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <form class="row g-3 align-items-end mb-3" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="col-md-5">
        <label class="form-label">Pilih Pengguna</label>
        <select name="user_id" class="form-select">
          <option value="">-- Pilih --</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int)$u['id'] ?>"><?= e($u['nama_lengkap'].' — '.$u['email']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">Peran</label>
        <select name="peran" class="form-select">
          <option value="anggota_dosen">Anggota Dosen</option>
          <option value="mahasiswa">Mahasiswa</option>
          <option value="mitra">Mitra</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">% Kontribusi</label>
        <input name="kontribusi_persen" type="number" class="form-control" min="0" max="100" step="1" value="0">
      </div>
      <div class="col-md-2">
        <label class="form-label">PBL/TeFa?</label>
        <select name="pbl_tefa_flag" class="form-select">
          <option value="0">Tidak</option>
          <option value="1">Ya</option>
        </select>
      </div>
      <div class="col-12 d-flex">
        <button class="btn btn-primary">Tambah</button>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Nama</th><th>Email</th><th>Peran</th><th>%</th><th>PBL/TeFa</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['nama_lengkap']) ?></td>
            <td><?= e($r['email']) ?></td>
            <td><?= e($r['peran']) ?></td>
            <td><?= e((string)$r['kontribusi_persen']) ?></td>
            <td><?= $r['pbl_tefa_flag']?'Ya':'-' ?></td>
            <td>
              <form method="post" class="d-inline" onsubmit="return confirm('Hapus anggota ini?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="del">
                <input type="hidden" name="anggota_id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Hapus</button>
              </form>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="7" class="text-muted">Belum ada anggota</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="d-flex gap-2 mt-3">
      <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_edit&id=<?= $pid ?>">Kembali</a>
      <a class="btn btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=proposal_mitra&id=<?= $pid ?>">Lanjut — Step 3 (Mitra)</a>
    </div>

  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

5. Step 3 — Mitra
pages/proposal/mitra.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$pid = (int)($\_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, s.nama_skema FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=?");
$stmt->execute([$pid]); $p = $stmt->fetch();
if (!$p) { flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=proposal_index'); }
if (!can_manage_proposal($p)) { require **DIR** . '/../error/403.php'; exit; }

// mitra existing
$rows = $pdo->prepare("SELECT pm.id, m.nama, m.jenis, pm.bentuk_kerjasama, pm.surat_pernyataan_doc
                       FROM proposal_mitra pm JOIN mitra m ON m.id=pm.mitra_id WHERE pm.proposal_id=? ORDER BY pm.id");
$rows->execute([$pid]); $mitra_rows = $rows->fetchAll();

// daftar mitra untuk pilih cepat
$mitra = $pdo->query("SELECT id, nama, jenis FROM mitra ORDER BY nama")->fetchAll();

$errors = [];
if (is_post()) {
  if (!csrf_verify($\_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
$action = $\_POST['action'] ?? '';

if ($action==='add_existing' && !$errors) {
$mid = (int)($\_POST['mitra_id'] ?? 0);
$bentuk = trim($\_POST['bentuk_kerjasama'] ?? '');
if ($mid<=0) $errors[]='Pilih mitra.';
    if (!$errors) {
try {
$pdo->prepare("INSERT INTO proposal_mitra (proposal_id, mitra_id, bentuk_kerjasama) VALUES (?,?,?)")
            ->execute([$pid,$mid,$bentuk]);
flash_set('app','Mitra ditambahkan','success');
redirect('index.php?page=proposal_mitra&id='.$pid);
      } catch (Throwable $e) {
        $errors[]='Gagal menambah mitra: '.$e->getMessage();
}
}
}

if ($action==='create_new' && !$errors) {
$nama = trim($\_POST['nama'] ?? '');
$jenis = $_POST['jenis'] ?? 'industri';
    $kontak = trim($\_POST['kontak'] ?? '');
$alamat = trim($\_POST['alamat'] ?? '');
$bentuk = trim($\_POST['bentuk_kerjasama'] ?? '');
if ($nama==='') $errors[]='Nama mitra wajib.';
    if (!in_array($jenis, ['industri','masyarakat','pemerintah','asosiasi','lainnya'], true)) $errors[]='Jenis tidak valid.';
    if (!$errors) {
$pdo->prepare("INSERT INTO mitra (nama,jenis,kontak,alamat) VALUES (?,?,?,?)")
          ->execute([$nama,$jenis,$kontak,$alamat]);
      $mid = (int)$pdo->lastInsertId();
$pdo->prepare("INSERT INTO proposal_mitra (proposal_id, mitra_id, bentuk_kerjasama) VALUES (?,?,?)")
          ->execute([$pid,$mid,$bentuk]);
flash_set('app','Mitra baru dibuat & ditautkan','success');
redirect('index.php?page=proposal_mitra&id='.$pid);
}
}

if ($action==='del' && !$errors) {
$id = (int)($\_POST['id'] ?? 0);
$pdo->prepare("DELETE FROM proposal_mitra WHERE id=? AND proposal_id=?")->execute([$id,$pid]);
    flash_set('app','Mitra dihapus','success');
    redirect('index.php?page=proposal_mitra&id='.$pid);
}
}

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';
?>

<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Step 3 — Mitra (Skema: <?= e($p['nama_skema']) ?>)</h6></div>
  <div class="card-body">
    <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <h6 class="mt-0">Tambah dari Mitra Terdaftar</h6>
    <form class="row g-3 align-items-end mb-3" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_existing">
      <div class="col-md-6">
        <label class="form-label">Mitra</label>
        <select name="mitra_id" class="form-select">
          <option value="">-- Pilih --</option>
          <?php foreach ($mitra as $m): ?>
            <option value="<?= (int)$m['id'] ?>"><?= e($m['nama'].' — '.$m['jenis']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Bentuk Kerjasama</label>
        <input name="bentuk_kerjasama" class="form-control" placeholder="Validasi, uji coba, dsb.">
      </div>
      <div class="col-md-2">
        <button class="btn btn-primary w-100">Tambah</button>
      </div>
    </form>

    <h6 class="mt-4">Atau Buat Mitra Baru</h6>
    <form class="row g-3 align-items-end mb-3" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_new">
      <div class="col-md-4">
        <label class="form-label">Nama Mitra</label>
        <input name="nama" class="form-control" required>
      </div>
      <div class="col-md-3">
        <label class="form-label">Jenis</label>
        <select name="jenis" class="form-select">
          <?php foreach (['industri','masyarakat','pemerintah','asosiasi','lainnya'] as $j): ?>
            <option value="<?= e($j) ?>"><?= e(ucfirst($j)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label">Kontak</label>
        <input name="kontak" class="form-control">
      </div>
      <div class="col-md-3">
        <label class="form-label">Alamat</label>
        <input name="alamat" class="form-control">
      </div>
      <div class="col-md-6">
        <label class="form-label">Bentuk Kerjasama</label>
        <input name="bentuk_kerjasama" class="form-control">
      </div>
      <div class="col-md-2">
        <button class="btn btn-success w-100">Simpan</button>
      </div>
    </form>

    <h6 class="mt-4">Daftar Mitra Proposal</h6>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Nama</th><th>Jenis</th><th>Kerjasama</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($mitra_rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['nama']) ?></td>
            <td><?= e($r['jenis']) ?></td>
            <td><?= e($r['bentuk_kerjasama']) ?></td>
            <td>
              <form method="post" class="d-inline" onsubmit="return confirm('Hapus mitra ini?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="del">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Hapus</button>
              </form>
            </td>
          </tr>
          <?php endforeach; if (!$mitra_rows): ?>
            <tr><td colspan="5" class="text-muted">Belum ada mitra</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="d-flex gap-2 mt-3">
      <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_members&id=<?= $pid ?>">Kembali</a>
      <a class="btn btn-outline-dark" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= $pid ?>">Lanjut — Step 4 (RAB)</a>
    </div>

  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

6. Step 4 — RAB
pages/proposal/rab.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$pid = (int)($\_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, s.plafon_maks, s.nama_skema
                       FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=?");
$stmt->execute([$pid]); $p = $stmt->fetch();
if (!$p) { flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=proposal_index'); }
if (!can_manage_proposal($p)) { require **DIR** . '/../error/403.php'; exit; }

$komp = $pdo->query("SELECT id, kode, nama, kategori FROM komponen_rab ORDER BY kode")->fetchAll();

// ambil RAB
$r = $pdo->prepare("SELECT rb.id, rb.komponen_rab_id, kr.kode, kr.nama, kr.kategori, rb.uraian, rb.qty, rb.harga_satuan, rb.subtotal
                    FROM rab_proposal rb JOIN komponen_rab kr ON kr.id=rb.komponen_rab_id
                    WHERE rb.proposal_id=?
                    ORDER BY rb.id");
$r->execute([$pid]); $rows = $r->fetchAll();

$errors = [];
if (is_post()) {
  if (!csrf_verify($\_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
$action = $\_POST['action'] ?? '';

if ($action==='add' && !$errors) {
$komp_id = (int)($\_POST['komponen_rab_id'] ?? 0);
$uraian = trim($\_POST['uraian'] ?? '');
$qty = (float)($\_POST['qty'] ?? 0);
$harga = (float)($\_POST['harga_satuan'] ?? 0);
if ($komp_id<=0) $errors[]='Pilih komponen.';
    if ($uraian==='') $errors[]='Uraian wajib.';
    if ($qty<=0) $errors[]='Qty > 0.';
    if ($harga<0) $errors[]='Harga ≥ 0.';
    if (!$errors) {
$pdo->prepare("INSERT INTO rab_proposal (proposal_id, komponen_rab_id, uraian, qty, harga_satuan) VALUES (?,?,?,?,?)")
          ->execute([$pid,$komp_id,$uraian,$qty,$harga]);
flash_set('app','Item RAB ditambahkan','success');
redirect('index.php?page=proposal_rab&id='.$pid);
}
}

if ($action==='del' && !$errors) {
$id = (int)($\_POST['id'] ?? 0);
$pdo->prepare("DELETE FROM rab_proposal WHERE id=? AND proposal_id=?")->execute([$id,$pid]);
    flash_set('app','Item RAB dihapus','success');
    redirect('index.php?page=proposal_rab&id='.$pid);
}
}

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';

// total usulan real-time (sudah disinkron trigger)
$tot = (float)$p['total_usulan'];
?>

<div class="card shadow-sm">
  <div class="card-header bg-white">
    <h6 class="mb-0">Step 4 — RAB (Skema: <?= e($p['nama_skema']) ?>, Plafon: Rp <?= currency_idr((float)$p['plafon_maks']) ?>)</h6>
  </div>
  <div class="card-body">
    <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <form class="row g-3 align-items-end mb-3" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="col-md-3">
        <label class="form-label">Komponen</label>
        <select name="komponen_rab_id" class="form-select">
          <?php foreach ($komp as $k): ?>
            <option value="<?= (int)$k['id'] ?>"><?= e($k['kode'].' — '.$k['nama'].' ('.$k['kategori'].')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Uraian</label>
        <input name="uraian" class="form-control" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Qty</label>
        <input name="qty" type="number" min="0.01" step="0.01" class="form-control" required value="1">
      </div>
      <div class="col-md-2">
        <label class="form-label">Harga Satuan</label>
        <input name="harga_satuan" type="number" min="0" step="1000" class="form-control" required value="0">
      </div>
      <div class="col-md-1">
        <button class="btn btn-primary w-100">Tambah</button>
      </div>
    </form>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr>
          <th>#</th><th>Kode</th><th>Nama</th><th>Uraian</th><th>Qty</th><th>Harga</th><th>Subtotal</th><th>Aksi</th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td><?= e($r['nama']) ?></td>
            <td><?= e($r['uraian']) ?></td>
            <td><?= e((string)$r['qty']) ?></td>
            <td><?= currency_idr((float)$r['harga_satuan']) ?></td>
            <td class="fw-semibold"><?= currency_idr((float)$r['subtotal']) ?></td>
            <td>
              <form method="post" class="d-inline" onsubmit="return confirm('Hapus item ini?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="del">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Hapus</button>
              </form>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="8" class="text-muted">Belum ada RAB</td></tr>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr>
            <th colspan="6" class="text-end">Total Usulan</th>
            <th class="fs-6"><?= currency_idr($tot) ?></th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>

    <div class="d-flex gap-2 mt-3">
      <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_mitra&id=<?= $pid ?>">Kembali</a>
      <a class="btn btn-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_submit&id=<?= $pid ?>">Submit Proposal</a>
    </div>

  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

7. Submit (panggil sp_proposal_submit) + Status Log
pages/proposal/submit.php
<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();

$pid = (int)($\_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM proposal WHERE id=?");
$stmt->execute([$pid]); $p = $stmt->fetch();
if (!$p) { flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=proposal_index'); }
if (!can_manage_proposal($p)) { require **DIR** . '/../error/403.php'; exit; }

try {
// panggil stored procedure
$stmt = $pdo->prepare("CALL sp_proposal_submit(?,?,?)");
  $reason = 'Submit via prototipe';
  $stmt->execute([$pid, $_SESSION['user']['id'], $reason]);
  // MySQL multi-resultset cleanup
  do { $stmt->fetch(); } while ($stmt->nextRowset());
flash_set('app','Proposal berhasil disubmit. Menunggu verifikasi administrasi.','success');
redirect('index.php?page=proposal_view&id='.$pid);
} catch (Throwable $e) {
  flash_set('app','Gagal submit: '.$e->getMessage(),'danger');
redirect('index.php?page=proposal_rab&id='.$pid);
}

pages/proposal/view.php

<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$sql = "SELECT p.*, s.nama_skema, s.jenis, s.plafon_maks, k.tahun_anggaran, u.nama_lengkap AS ketua
        FROM proposal p
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan k ON k.id=s.kegiatan_id
        JOIN users u ON u.id=p.dosen_ketua_id
        WHERE p.id=?";
$stmt = $pdo->prepare($sql); $stmt->execute([$pid]);
$p = $stmt->fetch();
if (!$p) { require __DIR__ . '/../error/403.php'; exit; }

// anggota
$angg = $pdo->prepare("SELECT u.nama_lengkap, u.email, a.peran, a.kontribusi_persen, a.pbl_tefa_flag
                       FROM proposal_anggota a JOIN users u ON u.id=a.user_id WHERE proposal_id=? ORDER BY a.id");
$angg->execute([$pid]); $anggota = $angg->fetchAll();

// mitra
$mit = $pdo->prepare("SELECT m.nama, m.jenis, pm.bentuk_kerjasama FROM proposal_mitra pm JOIN mitra m ON m.id=pm.mitra_id WHERE pm.proposal_id=?");
$mit->execute([$pid]); $mitra = $mit->fetchAll();

// RAB
$rab = $pdo->prepare("SELECT kr.nama, kr.kategori, rb.uraian, rb.qty, rb.harga_satuan, rb.subtotal
                      FROM rab_proposal rb JOIN komponen_rab kr ON kr.id=rb.komponen_rab_id
                      WHERE rb.proposal_id=? ORDER BY rb.id");
$rab->execute([$pid]); $rabrows = $rab->fetchAll();

// status log
$log = $pdo->prepare("SELECT l.status, l.noted_at, u.nama_lengkap, l.reason
                      FROM proposal_status_log l JOIN users u ON u.id=l.noted_by
                      WHERE l.proposal_id=? ORDER BY l.noted_at ASC");
$log->execute([$pid]); $logs = $log->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <h6 class="mb-0">Detail Proposal — <?= e($p['kode']) ?></h6>
    <div>
      <?php if (can_manage_proposal($p)): ?>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_edit&id=<?= $pid ?>">Edit</a>
        <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_submit&id=<?= $pid ?>">Submit</a>
      <?php endif; ?>
      <a class="btn btn-sm btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_index">Kembali</a>
    </div>
  </div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-lg-7">
        <div class="mb-2"><strong>Judul:</strong> <?= e($p['judul']) ?></div>
        <div class="mb-2"><strong>Skema:</strong> <?= e($p['nama_skema']) ?> (<?= e(ucfirst($p['jenis'])) ?>, TA <?= e((string)$p['tahun_anggaran']) ?>)</div>
        <div class="mb-2"><strong>Ketua:</strong> <?= e($p['ketua']) ?></div>
        <div class="mb-2"><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($p['status']) ?></span></div>
        <div class="mb-2"><strong>Bidang:</strong> <?= e($p['bidang']) ?></div>
        <div class="mb-2"><strong>Kata Kunci:</strong> <?= e($p['kata_kunci']) ?></div>
        <div class="mb-2"><strong>Ringkasan:</strong><br><?= nl2br(e($p['ringkasan'])) ?></div>
      </div>
      <div class="col-lg-5">
        <div class="card border-0 bg-light">
          <div class="card-body">
            <div class="d-flex justify-content-between">
              <span><strong>Total Usulan</strong></span>
              <span class="fw-bold">Rp <?= currency_idr((float)$p['total_usulan']) ?></span>
            </div>
            <div class="d-flex justify-content-between">
              <span>Plafon Skema</span>
              <span>Rp <?= currency_idr((float)$p['plafon_maks']) ?></span>
            </div>
            <div class="d-flex justify-content-between">
              <span>Wajib Mitra</span>
              <span><?= $p['mitra_required']?'Ya':'Tidak' ?></span>
            </div>
            <div class="text-muted small mt-2">Tgl Usul: <?= e($p['tgl_usul']) ?></div>
          </div>
        </div>
      </div>
    </div>

    <hr>
    <h6>Anggota</h6>
    <div class="table-responsive mb-3">
      <table class="table table-sm">
        <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>%</th><th>PBL/TeFa</th></tr></thead>
        <tbody>
          <?php foreach ($anggota as $a): ?>
            <tr><td><?= e($a['nama_lengkap']) ?></td><td><?= e($a['email']) ?></td><td><?= e($a['peran']) ?></td><td><?= e((string)$a['kontribusi_persen']) ?></td><td><?= $a['pbl_tefa_flag']?'Ya':'-' ?></td></tr>
          <?php endforeach; if (!$anggota): ?>
            <tr><td colspan="5" class="text-muted">Belum ada</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <h6>Mitra</h6>
    <div class="table-responsive mb-3">
      <table class="table table-sm">
        <thead><tr><th>Nama</th><th>Jenis</th><th>Bentuk Kerjasama</th></tr></thead>
        <tbody>
          <?php foreach ($mitra as $m): ?>
            <tr><td><?= e($m['nama']) ?></td><td><?= e($m['jenis']) ?></td><td><?= e($m['bentuk_kerjasama']) ?></td></tr>
          <?php endforeach; if (!$mitra): ?>
            <tr><td colspan="3" class="text-muted">Belum ada</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <h6>RAB</h6>
    <div class="table-responsive mb-3">
      <table class="table table-sm">
        <thead><tr><th>Komponen</th><th>Uraian</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead>
        <tbody>
          <?php foreach ($rabrows as $rb): ?>
            <tr>
              <td><?= e($rb['nama'].' ('.$rb['kategori'].')') ?></td>
              <td><?= e($rb['uraian']) ?></td>
              <td><?= e((string)$rb['qty']) ?></td>
              <td><?= currency_idr((float)$rb['harga_satuan']) ?></td>
              <td><?= currency_idr((float)$rb['subtotal']) ?></td>
            </tr>
          <?php endforeach; if (!$rabrows): ?>
            <tr><td colspan="5" class="text-muted">Belum ada</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <h6>Riwayat Status</h6>
    <div class="table-responsive">
      <table class="table table-sm">
        <thead><tr><th>Waktu</th><th>Status</th><th>Oleh</th><th>Keterangan</th></tr></thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td><?= e($l['noted_at']) ?></td>
              <td><span class="badge text-bg-secondary"><?= e($l['status']) ?></span></td>
              <td><?= e($l['nama_lengkap']) ?></td>
              <td><?= e($l['reason']) ?></td>
            </tr>
          <?php endforeach; if (!$logs): ?>
            <tr><td colspan="4" class="text-muted">Belum ada</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

Uji alur (disarankan):
Login sebagai ketua (seed: ketua@polman.ac.id / admin).

Buat Proposal → pilih skema aktif → isi identitas → simpan.

Anggota → tambah minimal sesuai min_anggota.

Mitra → tambah 1 (jika mitra_required=1).

RAB → tambah item; cek Total Usulan otomatis naik (trigger).

Submit → jika melampaui plafon/kurang anggota/mitra, procedure akan gagal dan menampilkan pesan.

Lihat Detail → Status Log harus menunjukkan submitted.

Tahap Seleksi & Penilaian

Tahap Seleksi & Penilaian yang meliputi:
Verifikasi Administrasi (ubah status: submitted → lolos_adm | revisi | ditolak)

Penugasan Reviewer (rekomendasi reviewer via prosedur; assign ≥2 reviewer)

Penilaian oleh Reviewer (skor, rekomendasi, komentar; menutup penugasan)

Keputusan Pleno (finalisasi keputusan menggunakan sp_finalisasi_keputusan)

Akses peran:
Verifikasi & Penugasan: admin, manajer_skema, verifikator

Penilaian: reviewer (juga boleh admin/manajer_skema/verifikator untuk demo)

Keputusan: admin, manajer_skema, pimpinan

Catatan: Kode di bawah menyesuaikan skema yang sudah kita gunakan (views seperti vw_review_summary, prosedur sp_rekomendasi_reviewer, sp_finalisasi_keputusan). Jika nama tabel Anda sedikit berbeda, ganti pada querynya.

0. Update Menu & Routing
   partials/navbar.php → tambah submenu Seleksi
   <?php if (has_role('admin','manajer_skema','verifikator','reviewer','pimpinan')): ?>
     <li class="nav-item dropdown">
       <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Seleksi</a>
       <ul class="dropdown-menu">
         <?php if (has_role('admin','manajer_skema','verifikator')): ?>
           <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=adm_verifikasi">Verifikasi Administrasi</a></li>
           <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=rev_penugasan">Penugasan Reviewer</a></li>
         <?php endif; ?>
         <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=rev_daftar">Penilaian Reviewer</a></li>
         <?php if (has_role('admin','manajer_skema','pimpinan')): ?>
           <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=pleno_index">Keputusan Pleno</a></li>
         <?php endif; ?>
       </ul>
     </li>
   <?php endif; ?>

index.php → tambah route baru
// Verifikasi Administrasi
case 'adm_verifikasi': require **DIR** . '/pages/seleksi/adm_verifikasi.php'; break;
case 'adm_do': require **DIR** . '/pages/seleksi/adm_do.php'; break;

// Penugasan Reviewer
case 'rev_penugasan': require **DIR** . '/pages/seleksi/rev_penugasan.php'; break;
case 'rev_assign': require **DIR** . '/pages/seleksi/rev_assign.php'; break;

// Penilaian Reviewer
case 'rev_daftar': require **DIR** . '/pages/seleksi/rev_daftar.php'; break;
case 'rev_nilai': require **DIR** . '/pages/seleksi/rev_nilai.php'; break;

// Keputusan Pleno
case 'pleno_index': require **DIR** . '/pages/seleksi/pleno_index.php'; break;
case 'pleno_final': require **DIR** . '/pages/seleksi/pleno_final.php'; break;

Buat folder baru: pages/seleksi/.

1. Verifikasi Administrasi
pages/seleksi/adm_verifikasi.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';

require_login(); require_any_role(['admin','manajer_skema','verifikator']);

$q = trim($\_GET['q'] ?? '');
$params = [];
$sql = "SELECT p.id, p.kode, p.judul, p.status, u.nama_lengkap AS ketua, s.nama_skema, k.tahun_anggaran
FROM proposal p
JOIN users u ON u.id=p.dosen_ketua_id
JOIN skema_hibah s ON s.id=p.skema_hibah_id
JOIN kegiatan k ON k.id=s.kegiatan_id
WHERE p.status IN ('submitted','revisi')";
if ($q!=='') {
  $sql .= " AND (p.kode LIKE :kw OR p.judul LIKE :kw OR u.nama_lengkap LIKE :kw)";
  $params[':kw'] = "%{$q}%";
}
$sql .= " ORDER BY k.tahun_anggaran DESC, p.id DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';
?>

<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <h6 class="mb-0">Verifikasi Administrasi</h6>
    <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
      <input type="hidden" name="page" value="adm_verifikasi">
      <input class="form-control form-control-sm me-2" name="q" placeholder="Cari..." value="<?= e($q) ?>">
      <button class="btn btn-sm btn-outline-secondary">Cari</button>
    </form>
  </div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Kode</th><th>Judul</th><th>Skema (TA)</th><th>Ketua</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td style="max-width:480px"><?= e($r['judul']) ?></td>
            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
            <td><?= e($r['ketua']) ?></td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td class="d-flex gap-1">
              <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=adm_do&id=<?= (int)$r['id'] ?>&act=lolos">Lolos Adm</a>
              <a class="btn btn-sm btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=adm_do&id=<?= (int)$r['id'] ?>&act=revisi">Revisi</a>
              <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=adm_do&id=<?= (int)$r['id'] ?>&act=tolak">Tolak</a>
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="7" class="text-muted">Tidak ada proposal menunggu verifikasi</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/seleksi/adm_do.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';

require_login(); require_any_role(['admin','manajer_skema','verifikator']);

$id = (int)($_GET['id'] ?? 0);
$act = $_GET['act'] ?? '';
$map = [
  'lolos'  => ['status'=>'lolos_adm', 'reason'=>'Lolos verifikasi administrasi'],
  'revisi' => ['status'=>'revisi',    'reason'=>'Perlu perbaikan administrasi'],
  'tolak'  => ['status'=>'ditolak',   'reason'=>'Tidak memenuhi syarat administrasi'],
];
if (!isset($map[$act])) { flash_set('app','Aksi tidak valid','danger'); redirect('index.php?page=adm_verifikasi'); }

try {
  $pdo->beginTransaction();
  // update status
  $stmt = $pdo->prepare("UPDATE proposal SET status=?, updated_at=NOW(), updated_by=? WHERE id=?");
  $stmt->execute([$map[$act]['status'], $_SESSION['user']['id'], $id]);
  // log
  $stmt = $pdo->prepare("INSERT INTO proposal_status_log (proposal_id, status, noted_by, reason) VALUES (?,?,?,?)");
  $stmt->execute([$id, $map[$act]['status'], $_SESSION['user']['id'], $map[$act]['reason']]);
  $pdo->commit();
  flash_set('app','Status diperbarui: '.$map[$act]['status'],'success');
} catch (Throwable $e) {
  $pdo->rollBack();
  flash_set('app','Gagal: '.$e->getMessage(),'danger');
}
redirect('index.php?page=adm_verifikasi');



2) Penugasan Reviewer (rekomendasi + assign)
pages/seleksi/rev_penugasan.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';

require_login(); require_any_role(['admin','manajer_skema','verifikator']);

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT p.id, p.kode, p.judul, p.kata_kunci, p.status, s.nama_skema, k.tahun_anggaran,
        (SELECT COUNT(*) FROM review_penugasan rp WHERE rp.proposal_id=p.id) AS jml_tugas
        FROM proposal p
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan k ON k.id=s.kegiatan_id
        WHERE p.status IN ('lolos_adm','dinilai')";
if ($q!=='') {
  $sql .= " AND (p.kode LIKE :kw OR p.judul LIKE :kw OR p.kata_kunci LIKE :kw)";
  $params[':kw'] = "%{$q}%";
}
$sql .= " ORDER BY k.tahun_anggaran DESC, p.id DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();

// daftar reviewer umum (fallback)
$rv = $pdo->query("SELECT u.id, u.nama_lengkap, u.email
                   FROM users u
                   JOIN user_role ur ON ur.user_id=u.id
                   JOIN roles r ON r.id=ur.role_id
                   WHERE r.name='reviewer' AND u.is_active=1
                   ORDER BY u.nama_lengkap")->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <h6 class="mb-0">Penugasan Reviewer</h6>
    <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
      <input type="hidden" name="page" value="rev_penugasan">
      <input class="form-control form-control-sm me-2" name="q" placeholder="Cari..." value="<?= e($q) ?>">
      <button class="btn btn-sm btn-outline-secondary">Cari</button>
    </form>
  </div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Kode</th><th>Judul</th><th>Skema (TA)</th><th>Status</th><th>Tugas</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td style="max-width:500px"><?= e($r['judul']) ?></td>
            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td><?= (int)$r['jml_tugas'] ?></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=rev_assign&id=<?= (int)$r['id'] ?>">Assign & Rekomendasi</a>
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="7" class="text-muted">Belum ada yang perlu ditugaskan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="alert alert-info mt-3">
      <strong>Catatan:</strong> Sistem butuh minimal 2 reviewer per proposal. Anda dapat melihat rekomendasi berbasis kata kunci pada halaman “Assign & Rekomendasi”.
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/seleksi/rev_assign.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login(); require_any_role(['admin','manajer_skema','verifikator']);

$pid = (int)($_GET['id'] ?? 0);
$p = $pdo->prepare("SELECT p.*, s.nama_skema FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=?");
$p->execute([$pid]); $prop = $p->fetch();
if (!$prop) { flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=rev_penugasan'); }

// rekomendasi via prosedur (top 10), fallback ke kosong bila tidak tersedia
$rekom = [];
try {
  $stmt = $pdo->prepare("CALL sp_rekomendasi_reviewer(?, 10)");
  $stmt->execute([$pid]);
  $rekom = $stmt->fetchAll();
  do { $stmt->fetch(); } while ($stmt->nextRowset());
} catch (Throwable $e) {
  // abaikan; mungkin prosedur belum ada di dev
}

// daftar reviewer umum
$rv = $pdo->query("SELECT u.id, u.nama_lengkap, u.email
                   FROM users u
                   JOIN user_role ur ON ur.user_id=u.id
                   JOIN roles r ON r.id=ur.role_id
                   WHERE r.name='reviewer' AND u.is_active=1
                   ORDER BY u.nama_lengkap")->fetchAll();

// penugasan existing
$pen = $pdo->prepare("SELECT rp.id, u.nama_lengkap, u.email, rp.status
                      FROM review_penugasan rp JOIN users u ON u.id=rp.reviewer_id
                      WHERE rp.proposal_id=? ORDER BY rp.id");
$pen->execute([$pid]); $assigns = $pen->fetchAll();

$errors = [];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $action = $_POST['action'] ?? '';

  if ($action==='assign' && !$errors) {
    $rid = (int)($_POST['reviewer_id'] ?? 0);
    if ($rid<=0) $errors[] = 'Pilih reviewer.';
    if (!$errors) {
      try {
        $stmt = $pdo->prepare("INSERT INTO review_penugasan (proposal_id, reviewer_id, assigned_by) VALUES (?,?,?)");
        $stmt->execute([$pid, $rid, $_SESSION['user']['id']]);
        flash_set('app','Reviewer ditugaskan','success');
        redirect('index.php?page=rev_assign&id='.$pid);
      } catch (Throwable $e) {
        $errors[]='Gagal assign: '.$e->getMessage();
      }
    }
  }

  if ($action==='del' && !$errors) {
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM review_penugasan WHERE id=? AND proposal_id=? AND status='assigned'")
        ->execute([$id,$pid]);
    flash_set('app','Penugasan dihapus (jika belum dinilai)','success');
    redirect('index.php?page=rev_assign&id='.$pid);
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white">
    <h6 class="mb-0">Assign Reviewer — <?= e($prop['kode']) ?> (<?= e($prop['nama_skema']) ?>)</h6>
  </div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <h6>Rekomendasi (Top 10)</h6>
    <div class="table-responsive mb-3">
      <table class="table table-sm align-middle">
        <thead><tr><th>#</th><th>Nama</th><th>Email</th><th>Skor Kecocokan</th></tr></thead>
        <tbody>
          <?php foreach ($rekom as $i=>$r): ?>
            <tr><td><?= $i+1 ?></td><td><?= e($r['nama_lengkap'] ?? '') ?></td><td><?= e($r['email'] ?? '') ?></td><td><?= e((string)($r['score'] ?? '')) ?></td></tr>
          <?php endforeach; if (!$rekom): ?>
            <tr><td colspan="4" class="text-muted">Tidak ada rekomendasi tersedia</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <h6>Assign Reviewer</h6>
    <form class="row g-3 align-items-end mb-3" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="assign">
      <div class="col-md-6">
        <label class="form-label">Reviewer</label>
        <select name="reviewer_id" class="form-select">
          <option value="">-- Pilih --</option>
          <?php foreach ($rv as $u): ?>
            <option value="<?= (int)$u['id'] ?>"><?= e($u['nama_lengkap'].' — '.$u['email']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2"><button class="btn btn-primary w-100">Assign</button></div>
    </form>

    <h6>Penugasan Aktif</h6>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Reviewer</th><th>Email</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($assigns as $i=>$a): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= e($a['nama_lengkap']) ?></td>
              <td><?= e($a['email']) ?></td>
              <td><span class="badge text-bg-secondary"><?= e($a['status']) ?></span></td>
              <td>
                <form method="post" class="d-inline" onsubmit="return confirm('Hapus penugasan?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="del">
                  <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; if (!$assigns): ?>
            <tr><td colspan="5" class="text-muted">Belum ada penugasan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <a class="btn btn-secondary mt-3" href="<?= e(BASE_URL) ?>/index.php?page=rev_penugasan">Kembali</a>

  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

3. Penilaian Reviewer
pages/seleksi/rev_daftar.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';

require_login();

$me = $_SESSION['user']['id'];
$params = [];
$sql = "SELECT rp.id AS penugasan_id, p.id AS proposal_id, p.kode, p.judul, p.status, s.nama_skema, k.tahun_anggaran, rp.status AS status_tugas
        FROM review_penugasan rp
        JOIN proposal p ON p.id=rp.proposal_id
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan k ON k.id=s.kegiatan_id
        WHERE (rp.reviewer_id = :me OR ".(has_role('admin','manajer_skema','verifikator')?'1=1':'0=1').")
        ORDER BY rp.id DESC
";
$params[':me'] = $me;
$stmt = $pdo->prepare($sql); $stmt->execute($params); $rows = $stmt->fetchAll();

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';
?>

<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Penilaian Reviewer</h6></div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Kode</th><th>Judul</th><th>Skema (TA)</th><th>Status Proposal</th><th>Status Tugas</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td style="max-width:500px"><?= e($r['judul']) ?></td>
            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td><span class="badge text-bg-secondary"><?= e($r['status_tugas']) ?></span></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=rev_nilai&assign_id=<?= (int)$r['penugasan_id'] ?>">Nilai</a>
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['proposal_id'] ?>">Detail</a>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="7" class="text-muted">Tidak ada penugasan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/seleksi/rev_nilai.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login();

$aid = (int)($_GET['assign_id'] ?? 0);
$sql = "SELECT rp.*, p.kode, p.judul, s.nama_skema
        FROM review_penugasan rp
        JOIN proposal p ON p.id=rp.proposal_id
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        WHERE rp.id=?";
$stmt = $pdo->prepare($sql); $stmt->execute([$aid]); $as = $stmt->fetch();
if (!$as) { flash_set('app','Penugasan tidak ditemukan','warning'); redirect('index.php?page=rev_daftar'); }
if (!has_role('admin','manajer_skema','verifikator') && ((int)$as['reviewer_id'] !== (int)$_SESSION['user']['id'])) {
  require __DIR__.'/../error/403.php'; exit;
}

// ambil penilaian existing (satu record per penugasan)
$nilai = $pdo->prepare("SELECT * FROM review_penilaian WHERE penugasan_id=?");
$nilai->execute([$aid]); $rv = $nilai->fetch();

$errors = [];
$skor = $rv['skor_total'] ?? '';
$rekom = $rv['rekomendasi'] ?? 'revisi';
$komentar = $rv['komentar'] ?? '';

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $skor = (float)($_POST['skor_total'] ?? 0);
  $rekom = $_POST['rekomendasi'] ?? 'revisi';
  $komentar = trim($_POST['komentar'] ?? '');

  if ($skor<0 || $skor>100) $errors[]='Skor 0–100.';
  if (!in_array($rekom, ['terima','revisi','tolak'], true)) $errors[]='Rekomendasi tidak valid.';
  if (mb_strlen($komentar)<10) $errors[]='Komentar minimal 10 karakter.';

  if (!$errors) {
    try {
      $pdo->beginTransaction();
      if ($rv) {
        $stmt = $pdo->prepare("UPDATE review_penilaian SET skor_total=?, rekomendasi=?, komentar=?, updated_at=NOW() WHERE id=?");
        $stmt->execute([$skor,$rekom,$komentar,$rv['id']]);
      } else {
        $stmt = $pdo->prepare("INSERT INTO review_penilaian (penugasan_id, skor_total, rekomendasi, komentar, created_by)
                               VALUES (?,?,?,?,?)");
        $stmt->execute([$aid,$skor,$rekom,$komentar,$_SESSION['user']['id']]);
      }
      // tandai penugasan selesai
      $pdo->prepare("UPDATE review_penugasan SET status='completed', completed_at=NOW() WHERE id=?")->execute([$aid]);
      // set status proposal -> dinilai (jika belum)
      $pdo->prepare("UPDATE proposal SET status='dinilai', updated_at=NOW(), updated_by=? WHERE id=? AND status<>'dinilai'")
          ->execute([$_SESSION['user']['id'], $as['proposal_id']]);
      // catat log
      $pdo->prepare("INSERT INTO proposal_status_log (proposal_id, status, noted_by, reason)
                     VALUES (?,?,?,?)")
          ->execute([$as['proposal_id'], 'dinilai', $_SESSION['user']['id'], 'Penilaian reviewer tersimpan']);
      $pdo->commit();
      flash_set('app','Penilaian disimpan','success');
      redirect('index.php?page=rev_daftar');
    } catch (Throwable $e) {
      $pdo->rollBack();
      $errors[]='Gagal menyimpan: '.$e->getMessage();
    }
  }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Nilai — <?= e($as['kode']) ?> (<?= e($as['nama_skema']) ?>)</h6></div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Skor Total (0–100)</label>
          <input name="skor_total" type="number" min="0" max="100" step="0.1" class="form-control" value="<?= e((string)$skor) ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">Rekomendasi</label>
          <select name="rekomendasi" class="form-select">
            <option value="terima" <?= $rekom==='terima'?'selected':'' ?>>Terima</option>
            <option value="revisi" <?= $rekom==='revisi'?'selected':'' ?>>Revisi</option>
            <option value="tolak"  <?= $rekom==='tolak'?'selected':'' ?>>Tolak</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Komentar</label>
          <textarea name="komentar" class="form-control" rows="5" required><?= e($komentar) ?></textarea>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary" type="submit">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=rev_daftar">Kembali</a>
      </div>
    </form>

  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

4. Keputusan Pleno (finalisasi)
pages/seleksi/pleno_index.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';

require_login(); require_any_role(['admin','manajer_skema','pimpinan']);

// ringkasan dari view agregat
$sql = "SELECT p.id, p.kode, p.judul, p.status, s.nama_skema, k.tahun_anggaran,
               x.jumlah_review, x.rerata_skor, x.vote_terima, x.vote_revisi, x.vote_tolak
        FROM proposal p
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan k ON k.id=s.kegiatan_id
        LEFT JOIN vw_review_summary x ON x.proposal_id=p.id
        WHERE p.status IN ('dinilai','revisi','ditolak','diterima')";
$stmt = $pdo->query($sql); $rows = $stmt->fetchAll();

include **DIR** . '/../../partials/header.php';
include **DIR** . '/../../partials/navbar.php';
?>

<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Keputusan Pleno</h6></div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>#</th><th>Kode</th><th>Judul</th><th>Skema (TA)</th>
            <th>Review</th><th>Rerata</th><th>✔</th><th>~</th><th>✖</th><th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td style="max-width:520px"><?= e($r['judul']) ?></td>
            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
            <td><?= (int)($r['jumlah_review'] ?? 0) ?></td>
            <td><?= number_format((float)($r['rerata_skor'] ?? 0),1) ?></td>
            <td><?= (int)($r['vote_terima'] ?? 0) ?></td>
            <td><?= (int)($r['vote_revisi'] ?? 0) ?></td>
            <td><?= (int)($r['vote_tolak'] ?? 0) ?></td>
            <td>
              <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=pleno_final&id=<?= (int)$r['id'] ?>&d=terima">Tetapkan: Terima</a>
              <a class="btn btn-sm btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=pleno_final&id=<?= (int)$r['id'] ?>&d=revisi">Tetapkan: Revisi</a>
              <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=pleno_final&id=<?= (int)$r['id'] ?>&d=tolak">Tetapkan: Tolak</a>
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
            </td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="10" class="text-muted">Belum ada kandidat keputusan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>

pages/seleksi/pleno_final.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';

require_login(); require_any_role(['admin','manajer_skema','pimpinan']);

$id = (int)($_GET['id'] ?? 0);
$dec = $_GET['d'] ?? '';
if (!in_array($dec, ['terima','revisi','tolak'], true)) {
  flash_set('app','Keputusan tidak valid','danger'); redirect('index.php?page=pleno_index');
}
try {
  $stmt = $pdo->prepare("CALL sp_finalisasi_keputusan(?,?,?,?)");
  $reason = 'Keputusan pleno via prototipe: '.$dec;
  $stmt->execute([$id, $dec, $_SESSION['user']['id'], $reason]);
  do { $stmt->fetch(); } while ($stmt->nextRowset());
  flash_set('app','Keputusan disimpan: '.$dec,'success');
} catch (Throwable $e) {
  flash_set('app','Gagal finalisasi: '.$e->getMessage(),'danger');
}
redirect('index.php?page=pleno_index');



5) Catatan Konsistensi & Validasi
Verifikasi hanya mengubah status + menulis proposal_status_log.


Penugasan memakai tabel review_penugasan dengan kolom umum: (id, proposal_id, reviewer_id, status DEFAULT 'assigned', assigned_by, assigned_at, completed_at) — pastikan tabel tersebut ada (jika belum, tambahkan DDL sederhana: status ENUM('assigned','completed')).


Penilaian memakai tabel review_penilaian minimal kolom: (id, penugasan_id, skor_total DECIMAL(5,2), rekomendasi ENUM('terima','revisi','tolak'), komentar TEXT, created_by, created_at, updated_at) dan menandai penugasan completed.


View vw_review_summary diharapkan melakukan agregasi (COUNT review, AVG skor, SUM vote per kategori) berdasarkan review_penilaian — sudah dipakai di dashboard; halaman pleno memanfaatkannya.


Prosedur:


sp_rekomendasi_reviewer(proposal_id, top_n) mengembalikan daftar reviewer (id, nama_lengkap, email, score) — halaman assign akan menampilkan jika ada.


sp_finalisasi_keputusan(proposal_id, keputusan, noted_by, reason) mengeset status akhir (diterima|ditolak|revisi) + pencatatan log, serta menyiapkan transisi ke kontrak untuk status diterima.

Tahap Kontrak & Keuangan

Tahap Kontrak & Keuangan (termin, pencairan, SPJ) serta Monev & Luaran. Saya buatkan:
Routing & menu


Patch DDL (jika tabel/enum/prosedur pendukung belum ada)


Modul Kontrak (buat dari proposal “diterima”, termin otomatis, lihat kontrak)


Modul Termin & Pencairan (list termin, cairkan termin → memanggil sp_cair_termin)


Modul SPJ (entri bukti pengeluaran + validasi keuangan)


Modul Monev (logbook & laporan kemajuan)


Modul Luaran (capaian publikasi/HKI/produk/buku/dll + verifikasi P3M)


Catatan kompatibilitas: kode di bawah konsisten dengan skema yang sudah kita gunakan. Jika di DB Anda belum ada beberapa tabel/prosedur, jalankan patch DDL yang saya sertakan terlebih dahulu.


0) Routing & Menu
partials/navbar.php — tambah menu Kontrak & Monev
<?php if (has_role('admin','manajer_skema','verifikator','keuangan','pimpinan','dosen')): ?>
  <li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Pelaksanaan</a>
    <ul class="dropdown-menu">
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_index">Kontrak & Termin</a></li>
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=spj_index">SPJ</a></li>
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=monev_index">Monev</a></li>
      <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=luaran_index">Luaran</a></li>
    </ul>
  </li>
<?php endif; ?>

index.php — tambah route
// KONTRAK & TERMIN
case 'kontrak_index': require **DIR**.'/pages/kontrak/index.php'; break;
case 'kontrak_create': require **DIR**.'/pages/kontrak/create.php'; break;
case 'kontrak_view': require **DIR**.'/pages/kontrak/view.php'; break;
case 'termin_cair': require **DIR**.'/pages/kontrak/termin_cair.php'; break;

// SPJ
case 'spj_index': require **DIR**.'/pages/spj/index.php'; break;
case 'spj_detail': require **DIR**.'/pages/spj/detail.php'; break;
case 'spj_add': require **DIR**.'/pages/spj/add.php'; break;
case 'spj_validasi': require **DIR**.'/pages/spj/validasi.php'; break;

// MONEV
case 'monev_index': require **DIR**.'/pages/monev/index.php'; break;
case 'monev_logbook': require **DIR**.'/pages/monev/logbook.php'; break;
case 'monev_laporan': require **DIR**.'/pages/monev/laporan.php'; break;

// LUARAN
case 'luaran_index': require **DIR**.'/pages/luaran/index.php'; break;
case 'luaran_add': require **DIR**.'/pages/luaran/add.php'; break;
case 'luaran_verify': require **DIR**.'/pages/luaran/verify.php'; break;

1. Patch DDL (jalankan jika belum ada)
   -- KONTRAK
   CREATE TABLE IF NOT EXISTS kontrak (
   id BIGINT AUTO_INCREMENT PRIMARY KEY,
   proposal_id BIGINT NOT NULL,
   nomor_kontrak VARCHAR(100) NOT NULL,
   tanggal_kontrak DATE NOT NULL,
   nilai_kontrak DECIMAL(18,2) NOT NULL DEFAULT 0,
   status ENUM('draft','aktif','selesai','batal') NOT NULL DEFAULT 'aktif',
   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
   created_by BIGINT,
   CONSTRAINT fk_kontrak_proposal FOREIGN KEY (proposal_id) REFERENCES proposal(id) ON DELETE CASCADE,
   UNIQUE KEY uq_kontrak_nomor (nomor_kontrak)
   );

-- TERMIN
CREATE TABLE IF NOT EXISTS kontrak_termin (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
kontrak_id BIGINT NOT NULL,
termin_no INT NOT NULL,
persentase DECIMAL(5,2) NOT NULL,
nilai DECIMAL(18,2) NOT NULL DEFAULT 0,
target_tanggal DATE,
status ENUM('rencana','siap_cair','dicairkan') NOT NULL DEFAULT 'rencana',
dicairkan_pada DATETIME NULL,
dicairkan_oleh BIGINT NULL,
keterangan TEXT,
CONSTRAINT fk_termin_kontrak FOREIGN KEY (kontrak_id) REFERENCES kontrak(id) ON DELETE CASCADE,
UNIQUE KEY uq_kontrak_termin (kontrak_id, termin_no)
);

-- SPJ
CREATE TABLE IF NOT EXISTS spj (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
kontrak_id BIGINT NOT NULL,
termin_id BIGINT NULL,
created_by BIGINT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
status ENUM('draft','diajukan','valid','invalid') NOT NULL DEFAULT 'draft',
catatan_validasi TEXT,
CONSTRAINT fk_spj_kontrak FOREIGN KEY (kontrak_id) REFERENCES kontrak(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS spj_item (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
spj_id BIGINT NOT NULL,
tanggal DATE,
deskripsi VARCHAR(255),
jumlah INT NOT NULL DEFAULT 1,
harga_satuan DECIMAL(18,2) NOT NULL DEFAULT 0,
subtotal DECIMAL(18,2) GENERATED ALWAYS AS (jumlah\*harga_satuan) STORED,
bukti_url VARCHAR(255),
CONSTRAINT fk_spj_item_spj FOREIGN KEY (spj_id) REFERENCES spj(id) ON DELETE CASCADE
);

-- MONEV
CREATE TABLE IF NOT EXISTS monev_logbook (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
proposal_id BIGINT NOT NULL,
tanggal DATE NOT NULL,
aktivitas VARCHAR(255) NOT NULL,
progres_persen DECIMAL(5,2) NOT NULL DEFAULT 0,
kendala TEXT,
created_by BIGINT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
CONSTRAINT fk_logbook_proposal FOREIGN KEY (proposal_id) REFERENCES proposal(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS monev_laporan (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
proposal_id BIGINT NOT NULL,
jenis ENUM('kemajuan','akhir') NOT NULL,
tanggal_upload DATE NOT NULL,
file_url VARCHAR(255),
ringkasan TEXT,
diverifikasi_oleh BIGINT NULL,
diverifikasi_pada DATETIME NULL,
status ENUM('diajukan','valid','perbaikan') NOT NULL DEFAULT 'diajukan',
catatan TEXT,
CONSTRAINT fk_laporan_proposal FOREIGN KEY (proposal_id) REFERENCES proposal(id) ON DELETE CASCADE
);

-- LUARAN
CREATE TABLE IF NOT EXISTS luaran (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
proposal_id BIGINT NOT NULL,
jenis ENUM('artikel_jurnal','prosiding','hki','paten','produk','prototipe','buku','modul','hak_cipta','model','teknologi_tepat_guna','lainnya') NOT NULL,
judul VARCHAR(255) NOT NULL,
tahun INT,
url VARCHAR(255),
no_dokumen VARCHAR(100),
keterangan TEXT,
status_verifikasi ENUM('draft','diajukan','valid','invalid') NOT NULL DEFAULT 'draft',
diverifikasi_oleh BIGINT NULL,
diverifikasi_pada DATETIME NULL,
created_by BIGINT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
CONSTRAINT fk_luaran_proposal FOREIGN KEY (proposal_id) REFERENCES proposal(id) ON DELETE CASCADE
);

-- VIEW ringkasan keuangan opsional (total SPJ per kontrak)
CREATE OR REPLACE VIEW vw_spj_rekap AS
SELECT k.id AS kontrak_id,
COALESCE(SUM(si.subtotal),0) AS total_spj
FROM kontrak k
LEFT JOIN spj s ON s.kontrak_id = k.id AND s.status IN ('diajukan','valid')
LEFT JOIN spj_item si ON si.spj_id = s.id
GROUP BY k.id;

-- Stored procedure pencairan termin (versi sederhana)
DELIMITER //
CREATE PROCEDURE sp_cair_termin(IN p_termin_id BIGINT, IN p_user BIGINT, IN p_ket TEXT)
BEGIN
DECLARE v_status VARCHAR(20);
SELECT status INTO v_status FROM kontrak_termin WHERE id=p_termin_id FOR UPDATE;
IF v_status IS NULL THEN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Termin tidak ditemukan';
END IF;
IF v_status='dicairkan' THEN
SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Termin sudah dicairkan';
END IF;
UPDATE kontrak_termin
SET status='dicairkan', dicairkan_pada=NOW(), dicairkan_oleh=p_user, keterangan=p_ket
WHERE id=p_termin_id;
END//
DELIMITER ;

2. Modul Kontrak & Termin
Buat folder: pages/kontrak/
pages/kontrak/index.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';

require_login();

$q = trim($\_GET['q'] ?? '');
$params = [];
$sql = "SELECT k.id, k.nomor_kontrak, k.tanggal_kontrak, k.nilai_kontrak, k.status,
p.id AS proposal_id, p.kode, p.judul, s.nama_skema, ky.tahun_anggaran,
(SELECT COUNT(\*) FROM kontrak_termin t WHERE t.kontrak_id=k.id) AS jml_termin
FROM kontrak k
JOIN proposal p ON p.id=k.proposal_id
JOIN skema_hibah s ON s.id=p.skema_hibah_id
JOIN kegiatan ky ON ky.id=s.kegiatan_id
WHERE 1=1";
if ($q!=='') { $sql.=" AND (k.nomor_kontrak LIKE :kw OR p.kode LIKE :kw OR p.judul LIKE :kw)"; $params[':kw']="%$q%"; }
$sql.=" ORDER BY k.id DESC LIMIT 150";
$stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll();

// kandidat kontrak baru: proposal diterima tapi belum punya kontrak
$kandidat = $pdo->query("
SELECT p.id, p.kode, p.judul, s.plafon_maks, p.total_usulan
FROM proposal p
JOIN skema_hibah s ON s.id=p.skema_hibah_id
WHERE p.status='diterima' AND NOT EXISTS (SELECT 1 FROM kontrak k WHERE k.proposal_id=p.id)
ORDER BY p.id DESC
")->fetchAll();

include **DIR**.'/../../partials/header.php';
include **DIR**.'/../../partials/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-2">
  <h6 class="mb-0">Kontrak & Termin</h6>
  <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
    <input type="hidden" name="page" value="kontrak_index">
    <input class="form-control form-control-sm me-2" name="q" placeholder="Cari kontrak/proposal..." value="<?= e($q) ?>">
    <button class="btn btn-sm btn-outline-secondary">Cari</button>
  </form>
</div>
<?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>

<div class="card shadow-sm mb-3">
  <div class="card-header bg-white d-flex justify-content-between">
    <span>Daftar Kontrak</span>
    <?php if (has_role('admin','manajer_skema','keuangan')): ?>
      <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_create">+ Buat Kontrak</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Nomor</th><th>Tanggal</th><th>Nilai (Rp)</th><th>Status</th><th>Proposal</th><th>Termin</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['nomor_kontrak']) ?></td>
            <td><?= e($r['tanggal_kontrak']) ?></td>
            <td><?= currency_idr((float)$r['nilai_kontrak']) ?></td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td><?= e($r['kode']) ?> — <span class="text-truncate d-inline-block" style="max-width:360px"><?= e($r['judul']) ?></span></td>
            <td><?= (int)$r['jml_termin'] ?></td>
            <td><a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_view&id=<?= (int)$r['id'] ?>">Detail</a></td>
          </tr>
          <?php endforeach; if (!$rows): ?>
            <tr><td colspan="8" class="text-muted">Belum ada kontrak</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (has_role('admin','manajer_skema','keuangan')): ?>
<div class="card shadow-sm">
  <div class="card-header bg-white">Kandidat Kontrak Baru (status: diterima)</div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-sm align-middle">
        <thead><tr><th>Kode</th><th>Judul</th><th>Total Usulan</th><th>Plafon Skema</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($kandidat as $k): ?>
            <tr>
              <td><?= e($k['kode']) ?></td>
              <td class="text-truncate" style="max-width:520px"><?= e($k['judul']) ?></td>
              <td><?= currency_idr((float)$k['total_usulan']) ?></td>
              <td><?= currency_idr((float)$k['plafon_maks']) ?></td>
              <td><a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_create&pid=<?= (int)$k['id'] ?>">Buat</a></td>
            </tr>
          <?php endforeach; if(!$kandidat): ?>
            <tr><td colspan="5" class="text-muted">Tidak ada</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/kontrak/create.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login(); require_any_role(['admin','manajer_skema','keuangan']);

$pid = (int)($_GET['pid'] ?? 0);
$prop = null;
if ($pid>0) {
  $stmt = $pdo->prepare("SELECT p.id, p.kode, p.judul, p.total_usulan, s.plafon_maks
                         FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=? AND p.status='diterima'");
  $stmt->execute([$pid]); $prop = $stmt->fetch();
}

$errors = [];
$nomor = '';
$tanggal = date('Y-m-d');
$nilai = $prop ? min((float)$prop['total_usulan'], (float)$prop['plafon_maks']) : 0;
$termin_count = 2;
$persen1 = 70; $persen2 = 30; $persen3 = 0;
$tgl1 = $tanggal; $tgl2 = $tanggal; $tgl3 = $tanggal;

if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $pid = (int)($_POST['proposal_id'] ?? 0);
  $nomor = trim($_POST['nomor_kontrak'] ?? '');
  $tanggal = trim($_POST['tanggal_kontrak'] ?? '');
  $nilai = (float)($_POST['nilai_kontrak'] ?? 0);
  $termin_count = (int)($_POST['termin_count'] ?? 2);
  $persen1=(float)($_POST['persen1']??0); $persen2=(float)($_POST['persen2']??0); $persen3=(float)($_POST['persen3']??0);
  $tgl1=trim($_POST['tgl1']??''); $tgl2=trim($_POST['tgl2']??''); $tgl3=trim($_POST['tgl3']??'');

  if ($pid<=0) $errors[]='Proposal tidak valid.';
  if ($nomor==='') $errors[]='Nomor kontrak wajib.';
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$tanggal)) $errors[]='Tanggal kontrak tidak valid.';
  if ($nilai<=0) $errors[]='Nilai kontrak harus > 0.';
  if ($termin_count<1 || $termin_count>3) $errors[]='Termin 1–3.';
  $total_persen = $persen1 + $persen2 + ($termin_count==3?$persen3:0);
  if (abs($total_persen - 100) > 0.001) $errors[]='Total persentase termin harus 100%.';

  if (!$errors) {
    try {
      $pdo->beginTransaction();
      // buat kontrak
      $pdo->prepare("INSERT INTO kontrak (proposal_id, nomor_kontrak, tanggal_kontrak, nilai_kontrak, created_by)
                     VALUES (?,?,?,?,?)")
          ->execute([$pid, $nomor, $tanggal, $nilai, $_SESSION['user']['id']]);
      $kid = (int)$pdo->lastInsertId();
      // otomatis termin
      $vals = [];
      $vals[] = [$persen1,$tgl1];
      if ($termin_count>=2) $vals[] = [$persen2,$tgl2];
      if ($termin_count==3) $vals[] = [$persen3,$tgl3];
      $no=1;
      foreach($vals as [$pr,$tg]){
        $pdo->prepare("INSERT INTO kontrak_termin (kontrak_id, termin_no, persentase, nilai, target_tanggal, status)
                       VALUES (?,?,?,?,?,?)")
            ->execute([$kid,$no,$pr, round($nilai*$pr/100,2), $tg?:null, $no==1?'siap_cair':'rencana']);
        $no++;
      }
      // ubah status proposal -> dikontrak
      $pdo->prepare("UPDATE proposal SET status='dikontrak', updated_at=NOW(), updated_by=? WHERE id=?")
          ->execute([$_SESSION['user']['id'], $pid]);
      $pdo->prepare("INSERT INTO proposal_status_log (proposal_id, status, noted_by, reason) VALUES (?,?,?,?)")
          ->execute([$pid,'dikontrak',$_SESSION['user']['id'],'Kontrak dibuat']);
      $pdo->commit();
      flash_set('app','Kontrak dibuat beserta termin','success');
      redirect('index.php?page=kontrak_view&id='.$kid);
    } catch (Throwable $e) {
      $pdo->rollBack();
      $errors[]='Gagal membuat kontrak: '.$e->getMessage();
    }
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Buat Kontrak</h6></div>
  <div class="card-body">
    <?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Proposal</label>
          <select name="proposal_id" class="form-select" required>
            <?php
            $ops = $pdo->query("SELECT id,kode,judul FROM proposal WHERE status='diterima' ORDER BY id DESC")->fetchAll();
            foreach($ops as $o){
              $sel = ($prop && $prop['id']==$o['id'])?'selected':'';
              echo '<option value="'.(int)$o['id'].'" '.$sel.'>'.e($o['kode'].' — '.$o['judul']).'</option>';
            }
            ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Nomor Kontrak</label>
          <input name="nomor_kontrak" class="form-control" required value="<?= e($nomor) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Tanggal</label>
          <input type="date" name="tanggal_kontrak" class="form-control" required value="<?= e($tanggal) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Nilai Kontrak (Rp)</label>
          <input name="nilai_kontrak" type="number" min="0" step="1000" class="form-control" value="<?= e((string)$nilai) ?>">
        </div>
        <div class="col-md-2">
          <label class="form-label">Jumlah Termin</label>
          <select name="termin_count" class="form-select">
            <option value="1">1</option><option value="2" selected>2</option><option value="3">3</option>
          </select>
        </div>
        <div class="col-12"><hr class="my-2"><strong>Termin</strong></div>

        <div class="col-md-2"><label class="form-label">Termin 1 (%)</label><input name="persen1" type="number" min="0" max="100" step="0.01" class="form-control" value="<?= e((string)$persen1) ?>"></div>
        <div class="col-md-3"><label class="form-label">Target Tgl 1</label><input type="date" name="tgl1" class="form-control" value="<?= e($tgl1) ?>"></div>

        <div class="col-md-2"><label class="form-label">Termin 2 (%)</label><input name="persen2" type="number" min="0" max="100" step="0.01" class="form-control" value="<?= e((string)$persen2) ?>"></div>
        <div class="col-md-3"><label class="form-label">Target Tgl 2</label><input type="date" name="tgl2" class="form-control" value="<?= e($tgl2) ?>"></div>

        <div class="col-md-2"><label class="form-label">Termin 3 (%)</label><input name="persen3" type="number" min="0" max="100" step="0.01" class="form-control" value="<?= e((string)$persen3) ?>"></div>
        <div class="col-md-3"><label class="form-label">Target Tgl 3</label><input type="date" name="tgl3" class="form-control" value="<?= e($tgl3) ?>"></div>
      </div>

      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_index">Batal</a>
      </div>
    </form>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/kontrak/view.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';

require_login();

$id=(int)($_GET['id'] ?? 0);
$sql="SELECT k.*, p.kode, p.judul, s.nama_skema, ky.tahun_anggaran
      FROM kontrak k
      JOIN proposal p ON p.id=k.proposal_id
      JOIN skema_hibah s ON s.id=p.skema_hibah_id
      JOIN kegiatan ky ON ky.id=s.kegiatan_id
      WHERE k.id=?";
$stmt=$pdo->prepare($sql); $stmt->execute([$id]); $k=$stmt->fetch();
if(!$k){ flash_set('app','Kontrak tidak ditemukan','warning'); redirect('index.php?page=kontrak_index'); }

// termin
$t = $pdo->prepare("SELECT * FROM kontrak_termin WHERE kontrak_id=? ORDER BY termin_no");
$t->execute([$id]); $termin=$t->fetchAll();

// total spj
$tot = $pdo->prepare("SELECT COALESCE(SUM(si.subtotal),0) FROM spj s JOIN spj_item si ON si.spj_id=s.id WHERE s.kontrak_id=? AND s.status IN ('diajukan','valid')");
$tot->execute([$id]); $total_spj=(float)$tot->fetchColumn();

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <h6 class="mb-0">Kontrak — <?= e($k['nomor_kontrak']) ?></h6>
    <div>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_index">Kembali</a>
    </div>
  </div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>

    <div class="row g-3">
      <div class="col-lg-7">
        <div><strong>Proposal:</strong> <?= e($k['kode']) ?> — <?= e($k['judul']) ?></div>
        <div><strong>Skema/TA:</strong> <?= e($k['nama_skema']) ?> (<?= e((string)$k['tahun_anggaran']) ?>)</div>
        <div><strong>Tanggal:</strong> <?= e($k['tanggal_kontrak']) ?></div>
        <div><strong>Nilai Kontrak:</strong> Rp <?= currency_idr((float)$k['nilai_kontrak']) ?></div>
        <div><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($k['status']) ?></span></div>
      </div>
      <div class="col-lg-5">
        <div class="card bg-light border-0">
          <div class="card-body">
            <div class="d-flex justify-content-between"><span>Total SPJ</span><span class="fw-bold">Rp <?= currency_idr($total_spj) ?></span></div>
            <div class="d-flex justify-content-between"><span>Sisa (approx)</span><span class="fw-bold">Rp <?= currency_idr((float)$k['nilai_kontrak']-$total_spj) ?></span></div>
          </div>
        </div>
      </div>
    </div>

    <hr>
    <h6>Termin</h6>
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>%</th><th>Nilai</th><th>Target</th><th>Status</th><th>Cair</th></tr></thead>
        <tbody>
          <?php foreach($termin as $t): ?>
          <tr>
            <td><?= (int)$t['termin_no'] ?></td>
            <td><?= (float)$t['persentase'] ?>%</td>
            <td><?= currency_idr((float)$t['nilai']) ?></td>
            <td><?= e($t['target_tanggal']) ?></td>
            <td><span class="badge text-bg-secondary"><?= e($t['status']) ?></span></td>
            <td>
              <?php if ($t['status']!=='dicairkan' && has_role('admin','manajer_skema','keuangan')): ?>
                <a class="btn btn-sm btn-success" href="<?= e(BASE_URL) ?>/index.php?page=termin_cair&id=<?= (int)$t['id'] ?>">Cairkan</a>
              <?php else: ?>
                <?= $t['dicairkan_pada'] ? e($t['dicairkan_pada']) : '-' ?>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; if(!$termin): ?>
            <tr><td colspan="6" class="text-muted">Belum ada termin</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <a class="btn btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index&kontrak_id=<?= (int)$k['id'] ?>">Kelola SPJ</a>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/kontrak/termin_cair.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';

require_login(); require_any_role(['admin','manajer_skema','keuangan']);

$id = (int)($_GET['id'] ?? 0);
try {
  $stmt = $pdo->prepare("CALL sp_cair_termin(?, ?, ?)");
  $stmt->execute([$id, $_SESSION['user']['id'], 'Pencairan termin via prototipe']);
  do { $stmt->fetch(); } while ($stmt->nextRowset());
  // ambil kontrak id untuk redirect
  $k = $pdo->prepare("SELECT kontrak_id FROM kontrak_termin WHERE id=?");
  $k->execute([$id]); $kid=(int)$k->fetchColumn();
  flash_set('app','Termin dicairkan','success');
  redirect('index.php?page=kontrak_view&id='.$kid);
} catch (Throwable $e) {
  flash_set('app','Gagal mencairkan termin: '.$e->getMessage(),'danger');
  // fallback redirect
  $k = $pdo->prepare("SELECT kontrak_id FROM kontrak_termin WHERE id=?"); $k->execute([$id]); $kid=(int)$k->fetchColumn();
  redirect('index.php?page=kontrak_view&id='.$kid);
}



3) Modul SPJ
Buat folder: pages/spj/
pages/spj/index.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';

require_login();

$kontrak_id = (int)($_GET['kontrak_id'] ?? 0);
$params = [];
$sql = "SELECT s.id, s.kontrak_id, s.status, s.created_at, s.catatan_validasi,
               k.nomor_kontrak, p.kode, p.judul
        FROM spj s
        JOIN kontrak k ON k.id=s.kontrak_id
        JOIN proposal p ON p.id=k.proposal_id
        WHERE 1=1";
if ($kontrak_id>0) { $sql.=" AND s.kontrak_id=:kid"; $params[':kid']=$kontrak_id; }
$sql.=" ORDER BY s.id DESC LIMIT 150";
$stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll();

// daftar kontrak milik saya (dosen ketua) atau semua untuk admin/keuangan
$ops = [];
if (has_role('admin','manajer_skema','keuangan')) {
  $ops = $pdo->query("SELECT k.id, k.nomor_kontrak, p.kode FROM kontrak k JOIN proposal p ON p.id=k.proposal_id ORDER BY k.id DESC")->fetchAll();
} else {
  $me = $_SESSION['user']['id'];
  $q2 = $pdo->prepare("SELECT k.id, k.nomor_kontrak, p.kode FROM kontrak k JOIN proposal p ON p.id=k.proposal_id WHERE p.dosen_ketua_id=? ORDER BY k.id DESC");
  $q2->execute([$me]); $ops=$q2->fetchAll();
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-2">
  <h6 class="mb-0">SPJ</h6>
  <div>
    <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
      <input type="hidden" name="page" value="spj_index">
      <select name="kontrak_id" class="form-select form-select-sm me-2">
        <option value="0">Semua Kontrak</option>
        <?php foreach($ops as $o): ?>
          <option value="<?= (int)$o['id'] ?>" <?= $kontrak_id===(int)$o['id']?'selected':'' ?>>
            <?= e($o['nomor_kontrak'].' — '.$o['kode']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-outline-secondary">Terapkan</button>
    </form>
    <a class="btn btn-sm btn-primary ms-2" href="<?= e(BASE_URL) ?>/index.php?page=spj_add">+ Buat SPJ</a>
  </div>
</div>

<?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Kontrak</th><th>Proposal</th><th>Status</th><th>Catatan</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($rows as $i=>$r): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= e($r['nomor_kontrak']) ?></td>
              <td><?= e($r['kode']) ?> — <span class="text-truncate d-inline-block" style="max-width:380px"><?= e($r['judul']) ?></span></td>
              <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
              <td><?= e($r['catatan_validasi'] ?? '') ?></td>
              <td>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=spj_detail&id=<?= (int)$r['id'] ?>">Detail</a>
                <?php if (has_role('keuangan','admin','manajer_skema')): ?>
                  <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=spj_validasi&id=<?= (int)$r['id'] ?>">Validasi</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; if(!$rows): ?>
            <tr><td colspan="6" class="text-muted">Belum ada SPJ</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/spj/add.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login();

$ops = [];
if (has_role('admin','manajer_skema','keuangan')) {
  $ops = $pdo->query("SELECT k.id, k.nomor_kontrak, p.kode FROM kontrak k JOIN proposal p ON p.id=k.proposal_id ORDER BY k.id DESC")->fetchAll();
} else {
  $me=$_SESSION['user']['id'];
  $q=$pdo->prepare("SELECT k.id, k.nomor_kontrak, p.kode FROM kontrak k JOIN proposal p ON p.id=k.proposal_id WHERE p.dosen_ketua_id=? ORDER BY k.id DESC");
  $q->execute([$me]); $ops=$q->fetchAll();
}

$errors=[]; $kontrak_id=0; $termin_id=0;
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $kontrak_id = (int)($_POST['kontrak_id'] ?? 0);
  $termin_id = (int)($_POST['termin_id'] ?? 0);

  if ($kontrak_id<=0) $errors[]='Pilih kontrak.';
  if (!$errors) {
    $pdo->prepare("INSERT INTO spj (kontrak_id, termin_id, created_by) VALUES (?,?,?)")
        ->execute([$kontrak_id, $termin_id?:null, $_SESSION['user']['id']]);
    $sid = (int)$pdo->lastInsertId();
    flash_set('app','SPJ dibuat. Tambahkan item bukti pengeluaran.','success');
    redirect('index.php?page=spj_detail&id='.$sid);
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Buat SPJ</h6></div>
  <div class="card-body">
    <?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Kontrak</label>
          <select name="kontrak_id" class="form-select" id="kontrakSel" required>
            <option value="">-- pilih --</option>
            <?php foreach($ops as $o): ?>
              <option value="<?= (int)$o['id'] ?>"><?= e($o['nomor_kontrak'].' — '.$o['kode']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Termin (opsional)</label>
          <select name="termin_id" class="form-select" id="terminSel">
            <option value="0">—</option>
            <?php // (opsional) dibiarkan kosong; bisa dipilih nanti di halaman detail ?>
          </select>
          <small class="text-muted">Termin otomatis dapat terisi di halaman detail jika memilih termin terkait.</small>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/spj/detail.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login();

$id=(int)($_GET['id'] ?? 0);
$sql="SELECT s.*, k.nomor_kontrak, k.id AS kontrak_id, p.kode
      FROM spj s JOIN kontrak k ON k.id=s.kontrak_id JOIN proposal p ON p.id=k.proposal_id WHERE s.id=?";
$stmt=$pdo->prepare($sql); $stmt->execute([$id]); $spj=$stmt->fetch();
if(!$spj){ flash_set('app','SPJ tidak ditemukan','warning'); redirect('index.php?page=spj_index'); }

// items
$it=$pdo->prepare("SELECT * FROM spj_item WHERE spj_id=? ORDER BY id"); $it->execute([$id]); $items=$it->fetchAll();

$errors=[];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $action=$_POST['action'] ?? '';

  if ($action==='add_item' && !$errors) {
    $tgl=$_POST['tanggal'] ?? date('Y-m-d');
    $desk=trim($_POST['deskripsi'] ?? '');
    $jml=(int)($_POST['jumlah'] ?? 1);
    $harga=(float)($_POST['harga_satuan'] ?? 0);
    $url=trim($_POST['bukti_url'] ?? '');
    if ($desk==='') $errors[]='Deskripsi wajib.';
    if ($jml<=0 || $harga<0) $errors[]='Jumlah/Harga tidak valid.';
    if (!$errors) {
      $pdo->prepare("INSERT INTO spj_item (spj_id, tanggal, deskripsi, jumlah, harga_satuan, bukti_url) VALUES (?,?,?,?,?,?)")
          ->execute([$id,$tgl,$desk,$jml,$harga,$url]);
      flash_set('app','Item ditambahkan','success');
      redirect('index.php?page=spj_detail&id='.$id);
    }
  }

  if ($action==='submit_spj' && !$errors) {
    $pdo->prepare("UPDATE spj SET status='diajukan' WHERE id=? AND status='draft'")->execute([$id]);
    flash_set('app','SPJ diajukan ke Keuangan','success');
    redirect('index.php?page=spj_detail&id='.$id);
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <h6 class="mb-0">SPJ — #<?= (int)$spj['id'] ?> (Kontrak: <?= e($spj['nomor_kontrak']) ?> / <?= e($spj['kode']) ?>)</h6>
    <div>
      <a class="btn btn-sm btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index&kontrak_id=<?= (int)$spj['kontrak_id'] ?>">Kembali</a>
    </div>
  </div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <div class="mb-2"><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($spj['status']) ?></span></div>

    <?php if ($spj['status']==='draft'): ?>
    <form class="row g-3 align-items-end mb-3" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_item">
      <div class="col-md-2">
        <label class="form-label">Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="<?= e(date('Y-m-d')) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label">Deskripsi</label>
        <input name="deskripsi" class="form-control" required>
      </div>
      <div class="col-md-2">
        <label class="form-label">Jumlah</label>
        <input name="jumlah" type="number" min="1" class="form-control" value="1">
      </div>
      <div class="col-md-2">
        <label class="form-label">Harga Satuan</label>
        <input name="harga_satuan" type="number" min="0" step="1000" class="form-control" value="0">
      </div>
      <div class="col-md-2">
        <label class="form-label">Bukti URL</label>
        <input name="bukti_url" class="form-control" placeholder="link drive/dokumen">
      </div>
      <div class="col-12">
        <button class="btn btn-primary">Tambah Item</button>
        <button class="btn btn-success ms-2" name="action" value="submit_spj">Ajukan SPJ</button>
      </div>
    </form>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Tanggal</th><th>Deskripsi</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th><th>Bukti</th></tr></thead>
        <tbody>
          <?php $sum=0; foreach($items as $i=>$it){ $sum+=(float)$it['subtotal']; ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($it['tanggal']) ?></td>
            <td><?= e($it['deskripsi']) ?></td>
            <td><?= (int)$it['jumlah'] ?></td>
            <td><?= currency_idr((float)$it['harga_satuan']) ?></td>
            <td class="fw-semibold"><?= currency_idr((float)$it['subtotal']) ?></td>
            <td><?= $it['bukti_url']?'<a target="_blank" href="'.e($it['bukti_url']).'">Lihat</a>':'-' ?></td>
          </tr>
          <?php } if(!$items): ?>
            <tr><td colspan="7" class="text-muted">Belum ada item</td></tr>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <tr><th colspan="5" class="text-end">Total</th><th><?= currency_idr($sum) ?></th><th></th></tr>
        </tfoot>
      </table>
    </div>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/spj/validasi.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login(); require_any_role(['keuangan','admin','manajer_skema']);

$id=(int)($_GET['id'] ?? 0);
$spj = $pdo->prepare("SELECT s.*, k.nomor_kontrak FROM spj s JOIN kontrak k ON k.id=s.kontrak_id WHERE s.id=?");
$spj->execute([$id]); $row=$spj->fetch();
if(!$row){ flash_set('app','SPJ tidak ditemukan','warning'); redirect('index.php?page=spj_index'); }

$errors=[];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $status=$_POST['status'] ?? 'valid';
  $cat=trim($_POST['catatan_validasi'] ?? '');

  if (!in_array($status, ['valid','invalid'], true)) $errors[]='Status tidak valid.';
  if (!$errors) {
    $pdo->prepare("UPDATE spj SET status=?, catatan_validasi=? WHERE id=?")
        ->execute([$status,$cat,$id]);
    flash_set('app','Validasi SPJ disimpan','success');
    redirect('index.php?page=spj_index');
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Validasi SPJ — #<?= (int)$row['id'] ?> (Kontrak <?= e($row['nomor_kontrak']) ?>)</h6></div>
  <div class="card-body">
    <?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="valid">Valid</option>
            <option value="invalid">Invalid</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Catatan</label>
          <textarea name="catatan_validasi" class="form-control" rows="4"><?= e($row['catatan_validasi'] ?? '') ?></textarea>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index">Kembali</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

4. Modul Monev
Buat folder: pages/monev/
pages/monev/index.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';

require_login();

$params=[];
$sql="SELECT p.id, p.kode, p.judul, p.status, s.nama_skema, k.tahun_anggaran
FROM proposal p
JOIN skema_hibah s ON s.id=p.skema_hibah_id
JOIN kegiatan k ON k.id=s.kegiatan_id
WHERE p.status IN ('dikontrak','berjalan','monev','selesai')";
if (!has_role('admin','manajer_skema','verifikator','pimpinan')) {
$sql.=" AND p.dosen_ketua_id=:me";
  $params[':me']=$\_SESSION['user']['id'];
}
$sql.=" ORDER BY p.id DESC";
$stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll();

include **DIR**.'/../../partials/header.php';
include **DIR**.'/../../partials/navbar.php';
?>

<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Monitoring & Evaluasi</h6></div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Kode</th><th>Judul</th><th>Skema (TA)</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['kode']) ?></td>
            <td class="text-truncate" style="max-width:520px"><?= e($r['judul']) ?></td>
            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=monev_logbook&id=<?= (int)$r['id'] ?>">Logbook</a>
              <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=monev_laporan&id=<?= (int)$r['id'] ?>">Laporan</a>
            </td>
          </tr>
          <?php endforeach; if(!$rows): ?>
            <tr><td colspan="6" class="text-muted">Tidak ada</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/monev/logbook.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login();

$pid=(int)($_GET['id'] ?? 0);
$prop=$pdo->prepare("SELECT id,kode,judul,status FROM proposal WHERE id=?"); $prop->execute([$pid]); $p=$prop->fetch();
if(!$p){ flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=monev_index'); }
if (!has_role('admin','manajer_skema','verifikator') && (int)$_SESSION['user']['id']!==(int)($pdo->query("SELECT dosen_ketua_id FROM proposal WHERE id=".$pid)->fetchColumn())) {
  require __DIR__.'/../error/403.php'; exit;
}

$rows=$pdo->prepare("SELECT * FROM monev_logbook WHERE proposal_id=? ORDER BY tanggal DESC, id DESC");
$rows->execute([$pid]); $log=$rows->fetchAll();

$errors=[];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $tgl=$_POST['tanggal'] ?? date('Y-m-d');
  $akt=trim($_POST['aktivitas'] ?? '');
  $prog=(float)($_POST['progres_persen'] ?? 0);
  $kend=trim($_POST['kendala'] ?? '');
  if ($akt==='') $errors[]='Aktivitas wajib.';
  if ($prog<0 || $prog>100) $errors[]='Progress 0–100.';
  if (!$errors) {
    $pdo->prepare("INSERT INTO monev_logbook (proposal_id,tanggal,aktivitas,progres_persen,kendala,created_by) VALUES (?,?,?,?,?,?)")
        ->execute([$pid,$tgl,$akt,$prog,$kend,$_SESSION['user']['id']]);
    flash_set('app','Logbook tersimpan','success');
    redirect('index.php?page=monev_logbook&id='.$pid);
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Logbook — <?= e($p['kode']) ?></h6></div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <form class="row g-3 align-items-end mb-3" method="post">
      <?= csrf_field() ?>
      <div class="col-md-2"><label class="form-label">Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?= e(date('Y-m-d')) ?>"></div>
      <div class="col-md-6"><label class="form-label">Aktivitas</label><input name="aktivitas" class="form-control" required></div>
      <div class="col-md-2"><label class="form-label">Progress %</label><input name="progres_persen" type="number" min="0" max="100" step="0.1" class="form-control" value="0"></div>
      <div class="col-md-2"><label class="form-label">Kendala</label><input name="kendala" class="form-control"></div>
      <div class="col-12"><button class="btn btn-primary">Tambah</button></div>
    </form>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Tanggal</th><th>Aktivitas</th><th>Progress</th><th>Kendala</th></tr></thead>
        <tbody>
          <?php foreach($log as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td><td><?= e($r['tanggal']) ?></td><td><?= e($r['aktivitas']) ?></td>
            <td><?= (float)$r['progres_persen'] ?>%</td><td><?= e($r['kendala']) ?></td>
          </tr>
          <?php endforeach; if(!$log): ?><tr><td colspan="5" class="text-muted">Belum ada catatan</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/monev/laporan.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login();

$pid=(int)($_GET['id'] ?? 0);
$pr=$pdo->prepare("SELECT id,kode,judul FROM proposal WHERE id=?");
$pr->execute([$pid]); $p=$pr->fetch();
if(!$p){ flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=monev_index'); }

$rows=$pdo->prepare("SELECT * FROM monev_laporan WHERE proposal_id=? ORDER BY id DESC");
$rows->execute([$pid]); $lap=$rows->fetchAll();

$errors=[];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $jenis=$_POST['jenis'] ?? 'kemajuan';
  $tgl=$_POST['tanggal_upload'] ?? date('Y-m-d');
  $url=trim($_POST['file_url'] ?? '');
  $ring=trim($_POST['ringkasan'] ?? '');
  if (!in_array($jenis,['kemajuan','akhir'],true)) $errors[]='Jenis tidak valid.';
  if ($url==='') $errors[]='Link file wajib.';
  if (!$errors) {
    $pdo->prepare("INSERT INTO monev_laporan (proposal_id, jenis, tanggal_upload, file_url, ringkasan) VALUES (?,?,?,?,?)")
        ->execute([$pid,$jenis,$tgl,$url,$ring]);
    flash_set('app','Laporan diunggah','success');
    redirect('index.php?page=monev_laporan&id='.$pid);
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Laporan — <?= e($p['kode']) ?></h6></div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <form class="row g-3 align-items-end mb-3" method="post">
      <?= csrf_field() ?>
      <div class="col-md-3"><label class="form-label">Jenis</label>
        <select name="jenis" class="form-select"><option value="kemajuan">Kemajuan</option><option value="akhir">Akhir</option></select>
      </div>
      <div class="col-md-3"><label class="form-label">Tanggal</label><input type="date" name="tanggal_upload" class="form-control" value="<?= e(date('Y-m-d')) ?>"></div>
      <div class="col-md-6"><label class="form-label">Link File</label><input name="file_url" class="form-control" placeholder="URL drive/repo"></div>
      <div class="col-12"><label class="form-label">Ringkasan</label><textarea name="ringkasan" rows="3" class="form-control"></textarea></div>
      <div class="col-12"><button class="btn btn-primary">Unggah</button></div>
    </form>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Jenis</th><th>Tanggal</th><th>File</th><th>Status</th><th>Catatan</th></tr></thead>
        <tbody>
          <?php foreach($lap as $i=>$r): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= e($r['jenis']) ?></td>
              <td><?= e($r['tanggal_upload']) ?></td>
              <td><?= $r['file_url']?'<a target="_blank" href="'.e($r['file_url']).'">Buka</a>':'-' ?></td>
              <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
              <td><?= e($r['catatan'] ?? '') ?></td>
            </tr>
          <?php endforeach; if(!$lap): ?>
            <tr><td colspan="6" class="text-muted">Belum ada laporan</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

5. Modul Luaran
Buat folder: pages/luaran/
pages/luaran/index.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';

require_login();

$params=[];
$sql="SELECT l.id, l.jenis, l.judul, l.tahun, l.status_verifikasi, p.kode
FROM luaran l JOIN proposal p ON p.id=l.proposal_id WHERE 1=1";
if (!has_role('admin','manajer_skema','verifikator','pimpinan')) {
$sql.=" AND p.dosen_ketua_id=:me"; $params[':me']=$\_SESSION['user']['id'];
}
$sql.=" ORDER BY l.id DESC LIMIT 200";
$stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll();

// proposal aktif saya / semua
$ops=[];
if (has_role('admin','manajer_skema','verifikator','pimpinan')) {
  $ops=$pdo->query("SELECT id,kode FROM proposal WHERE status IN ('berjalan','monev','selesai','dikontrak') ORDER BY id DESC")->fetchAll();
} else {
$q=$pdo->prepare("SELECT id,kode FROM proposal WHERE dosen_ketua_id=? AND status IN ('berjalan','monev','selesai','dikontrak') ORDER BY id DESC");
$q->execute([$\_SESSION['user']['id']]); $ops=$q->fetchAll();
}

include **DIR**.'/../../partials/header.php';
include **DIR**.'/../../partials/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-2">
  <h6 class="mb-0">Luaran</h6>
  <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=luaran_add">+ Tambah Luaran</a>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Proposal</th><th>Jenis</th><th>Judul</th><th>Tahun</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php foreach($rows as $i=>$r): ?>
            <tr>
              <td><?= $i+1 ?></td>
              <td><?= e($r['kode']) ?></td>
              <td><?= e($r['jenis']) ?></td>
              <td class="text-truncate" style="max-width:520px"><?= e($r['judul']) ?></td>
              <td><?= e((string)$r['tahun']) ?></td>
              <td><span class="badge text-bg-secondary"><?= e($r['status_verifikasi']) ?></span></td>
              <td>
                <?php if (has_role('admin','manajer_skema','verifikator')): ?>
                  <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=luaran_verify&id=<?= (int)$r['id'] ?>">Verifikasi</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; if(!$rows): ?>
            <tr><td colspan="7" class="text-muted">Belum ada data</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/luaran/add.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login();

$ops=[];
if (has_role('admin','manajer_skema','verifikator')) {
  $ops=$pdo->query("SELECT id,kode FROM proposal ORDER BY id DESC")->fetchAll();
} else {
  $q=$pdo->prepare("SELECT id,kode FROM proposal WHERE dosen_ketua_id=? ORDER BY id DESC");
  $q->execute([$_SESSION['user']['id']]); $ops=$q->fetchAll();
}

$errors=[];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $pid=(int)($_POST['proposal_id'] ?? 0);
  $jenis=$_POST['jenis'] ?? 'lainnya';
  $judul=trim($_POST['judul'] ?? '');
  $tahun=(int)($_POST['tahun'] ?? date('Y'));
  $url=trim($_POST['url'] ?? '');
  $nodok=trim($_POST['no_dokumen'] ?? '');
  $ket=trim($_POST['keterangan'] ?? '');
  if ($pid<=0) $errors[]='Pilih proposal.';
  if (!in_array($jenis,['artikel_jurnal','prosiding','hki','paten','produk','prototipe','buku','modul','hak_cipta','model','teknologi_tepat_guna','lainnya'],true)) $errors[]='Jenis tidak valid.';
  if ($judul==='') $errors[]='Judul wajib.';
  if (!$errors) {
    $pdo->prepare("INSERT INTO luaran (proposal_id,jenis,judul,tahun,url,no_dokumen,keterangan,created_by) VALUES (?,?,?,?,?,?,?,?)")
        ->execute([$pid,$jenis,$judul,$tahun,$url,$nodok,$ket,$_SESSION['user']['id']]);
    flash_set('app','Luaran ditambahkan (status: draft). Ajukan ke P3M dengan mengubah status di halaman verifikasi.','success');
    redirect('index.php?page=luaran_index');
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Tambah Luaran</h6></div>
  <div class="card-body">
    <?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Proposal</label>
          <select name="proposal_id" class="form-select" required>
            <option value="">-- pilih --</option>
            <?php foreach($ops as $o): ?><option value="<?= (int)$o['id'] ?>"><?= e($o['kode']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4"><label class="form-label">Jenis</label>
          <select name="jenis" class="form-select">
            <?php foreach (['artikel_jurnal','prosiding','hki','paten','produk','prototipe','buku','modul','hak_cipta','model','teknologi_tepat_guna','lainnya'] as $j): ?>
              <option value="<?= e($j) ?>"><?= e(str_replace('_',' ',ucfirst($j))) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4"><label class="form-label">Tahun</label><input name="tahun" type="number" min="2000" max="2100" class="form-control" value="<?= e(date('Y')) ?>"></div>
        <div class="col-12"><label class="form-label">Judul</label><input name="judul" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">URL</label><input name="url" class="form-control" placeholder="tautan publik/jurnal/dll"></div>
        <div class="col-md-6"><label class="form-label">No. Dokumen</label><input name="no_dokumen" class="form-control" placeholder="DOI/No. pencatatan/ISBN/dll"></div>
        <div class="col-12"><label class="form-label">Keterangan</label><textarea name="keterangan" class="form-control" rows="3"></textarea></div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=luaran_index">Batal</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/luaran/verify.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login(); require_any_role(['admin','manajer_skema','verifikator']);

$id=(int)($_GET['id'] ?? 0);
$row=$pdo->prepare("SELECT l.*, p.kode FROM luaran l JOIN proposal p ON p.id=l.proposal_id WHERE l.id=?");
$row->execute([$id]); $lu=$row->fetch();
if(!$lu){ flash_set('app','Luaran tidak ditemukan','warning'); redirect('index.php?page=luaran_index'); }

$errors=[];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $status=$_POST['status_verifikasi'] ?? 'diajukan';
  $cat=trim($_POST['catatan'] ?? '');
  if (!in_array($status,['diajukan','valid','invalid'],true)) $errors[]='Status tidak valid.';
  if (!$errors) {
    $pdo->prepare("UPDATE luaran SET status_verifikasi=?, diverifikasi_oleh=?, diverifikasi_pada=NOW(), keterangan=CONCAT(COALESCE(keterangan,''), '\n[Catatan verifikasi] ', ?) WHERE id=?")
        ->execute([$status,$_SESSION['user']['id'],$cat,$id]);
    flash_set('app','Status verifikasi disimpan','success');
    redirect('index.php?page=luaran_index');
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Verifikasi Luaran — #<?= (int)$lu['id'] ?> (<?= e($lu['kode']) ?>)</h6></div>
  <div class="card-body">
    <?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Status</label>
          <select name="status_verifikasi" class="form-select">
            <option value="diajukan" <?= $lu['status_verifikasi']==='diajukan'?'selected':'' ?>>Diajukan</option>
            <option value="valid" <?= $lu['status_verifikasi']==='valid'?'selected':'' ?>>Valid</option>
            <option value="invalid" <?= $lu['status_verifikasi']==='invalid'?'selected':'' ?>>Invalid</option>
          </select>
        </div>
        <div class="col-12"><label class="form-label">Catatan</label><textarea name="catatan" class="form-control" rows="3"></textarea></div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-primary">Simpan</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=luaran_index">Kembali</a>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

6. Alur Bisnis & Guard Penting
   Kontrak hanya dari proposal diterima. Termin pertama otomatis siap_cair.

Termin Cair memanggil sp_cair_termin (idempotensi dijaga oleh pengecekan status).

SPJ:

Dosen menambah item saat status draft, lalu Ajukan → diajukan.

Keuangan memvalidasi → valid/invalid + catatan.

Monev: Logbook mencatat progres numerik untuk pengawasan. Laporan kemajuan/akhir dilengkapi link file.

Luaran: Dosen input luaran (status draft/diajukan), P3M/Verifikator memvalidasi (valid/invalid).

Audit: Banyak operasi menulis ke proposal_status_log/catatan disisipkan agar jejak keputusan jelas.

(A) Dashboard Eksekutif, (B) Notifikasi (email/in-app), (C) Template Dokumen (Kontrak & SPJ sederhana), dan (D) Hardening & utilitas (export, pagination, sanitasi)

Baik. Kita lanjut dengan empat area: (A) Dashboard Eksekutif, (B) Notifikasi (email/in-app), (C) Template Dokumen (Kontrak & SPJ sederhana), dan (D) Hardening & utilitas (export, pagination, sanitasi). Semua kode disusun konsisten dengan struktur proyek sebelumnya (PHP native + Bootstrap). Jika potongan kode belum muat, silakan tulis “lanjutkan” untuk melanjutkan.

Pendahuluan
Tujuan tahap ini:
Menyediakan dashboard ringkas untuk pimpinan/LPPM: jumlah proposal, status, dana terserap, luaran per tahun/jurusan/skema.

Menambahkan mekanisme notifikasi (in-app dan opsi email stub) untuk event penting (status berubah, penugasan reviewer, pencairan termin, validasi SPJ, verifikasi luaran).

Menyiapkan template dokumen HTML yang bisa di-“Print to PDF” (via browser) untuk Kontrak & Ringkasan SPJ.

Meningkatkan ketahanan (security, pagination, export, input sanitasi).

(A) Dashboard Eksekutif 0) Routing & Menu
partials/navbar.php – tambahkan entri:

<?php if (has_role('admin','manajer_skema','pimpinan')): ?>
  <li class="nav-item">
    <a class="nav-link" href="<?= e(BASE_URL) ?>/index.php?page=dashboard">Dashboard</a>
  </li>
<?php endif; ?>

index.php – tambah route:
case 'dashboard': require **DIR**.'/pages/dashboard/index.php'; break;
case 'dashboard_api': require **DIR**.'/pages/dashboard/api.php'; break;

Buat folder: pages/dashboard/

1. API data (JSON)
pages/dashboard/api.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';

require_login(); require_any_role(['admin','manajer_skema','pimpinan']);
header('Content-Type: application/json; charset=utf-8');

// Tahun aktif (opsional dari GET)
$year = (int)($\_GET['year'] ?? date('Y'));

// Kartu ringkas
$cards = $pdo->query("
SELECT
(SELECT COUNT(_) FROM proposal) AS total_proposal,
(SELECT COUNT(_) FROM proposal WHERE status='diterima') AS diterima,
(SELECT COUNT(_) FROM proposal WHERE status='ditolak') AS ditolak,
(SELECT COUNT(_) FROM proposal WHERE status IN ('dikontrak','berjalan','monev')) AS berjalan
")->fetch();

// Dana kontrak & serapan SPJ (per tahun kegiatan)
$aggKeu = $pdo->prepare("
  SELECT ky.tahun_anggaran AS tahun,
         COALESCE(SUM(k.nilai_kontrak),0) AS total_kontrak,
         COALESCE((
            SELECT SUM(si.subtotal) FROM spj s
            JOIN spj_item si ON si.spj_id=s.id
            WHERE s.kontrak_id IN (SELECT id FROM kontrak WHERE proposal_id IN (
              SELECT p.id FROM proposal p JOIN skema_hibah sh ON sh.id=p.skema_hibah_id JOIN kegiatan k2 ON k2.id=sh.kegiatan_id WHERE k2.tahun_anggaran=ky.tahun_anggaran
            )) AND s.status IN ('diajukan','valid')
         ),0) AS total_spj
  FROM kegiatan ky
  LEFT JOIN skema_hibah sh ON sh.kegiatan_id=ky.id
  LEFT JOIN proposal p ON p.skema_hibah_id=sh.id
  LEFT JOIN kontrak k ON k.proposal_id=p.id
  GROUP BY ky.tahun_anggaran
  ORDER BY ky.tahun_anggaran
");
$aggKeu->execute(); $keu = $aggKeu->fetchAll();

// Status proposal (pie)
$pie = $pdo->query("
SELECT status, COUNT(\*) cnt FROM proposal GROUP BY status ORDER BY status
")->fetchAll();

// Luaran per jenis (bar) untuk tahun pilihan
$luaran = $pdo->prepare("
  SELECT jenis, COUNT(*) cnt
  FROM luaran WHERE (tahun = :yr OR :yr = 0)
  GROUP BY jenis ORDER BY jenis
");
$luaran->execute([':yr'=>$year]); $lu = $luaran->fetchAll();

// Top 10 dosen (jumlah proposal didanai)
$top = $pdo->query("
SELECT u.nama_lengkap, COUNT(\*) jml
FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id
WHERE p.status IN ('diterima','dikontrak','berjalan','monev','selesai')
GROUP BY u.id ORDER BY jml DESC, u.nama_lengkap ASC LIMIT 10
")->fetchAll();

echo json_encode([
'cards'=>$cards,
'keuangan'=>$keu,
'pie_status'=>$pie,
'luaran'=>$lu,
'top_dosen'=>$top,
'year'=>$year
], JSON_UNESCAPED_UNICODE);

2. Halaman Dashboard (Chart.js + Bootstrap)
pages/dashboard/index.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_login(); require_any_role(['admin','manajer_skema','pimpinan']);

include **DIR**.'/../../partials/header.php';
include **DIR**.'/../../partials/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <h6 class="mb-0">Dashboard Eksekutif</h6>
  <div class="input-group input-group-sm" style="width:220px;">
    <span class="input-group-text">Tahun</span>
    <select id="yearSel" class="form-select">
      <option value="0">Semua</option>
      <?php
      $yrs = $pdo->query("SELECT DISTINCT tahun_anggaran FROM kegiatan ORDER BY tahun_anggaran DESC")->fetchAll(PDO::FETCH_COLUMN);
      foreach($yrs as $y){ echo '<option value="'.(int)$y.'">'.(int)$y.'</option>'; }
      ?>
    </select>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-3">
    <div class="card shadow-sm"><div class="card-body">
      <div class="text-muted">Total Proposal</div>
      <div class="h4 mb-0" id="cardTotal">0</div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm"><div class="card-body">
      <div class="text-muted">Diterima</div>
      <div class="h4 mb-0" id="cardAcc">0</div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm"><div class="card-body">
      <div class="text-muted">Berjalan</div>
      <div class="h4 mb-0" id="cardRun">0</div>
    </div></div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm"><div class="card-body">
      <div class="text-muted">Ditolak</div>
      <div class="h4 mb-0" id="cardRej">0</div>
    </div></div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-body">
      <h6 class="mb-3">Tren Keuangan (Kontrak vs SPJ)</h6>
      <canvas id="chartKeu" height="120"></canvas>
    </div></div>
  </div>
  <div class="col-lg-4">
    <div class="card shadow-sm"><div class="card-body">
      <h6 class="mb-3">Distribusi Status Proposal</h6>
      <canvas id="chartPie" height="240"></canvas>
    </div></div>
  </div>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-8">
    <div class="card shadow-sm"><div class="card-body">
      <h6 class="mb-3">Luaran per Jenis (tahun terpilih)</h6>
      <canvas id="chartLuaran" height="120"></canvas>
    </div></div>
  </div>
  <div class="col-lg-4">
    <div class="card shadow-sm"><div class="card-body">
      <h6 class="mb-3">Top 10 Dosen (proposal didanai)</h6>
      <div class="table-responsive" style="max-height:300px; overflow:auto">
        <table class="table table-sm mb-0" id="tblTop">
          <thead><tr><th>Dosen</th><th>Jml</th></tr></thead>
          <tbody></tbody>
        </table>
      </div>
    </div></div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let cKeu, cPie, cL;
async function load(year=0){
  const res = await fetch('<?= e(BASE_URL) ?>/index.php?page=dashboard_api&year='+year);
  const data = await res.json();
  // Cards
  document.getElementById('cardTotal').innerText = data.cards?.total_proposal ?? 0;
  document.getElementById('cardAcc').innerText   = data.cards?.diterima ?? 0;
  document.getElementById('cardRun').innerText   = data.cards?.berjalan ?? 0;
  document.getElementById('cardRej').innerText   = data.cards?.ditolak ?? 0;

  // Keuangan (line)
  const lbl = data.keuangan.map(x=>x.tahun);
  const kontrak = data.keuangan.map(x=>+x.total_kontrak);
  const spj = data.keuangan.map(x=>+x.total_spj);
  cKeu?.destroy();
  cKeu = new Chart(document.getElementById('chartKeu'), {
    type: 'line',
    data: { labels: lbl, datasets: [
      { label:'Total Kontrak (Rp)', data: kontrak },
      { label:'Total SPJ (Rp)', data: spj }
    ]},
    options:{ responsive:true, scales:{ y: { beginAtZero:true } } }
  });

  // Pie status
  cPie?.destroy();
  cPie = new Chart(document.getElementById('chartPie'), {
    type: 'doughnut',
    data: { labels: data.pie_status.map(x=>x.status), datasets:[{ data: data.pie_status.map(x=>+x.cnt) }]},
    options:{ responsive:true }
  });

  // Luaran bar
  cL?.destroy();
  cL = new Chart(document.getElementById('chartLuaran'), {
    type: 'bar',
    data: { labels: data.luaran.map(x=>x.jenis), datasets:[{ label:'Jumlah', data: data.luaran.map(x=>+x.cnt) }]},
    options:{ responsive:true, scales:{ y:{ beginAtZero:true } } }
  });

  // Top dosen
  const tbody = document.querySelector('#tblTop tbody'); tbody.innerHTML='';
  (data.top_dosen||[]).forEach(r=>{
    const tr = document.createElement('tr');
    tr.innerHTML = `<td>${r.nama_lengkap}</td><td>${r.jml}</td>`;
    tbody.appendChild(tr);
  });
}
document.getElementById('yearSel').addEventListener('change', e=>load(e.target.value));
load();
</script>
<?php include __DIR__.'/../../partials/footer.php'; ?>

(B) Notifikasi (In-App & Email Stub) 0) Patch DDL
Tambahkan tabel notifikasi dan email_outbox (opsional).
CREATE TABLE IF NOT EXISTS notification (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
user_id BIGINT NOT NULL,
title VARCHAR(200) NOT NULL,
message TEXT NOT NULL,
link_url VARCHAR(255),
is_read TINYINT(1) NOT NULL DEFAULT 0,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
INDEX (user_id, is_read),
CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS email_outbox (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
to_email VARCHAR(200) NOT NULL,
subject VARCHAR(200) NOT NULL,
body TEXT NOT NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
sent_at DATETIME NULL,
status ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
error TEXT
);

1. Helper Notifikasi
lib/notify.php
<?php
function notify_user(PDO $pdo, int $user_id, string $title, string $message, string $link=null): void {
  $stmt = $pdo->prepare("INSERT INTO notification (user_id,title,message,link_url) VALUES (?,?,?,?)");
  $stmt->execute([$user_id, $title, $message, $link]);
}
function queue_email(PDO $pdo, string $to, string $subject, string $body): void {
  $stmt = $pdo->prepare("INSERT INTO email_outbox (to_email, subject, body) VALUES (?,?,?)");
  $stmt->execute([$to, $subject, $body]);
}


2. Navbar Bell (in-app)
   partials/navbar.php – tambahkan ikon notifikasi:
   <?php if (is_logged_in()): ?>
   <li class="nav-item dropdown">
     <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" aria-expanded="false">
       <i class="bi bi-bell"></i>
       <?php
         $uid = $_SESSION['user']['id'];
         $cnt = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE user_id=? AND is_read=0");
         $cnt->execute([$uid]); $n = (int)$cnt->fetchColumn();
         if ($n>0) echo '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">'.$n.'</span>';
       ?>
     </a>
     <ul class="dropdown-menu dropdown-menu-end" style="min-width:360px; max-height:380px; overflow:auto;">
       <?php
         $list = $pdo->prepare("SELECT * FROM notification WHERE user_id=? ORDER BY id DESC LIMIT 20");
         $list->execute([$uid]); $notes = $list->fetchAll();
         foreach($notes as $nt){
           echo '<li><a class="dropdown-item small" href="'.e(BASE_URL).'/index.php?page=notif_read&id='.(int)$nt['id'].'">'
             .'<div class="fw-semibold">'.e($nt['title']).'</div>'
             .'<div class="text-muted">'.e(mb_strimwidth($nt['message'],0,120,'…')).'</div>'
             .'</a></li>';
         }
         if (!$notes) echo '<li><span class="dropdown-item text-muted">Tidak ada notifikasi</span></li>';
       ?>
       <li><hr class="dropdown-divider"></li>
       <li><a class="dropdown-item text-center" href="<?= e(BASE_URL) ?>/index.php?page=notif_all">Lihat semua</a></li>
     </ul>
   </li>
   <?php endif; ?>

Tambahkan route:
case 'notif_read': require **DIR**.'/pages/notify/read.php'; break;
case 'notif_all': require **DIR**.'/pages/notify/all.php'; break;

Buat folder pages/notify/
pages/notify/read.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_login();
$id=(int)($_GET['id'] ?? 0);
$stmt=$pdo->prepare("SELECT * FROM notification WHERE id=? AND user_id=?");
$stmt->execute([$id,$_SESSION['user']['id']]); $n=$stmt->fetch();
if($n){
  $pdo->prepare("UPDATE notification SET is_read=1 WHERE id=?")->execute([$id]);
  if ($n['link_url']) {
    header('Location: '.$n['link_url']); exit;
  }
}
header('Location: '.BASE_URL.'/index.php?page=notif_all');


pages/notify/all.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_login();

$uid=$_SESSION['user']['id'];
$stmt=$pdo->prepare("SELECT * FROM notification WHERE user_id=? ORDER BY id DESC LIMIT 200");
$stmt->execute([$uid]); $rows=$stmt->fetchAll();

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <h6 class="mb-0">Notifikasi</h6>
    <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=notif_all&mark=all">Tandai sudah dibaca</a>
  </div>
  <div class="card-body">
    <ul class="list-group">
      <?php foreach($rows as $r): ?>
        <li class="list-group-item">
          <div class="d-flex justify-content-between">
            <strong><?= e($r['title']) ?></strong>
            <span class="badge <?= $r['is_read']?'text-bg-light':'text-bg-primary' ?>"><?= $r['is_read']?'read':'new' ?></span>
          </div>
          <div class="small"><?= nl2br(e($r['message'])) ?></div>
          <?php if($r['link_url']): ?><a href="<?= e($r['link_url']) ?>" class="small">Buka</a><?php endif; ?>
        </li>
      <?php endforeach; if(!$rows): ?>
        <li class="list-group-item text-muted">Tidak ada notifikasi</li>
      <?php endif; ?>
    </ul>
  </div>
</div>
<?php
if (($_GET['mark'] ?? '')==='all') {
  $pdo->prepare("UPDATE notification SET is_read=1 WHERE user_id=?")->execute([$uid]);
  header('Location: '.BASE_URL.'/index.php?page=notif_all'); exit;
}
include __DIR__.'/../../partials/footer.php';

3. Trigger Notifikasi di Alur
   Sisipi pemanggilan notify_user() dan queue_email() pada event kunci (contoh):
   Verifikasi Administrasi (pages/seleksi/adm_do.php), sebelum redirect:

require_once **DIR**.'/../../lib/notify.php';
// ambil ketua
$q=$pdo->prepare("SELECT u.id uid, u.email, u.nama_lengkap FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id WHERE p.id=?");
$q->execute([$id]); $usr=$q->fetch();
notify_user($pdo, (int)$usr['uid'], "Status Administrasi: ".$map[$act]['status'], "Proposal Anda berubah menjadi ".$map[$act]['status'], BASE_URL."/index.php?page=proposal_view&id=".$id);
queue_email($pdo, $usr['email'], "[PPM] Status Administrasi", "Yth. ".$usr['nama_lengkap']."\nStatus adm: ".$map[$act]['status']."\nKode: ".$id);

Penugasan Reviewer (pages/seleksi/rev_assign.php), setelah insert review_penugasan:

require_once **DIR**.'/../../lib/notify.php';
// reviewer
$rvInfo = $pdo->prepare("SELECT nama_lengkap,email FROM users WHERE id=?"); $rvInfo->execute([$rid]); $rvI=$rvInfo->fetch();
notify_user($pdo, $rid, "Penugasan Review", "Anda ditugaskan mereview proposal ".$prop['kode'], BASE_URL."/index.php?page=rev_nilai&assign_id=".$pdo->lastInsertId());
queue_email($pdo, $rvI['email'], "[PPM] Penugasan Review", "Anda ditugaskan mereview: ".$prop['kode']);
// ketua
$ketua = $pdo->prepare("SELECT u.id uid FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id WHERE p.id=?"); $ketua->execute([$pid]); $k=$ketua->fetch();
notify_user($pdo, (int)$k['uid'], "Reviewer Ditugaskan", "Reviewer telah ditugaskan untuk proposal Anda.", BASE_URL."/index.php?page=proposal_view&id=".$pid);

Finalisasi Keputusan (pages/seleksi/pleno_final.php), setelah sukses:

require_once **DIR**.'/../../lib/notify.php';
$q=$pdo->prepare("SELECT u.id uid, u.email, u.nama_lengkap, p.kode FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id WHERE p.id=?");
$q->execute([$id]); $u=$q->fetch();
notify_user($pdo, (int)$u['uid'], "Keputusan Pleno: $dec", "Hasil pleno untuk proposal ".$u['kode'].": ".$dec, BASE_URL."/index.php?page=proposal_view&id=".$id);
queue_email($pdo, $u['email'], "[PPM] Keputusan Pleno", "Yth. ".$u['nama_lengkap']."\nKeputusan: ".$dec." untuk ".$u['kode']);

Termin Dicairkan (pages/kontrak/termin_cair.php) dan SPJ Validasi (pages/spj/validasi.php) juga serupa.

4. Email Sender Stub (opsional CRON)
Tambahkan tools/send_mail_stub.php untuk development (menandai terkirim, atau gunakan mail() jika XAMPP mengizinkan).
<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/db.php';
$rows = $pdo->query("SELECT * FROM email_outbox WHERE status='queued' ORDER BY id LIMIT 20")->fetchAll();
foreach($rows as $r){
  // DEV: tulis ke file log EMAIL_*.txt; di produksi gunakan mailer (PHPMailer).
  $file = __DIR__."/../runtime/EMAIL_".$r['id'].".txt";
  @file_put_contents($file, "TO: {$r['to_email']}\nSUBJECT: {$r['subject']}\n\n{$r['body']}");
  $pdo->prepare("UPDATE email_outbox SET status='sent', sent_at=NOW() WHERE id=?")->execute([$r['id']]);
}
echo "OK\n";

Jalankan manual via browser/CLI saat prototyping: http://localhost/app/tools/send_mail_stub.php

(C) Template Dokumen (HTML → Cetak PDF)

1. Kontrak (HTML)
   Route:
   case 'tpl_kontrak': require **DIR**.'/pages/templates/kontrak.php'; break;
   case 'tpl_spj': require **DIR**.'/pages/templates/spj_ringkas.php'; break;

Buat folder pages/templates/
pages/templates/kontrak.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_login(); require_any_role(['admin','manajer_skema','keuangan','pimpinan']);
$id=(int)($_GET['id'] ?? 0);
$sql="SELECT k.*, p.kode, p.judul, u.nama_lengkap ketua, u.nidn, s.nama_skema, ky.tahun_anggaran
      FROM kontrak k
      JOIN proposal p ON p.id=k.proposal_id
      JOIN users u ON u.id=p.dosen_ketua_id
      JOIN skema_hibah s ON s.id=p.skema_hibah_id
      JOIN kegiatan ky ON ky.id=s.kegiatan_id
      WHERE k.id=?";
$stmt=$pdo->prepare($sql); $stmt->execute([$id]); $r=$stmt->fetch();
if(!$r){ die('Kontrak tidak ditemukan'); }
?>
<!doctype html><html><head>
<meta charset="utf-8">
<title>Kontrak - <?= e($r['nomor_kontrak']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body{ font-size:12pt; }
  .judul{ font-weight:700; font-size:14pt; text-align:center; text-transform:uppercase; margin:20px 0;}
  .ttd { margin-top:60px; }
</style>
</head><body class="container my-4">
  <div class="judul">Kontrak Penelitian/Pengabdian — <?= e($r['nama_skema']) ?> (TA <?= e((string)$r['tahun_anggaran']) ?>)</div>
  <p><strong>Nomor:</strong> <?= e($r['nomor_kontrak']) ?><br>
     <strong>Tanggal:</strong> <?= e($r['tanggal_kontrak']) ?></p>
  <p><strong>Judul:</strong> <?= e($r['kode']) ?> — <?= e($r['judul']) ?><br>
     <strong>Ketua:</strong> <?= e($r['ketua']) ?> (NIDN: <?= e($r['nidn'] ?? '-') ?>)</p>
  <p><strong>Nilai Kontrak:</strong> Rp <?= currency_idr((float)$r['nilai_kontrak']) ?></p>
  <hr>
  <ol>
    <li>Pihak Pertama (Politeknik) memberikan pendanaan sesuai nilai di atas.</li>
    <li>Pihak Kedua melaksanakan kegiatan sesuai proposal dan ketentuan skema.</li>
    <li>Termin pencairan sesuai jadwal yang ditetapkan oleh P3M/Keuangan.</li>
    <li>Pelaporan kemajuan dan akhir wajib diserahkan tepat waktu.</li>
    <li>Luaran sesuai target: publikasi/HKI/produk/prototype dsb.</li>
    <li>Hal-hal lain mengikuti panduan skema dan peraturan yang berlaku.</li>
  </ol>
  <div class="row ttd">
    <div class="col-6 text-center">
      <div>Pihak Pertama</div><br><br><br>
      <div>(____________________)</div>
    </div>
    <div class="col-6 text-center">
      <div>Pihak Kedua</div><br><br><br>
      <div>(<?= e($r['ketua']) ?>)</div>
    </div>
  </div>
  <script>window.print()</script>
</body></html>

Akses dari halaman Detail Kontrak: tambahkan tombol “Cetak Kontrak” (link ke index.php?page=tpl_kontrak&id=KONTRAK_ID).

2. Ringkasan SPJ (HTML)
pages/templates/spj_ringkas.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_login();

$id=(int)($\_GET['id'] ?? 0);
$h=$pdo->prepare("SELECT s.\*, k.nomor_kontrak, p.kode, p.judul FROM spj s JOIN kontrak k ON k.id=s.kontrak_id JOIN proposal p ON p.id=k.proposal_id WHERE s.id=?");
$h->execute([$id]); $spj=$h->fetch();
if(!$spj){ die('SPJ tidak ditemukan'); }

$it=$pdo->prepare("SELECT \* FROM spj_item WHERE spj_id=? ORDER BY tanggal");
$it->execute([$id]); $items=$it->fetchAll();
$sum=0; foreach($items as $x) $sum+=(float)$x['subtotal'];
?>

<!doctype html><html><head>
<meta charset="utf-8"><title>Ringkasan SPJ #<?= (int)$spj['id'] ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style> body{ font-size:11pt; } table{ font-size:10pt; } </style>
</head><body class="container my-4">
  <h5>Ringkasan SPJ — #<?= (int)$spj['id'] ?></h5>
  <div><strong>Kontrak:</strong> <?= e($spj['nomor_kontrak']) ?> / <strong>Proposal:</strong> <?= e($spj['kode']) ?> — <?= e($spj['judul']) ?></div>
  <div><strong>Status:</strong> <?= e($spj['status']) ?> | <strong>Tanggal:</strong> <?= e(substr($spj['created_at'],0,10)) ?></div>
  <hr>
  <table class="table table-bordered">
    <thead class="table-light"><tr><th>#</th><th>Tanggal</th><th>Deskripsi</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr></thead>
    <tbody>
      <?php foreach($items as $i=>$r): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= e($r['tanggal']) ?></td>
        <td><?= e($r['deskripsi']) ?></td>
        <td><?= (int)$r['jumlah'] ?></td>
        <td><?= currency_idr((float)$r['harga_satuan']) ?></td>
        <td><?= currency_idr((float)$r['subtotal']) ?></td>
      </tr>
      <?php endforeach; if(!$items): ?>
      <tr><td colspan="6" class="text-center text-muted">Tidak ada item</td></tr>
      <?php endif; ?>
    </tbody>
    <tfoot><tr><th colspan="5" class="text-end">TOTAL</th><th><?= currency_idr($sum) ?></th></tr></tfoot>
  </table>
  <script>window.print()</script>
</body></html>

Tambahkan tombol “Cetak Ringkasan” di pages/spj/detail.php:
<a class="btn btn-outline-secondary" target="_blank" href="<?= e(BASE_URL) ?>/index.php?page=tpl_spj&id=<?= (int)$spj['id'] ?>">Cetak Ringkasan</a>

(D) Hardening & Utilitas

1. Export CSV (contoh: daftar proposal)
   Route:
   case 'export_proposal_csv': require **DIR**.'/pages/export/proposal_csv.php'; break;

Buat folder pages/export/
pages/export/proposal_csv.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_login(); require_any_role(['admin','manajer_skema','pimpinan']);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="proposal.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['ID','Kode','Judul','Skema','Tahun','Status']);
$sql="SELECT p.id,p.kode,p.judul,s.nama_skema,k.tahun_anggaran,p.status
      FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id JOIN kegiatan k ON k.id=s.kegiatan_id ORDER BY p.id DESC";
foreach($pdo->query($sql) as $r){
  fputcsv($out, [$r['id'],$r['kode'],$r['judul'],$r['nama_skema'],$r['tahun_anggaran'],$r['status']]);
}
fclose($out);
exit;

Tambahkan tombol export di halaman daftar proposal (jika ada), mis. di pages/proposal/index.php:
<a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=export_proposal_csv">Export CSV</a>

2. Pagination sederhana
   Di setiap listing (yang sebelumnya LIMIT 150), gunakan parameter page:
   $page = max(1, (int)($\_GET['p'] ?? 1));
   $per = 25; $off = ($page-1)\*$per;
   // ... tambahkan "LIMIT $per OFFSET $off"

Dan render pager Bootstrap:

<nav><ul class="pagination pagination-sm">
  <?php for($i=1;$i<=$total_pages;$i++): ?>
    <li class="page-item <?= $i===$page?'active':'' ?>">
      <a class="page-link" href="<?= e(BASE_URL) ?>/index.php?page=...&p=<?= $i ?>"> <?= $i ?> </a>
    </li>
  <?php endfor; ?>
</ul></nav>

3. Sanitasi & Keamanan (ringkasan tindakan yang sudah/ditambahkan)
   CSRF token pada semua form aksi-ubah (sudah kita gunakan).

Role check (require_any_role) pada modul sensitif.

Prepared statements (PDO) di semua query input pengguna (sudah konsisten).

Output escaping melalui helper e() (sudah konsisten).

Upload file belum diaktifkan (kita gunakan URL bukti) — bila nanti menambah upload, batasi tipe & ukuran, randomize filename, simpan di luar webroot atau validasi ketat.

Rate limiting opsional (untuk endpoint API) — sementara tidak perlu di prototipe.

Error handling: flash message & transaksi beginTransaction/commit pada operasi multi-step.

Rekomendasi Integrasi di UI yang Sudah Ada
Detail Kontrak (pages/kontrak/view.php) – tambahkan tombol:

<a class="btn btn-outline-secondary" target="_blank" href="<?= e(BASE_URL) ?>/index.php?page=tpl_kontrak&id=<?= (int)$k['id'] ?>">Cetak Kontrak</a>

SPJ Detail – sudah kita tambahkan tombol cetak ringkasan.

Dashboard – sudah siap, tampil otomatis untuk role admin/manajer_skema/pimpinan.

Notifikasi – muncul ikon lonceng beserta badge jumlah yang belum dibaca.
Penutup & Tahap Berikutnya
Pada titik ini prototipe sudah mendukung: pengajuan → seleksi → kontrak & termin → SPJ → monev → luaran → dashboard → notifikasi → template dokumen → export.

Kita lanjut ke pengembangan tahap berikut dengan fokus pada enam area:
Notifikasi lanjutan (template variabel, preferensi pengguna, digest mingguan)

Audit & Activity Log (siapa/apa/kapan + diff ringkas)

Integrasi Anti-Plagiarisme (stub API + jejak hasil per dokumen)

Penyempurnaan Form Pengajuan: RAB dinamis & lampiran

Hak Akses lebih granular (jurusan/prodi scope)

Guard Keuangan lanjutan (rekonsiliasi SPJ vs termin/kontrak & batas otomatis)

1. Notifikasi Lanjutan
   1.1 Patch DDL
   -- preferensi notifikasi per pengguna
   CREATE TABLE IF NOT EXISTS user_pref_notify (
   user_id BIGINT PRIMARY KEY,
   inapp_enabled TINYINT(1) NOT NULL DEFAULT 1,
   email_enabled TINYINT(1) NOT NULL DEFAULT 0,
   digest_enabled TINYINT(1) NOT NULL DEFAULT 0,
   digest_day ENUM('Mon','Tue','Wed','Thu','Fri','Sat','Sun') DEFAULT 'Mon',
   digest_hour TINYINT UNSIGNED DEFAULT 8,
   CONSTRAINT fk_upn_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
   );

-- template notifikasi (untuk in-app & email)
CREATE TABLE IF NOT EXISTS notification_template (
id INT AUTO_INCREMENT PRIMARY KEY,
code VARCHAR(100) UNIQUE, -- misal: PROPOSAL_STATUS_CHANGED
channel ENUM('inapp','email','both') DEFAULT 'both',
subject_tpl VARCHAR(200) NULL, -- untuk email
body_tpl TEXT NOT NULL -- placeholder {{nama}}, {{kode}}, dst.
);

-- arsip digest (opsional)
CREATE TABLE IF NOT EXISTS notification_digest (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
user_id BIGINT NOT NULL,
period_start DATETIME NOT NULL,
period_end DATETIME NOT NULL,
item_count INT NOT NULL,
sent_at DATETIME NULL,
INDEX(user_id, sent_at),
CONSTRAINT fk_nd_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

1.2 Helper: Template Rendering & Preferensi
lib/notify_tpl.php

<?php
require_once __DIR__.'/notify.php';

function tpl_render(string $tpl, array $vars): string {
  return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', function($m) use($vars){
    $k = $m[1]; return htmlspecialchars((string)($vars[$k] ?? ''), ENT_QUOTES, 'UTF-8');
  }, $tpl);
}

function notify_using_template(PDO $pdo, int $user_id, string $tpl_code, array $vars, string $link=null): void {
  // baca preferensi user
  $pref = $pdo->prepare("SELECT inapp_enabled,email_enabled FROM user_pref_notify WHERE user_id=?");
  $pref->execute([$user_id]); $pf = $pref->fetch() ?: ['inapp_enabled'=>1,'email_enabled'=>0];

  $t = $pdo->prepare("SELECT * FROM notification_template WHERE code=?");
  $t->execute([$tpl_code]); $tpl = $t->fetch();
  if (!$tpl) {
    // fallback jika template tidak ada
    $title = $vars['title'] ?? $tpl_code;
    $msg   = $vars['message'] ?? json_encode($vars, JSON_UNESCAPED_UNICODE);
    if ($pf['inapp_enabled']) notify_user($pdo, $user_id, $title, $msg, $link);
    return;
  }

  $subject = $tpl['subject_tpl'] ? tpl_render($tpl['subject_tpl'], $vars) : ($vars['title'] ?? $tpl_code);
  $body    = tpl_render($tpl['body_tpl'], $vars);

  if (in_array($tpl['channel'], ['inapp','both'], true) && (int)$pf['inapp_enabled']===1) {
    notify_user($pdo, $user_id, $subject, $body, $link);
  }
  if (in_array($tpl['channel'], ['email','both'], true) && (int)$pf['email_enabled']===1) {
    // ambil email user
    $u = $pdo->prepare("SELECT email FROM users WHERE id=?"); $u->execute([$user_id]); $email = $u->fetchColumn();
    if ($email) queue_email($pdo, $email, $subject, strip_tags($body."\n\nLink: ".$link));
  }
}


1.3 Halaman Preferensi Notifikasi
Routing:
case 'settings_notify': require __DIR__.'/pages/settings/notify.php'; break;

pages/settings/notify.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/flash.php';
require_login();

$uid = $_SESSION['user']['id'];
$row = $pdo->prepare("SELECT * FROM user_pref_notify WHERE user_id=?");
$row->execute([$uid]); $pref = $row->fetch();

$errors=[];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $inapp  = (int)isset($_POST['inapp_enabled']);
  $email  = (int)isset($_POST['email_enabled']);
  $digest = (int)isset($_POST['digest_enabled']);
  $day    = $_POST['digest_day'] ?? 'Mon';
  $hour   = (int)($_POST['digest_hour'] ?? 8);
  if (!$errors) {
    if ($pref) {
      $pdo->prepare("UPDATE user_pref_notify SET inapp_enabled=?,email_enabled=?,digest_enabled=?,digest_day=?,digest_hour=? WHERE user_id=?")
          ->execute([$inapp,$email,$digest,$day,$hour,$uid]);
    } else {
      $pdo->prepare("INSERT INTO user_pref_notify (user_id,inapp_enabled,email_enabled,digest_enabled,digest_day,digest_hour) VALUES (?,?,?,?,?,?)")
          ->execute([$uid,$inapp,$email,$digest,$day,$hour]);
    }
    flash_set('app','Preferensi disimpan','success'); header('Location: '.BASE_URL.'/index.php?page=settings_notify'); exit;
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Preferensi Notifikasi</h6></div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="inapp_enabled" id="a" <?= ($pref['inapp_enabled'] ?? 1)?'checked':'' ?>><label class="form-check-label" for="a">In-App</label></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="email_enabled" id="b" <?= ($pref['email_enabled'] ?? 0)?'checked':'' ?>><label class="form-check-label" for="b">Email</label></div>
      <div class="form-check"><input class="form-check-input" type="checkbox" name="digest_enabled" id="c" <?= ($pref['digest_enabled'] ?? 0)?'checked':'' ?>><label class="form-check-label" for="c">Ringkasan Mingguan</label></div>
      <div class="row g-2 mt-2">
        <div class="col-md-4">
          <label class="form-label">Hari Digest</label>
          <select name="digest_day" class="form-select">
            <?php foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
              <option value="<?= $d ?>" <?= (($pref['digest_day']??'Mon')===$d)?'selected':'' ?>><?= $d ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Jam</label>
          <input type="number" class="form-control" name="digest_hour" min="0" max="23" value="<?= e((string)($pref['digest_hour'] ?? 8)) ?>">
        </div>
      </div>
      <button class="btn btn-primary mt-3">Simpan</button>
    </form>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

1.4 Digest Mingguan (stub)
tools/notify_digest_stub.php

<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../lib/notify.php';

$now = new DateTimeImmutable('now');
$day = $now->format('D'); $hour = (int)$now->format('G');

// ambil user yang jadwal digest-nya sekarang
$q = $pdo->prepare("SELECT user_id FROM user_pref_notify WHERE digest_enabled=1 AND digest_day=? AND digest_hour=?");
$q->execute([$day,$hour]); $users = $q->fetchAll(PDO::FETCH_COLUMN);

foreach($users as $uid){
  // kumpulkan notifikasi belum dibaca 7 hari terakhir
  $rows = $pdo->prepare("SELECT * FROM notification WHERE user_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) ORDER BY id DESC");
  $rows->execute([$uid]); $items = $rows->fetchAll();
  if (!$items) continue;

  $body = "Ringkasan notifikasi 7 hari terakhir:\n\n";
  foreach($items as $n){ $body .= "- ".$n['title']." | ".substr($n['created_at'],0,16)."\n"; }
  $pdo->prepare("INSERT INTO email_outbox (to_email,subject,body) SELECT email, '[PPM] Digest Mingguan', ? FROM users WHERE id=?")
      ->execute([$body,$uid]);

  $pdo->prepare("INSERT INTO notification_digest (user_id, period_start, period_end, item_count, sent_at) VALUES (?,?,?,?,NOW())")
      ->execute([$uid, date('Y-m-d H:i:s', strtotime('-7 days')), date('Y-m-d H:i:s'), count($items)]);
}
echo "OK\n";


2) Audit & Activity Log
2.1 Patch DDL
CREATE TABLE IF NOT EXISTS audit_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  occured_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  user_id BIGINT NULL,
  action VARCHAR(120) NOT NULL,   -- e.g. proposal.update_status
  target_table VARCHAR(64) NULL,
  target_id BIGINT NULL,
  before_data JSON NULL,
  after_data JSON NULL,
  ip_addr VARCHAR(64) NULL,
  ua VARCHAR(255) NULL,
  INDEX (action, target_table, target_id),
  INDEX (occured_at)
);


2.2 Helper Audit
lib/audit.php
<?php
function audit_log(PDO $pdo, string $action, string $table=null, $id=null, $before=null, $after=null): void {
  $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, target_table, target_id, before_data, after_data, ip_addr, ua)
    VALUES (?,?,?,?,?,?,?,?)");
  $stmt->execute([
    $_SESSION['user']['id'] ?? null,
    $action,
    $table,
    $id,
    $before ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
    $after  ? json_encode($after, JSON_UNESCAPED_UNICODE)  : null,
    $_SERVER['REMOTE_ADDR'] ?? null,
    substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
  ]);
}


2.3 Sisipkan di aksi penting (contoh)
Verifikasi Administrasi (adm_do.php): sebelum commit:


require_once __DIR__.'/../../lib/audit.php';
$before = $pdo->query("SELECT status FROM proposal WHERE id=".$id)->fetch(PDO::FETCH_ASSOC);
audit_log($pdo,'proposal.update_status','proposal',$id,$before,['status'=>$map[$act]['status']]);

Penugasan Reviewer, Penilaian, Finalisasi, Kontrak/Termin/SPJ: panggilan serupa, mencatat perubahan.




3) Anti-Plagiarisme (Stub API)
3.1 Patch DDL
CREATE TABLE IF NOT EXISTS plagiarism_check (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  proposal_id BIGINT NOT NULL,
  source ENUM('proposal','laporan_kemajuan','laporan_akhir') NOT NULL DEFAULT 'proposal',
  file_url VARCHAR(255) NULL,      -- kita pakai URL dokumen
  similarity DECIMAL(5,2) NULL,    -- persentase
  report_url VARCHAR(255) NULL,
  status ENUM('queued','done','failed') DEFAULT 'queued',
  checked_at DATETIME NULL,
  created_by BIGINT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_plag_proposal FOREIGN KEY (proposal_id) REFERENCES proposal(id) ON DELETE CASCADE
);


3.2 Route & Halaman
case 'plag_check':  require __DIR__.'/pages/plagiarism/check.php'; break;
case 'plag_list':   require __DIR__.'/pages/plagiarism/list.php'; break;

pages/plagiarism/check.php (stub penilaian — deterministik dari hash judul)
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';

require_login(); require_any_role(['admin','manajer_skema','verifikator','reviewer']);

$pid=(int)($_GET['proposal_id'] ?? 0);
$p=$pdo->prepare("SELECT id,kode,judul FROM proposal WHERE id=?"); $p->execute([$pid]); $prop=$p->fetch();
if(!$prop){ flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=proposal_index'); }

$errors=[];
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $src = $_POST['source'] ?? 'proposal';
  $url = trim($_POST['file_url'] ?? '');
  if (!in_array($src,['proposal','laporan_kemajuan','laporan_akhir'],true)) $errors[]='Sumber tidak valid.';
  if ($url==='') $errors[]='URL dokumen wajib.';
  if (!$errors) {
    // STUB: hitung similarity dari hash judul + waktu (deterministik ringan)
    $seed = crc32($prop['judul'].$url)%51 + 20; // 20..70
    $sim  = (float)$seed;
    $pdo->prepare("INSERT INTO plagiarism_check (proposal_id,source,file_url,similarity,report_url,status,checked_at,created_by)
                   VALUES (?,?,?,?,?,'done',NOW(),?)")
        ->execute([$pid,$src,$url,$sim,'#',$_SESSION['user']['id']]);
    flash_set('app','Cek plagiarisme selesai (stub): similarity '.$sim.'%','success');
    redirect('index.php?page=plag_list&proposal_id='.$pid);
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Cek Plagiarisme — <?= e($prop['kode']) ?></h6></div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <form class="row g-3 align-items-end" method="post">
      <?= csrf_field() ?>
      <div class="col-md-4">
        <label class="form-label">Sumber Dokumen</label>
        <select name="source" class="form-select">
          <option value="proposal">Proposal</option>
          <option value="laporan_kemajuan">Laporan Kemajuan</option>
          <option value="laporan_akhir">Laporan Akhir</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">URL Dokumen</label>
        <input name="file_url" class="form-control" placeholder="tautan ke dokumen Google Drive/dll">
      </div>
      <div class="col-md-2">
        <button class="btn btn-primary">Cek</button>
      </div>
    </form>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/plagiarism/list.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';

require_login();

$pid=(int)($_GET['proposal_id'] ?? 0);
$stmt=$pdo->prepare("SELECT pc.*, p.kode FROM plagiarism_check pc JOIN proposal p ON p.id=pc.proposal_id WHERE pc.proposal_id=? ORDER BY pc.id DESC");
$stmt->execute([$pid]); $rows=$stmt->fetchAll();

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <h6 class="mb-0">Hasil Cek Plagiarisme</h6>
    <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=plag_check&proposal_id=<?= (int)$pid ?>">Cek Baru</a>
  </div>
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Sumber</th><th>Similarity</th><th>Dokumen</th><th>Status</th><th>Waktu</th></tr></thead>
        <tbody>
          <?php foreach($rows as $i=>$r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><?= e($r['source']) ?></td>
            <td class="<?= (float)$r['similarity']>=40?'text-danger fw-semibold':'' ?>"><?= (float)$r['similarity'] ?>%</td>
            <td><?= $r['file_url']?'<a target="_blank" href="'.e($r['file_url']).'">Buka</a>':'-' ?></td>
            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
            <td><?= e($r['checked_at']) ?></td>
          </tr>
          <?php endforeach; if(!$rows): ?>
            <tr><td colspan="6" class="text-muted">Belum ada hasil</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

Tambahkan tombol pada proposal_view: “Cek Plagiarisme” (link ke index.php?page=plag_list&proposal_id=...).

4. Form Pengajuan: RAB Dinamis & Lampiran
   4.1 Patch DDL
   -- RAB item per proposal
   CREATE TABLE IF NOT EXISTS proposal_rab_item (
   id BIGINT AUTO_INCREMENT PRIMARY KEY,
   proposal_id BIGINT NOT NULL,
   kategori ENUM('honor','bahan','perjalanan','jasa','lainnya') NOT NULL DEFAULT 'lainnya',
   uraian VARCHAR(255) NOT NULL,
   jumlah INT NOT NULL DEFAULT 1,
   harga_satuan DECIMAL(18,2) NOT NULL DEFAULT 0,
   subtotal DECIMAL(18,2) GENERATED ALWAYS AS (jumlah\*harga_satuan) STORED,
   created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
   CONSTRAINT fk_prab_proposal FOREIGN KEY (proposal_id) REFERENCES proposal(id) ON DELETE CASCADE
   );

-- Lampiran (upload ringan atau URL)
CREATE TABLE IF NOT EXISTS proposal_file (
id BIGINT AUTO_INCREMENT PRIMARY KEY,
proposal_id BIGINT NOT NULL,
jenis ENUM('surat_pernyataan','biodata','surat_mitra','dokumen_lain') NOT NULL DEFAULT 'dokumen_lain',
file_url VARCHAR(255) NULL,
file_path VARCHAR(255) NULL, -- untuk upload lokal
keterangan VARCHAR(255) NULL,
uploaded_by BIGINT,
uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
CONSTRAINT fk_pfile_proposal FOREIGN KEY (proposal_id) REFERENCES proposal(id) ON DELETE CASCADE
);

4.2 Konfigurasi Upload (opsional, XAMPP)
config/config.php (tambahkan):
define('UPLOAD_DIR', **DIR**.'/../uploads'); // pastikan folder tersedia & writable
define('MAX_UPLOAD_SIZE', 5 _ 1024 _ 1024); // 5 MB
$ALLOWED_EXT = ['pdf','jpg','jpeg','png','doc','docx'];

Keamanan: di /uploads tambahkan .htaccess untuk mencegah eksekusi PHP (php_flag engine off atau disallow handler).

4.3 Manajemen RAB
Routing:
case 'proposal_rab': require **DIR**.'/pages/proposal/rab.php'; break;

pages/proposal/rab.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/helpers.php';

require_login();

$pid=(int)($_GET['id'] ?? 0);
$p=$pdo->prepare("SELECT id,kode,judul,status FROM proposal WHERE id=?"); $p->execute([$pid]); $prop=$p->fetch();
if(!$prop){ flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=proposal_index'); }

$mine = (int)$pdo->query("SELECT dosen_ketua_id FROM proposal WHERE id=".$pid)->fetchColumn() === (int)$_SESSION['user']['id'];
if (!has_role('admin','manajer_skema','verifikator') && !$mine) { require __DIR__.'/../error/403.php'; exit; }
$writable = in_array($prop['status'], ['draft','revisi','submitted'], true);

$rows=$pdo->prepare("SELECT * FROM proposal_rab_item WHERE proposal_id=? ORDER BY id");
$rows->execute([$pid]); $rab=$rows->fetchAll();

$sum = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=?");
$sum->execute([$pid]); $total = (float)$sum->fetchColumn();

$errors=[];
if (is_post() && $writable) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $act = $_POST['action'] ?? '';
  if ($act==='add') {
    $kat = $_POST['kategori'] ?? 'lainnya';
    $ura = trim($_POST['uraian'] ?? '');
    $jml = (int)($_POST['jumlah'] ?? 1);
    $harga = (float)($_POST['harga_satuan'] ?? 0);
    if ($ura==='') $errors[]='Uraian wajib.';
    if ($jml<=0 || $harga<0) $errors[]='Jumlah/Harga tidak valid.';
    if (!$errors) {
      $pdo->prepare("INSERT INTO proposal_rab_item (proposal_id,kategori,uraian,jumlah,harga_satuan) VALUES (?,?,?,?,?)")
          ->execute([$pid,$kat,$ura,$jml,$harga]);
      flash_set('app','Item RAB ditambahkan','success'); header('Location: '.BASE_URL.'/index.php?page=proposal_rab&id='.$pid); exit;
    }
  } elseif ($act==='del') {
    $iid=(int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM proposal_rab_item WHERE id=? AND proposal_id=?")->execute([$iid,$pid]);
    flash_set('app','Item RAB dihapus','success'); header('Location: '.BASE_URL.'/index.php?page=proposal_rab&id='.$pid); exit;
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">RAB — <?= e($prop['kode']) ?></h6></div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <?php if ($writable): ?>
    <form class="row g-2 align-items-end mb-3" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="col-md-2"><label class="form-label">Kategori</label>
        <select class="form-select" name="kategori">
          <?php foreach(['honor','bahan','perjalanan','jasa','lainnya'] as $k) echo '<option value="'.$k.'">'.$k.'</option>'; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label">Uraian</label><input name="uraian" class="form-control" required></div>
      <div class="col-md-2"><label class="form-label">Jumlah</label><input name="jumlah" type="number" min="1" class="form-control" value="1"></div>
      <div class="col-md-2"><label class="form-label">Harga Satuan</label><input name="harga_satuan" type="number" min="0" step="1000" class="form-control" value="0"></div>
      <div class="col-md-2"><button class="btn btn-primary">Tambah</button></div>
    </form>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Kategori</th><th>Uraian</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th><th></th></tr></thead>
        <tbody>
          <?php $i=1; foreach($rab as $r): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><?= e($r['kategori']) ?></td>
            <td class="text-truncate" style="max-width:420px"><?= e($r['uraian']) ?></td>
            <td><?= (int)$r['jumlah'] ?></td>
            <td><?= currency_idr((float)$r['harga_satuan']) ?></td>
            <td class="fw-semibold"><?= currency_idr((float)$r['subtotal']) ?></td>
            <td>
              <?php if ($writable): ?>
              <form method="post" class="d-inline" onsubmit="return confirm('Hapus item?')">
                <?= csrf_field() ?><input type="hidden" name="action" value="del"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Hapus</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; if(!$rab): ?><tr><td colspan="7" class="text-muted">Belum ada item</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><th colspan="5" class="text-end">TOTAL</th><th><?= currency_idr($total) ?></th><th></th></tr></tfoot>
      </table>
    </div>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

4.4 Lampiran (upload/URL)
Routing:
case 'proposal_files': require **DIR**.'/pages/proposal/files.php'; break;

pages/proposal/files.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/helpers.php';

require_login();

$pid=(int)($_GET['id'] ?? 0);
$prop=$pdo->prepare("SELECT id,kode,judul,status,dosen_ketua_id FROM proposal WHERE id=?"); $prop->execute([$pid]); $p=$prop->fetch();
if(!$p){ flash_set('app','Proposal tidak ditemukan','warning'); redirect('index.php?page=proposal_index'); }
$mine = (int)$p['dosen_ketua_id']===(int)$_SESSION['user']['id'];
if (!has_role('admin','manajer_skema','verifikator') && !$mine) { require __DIR__.'/../error/403.php'; exit; }
$writable = in_array($p['status'], ['draft','revisi','submitted'], true);

$files=$pdo->prepare("SELECT * FROM proposal_file WHERE proposal_id=? ORDER BY id DESC"); $files->execute([$pid]); $rows=$files->fetchAll();

$errors=[];
if (is_post() && $writable) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $jenis = $_POST['jenis'] ?? 'dokumen_lain';
  $ket   = trim($_POST['keterangan'] ?? '');
  $url   = trim($_POST['file_url'] ?? '');
  $path  = null;

  if (isset($_FILES['file']) && $_FILES['file']['error']===UPLOAD_ERR_OK) {
    $tmp = $_FILES['file']['tmp_name'];
    $name = $_FILES['file']['name'];
    $size = $_FILES['file']['size'];
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    global $ALLOWED_EXT;
    if ($size>MAX_UPLOAD_SIZE) $errors[]='File terlalu besar.';
    if (!in_array($ext, $ALLOWED_EXT ?? ['pdf','jpg','jpeg','png','doc','docx'], true)) $errors[]='Ekstensi tidak diizinkan.';
    if (!$errors) {
      if (!is_dir(UPLOAD_DIR)) @mkdir(UPLOAD_DIR,0775,true);
      $fname = 'prop_'.$pid.'_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
      $dest = rtrim(UPLOAD_DIR,'/').'/'.$fname;
      move_uploaded_file($tmp,$dest);
      $path = 'uploads/'.$fname; // path relatif untuk diakses
    }
  }

  if (!$url && !$path) $errors[]='Isi URL atau upload file.';
  if (!$errors) {
    $pdo->prepare("INSERT INTO proposal_file (proposal_id,jenis,file_url,file_path,keterangan,uploaded_by) VALUES (?,?,?,?,?,?)")
        ->execute([$pid,$jenis,$url?:null,$path?:null,$ket,$_SESSION['user']['id']]);
    flash_set('app','Lampiran ditambahkan','success'); header('Location: '.BASE_URL.'/index.php?page=proposal_files&id='.$pid); exit;
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">Lampiran — <?= e($p['kode']) ?></h6></div>
  <div class="card-body">
    <?php if($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <?php if ($writable): ?>
    <form class="row g-2 mb-3" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="col-md-3">
        <label class="form-label">Jenis</label>
        <select name="jenis" class="form-select">
          <?php foreach(['surat_pernyataan','biodata','surat_mitra','dokumen_lain'] as $j) echo '<option value="'.$j.'">'.$j.'</option>'; ?>
        </select>
      </div>
      <div class="col-md-5"><label class="form-label">URL (opsional)</label><input name="file_url" class="form-control" placeholder="tautan file"></div>
      <div class="col-md-4"><label class="form-label">Upload (opsional)</label><input type="file" name="file" class="form-control"></div>
      <div class="col-12"><label class="form-label">Keterangan</label><input name="keterangan" class="form-control"></div>
      <div class="col-12"><button class="btn btn-primary mt-2">Tambah</button></div>
    </form>
    <?php endif; ?>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>#</th><th>Jenis</th><th>URL</th><th>File</th><th>Keterangan</th><th>Waktu</th></tr></thead>
        <tbody>
          <?php foreach($rows as $i=>$r): ?>
            <tr>
              <td><?= $i+1 ?></td><td><?= e($r['jenis']) ?></td>
              <td><?= $r['file_url']?'<a target="_blank" href="'.e($r['file_url']).'">Buka</a>':'-' ?></td>
              <td><?= $r['file_path']?'<a target="_blank" href="'.e(BASE_URL.'/'.$r['file_path']).'">Unduh</a>':'-' ?></td>
              <td><?= e($r['keterangan'] ?? '') ?></td>
              <td><?= e($r['uploaded_at']) ?></td>
            </tr>
          <?php endforeach; if(!$rows): ?><tr><td colspan="6" class="text-muted">Belum ada lampiran</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

Tambahkan tombol pada detail proposal: “RAB” (proposal_rab) dan “Lampiran” (proposal_files).

5. Hak Akses Granular (Jurusan/Prodi Scope)
   5.1 Patch DDL
   CREATE TABLE IF NOT EXISTS jurusan (
   id INT AUTO_INCREMENT PRIMARY KEY,
   nama VARCHAR(120) NOT NULL UNIQUE
   );
   CREATE TABLE IF NOT EXISTS prodi (
   id INT AUTO_INCREMENT PRIMARY KEY,
   jurusan_id INT NOT NULL,
   nama VARCHAR(120) NOT NULL,
   UNIQUE KEY uq_prodi (jurusan_id, nama),
   CONSTRAINT fk_prodi_jurusan FOREIGN KEY (jurusan_id) REFERENCES jurusan(id) ON DELETE CASCADE
   );

-- asosiasi user & proposal
ALTER TABLE users ADD COLUMN IF NOT EXISTS prodi_id INT NULL, ADD CONSTRAINT fk_user_prodi FOREIGN KEY (prodi_id) REFERENCES prodi(id);
ALTER TABLE proposal ADD COLUMN IF NOT EXISTS prodi_id INT NULL, ADD CONSTRAINT fk_prop_prodi FOREIGN KEY (prodi_id) REFERENCES prodi(id);

5.2 Helper Scope
lib/scope.php

<?php
function user_scope_clause(PDO $pdo, string $table_alias_proposal='p'): array {
  // Admin/manajer/verifikator/pimpinan melihat semua
  if (has_role('admin','manajer_skema','verifikator','pimpinan')) return ['clause'=>'1=1','params'=>[]];
  // Reviewer melihat penugasan yang terkait (sudah di-filter di modul review)
  // Dosen: hanya proposal miliknya atau satu prodi
  $uid = $_SESSION['user']['id'];
  $prodi = $pdo->prepare("SELECT prodi_id FROM users WHERE id=?"); $prodi->execute([$uid]); $pid = (int)$prodi->fetchColumn();
  if ($pid>0) {
    return ['clause'=>"$table_alias_proposal.prodi_id=:sp_prodi OR $table_alias_proposal.dosen_ketua_id=:sp_user",
            'params'=>[':sp_prodi'=>$pid, ':sp_user'=>$uid]];
  }
  return ['clause'=>"$table_alias_proposal.dosen_ketua_id=:sp_user", 'params'=>[':sp_user'=>$uid]];
}

Gunakan pada query daftar proposal/dll:
require_once __DIR__.'/../../lib/scope.php';
$sc = user_scope_clause($pdo,'p');
$sql = "SELECT ... FROM proposal p WHERE ".$sc['clause']." ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql); $stmt->execute($sc['params']); $rows=$stmt->fetchAll();



6) Guard Keuangan Lanjutan
6.1 View Rekonsiliasi
CREATE OR REPLACE VIEW vw_keu_kontrak AS
SELECT
  k.id AS kontrak_id,
  k.nilai_kontrak,
  COALESCE(SUM(CASE WHEN t.status='dicairkan' THEN t.nilai ELSE 0 END),0) AS total_dicairkan,
  COALESCE( (SELECT SUM(si.subtotal) FROM spj s JOIN spj_item si ON si.spj_id=s.id WHERE s.kontrak_id=k.id AND s.status IN ('diajukan','valid')), 0) AS total_spj
FROM kontrak k
LEFT JOIN kontrak_termin t ON t.kontrak_id=k.id
GROUP BY k.id;


6.2 Validasi SPJ terhadap Plafon Kontrak & Termin
Di pages/spj/detail.php saat menambah item/submit, tambahkan cek:


// setelah hitung total $sum (total item saat ini + item baru)
$kon = $pdo->prepare("SELECT nilai_kontrak FROM kontrak WHERE id=?");
$kon->execute([$spj['kontrak_id']]); $nilai_kontrak = (float)$kon->fetchColumn();
$agg = $pdo->prepare("SELECT total_spj FROM vw_keu_kontrak WHERE kontrak_id=?");
$agg->execute([$spj['kontrak_id']]); $tercatat = (float)$agg->fetchColumn();

// Jika menambah item baru:
$calon_total = $tercatat + (float)($_POST['jumlah']??0) * (float)($_POST['harga_satuan']??0);
if ($calon_total > $nilai_kontrak + 1) {
  $errors[] = 'Total SPJ melebihi nilai kontrak.';
}

Opsional: jika SPJ diikat ke termin tertentu (spj.termin_id diisi), batasi akumulasi SPJ per termin ≤ nilai termin:


if ((int)$spj['termin_id']>0) {
  $ter = $pdo->prepare("SELECT nilai FROM kontrak_termin WHERE id=?");
  $ter->execute([$spj['termin_id']]); $nilai_termin = (float)$ter->fetchColumn();

  $sumTermin = $pdo->prepare("
    SELECT COALESCE(SUM(si.subtotal),0)
    FROM spj s JOIN spj_item si ON si.spj_id=s.id
    WHERE s.kontrak_id=? AND s.termin_id=? AND s.id<>?
  ");
  $sumTermin->execute([$spj['kontrak_id'],$spj['termin_id'],$spj['id']]);
  $existingTermin = (float)$sumTermin->fetchColumn();

  $calonTermin = $existingTermin + (float)($_POST['jumlah']??0) * (float)($_POST['harga_satuan']??0);
  if ($calonTermin > $nilai_termin + 1) {
    $errors[] = 'Total SPJ pada termin ini melebihi nilai termin.';
  }
}


6.3 Urutan Pencairan Termin
Di termin_cair.php, sebelum memanggil sp_cair_termin, validasi:


$cek = $pdo->prepare("SELECT kontrak_id, termin_no FROM kontrak_termin WHERE id=?");
$cek->execute([$id]); $row=$cek->fetch();
$prev = $pdo->prepare("SELECT COUNT(*) FROM kontrak_termin WHERE kontrak_id=? AND termin_no < ? AND status <> 'dicairkan'");
$prev->execute([$row['kontrak_id'], $row['termin_no']]); $belum = (int)$prev->fetchColumn();
if ($belum>0) { flash_set('app','Termin sebelumnya belum dicairkan.','warning'); redirect('index.php?page=kontrak_view&id='.(int)$row['kontrak_id']); exit; }



Integrasi Ringan Ke UI yang Sudah Ada
Navbar: tambahkan menu Pengaturan → Notifikasi (route settings_notify).


Detail Proposal: tombol RAB, Lampiran, Cek Plagiarisme.


Halaman Seleksi/Keuangan: sisipkan audit_log() pada titik ubah status/pencairan/validasi untuk jejak lengkap.


Guard: pesan error ramah pengguna saat melampaui batas SPJ/termin, tanpa mengungkap detail internal.


Rekomendasi Uji Coba (Prototipe)
Set beberapa template notifikasi:


INSERT IGNORE INTO notification_template (code,channel,subject_tpl,body_tpl) VALUES
('PROPOSAL_STATUS_CHANGED','both','[PPM] Status {{kode}} -> {{status}}','Status proposal {{kode}} berubah menjadi {{status}} oleh {{petugas}}.'),
('REVIEW_ASSIGNED','both','[PPM] Tugas review: {{kode}}','Anda ditugaskan mereview {{kode}} — {{judul}}.');

Atur preferensi untuk minimal 2 user (dosen & reviewer).


Cek audit_log setelah melakukan aksi verifikasi, penugasan, pencairan, validasi SPJ.


Tambahkan RAB beberapa item dan lampiran (upload & URL).


Jalankan stub digest (tools/notify_digest_stub.php) untuk menghasilkan email outbox.


Uji guard keuangan dengan menambah SPJ melebihi kontrak/termin — pastikan tertolak.

penyematan notifikasi & audit di titik-titik kritis, penyempurnaan halaman proposal (aksi cepat: RAB, Lampiran, Plagiarisme), serta dashboard keuangan per prodi/kontrak. Gaya patch “drop-in” agar Anda bisa langsung salin-tempel.

Pendahuluan
Tujuan lanjutan:
Menyisipkan notifikasi berbasis template dan audit log pada aksi penting (verifikasi administrasi, penugasan & penilaian reviewer, pleno final, pembuatan kontrak, pencairan termin, SPJ ajukan/validasi, unggah laporan monev, verifikasi luaran).


Melengkapi UI Proposal dengan tombol cepat (RAB, Lampiran, Cek Plagiarisme) dan ringkasan status.


Menambah Dashboard Keuangan per Prodi dan per Kontrak (rekonsiliasi: nilai kontrak vs termin dicairkan vs SPJ).


Catatan: kode memanggil helper yang sudah kita definisikan (notify_tpl.php, notify.php, audit.php). Jika ada modul yang belum Anda miliki (misal file seleksi/review), patch di bawah menyediakan versi minimalnya.


A. Penyematan Notifikasi + Audit di Titik Kritis
A.1 Verifikasi Administrasi (Admin P3M)
File: pages/seleksi/adm_do.php (buat jika belum ada)
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/notify_tpl.php';
require_once __DIR__.'/../../lib/audit.php';
require_login(); require_any_role(['admin','verifikator','manajer_skema']);

$id = (int)($_GET['id'] ?? 0);
$act = $_GET['act'] ?? 'lulus'; // lulus / tolak / perbaikan
$map = [
  'lulus'     => ['status'=>'adm_lulus','note'=>'Lulus verifikasi administrasi'],
  'tolak'     => ['status'=>'adm_tolak','note'=>'Tidak lulus administrasi'],
  'perbaikan' => ['status'=>'adm_perbaikan','note'=>'Perlu perbaikan dokumen']
];

if (!isset($map[$act])) { flash_set('app','Aksi tidak dikenal','warning'); header('Location: '.BASE_URL.'/index.php?page=proposal_index'); exit; }
if (!csrf_verify($_GET['csrf_token'] ?? '')) { flash_set('app','CSRF tidak valid','danger'); header('Location: '.BASE_URL.'/index.php?page=proposal_index'); exit; }

try {
  $pdo->beginTransaction();
  $before = $pdo->query("SELECT id,kode,judul,status,dosen_ketua_id FROM proposal WHERE id=".$id)->fetch(PDO::FETCH_ASSOC);
  if (!$before) throw new RuntimeException('Proposal tidak ditemukan');

  $st = $pdo->prepare("UPDATE proposal SET status=?, updated_at=NOW(), updated_by=? WHERE id=?");
  $st->execute([$map[$act]['status'], $_SESSION['user']['id'], $id]);
  $pdo->prepare("INSERT INTO proposal_status_log (proposal_id,status,noted_by,reason) VALUES (?,?,?,?)")
      ->execute([$id,$map[$act]['status'],$_SESSION['user']['id'],$map[$act]['note']]);

  // AUDIT
  audit_log($pdo,'proposal.update_status','proposal',$id,['status'=>$before['status']],['status'=>$map[$act]['status']]);

  // NOTIFY (ketua)
  $u = $pdo->prepare("SELECT u.id, u.email, u.nama_lengkap FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id WHERE p.id=?");
  $u->execute([$id]); $ketua=$u->fetch();
  notify_using_template($pdo, (int)$ketua['id'], 'PROPOSAL_STATUS_CHANGED', [
    'kode'=>$before['kode'], 'status'=>$map[$act]['status'], 'petugas'=>$_SESSION['user']['nama_lengkap'] ?? 'System'
  ], BASE_URL."/index.php?page=proposal_view&id=".$id);

  $pdo->commit();
  flash_set('app','Status administrasi diperbarui','success');
} catch(Throwable $e){
  $pdo->rollBack();
  flash_set('app','Gagal: '.$e->getMessage(),'danger');
}
header('Location: '.BASE_URL.'/index.php?page=proposal_view&id='.$id);

Tambahkan tombol pada halaman daftar/detail proposal untuk memicu adm_do.php (dengan csrf_token).

A.2 Penugasan Reviewer
File: pages/seleksi/rev_assign.php (buat versi minimal bila belum ada)
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/notify_tpl.php';
require_once __DIR__.'/../../lib/audit.php';
require_login(); require_any_role(['admin','manajer_skema','verifikator']);

$pid = (int)($_GET['proposal_id'] ?? 0);
$rid = (int)($_POST['reviewer_id'] ?? 0);
if (is_post()) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) { flash_set('app','CSRF tidak valid','danger'); redirect('index.php?page=proposal_view&id='.$pid); }
  try{
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO review_penugasan (proposal_id, reviewer_id, assigned_at, assigned_by) VALUES (?,?,NOW(),?)")
        ->execute([$pid,$rid,$_SESSION['user']['id']]);
    audit_log($pdo,'review.assign','review_penugasan', $pdo->lastInsertId(), null, ['proposal_id'=>$pid,'reviewer_id'=>$rid]);

    // notify reviewer & ketua
    $prop = $pdo->prepare("SELECT kode,judul,dosen_ketua_id FROM proposal WHERE id=?"); $prop->execute([$pid]); $p=$prop->fetch();
    notify_using_template($pdo, $rid, 'REVIEW_ASSIGNED', ['kode'=>$p['kode'],'judul'=>$p['judul']], BASE_URL."/index.php?page=rev_nilai&proposal_id=".$pid);
    notify_using_template($pdo, (int)$p['dosen_ketua_id'], 'REVIEW_ASSIGNED', ['kode'=>$p['kode'],'judul'=>$p['judul']], BASE_URL."/index.php?page=proposal_view&id=".$pid);

    $pdo->commit(); flash_set('app','Reviewer ditugaskan','success');
  }catch(Throwable $e){ $pdo->rollBack(); flash_set('app','Gagal: '.$e->getMessage(),'danger'); }
  redirect('index.php?page=proposal_view&id='.$pid);
}

// (opsi) tampilan form assign sederhana jika GET
require_once __DIR__.'/../../partials/header.php';
require_once __DIR__.'/../../partials/navbar.php';
$rv = $pdo->query("SELECT id,nama_lengkap FROM users WHERE FIND_IN_SET('reviewer', roles)")->fetchAll();
?>
<div class="card shadow-sm"><div class="card-body">
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="proposal_id" value="<?= (int)$pid ?>">
    <div class="row g-2 align-items-end">
      <div class="col-md-6"><label class="form-label">Reviewer</label>
        <select class="form-select" name="reviewer_id"><?php foreach($rv as $r) echo '<option value="'.$r['id'].'">'.e($r['nama_lengkap']).'</option>'; ?></select>
      </div>
      <div class="col-md-2"><button class="btn btn-primary">Assign</button></div>
    </div>
  </form>
</div></div>
<?php require_once __DIR__.'/../../partials/footer.php'; ?>

A.3 Penilaian Reviewer
File: pages/seleksi/rev_nilai.php (ringkas, menyimpan skor & komentar)

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/audit.php';
require_login(); require_any_role(['reviewer','admin','verifikator']);

$pid=(int)($_GET['proposal_id'] ?? 0);
$mine=$pdo->prepare("SELECT COUNT(*) FROM review_penugasan WHERE proposal_id=? AND reviewer_id=?");
$mine->execute([$pid,$_SESSION['user']['id']]); if (!$mine->fetchColumn() && !has_role('admin','verifikator')){ require __DIR__.'/../error/403.php'; exit; }

if (is_post()){
  if (!csrf_verify($_POST['csrf_token'] ?? '')) { flash_set('app','CSRF tidak valid','danger'); redirect('index.php?page=rev_nilai&proposal_id='.$pid); }
  $skor = (float)($_POST['skor_total'] ?? 0);
  $kom  = trim($_POST['komentar'] ?? '');
  try{
    $pdo->beginTransaction();
    // upsert
    $stmt=$pdo->prepare("INSERT INTO review_nilai (proposal_id, reviewer_id, skor_total, komentar, updated_at)
                         VALUES (?,?,?,?,NOW())
                         ON DUPLICATE KEY UPDATE skor_total=VALUES(skor_total), komentar=VALUES(komentar), updated_at=NOW()");
    $stmt->execute([$pid,$_SESSION['user']['id'],$skor,$kom]);
    audit_log($pdo,'review.submit_score','review_nilai',$pid,null,['skor_total'=>$skor]);

    flash_set('app','Penilaian tersimpan','success'); $pdo->commit();
  }catch(Throwable $e){ $pdo->rollBack(); flash_set('app','Gagal: '.$e->getMessage(),'danger'); }
  redirect('index.php?page=proposal_view&id='.$pid);
}

require_once __DIR__.'/../../partials/header.php';
require_once __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm"><div class="card-body">
  <form method="post">
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-md-3"><label class="form-label">Skor Total</label><input type="number" min="0" max="100" step="0.1" name="skor_total" class="form-control" required></div>
      <div class="col-12"><label class="form-label">Komentar</label><textarea name="komentar" class="form-control" rows="4"></textarea></div>
    </div>
    <button class="btn btn-primary mt-3">Simpan</button>
  </form>
</div></div>
<?php require_once __DIR__.'/../../partials/footer.php'; ?>

A.4 Finalisasi Pleno (Keputusan Akhir)
File: pages/seleksi/pleno_final.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/notify_tpl.php';
require_once __DIR__.'/../../lib/audit.php';
require_login(); require_any_role(['admin','manajer_skema','pimpinan']);

$pid=(int)($_GET['id'] ?? 0);
if (is_post()){
  if (!csrf_verify($_POST['csrf_token'] ?? '')) { flash_set('app','CSRF tidak valid','danger'); redirect('index.php?page=proposal_view&id='.$pid); }
  $dec=$_POST['keputusan'] ?? 'diterima'; // diterima/ditolak/revisi
  $alasan=trim($_POST['alasan'] ?? '');
  try{
    $pdo->beginTransaction();
    $before=$pdo->query("SELECT id,kode,judul,status,dosen_ketua_id FROM proposal WHERE id=".$pid)->fetch(PDO::FETCH_ASSOC);
    $pdo->prepare("UPDATE proposal SET status=?, updated_by=?, updated_at=NOW() WHERE id=?")
        ->execute([$dec,$_SESSION['user']['id'],$pid]);
    $pdo->prepare("INSERT INTO proposal_status_log (proposal_id,status,noted_by,reason) VALUES (?,?,?,?)")
        ->execute([$pid,$dec,$_SESSION['user']['id'],$alasan]);

    audit_log($pdo,'proposal.final_decision','proposal',$pid,['status'=>$before['status']],['status'=>$dec]);

    notify_using_template($pdo, (int)$before['dosen_ketua_id'], 'PROPOSAL_STATUS_CHANGED', [
      'kode'=>$before['kode'], 'status'=>$dec, 'petugas'=>$_SESSION['user']['nama_lengkap']??'System'
    ], BASE_URL."/index.php?page=proposal_view&id=".$pid);

    $pdo->commit(); flash_set('app','Keputusan pleno disimpan','success');
  }catch(Throwable $e){ $pdo->rollBack(); flash_set('app','Gagal: '.$e->getMessage(),'danger'); }
  redirect('index.php?page=proposal_view&id='.$pid);
}



A.5 Kontrak & Termin & SPJ (Hook singkat)
pages/kontrak/create.php — setelah commit() sukses:
require_once __DIR__.'/../../lib/notify_tpl.php';
require_once __DIR__.'/../../lib/audit.php';
// audit
audit_log($pdo,'kontrak.create','kontrak',$kid,null,['nilai'=>$nilai]);
// notify ketua
$ketua = $pdo->prepare("SELECT u.id FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id WHERE p.id=?"); $ketua->execute([$pid]);
notify_using_template($pdo,(int)$ketua->fetchColumn(),'PROPOSAL_STATUS_CHANGED',[
  'kode'=>$prop['kode'] ?? '—','status'=>'dikontrak','petugas'=>$_SESSION['user']['nama_lengkap']??'System'
], BASE_URL."/index.php?page=kontrak_view&id=".$kid);


pages/kontrak/termin_cair.php — sebelum CALL sp_cair_termin validasi urutan (sudah Anda punya). Tambahkan setelah sukses:
require_once __DIR__.'/../../lib/audit.php';
require_once __DIR__.'/../../lib/notify_tpl.php';
audit_log($pdo,'termin.cair','kontrak_termin',$id,null,['status'=>'dicairkan']);
$ketua = $pdo->prepare("SELECT p.dosen_ketua_id FROM kontrak_termin t JOIN kontrak k ON k.id=t.kontrak_id JOIN proposal p ON p.id=k.proposal_id WHERE t.id=?");
$ketua->execute([$id]); $uid=(int)$ketua->fetchColumn();
notify_using_template($pdo,$uid,'PROPOSAL_STATUS_CHANGED',[
  'kode'=>'Termin Kontrak','status'=>'termin dicairkan','petugas'=>$_SESSION['user']['nama_lengkap']??'System'
], BASE_URL."/index.php?page=kontrak_view&id=".$kid);


pages/spj/detail.php
Saat tambah item / ajukan:


require_once __DIR__.'/../../lib/audit.php';
require_once __DIR__.'/../../lib/notify_tpl.php';
// setelah insert item:
audit_log($pdo,'spj.add_item','spj_item',$pdo->lastInsertId(),null,[
  'spj_id'=>$id,'subtotal'=>(float)$jml*(float)$harga
]);
// saat submit_spj:
audit_log($pdo,'spj.submit','spj',$id,['status'=>$spj['status']],['status'=>'diajukan']);
// notify keuangan
$keu = $pdo->query("SELECT id FROM users WHERE FIND_IN_SET('keuangan', roles) LIMIT 10")->fetchAll(PDO::FETCH_COLUMN);
foreach($keu as $u){ notify_using_template($pdo,(int)$u,'PROPOSAL_STATUS_CHANGED',['kode'=>'SPJ #'.$id,'status'=>'diajukan','petugas'=>$_SESSION['user']['nama_lengkap']??'Dosen'], BASE_URL.'/index.php?page=spj_validasi&id='.$id); }


pages/spj/validasi.php — setelah update:
require_once __DIR__.'/../../lib/audit.php';
require_once __DIR__.'/../../lib/notify_tpl.php';
audit_log($pdo,'spj.validate','spj',$id,null,['status'=>$status]);
$ketua = $pdo->prepare("SELECT p.dosen_ketua_id FROM spj s JOIN kontrak k ON k.id=s.kontrak_id JOIN proposal p ON p.id=k.proposal_id WHERE s.id=?");
$ketua->execute([$id]); $uid=(int)$ketua->fetchColumn();
notify_using_template($pdo,$uid,'PROPOSAL_STATUS_CHANGED',['kode'=>'SPJ #'.$id,'status'=>$status,'petugas'=>$_SESSION['user']['nama_lengkap']??'Keuangan'], BASE_URL.'/index.php?page=spj_detail&id='.$id);


pages/monev/laporan.php — setelah insert:
require_once __DIR__.'/../../lib/audit.php';
audit_log($pdo,'monev.upload_report','monev_laporan',$pdo->lastInsertId(),null,['jenis'=>$jenis]);


pages/luaran/verify.php — setelah update:
require_once __DIR__.'/../../lib/audit.php';
require_once __DIR__.'/../../lib/notify_tpl.php';
audit_log($pdo,'luaran.verify','luaran',$id,null,['status_verifikasi'=>$status]);
$ketua = $pdo->prepare("SELECT p.dosen_ketua_id FROM luaran l JOIN proposal p ON p.id=l.proposal_id WHERE l.id=?");
$ketua->execute([$id]); $uid=(int)$ketua->fetchColumn();
notify_using_template($pdo,$uid,'PROPOSAL_STATUS_CHANGED',['kode'=>'Luaran','status'=>$status,'petugas'=>$_SESSION['user']['nama_lengkap']??'Verifikator'], BASE_URL.'/index.php?page=luaran_index');



B. Proposal View — Tombol Aksi Cepat (RAB, Lampiran, Plagiarisme)
File: pages/proposal/view.php (tambahkan blok tombol berikut pada header/detail):
<div class="d-flex gap-2">
  <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= (int)$p['id'] ?>">RAB</a>

<a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_files&id=<?= (int)$p['id'] ?>">Lampiran</a>
<a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=plag_list&proposal_id=<?= (int)$p['id'] ?>">Cek Plagiarisme</a>

  <?php if (has_role('verifikator','admin','manajer_skema')): ?>

    <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=rev_assign&proposal_id=<?= (int)$p['id'] ?>">Assign Reviewer</a>

  <?php endif; ?>
</div>

Tambahkan ringkasan status kecil:

<div class="alert alert-light border mt-2">
  <div><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($p['status']) ?></span></div>
  <div><strong>Total RAB:</strong> Rp <?= currency_idr((float)($pdo->query("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=".(int)$p['id'])->fetchColumn())) ?></div>
</div>

C. Dashboard Keuangan (Per Prodi & Per Kontrak)
C.1 API Keuangan Per Prodi
Route:
case 'dashboard_api_fin_prodi': require **DIR**.'/pages/dashboard/api_fin_prodi.php'; break;

File: pages/dashboard/api_fin_prodi.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_login(); require_any_role(['admin','manajer_skema','pimpinan']);

header('Content-Type: application/json; charset=utf-8');
$year = (int)($_GET['year'] ?? 0);

$sql = "
SELECT pr.id prodi_id, pr.nama prodi, j.nama jurusan,
       COALESCE(SUM(k.nilai_kontrak),0) AS total_kontrak,
       COALESCE(SUM(CASE WHEN t.status='dicairkan' THEN t.nilai ELSE 0 END),0) AS total_cair,
       COALESCE((
         SELECT SUM(si.subtotal) FROM spj s
         JOIN spj_item si ON si.spj_id=s.id
         JOIN kontrak kk ON kk.id=s.kontrak_id
         JOIN proposal pp ON pp.id=kk.proposal_id
         WHERE pp.prodi_id=pr.id ".($year>0?" AND EXISTS (SELECT 1 FROM skema_hibah sh JOIN kegiatan ky ON ky.id=sh.kegiatan_id WHERE sh.id=pp.skema_hibah_id AND ky.tahun_anggaran=".$year.")":"")."
       ),0) AS total_spj
FROM prodi pr
JOIN jurusan j ON j.id=pr.jurusan_id
LEFT JOIN proposal p ON p.prodi_id=pr.id
LEFT JOIN kontrak k ON k.proposal_id=p.id
LEFT JOIN kontrak_termin t ON t.kontrak_id=k.id
".($year>0?" WHERE EXISTS (SELECT 1 FROM skema_hibah sh JOIN kegiatan ky ON ky.id=sh.kegiatan_id WHERE sh.id=p.skema_hibah_id AND ky.tahun_anggaran=".$year.")":"")."
GROUP BY pr.id
ORDER BY j.nama, pr.nama";
$rows = $pdo->query($sql)->fetchAll();
echo json_encode(['data'=>$rows,'year'=>$year], JSON_UNESCAPED_UNICODE);


C.2 Halaman Visual per Prodi
Route:
case 'dashboard_fin_prodi': require __DIR__.'/pages/dashboard/fin_prodi.php'; break;

File: pages/dashboard/fin_prodi.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_login(); require_any_role(['admin','manajer_skema','pimpinan']);
include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h6 class="mb-0">Keuangan per Prodi</h6>
  <div class="input-group input-group-sm" style="width:220px;">
    <span class="input-group-text">Tahun</span>
    <select id="yearSel" class="form-select">
      <option value="0">Semua</option>
      <?php
      $yrs = $pdo->query("SELECT DISTINCT tahun_anggaran FROM kegiatan ORDER BY tahun_anggaran DESC")->fetchAll(PDO::FETCH_COLUMN);
      foreach($yrs as $y){ echo '<option value="'.(int)$y.'">'.(int)$y.'</option>'; }
      ?>
    </select>
  </div>
</div>

<div class="card shadow-sm mb-3"><div class="card-body">
  <div class="table-responsive">
    <table class="table table-striped align-middle" id="tbl">
      <thead><tr><th>Jurusan</th><th>Prodi</th><th>Total Kontrak (Rp)</th><th>Dicairkan (Rp)</th><th>SPJ (Rp)</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div></div>

<div class="card shadow-sm"><div class="card-body">
  <h6 class="mb-3">Grafik (Kontrak vs SPJ) per Prodi</h6>
  <canvas id="chart" height="140"></canvas>
</div></div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let chart;
async function load(year=0){
  const res = await fetch('<?= e(BASE_URL) ?>/index.php?page=dashboard_api_fin_prodi&year='+year);
  const data = await res.json();
  const tb = document.querySelector('#tbl tbody'); tb.innerHTML='';
  const labels=[], kontrak=[], spj=[];
  (data.data||[]).forEach(r=>{
    const tr=document.createElement('tr');
    tr.innerHTML = `<td>${r.jurusan}</td><td>${r.prodi}</td>
      <td>${Number(r.total_kontrak).toLocaleString('id-ID')}</td>
      <td>${Number(r.total_cair).toLocaleString('id-ID')}</td>
      <td>${Number(r.total_spj).toLocaleString('id-ID')}</td>`;
    tb.appendChild(tr);
    labels.push(r.prodi); kontrak.push(+r.total_kontrak); spj.push(+r.total_spj);
  });
  chart?.destroy();
  chart = new Chart(document.getElementById('chart'), {
    type:'bar',
    data:{ labels:labels, datasets:[
      {label:'Total Kontrak', data:kontrak},
      {label:'Total SPJ', data:spj}
    ]},
    options:{ responsive:true, scales:{ y:{beginAtZero:true} } }
  });
}
document.getElementById('yearSel').addEventListener('change', e=>load(e.target.value));
load();
</script>
<?php include __DIR__.'/../../partials/footer.php'; ?>

C.3 Ringkasan per Kontrak (Widget kecil)
Tambahkan di pages/kontrak/view.php (di bawah kartu ringkas):

<?php
$agg = $pdo->prepare("SELECT * FROM vw_keu_kontrak WHERE kontrak_id=?"); $agg->execute([$k['id']]); $vk=$agg->fetch();
?>
<div class="alert alert-light border">
  <div>Rekonsiliasi: Kontrak = <strong>Rp <?= currency_idr((float)$vk['nilai_kontrak']) ?></strong>,
      Termin cair = <strong>Rp <?= currency_idr((float)$vk['total_dicairkan']) ?></strong>,
      SPJ = <strong>Rp <?= currency_idr((float)$vk['total_spj']) ?></strong></div>
</div>

D. Hardening Kecil Tambahan
D.1 .htaccess pada folder uploads/ (opsional, XAMPP + Apache)
Buat file uploads/.htaccess:
RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8
php_flag engine off
Options -ExecCGI
<FilesMatch "\.(php|phtml|php3|php4|php5|php7|php8)$">
Order allow,deny
Deny from all
</FilesMatch>

D.2 Index tambahan untuk performa
CREATE INDEX IF NOT EXISTS idx_proposal_status ON proposal(status);
CREATE INDEX IF NOT EXISTS idx_spj_status ON spj(status);
CREATE INDEX IF NOT EXISTS idx_kontrak_termin_status ON kontrak_termin(kontrak_id,status);
CREATE INDEX IF NOT EXISTS idx_luaran_status ON luaran(status_verifikasi);
CREATE INDEX IF NOT EXISTS idx_monev_logbook ON monev_logbook(proposal_id,tanggal);

Penutup (Rekomendasi Uji Cepat)
Jalankan patch SQL indeks & view (jika belum).

Coba alur: adm_do → rev_assign → rev_nilai → pleno_final → kontrak → termin_cair → SPJ add/submit → validasi → monev upload → luaran verify.

Periksa audit_log, notification, email_outbox untuk setiap aksi.

Buka Dashboard: umum (/dashboard), Keuangan per Prodi (/dashboard_fin_prodi), dan Kontrak view untuk rekonsiliasi.

(1) Hak akses granular (scope Jurusan/Prodi) di semua listing,
(2) Validasi RAB berbasis aturan skema (pagu per kategori dan batas total),
(3) Laporan & export (CSV/Excel sederhana, rekap per skema/prodi/periode), plus
(4) antrean (queue) email & digest dan
(5) perbaikan UX kecil. Saya tulis dalam gaya “patch drop-in” agar mudah ditempel ke basis kode Anda.

1. Hak Akses Granular (Scope Jurusan/Prodi) di Semua Listing
Kita sudah punya lib/scope.php dengan user_scope_clause(). Sekarang kita terapkan konsisten pada daftar proposal, kontrak, SPJ, luaran, dan monev.
1.1 Helper Query Seragam
lib/listing.php (baru)
<?php
require_once __DIR__.'/scope.php';

function proposal_listing(PDO $pdo, array $opts=[]): array {
  // $opts: ['page'=>1,'per'=>25,'q'=>null,'status'=>null,'year'=>null,'prodi_id'=>null]
  $page = max(1,(int)($opts['page'] ?? 1));
$per  = min(100, max(5,(int)($opts['per'] ?? 25)));
$off  = ($page-1)\*$per;

$sc = user_scope_clause($pdo,'p');
$w = ["1=1", $sc['clause']];
$pr = $sc['params'];

if ($q = trim((string)($opts['q'] ?? ''))) {
$w[] = "(p.kode LIKE :q OR p.judul LIKE :q)"; $pr[':q'] = "%$q%";
}
if ($st = ($opts['status'] ?? null)) { $w[] = "p.status = :st"; $pr[':st']=$st; }
if ($yr = (int)($opts['year'] ?? 0)) { $w[] = "ky.tahun_anggaran = :yr"; $pr[':yr']=$yr; }
if ($pd = (int)($opts['prodi_id'] ?? 0)) { $w[] = "p.prodi_id = :pd"; $pr[':pd']=$pd; }

$sqlBase = "FROM proposal p
    JOIN skema_hibah sh ON sh.id=p.skema_hibah_id
    JOIN kegiatan ky ON ky.id=sh.kegiatan_id
    LEFT JOIN prodi pr ON pr.id=p.prodi_id
    LEFT JOIN jurusan j ON j.id=pr.jurusan_id
    WHERE ".implode(' AND ',$w);

$total = (int)$pdo->prepare("SELECT COUNT(_) ".$sqlBase)->execute($pr) ?: 0;
$stc = $pdo->prepare("SELECT COUNT(_) ".$sqlBase);
  $stc->execute($pr); $total = (int)$stc->fetchColumn();

$sql = "SELECT p.*, sh.nama_skema, ky.tahun_anggaran, pr.nama AS prodi, j.nama AS jurusan ".$sqlBase." ORDER BY p.id DESC LIMIT $per OFFSET $off";
  $stm = $pdo->prepare($sql); $stm->execute($pr); $rows = $stm->fetchAll();

return ['rows'=>$rows,'total'=>$total,'page'=>$page,'per'=>$per,'pages'=>max(1,(int)ceil($total/$per))];
}

1.2 Terapkan pada halaman daftar proposal
pages/proposal/index.php (ganti blok query lama):

<?php
require_once __DIR__.'/../../lib/listing.php';
$q     = $_GET['q'] ?? null;
$status= $_GET['status'] ?? null;
$year  = (int)($_GET['year'] ?? 0);
$prodi = (int)($_GET['prodi_id'] ?? 0);
$page  = (int)($_GET['p'] ?? 1);

$list = proposal_listing($pdo, ['q'=>$q,'status'=>$status,'year'=>$year,'prodi_id'=>$prodi,'page'=>$page,'per'=>25]);
$rows = $list['rows']; $pages=$list['pages']; $cur=$list['page'];

Lakukan pendekatan serupa pada pages/kontrak/index.php, pages/spj/index.php, pages/luaran/index.php, dan pages/monev/index.php: gunakan user_scope_clause() paling tidak untuk WHERE sehingga dosen melihat miliknya/Prodinya, sedangkan admin/manajer/verifikator/pimpinan melihat seluruh data.


2) Validasi RAB Berbasis Aturan Skema
Kita tambahkan tabel aturan RAB per skema: pagu total, pagu per kategori, dan batas proporsional.
2.1 Patch DDL
CREATE TABLE IF NOT EXISTS skema_rab_rule (
  id INT AUTO_INCREMENT PRIMARY KEY,
  skema_hibah_id INT NOT NULL,
  cap_total DECIMAL(18,2) NULL,                           -- batas total
  cap_honor DECIMAL(18,2) NULL,                           -- batas rupiah/opsional
  cap_bahan DECIMAL(18,2) NULL,
  cap_perjalanan DECIMAL(18,2) NULL,
  cap_jasa DECIMAL(18,2) NULL,
  pct_honor_max DECIMAL(5,2) NULL,                        -- % dari cap_total
  pct_perjalanan_max DECIMAL(5,2) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_rule (skema_hibah_id),
  CONSTRAINT fk_rule_skema FOREIGN KEY (skema_hibah_id) REFERENCES skema_hibah(id) ON DELETE CASCADE
);

Contoh seed (opsional):
INSERT IGNORE INTO skema_rab_rule (skema_hibah_id,cap_total,cap_honor,cap_perjalanan,pct_honor_max,pct_perjalanan_max)
SELECT id, 50000000, 20000000, 10000000, 40.00, 20.00 FROM skema_hibah; -- contoh default


2.2 Validasi saat tambah item RAB
pages/proposal/rab.php – sebelum eksekusi INSERT INTO proposal_rab_item:
// --- VALIDASI RAB BERDASARKAN RULE SKEMA ---
$skema = $pdo->prepare("SELECT sh.id skema_id FROM proposal p JOIN skema_hibah sh ON sh.id=p.skema_hibah_id WHERE p.id=?");
$skema->execute([$pid]); $sk = $skema->fetch();
$rule = null;
if ($sk) {
  $qr = $pdo->prepare("SELECT * FROM skema_rab_rule WHERE skema_hibah_id=?");
  $qr->execute([$sk['skema_id']]); $rule = $qr->fetch();
}

if ($rule) {
  // Hitung agregat saat ini
  $aggAll = (float)$pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=?")->execute([$pid])?:0;
  $stAll = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=?");
  $stAll->execute([$pid]); $aggAll = (float)$stAll->fetchColumn();

  $subtotalBaru = $jml * $harga;
  $aggKategori = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=? AND kategori=?");
  $aggKategori->execute([$pid,$kat]); $sumKat = (float)$aggKategori->fetchColumn();
  $sumKatPlus = $sumKat + $subtotalBaru;
  $totalPlus  = $aggAll + $subtotalBaru;

  // 1) Cap total (rupiah)
  if ($rule['cap_total'] !== null && $totalPlus > (float)$rule['cap_total'] + 1) {
    $errors[] = 'Total RAB melebihi pagu total skema.';
  }

  // 2) Cap kategori (rupiah)
  $mapCap = [
    'honor'      => (float)($rule['cap_honor'] ?? 0),
    'bahan'      => (float)($rule['cap_bahan'] ?? 0),
    'perjalanan' => (float)($rule['cap_perjalanan'] ?? 0),
    'jasa'       => (float)($rule['cap_jasa'] ?? 0)
  ];
  if (isset($mapCap[$kat]) && $mapCap[$kat] > 0 && $sumKatPlus > $mapCap[$kat] + 1) {
    $errors[] = 'Pagu untuk kategori '.$kat.' terlampaui.';
  }

  // 3) Cap proporsional (% dari total)
  $mapPct = [
    'honor'      => (float)($rule['pct_honor_max'] ?? 0),
    'perjalanan' => (float)($rule['pct_perjalanan_max'] ?? 0)
  ];
  if (isset($mapPct[$kat]) && $mapPct[$kat] > 0 && $rule['cap_total'] !== null) {
    $batas = (float)$rule['cap_total'] * $mapPct[$kat] / 100.0;
    if ($sumKatPlus > $batas + 1) {
      $errors[] = 'Porsi kategori '.$kat.' melebihi batas '.$mapPct[$kat].'% dari pagu.';
    }
  }
}
// --- END VALIDASI ---

Jika ada error, sistem tidak melakukan insert dan menampilkan pesan kesalahan (sudah ditangani oleh $errors[]).

2.3 Indikator Kepatuhan di UI RAB
Tambahkan ringkasan di bagian footer tabel RAB:
<?php
$warn = [];
if ($rule) {
  if ($rule['cap_total'] && $total > (float)$rule['cap_total']) $warn[]='Total melebihi pagu skema';
  // contoh indikator kategori HONOR & PERJALANAN
  $sumHonor = (float)$pdo->query("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=".$pid." AND kategori='honor'")->fetchColumn();
  if ($rule['pct_honor_max'] && $rule['cap_total']) {
    if ($sumHonor > (float)$rule['cap_total'] * (float)$rule['pct_honor_max']/100.0) $warn[]='Honor melebihi porsi % maksimum';
  }
}
?>
<?php if ($warn): ?>
<div class="alert alert-warning mt-3"><?= e(implode('; ', $warn)) ?></div>
<?php endif; ?>

3. Laporan & Export (Rekap Skema/Prodi/Periode)
   3.1 Route Export
   Tambahkan route:
   case 'report_rekap': require **DIR**.'/pages/report/rekap.php'; break;
   case 'export_excel_like': require **DIR**.'/pages/report/export_excel_like.php'; break;

Buat folder pages/report/

3.2 Halaman Rekap (filter & tabel)
pages/report/rekap.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/scope.php';
require_login(); require_any_role(['admin','manajer_skema','pimpinan','verifikator']);

$year = (int)($_GET['year'] ?? 0);
$skema= (int)($_GET['skema_id'] ?? 0);
$prodi= (int)($_GET['prodi_id'] ?? 0);
$st   = ($_GET['status'] ?? '');

$sc = user_scope_clause($pdo,'p');
$w = [$sc['clause']]; $pr = $sc['params'];
if ($year>0){ $w[]="ky.tahun_anggaran=:yr"; $pr[':yr']=$year; }
if ($skema>0){ $w[]="sh.id=:sid"; $pr[':sid']=$skema; }
if ($prodi>0){ $w[]="p.prodi_id=:pd"; $pr[':pd']=$prodi; }
if ($st!==''){ $w[]="p.status=:st"; $pr[':st']=$st; }

$sql="SELECT p.id,p.kode,p.judul,p.status,sh.nama_skema,ky.tahun_anggaran,pr.nama AS prodi,j.nama AS jurusan,
             COALESCE( (SELECT SUM(subtotal) FROM proposal_rab_item WHERE proposal_id=p.id), 0) AS total_rab,
             COALESCE( (SELECT SUM(nilai_kontrak) FROM kontrak WHERE proposal_id=p.id), 0) AS total_kontrak
      FROM proposal p
      JOIN skema_hibah sh ON sh.id=p.skema_hibah_id
      JOIN kegiatan ky ON ky.id=sh.kegiatan_id
      LEFT JOIN prodi pr ON pr.id=p.prodi_id
      LEFT JOIN jurusan j ON j.id=pr.jurusan_id
      WHERE ".implode(' AND ',$w)."
      ORDER BY ky.tahun_anggaran DESC, sh.nama_skema, j.nama, pr.nama, p.id DESC";
$stmt=$pdo->prepare($sql); $stmt->execute($pr); $rows=$stmt->fetchAll();

include __DIR__.'/../../partials/header.php'; include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h6 class="mb-0">Rekap Proposal</h6>
    <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=export_excel_like&<?= http_build_query($_GET) ?>">Export</a>
  </div>
  <div class="card-body">
    <form class="row g-2 mb-3">
      <input type="hidden" name="page" value="report_rekap">
      <div class="col-md-2"><label class="form-label">Tahun</label>
        <select name="year" class="form-select"><option value="0">Semua</option>
          <?php foreach($pdo->query("SELECT DISTINCT tahun_anggaran FROM kegiatan ORDER BY tahun_anggaran DESC")->fetchAll(PDO::FETCH_COLUMN) as $y) echo '<option '.($year==$y?'selected':'').' value="'.$y.'">'.$y.'</option>'; ?>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label">Skema</label>
        <select name="skema_id" class="form-select"><option value="0">Semua</option>
          <?php foreach($pdo->query("SELECT id,nama_skema FROM skema_hibah ORDER BY nama_skema")->fetchAll() as $s) echo '<option '.($skema==$s['id']?'selected':'').' value="'.$s['id'].'">'.e($s['nama_skema']).'</option>'; ?>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label">Prodi</label>
        <select name="prodi_id" class="form-select"><option value="0">Semua</option>
          <?php foreach($pdo->query("SELECT p.id, CONCAT(j.nama,' - ',p.nama) nm FROM prodi p JOIN jurusan j ON j.id=p.jurusan_id ORDER BY j.nama,p.nama")->fetchAll() as $pd) echo '<option '.($prodi==$pd['id']?'selected':'').' value="'.$pd['id'].'">'.e($pd['nm']).'</option>'; ?>
        </select>
      </div>
      <div class="col-md-2"><label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="">Semua</option>
          <?php foreach(['draft','submitted','adm_lulus','adm_tolak','adm_perbaikan','diterima','ditolak','revisi','dikontrak','berjalan','monev','selesai'] as $x) echo '<option '.($st===$x?'selected':'').' value="'.$x.'">'.$x.'</option>'; ?>
        </select>
      </div>
      <div class="col-md-2"><label class="form-label">&nbsp;</label><button class="btn btn-primary w-100">Terapkan</button></div>
    </form>

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead><tr><th>Kode</th><th>Judul</th><th>Skema</th><th>Tahun</th><th>Jurusan/Prodi</th><th>Status</th><th>Total RAB</th><th>Total Kontrak</th></tr></thead>
        <tbody>
          <?php foreach($rows as $r): ?>
          <tr>
            <td><a href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>"><?= e($r['kode']) ?></a></td>
            <td><?= e($r['judul']) ?></td>
            <td><?= e($r['nama_skema']) ?></td>
            <td><?= (int)$r['tahun_anggaran'] ?></td>
            <td><?= e(($r['jurusan']??'-').'/'.($r['prodi']??'-')) ?></td>
            <td><span class="badge text-bg-light"><?= e($r['status']) ?></span></td>
            <td><?= currency_idr((float)$r['total_rab']) ?></td>
            <td><?= currency_idr((float)$r['total_kontrak']) ?></td>
          </tr>
          <?php endforeach; if(!$rows): ?><tr><td colspan="8" class="text-muted">Tidak ada data</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

3.3 Export “Excel-like” (CSV ber-delimiter koma)
pages/report/export_excel_like.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/scope.php';
require_login(); require_any_role(['admin','manajer_skema','pimpinan','verifikator']);

$year = (int)($_GET['year'] ?? 0);
$skema= (int)($_GET['skema_id'] ?? 0);
$prodi= (int)($_GET['prodi_id'] ?? 0);
$st   = ($_GET['status'] ?? '');

$sc = user_scope_clause($pdo,'p');
$w = [$sc['clause']]; $pr = $sc['params'];
if ($year>0){ $w[]="ky.tahun_anggaran=:yr"; $pr[':yr']=$year; }
if ($skema>0){ $w[]="sh.id=:sid"; $pr[':sid']=$skema; }
if ($prodi>0){ $w[]="p.prodi_id=:pd"; $pr[':pd']=$prodi; }
if ($st!==''){ $w[]="p.status=:st"; $pr[':st']=$st; }

$sql="SELECT p.kode, p.judul, sh.nama_skema, ky.tahun_anggaran, IFNULL(j.nama,'-') jurusan, IFNULL(pr.nama,'-') prodi,
             p.status,
             COALESCE( (SELECT SUM(subtotal) FROM proposal_rab_item WHERE proposal_id=p.id), 0) AS total_rab,
             COALESCE( (SELECT SUM(nilai_kontrak) FROM kontrak WHERE proposal_id=p.id), 0) AS total_kontrak
      FROM proposal p
      JOIN skema_hibah sh ON sh.id=p.skema_hibah_id
      JOIN kegiatan ky ON ky.id=sh.kegiatan_id
      LEFT JOIN prodi pr ON pr.id=p.prodi_id
      LEFT JOIN jurusan j ON j.id=pr.jurusan_id
      WHERE ".implode(' AND ',$w)."
      ORDER BY ky.tahun_anggaran DESC, sh.nama_skema, j.nama, pr.nama, p.id DESC";
$stm=$pdo->prepare($sql); $stm->execute($pr); $rows=$stm->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="rekap_ppm.csv"');
$out=fopen('php://output','w');
fputcsv($out,['Kode','Judul','Skema','Tahun','Jurusan','Prodi','Status','Total RAB','Total Kontrak']);
foreach($rows as $r){
  fputcsv($out, [$r['kode'],$r['judul'],$r['nama_skema'],$r['tahun_anggaran'],$r['jurusan'],$r['prodi'],$r['status'],$r['total_rab'],$r['total_kontrak']]);
}
fclose($out); exit;



4) Antrean (Queue) Email & Digest
Kita lengkapi stub tools/send_mail_stub.php dengan retry dan batch size.
tools/send_mail_stub.php (perbarui)
<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../config/db.php';

$BATCH = (int)($_GET['batch'] ?? 50);
$rows = $pdo->prepare("SELECT * FROM email_outbox WHERE status IN ('queued','failed') ORDER BY id LIMIT ?");
$rows->execute([$BATCH]); $rows=$rows->fetchAll();

foreach($rows as $r){
  try{
    // simulasi kirim (tulis file log)
    if (!is_dir(__DIR__.'/../runtime')) @mkdir(__DIR__.'/../runtime',0775,true);
    $file = __DIR__."/../runtime/EMAIL_".$r['id'].".txt";
    @file_put_contents($file, "TO: {$r['to_email']}\nSUBJECT: {$r['subject']}\n\n{$r['body']}");

    $pdo->prepare("UPDATE email_outbox SET status='sent', sent_at=NOW(), error=NULL WHERE id=?")->execute([$r['id']]);
  }catch(Throwable $e){
    $pdo->prepare("UPDATE email_outbox SET status='failed', error=? WHERE id=?")->execute([substr($e->getMessage(),0,240),$r['id']]);
  }
}
echo "Processed: ".count($rows)."\n";

Jalankan via browser/CLI saat prototyping. Di produksi, ganti dengan PHPMailer/SMTP dan jadwalkan via cron.

5) Perbaikan UX Kecil
5.1 Komponen Pager Seragam
partials/pager.php (baru)
<?php
// expects $pages, $cur, $baseUrl (tanpa param p), $qParams array tanpa p
if ($pages<=1) return;
?>
<nav aria-label="pagination">
  <ul class="pagination pagination-sm">
    <?php for($i=1;$i<=$pages;$i++): $qs=$qParams; $qs['p']=$i; ?>
      <li class="page-item <?= $i===$cur?'active':'' ?>">
        <a class="page-link" href="<?= e($baseUrl.'&'.http_build_query($qs)) ?>"><?= $i ?></a>
      </li>
    <?php endfor; ?>
  </ul>
</nav>

Gunakan pada listing: set $baseUrl = BASE_URL.'/index.php?page=proposal_index'; $qParams = $_GET; unset($qParams['p']); include **DIR**.'/../../partials/pager.php';

5.2 Modal Konfirmasi Hapus (Bootstrap)
Tambahkan di partials/footer.php sebelum </body>:

<div class="modal fade" id="confirmModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h6 class="modal-title">Konfirmasi</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><p id="confirmText">Yakin melakukan aksi ini?</p></div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
      <button type="button" class="btn btn-danger" id="confirmYes">Ya, lanjut</button>
    </div>
  </div></div>
</div>
<script>
  // gunakan dengan: data-confirm="Pesan..." pada tombol submit
  document.addEventListener('click', function(e){
    const btn = e.target.closest('button[data-confirm]');
    if (!btn) return;
    e.preventDefault();
    const form = btn.closest('form'); if (!form) return;
    document.getElementById('confirmText').textContent = btn.getAttribute('data-confirm') || 'Yakin?';
    const yes = document.getElementById('confirmYes');
    const h = ()=>{ yes.removeEventListener('click',h); form.submit(); };
    yes.addEventListener('click',h, {once:true});
    new bootstrap.Modal(document.getElementById('confirmModal')).show();
  });
</script>

Pada tombol aksi berbahaya, ganti onclick="return confirm(...)" menjadi data-confirm="Hapus item ini?".

5.3 Loader Kecil
Di partials/header.php tambahkan CSS:

<style>
#pageLoader{ position:fixed; inset:0; background:rgba(255,255,255,.6); display:none; align-items:center; justify-content:center; z-index:1050; }
#pageLoader .spinner-border{ width:3rem; height:3rem; }
</style>
<div id="pageLoader"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>
<script>
document.addEventListener('submit', function(e){
  const f=e.target; if (f.matches('form')) document.getElementById('pageLoader').style.display='flex';
});
</script>

Uji Cepat & Checklist
Scope: login sebagai dosen → daftar proposal hanya menampilkan milik sendiri/Prodi; login admin → semua terlihat.

RAB: coba tambah item hingga melewati pagu kategori/total → harus tertolak dengan pesan jelas.

Rekap & Export: filter per tahun/skema/prodi, klik Export → file rekap_ppm.csv terunduh.

Queue: jalankan tools/send_mail_stub.php?batch=100 → status email_outbox berpindah sent.

UX: tombol hapus memicu modal konfirmasi; submit form memunculkan loader.

Penutup
Dengan patch ini, prototipe Anda menjadi lebih aman (scope), patuh aturan (RAB), dapat dipantau (rekap/export), dan lebih halus di sisi UX. Jika Anda ingin saya melanjutkan ke:
RAB: editor massal & impor CSV,

Audit diff yang lebih kaya (field-level changes),

Role granular berbasis Jurusan/Prodi di policy middleware,

Impor/ekspor data master (jurusan/prodi/skema) dari Excel,

Integrasi authentikasi Single Sign-On (SSO) stub,

(1) Editor Massal RAB & Impor/Ekspor CSV,
(2) Audit “diff” level-field,
(3) Middleware kebijakan hak akses berbasis Jurusan/Prodi,
(4) Impor/Ekspor Data Master (Jurusan/Prodi/Skema), dan
(5) Stub SSO (Single Sign-On). Gaya tetap “patch drop-in”, konsisten dengan basis proyek Anda (PHP native + Bootstrap + XAMPP). Jika belum muat, tulis “lanjutkan” untuk meneruskan.

Pendahuluan
Tujuan tahap ini:
Mempercepat pengisian RAB melalui editor massal dan impor CSV (serta ekspor).

Memperkaya audit log menjadi “field-level diff”, sehingga setiap perubahan objek terekam hingga butir nilai lama → baru.

Memusatkan policy/hak akses pada satu middleware yang mempertimbangkan role + prodi/jurusan.

Memudahkan pengelolaan data master (jurusan, prodi, skema hibah) lewat impor/ekspor CSV sederhana.

Menyediakan SSO stub untuk mempersiapkan integrasi autentikasi institusi (tanpa ketergantungan eksternal saat prototyping).

1. RAB Editor Massal & Impor/Ekspor CSV
   1.1 Routing
   Tambahkan route:
   case 'proposal_rab_bulk': require **DIR**.'/pages/proposal/rab_bulk.php'; break;
   case 'proposal_rab_export': require **DIR**.'/pages/proposal/rab_export.php'; break;
   case 'proposal_rab_import': require **DIR**.'/pages/proposal/rab_import.php'; break;

Tambahkan tombol pada pages/proposal/rab.php (di header kartu):

<div class="d-flex gap-2">
  <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab_export&id=<?= (int)$pid ?>">Export CSV</a>
  <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab_bulk&id=<?= (int)$pid ?>">Editor Massal / Impor</a>
</div>

1.2 Ekspor CSV
pages/proposal/rab_export.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/scope.php';
require_login();

$pid=(int)($_GET['id'] ?? 0);
$sc = user_scope_clause($pdo,'p');
$st = $pdo->prepare("SELECT p.id,p.kode FROM proposal p WHERE p.id=:id AND (".$sc['clause'].")");
$pr = array_merge([':id'=>$pid], $sc['params']);
$st->execute($pr); $p=$st->fetch();
if(!$p){ http_response_code(403); exit('Forbidden'); }

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="RAB_'.$p['kode'].'.csv"');
$out = fopen('php://output','w');
fputcsv($out, ['kategori','uraian','jumlah','harga_satuan']);
$q=$pdo->prepare("SELECT kategori,uraian,jumlah,harga_satuan FROM proposal_rab_item WHERE proposal_id=? ORDER BY id");
$q->execute([$pid]);
while($r=$q->fetch(PDO::FETCH_ASSOC)){ fputcsv($out, [$r['kategori'],$r['uraian'],$r['jumlah'],$r['harga_satuan']]); }
fclose($out); exit;


1.3 Editor Massal (grid) + Impor
pages/proposal/rab_bulk.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/scope.php';
require_login();

$pid=(int)($_GET['id'] ?? 0);
$sc = user_scope_clause($pdo,'p');
$st = $pdo->prepare("SELECT p.id,p.kode,p.judul,p.status FROM proposal p WHERE p.id=:id AND (".$sc['clause'].")");
$pr = array_merge([':id'=>$pid], $sc['params']);
$st->execute($pr); $prop=$st->fetch();
if(!$prop){ require __DIR__.'/../error/403.php'; exit; }

$writable = in_array($prop['status'], ['draft','revisi','submitted'], true);
$errors=[];

if (is_post() && $writable) {
  if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[]='CSRF token tidak valid.';
  $raw = trim($_POST['bulk'] ?? '');
  if ($raw==='') $errors[]='Data tidak boleh kosong.';
  if (!$errors) {
    // Format: satu baris = kategori | uraian | jumlah | harga_satuan (dipisah TAB atau ;)
    $lines = preg_split('/\R/u', $raw);
    $inserted=0; $updated=0;
    $pdo->beginTransaction();
    try{
      foreach($lines as $ln){
        if (trim($ln)==='') continue;
        $parts = preg_split('/\t|;|,/', $ln);
        $kat = strtolower(trim($parts[0] ?? 'lainnya'));
        $ura = trim($parts[1] ?? '');
        $jml = (int)trim($parts[2] ?? '1');
        $hrg = (float)trim($parts[3] ?? '0');
        if ($ura==='') continue;
        // aturan kategori sah
        if (!in_array($kat,['honor','bahan','perjalanan','jasa','lainnya'],true)) $kat='lainnya';
        $pdo->prepare("INSERT INTO proposal_rab_item (proposal_id,kategori,uraian,jumlah,harga_satuan) VALUES (?,?,?,?,?)")
            ->execute([$pid,$kat,$ura,$jml,$hrg]);
        $inserted++;
      }
      $pdo->commit();
      flash_set('app',"Import selesai. Ditambahkan: $inserted item.",'success');
    }catch(Throwable $e){
      $pdo->rollBack();
      $errors[]='Gagal import: '.$e->getMessage();
    }
  }
}

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between">
    <h6 class="mb-0">Editor Massal RAB — <?= e($prop['kode']) ?></h6>
    <div>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab_export&id=<?= (int)$pid ?>">Export CSV</a>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= (int)$pid ?>">Kembali</a>
    </div>
  </div>
  <div class="card-body">
    <?php if ($f=flash_get('app')): ?><div class="alert alert-<?=e($f['type'])?>"><?=e($f['message'])?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e) echo '<li>'.e($e).'</li>'; ?></ul></div><?php endif; ?>

    <p class="small text-muted">Masukkan data per baris dengan format: <code>kategori; uraian; jumlah; harga_satuan</code>. Kategori: honor|bahan|perjalanan|jasa|lainnya. Pemisah boleh <code>;</code> atau <code>,</code> atau <code>TAB</code>.</p>
    <form method="post">
      <?= csrf_field() ?>
      <textarea name="bulk" class="form-control" rows="12" placeholder="bahan; Kertas A4; 5; 55000&#10;perjalanan; Tiket kereta; 1; 300000"></textarea>
      <button class="btn btn-primary mt-3" <?= $writable?'':'disabled' ?>>Simpan Massal</button>
      <?php if(!$writable): ?><div class="text-muted small mt-2">RAB terkunci pada status: <?= e($prop['status']) ?></div><?php endif; ?>
    </form>

    <hr>
    <h6>Impor dari CSV</h6>
    <form class="row g-2" method="post" action="<?= e(BASE_URL) ?>/index.php?page=proposal_rab_import&id=<?= (int)$pid ?>" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="col-md-6"><input type="file" name="file" class="form-control" accept=".csv" required></div>
      <div class="col-md-3"><button class="btn btn-outline-primary">Impor CSV</button></div>
    </form>

  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/proposal/rab_import.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/csrf.php';
require_once __DIR__.'/../../lib/scope.php';
require_login();

$pid=(int)($_GET['id'] ?? 0);
$sc = user_scope_clause($pdo,'p');
$st = $pdo->prepare("SELECT p.id,p.status FROM proposal p WHERE p.id=:id AND (".$sc['clause'].")");
$pr = array_merge([':id'=>$pid], $sc['params']);
$st->execute($pr); $prop=$st->fetch();
if(!$prop){ require __DIR__.'/../error/403.php'; exit; }
$writable = in_array($prop['status'], ['draft','revisi','submitted'], true);

if (!is_post() || !$writable || !csrf_verify($_POST['csrf_token'] ?? '')) {
  flash_set('app','Akses tidak valid','danger');
  redirect('index.php?page=proposal_rab_bulk&id='.$pid);
}

if (!isset($_FILES['file']) || $_FILES['file']['error']!==UPLOAD_ERR_OK) {
  flash_set('app','File tidak valid','danger'); redirect('index.php?page=proposal_rab_bulk&id='.$pid);
}
$csv = file($_FILES['file']['tmp_name'], FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
$ins=0; $err=0;

$pdo->beginTransaction();
try{
  foreach($csv as $row){
    $cols = str_getcsv($row); // tangani delimiter koma dan quote
    $kat = strtolower(trim($cols[0] ?? 'lainnya'));
    $ura = trim($cols[1] ?? '');
    $jml = (int)trim($cols[2] ?? '1');
    $hrg = (float)trim($cols[3] ?? '0');
    if ($ura===''){ $err++; continue; }
    if (!in_array($kat,['honor','bahan','perjalanan','jasa','lainnya'],true)) $kat='lainnya';
    $pdo->prepare("INSERT INTO proposal_rab_item (proposal_id,kategori,uraian,jumlah,harga_satuan) VALUES (?,?,?,?,?)")
        ->execute([$pid,$kat,$ura,$jml,$hrg]);
    $ins++;
  }
  $pdo->commit(); flash_set('app',"Impor CSV selesai. Sukses: $ins, dilewati: $err",'success');
}catch(Throwable $e){
  $pdo->rollBack(); flash_set('app','Gagal impor: '.$e->getMessage(),'danger');
}
redirect('index.php?page=proposal_rab_bulk&id='.$pid);

Validasi terhadap aturan skema (pagu/persentase) tetap dipakai karena logika ada di rab.php saat menambah item individual. Jika ingin menolak batch secara keseluruhan saat melanggar aturan, kita dapat menambahkan validasi kolektif—bisa saya tambahkan pada iterasi berikut.


2) Audit “Diff” Level-Field
2.1 Helper Diff
lib/audit_diff.php (baru)
<?php
require_once __DIR__.'/audit.php';

/**
 * Rekam audit dengan perbandingan field lama vs. baru.
 * $before/$after berupa array asosiatif (kolom => nilai).
 * $fields (opsional) untuk membatasi kolom yang diaudit.
 */
function audit_diff(PDO $pdo, string $action, string $table, $id, array $before, array $after, array $fields=null): void {
  if ($fields) {
    $before = array_intersect_key($before, array_flip($fields));
    $after  = array_intersect_key($after, array_flip($fields));
  }
  $changes = [];
  $keys = array_unique(array_merge(array_keys($before), array_keys($after)));
  foreach($keys as $k){
    $b = $before[$k] ?? null;
    $a = $after[$k] ?? null;
    if ($b != $a) { // loose compare agar '10' vs 10 dianggap berubah
      $changes[$k] = ['from'=>$b,'to'=>$a];
    }
  }
  audit_log($pdo, $action, $table, $id, $before, $after);
  // Opsi: simpan ringkasan changes saja—kita masukkan ke after_data
  if (!empty($changes)) {
    $pdo->prepare("UPDATE audit_log SET after_data=? WHERE id=LAST_INSERT_ID()")->execute([json_encode(['changes'=>$changes],JSON_UNESCAPED_UNICODE)]);
  }
}
2.2 Contoh Pemakaian
Verifikasi Administrasi (adm_do.php) ganti audit_log(...) → audit_diff(...):


require_once __DIR__.'/../../lib/audit_diff.php';
$beforeMin = ['status'=>$before['status']];
$afterMin  = ['status'=>$map[$act]['status']];
audit_diff($pdo,'proposal.update_status','proposal',$id,$beforeMin,$afterMin);

SPJ validasi:


audit_diff($pdo,'spj.validate','spj',$id, ['status'=>$oldStatus], ['status'=>$status]);

Ubah RAB (jika Anda buat endpoint edit item):


audit_diff($pdo,'rab.update_item','proposal_rab_item',$iid,$beforeRow,$afterRow,['kategori','uraian','jumlah','harga_satuan']);




3) Middleware Kebijakan Hak Akses (Role + Jurusan/Prodi)
3.1 Policy Middleware
lib/policy.php (baru)
<?php
require_once __DIR__.'/scope.php';

/**
 * Periksa akses terhadap sebuah proposal.
 * Mode: 'view' atau 'edit'
 */
function can_access_proposal(PDO $pdo, int $proposal_id, string $mode='view'): bool {
  if (has_role('admin','manajer_skema','verifikator','pimpinan')) return true;
  $uid = (int)($_SESSION['user']['id'] ?? 0);
  if (!$uid) return false;

  // pemilik (ketua) selalu boleh view/edit sampai status terkunci
  $st = $pdo->prepare("SELECT dosen_ketua_id, prodi_id, status FROM proposal WHERE id=?");
  $st->execute([$proposal_id]); $p=$st->fetch();
  if (!$p) return false;

  if ((int)$p['dosen_ketua_id'] === $uid) {
    if ($mode==='edit') {
      return in_array($p['status'], ['draft','revisi','submitted'], true);
    }
    return true;
  }

  // dosen satu prodi boleh VIEW (bukan edit) jika kebijakan kampus mengizinkan
  if ($mode==='view') {
    $up = $pdo->prepare("SELECT prodi_id FROM users WHERE id=?"); $up->execute([$uid]);
    if ((int)$up->fetchColumn() === (int)$p['prodi_id']) return true;
  }

  // reviewer yang ditugaskan → boleh view (dan input penilaian via modul khusus)
  if (has_role('reviewer') && $mode==='view') {
    $rv = $pdo->prepare("SELECT COUNT(*) FROM review_penugasan WHERE proposal_id=? AND reviewer_id=?");
    $rv->execute([$proposal_id,$uid]); if ((int)$rv->fetchColumn()>0) return true;
  }

  return false;
}


3.2 Penggunaan
Di halaman detail/ubah proposal: gantikan kombinasi user_scope_clause dengan:


if (!can_access_proposal($pdo, $pid, 'view')) { require __DIR__.'/../error/403.php'; exit; }

Pada form edit (RAB, Lampiran, dsb): gunakan can_access_proposal($pdo,$pid,'edit') untuk mengunci ketika status tidak lagi boleh diubah.




4) Impor/Ekspor Data Master (Jurusan/Prodi/Skema)
4.1 Routing
case 'master_index':  require __DIR__.'/pages/master/index.php'; break;
case 'master_export': require __DIR__.'/pages/master/export.php'; break;
case 'master_import': require __DIR__.'/pages/master/import.php'; break;

Tambahkan menu (admin saja) di partials/navbar.php:
<?php if (has_role('admin')): ?>
  <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/index.php?page=master_index">Data Master</a></li>
<?php endif; ?>

4.2 Halaman Indeks Master
pages/master/index.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_login(); require_any_role(['admin']);

include __DIR__.'/../../partials/header.php';
include __DIR__.'/../../partials/navbar.php';
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h6 class="mb-0">Data Master</h6>
    <div>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=master_export&type=jurusan">Export Jurusan</a>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=master_export&type=prodi">Export Prodi</a>
      <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=master_export&type=skema">Export Skema</a>
    </div>
  </div>
  <div class="card-body">
    <form class="row g-2" method="post" action="<?= e(BASE_URL) ?>/index.php?page=master_import" enctype="multipart/form-data">
      <div class="col-md-3">
        <select name="type" class="form-select" required>
          <option value="jurusan">Jurusan</option>
          <option value="prodi">Prodi</option>
          <option value="skema">Skema Hibah</option>
        </select>
      </div>
      <div class="col-md-5"><input type="file" name="file" class="form-control" accept=".csv" required></div>
      <div class="col-md-2"><button class="btn btn-primary">Impor CSV</button></div>
    </form>
    <p class="small text-muted mt-3">Format CSV: <br>Jurusan: <code>nama</code><br>Prodi: <code>jurusan,nama</code><br>Skema: <code>nama_skema, tahun_anggaran (opsional tampung di kegiatan), pendana</code></p>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

4.3 Ekspor
pages/master/export.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_login(); require_any_role(['admin']);

$type=$_GET['type'] ?? 'jurusan';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$type.'.csv"');
$out=fopen('php://output','w');

if ($type==='jurusan') {
  fputcsv($out,['nama']);
  foreach($pdo->query("SELECT nama FROM jurusan ORDER BY nama") as $r) fputcsv($out,[$r['nama']]);
} elseif ($type==='prodi') {
  fputcsv($out,['jurusan','nama']);
  $sql="SELECT j.nama jurusan, p.nama FROM prodi p JOIN jurusan j ON j.id=p.jurusan_id ORDER BY j.nama,p.nama";
  foreach($pdo->query($sql) as $r) fputcsv($out,[$r['jurusan'],$r['nama']]);
} else { // skema
  fputcsv($out,['nama_skema','tahun_anggaran','pendana']);
  $sql="SELECT sh.nama_skema, ky.tahun_anggaran, sh.pendana FROM skema_hibah sh JOIN kegiatan ky ON ky.id=sh.kegiatan_id ORDER BY ky.tahun_anggaran DESC, sh.nama_skema";
  foreach($pdo->query($sql) as $r) fputcsv($out,[$r['nama_skema'],$r['tahun_anggaran'],$r['pendana']]);
}
fclose($out); exit;


4.4 Impor
pages/master/import.php
<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_login(); require_any_role(['admin']);

$type=$_POST['type'] ?? '';
if (!isset($_FILES['file']) || $_FILES['file']['error']!==UPLOAD_ERR_OK) {
  flash_set('app','File tidak valid','danger'); header('Location: '.BASE_URL.'/index.php?page=master_index'); exit;
}
$rows = file($_FILES['file']['tmp_name'], FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES);
$ins=0; $skip=0; $pdo->beginTransaction();
try{
  if ($type==='jurusan') {
    $st=$pdo->prepare("INSERT IGNORE INTO jurusan (nama) VALUES (?)");
    foreach($rows as $line){ $c=str_getcsv($line); $nm=trim($c[0]??''); if(!$nm){$skip++;continue;} $st->execute([$nm]); $ins+=$st->rowCount(); }
  } elseif ($type==='prodi') {
    $stj=$pdo->prepare("SELECT id FROM jurusan WHERE nama=?");
    $sti=$pdo->prepare("INSERT IGNORE INTO prodi (jurusan_id,nama) VALUES (?,?)");
    foreach($rows as $line){ $c=str_getcsv($line); $jur=trim($c[0]??''); $nm=trim($c[1]??''); if(!$jur||!$nm){$skip++;continue;}
      $stj->execute([$jur]); $jid=(int)$stj->fetchColumn(); if(!$jid){$skip++;continue;}
      $sti->execute([$jid,$nm]); $ins+=$sti->rowCount();
    }
  } else { // skema
    // catatan: untuk kesederhanaan, jika tahun_anggaran belum ada, buat kegiatan baru
    $stk=$pdo->prepare("SELECT id FROM kegiatan WHERE tahun_anggaran=?");
    $insK=$pdo->prepare("INSERT INTO kegiatan (tahun_anggaran,nama_kegiatan) VALUES (?,?)");
    $insS=$pdo->prepare("INSERT IGNORE INTO skema_hibah (kegiatan_id,nama_skema,pendana) VALUES (?,?,?)");
    foreach($rows as $line){ $c=str_getcsv($line);
      $nm=trim($c[0]??''); $th=(int)trim($c[1]??'0'); $pd=trim($c[2]??'internal');
      if(!$nm || $th<=0){ $skip++; continue; }
      $stk->execute([$th]); $kid=(int)$stk->fetchColumn();
      if(!$kid){ $insK->execute([$th,'Kegiatan TA '.$th]); $kid=(int)$pdo->lastInsertId(); }
      $insS->execute([$kid,$nm,$pd]); $ins+=$insS->rowCount();
    }
  }
  $pdo->commit(); flash_set('app',"Impor $type selesai. Tambah: $ins, lewati: $skip",'success');
} catch(Throwable $e){
  $pdo->rollBack(); flash_set('app','Gagal impor: '.$e->getMessage(),'danger');
}
header('Location: '.BASE_URL.'/index.php?page=master_index');



5) Stub SSO (Single Sign-On)
Tujuan: menyediakan alur login “seolah” SSO untuk prototyping (tanpa provider eksternal). Nanti bisa diganti OIDC/SAML sungguhan.
5.1 Konfigurasi
config/config.php (tambahkan):
define('SSO_ENABLED', true);
define('SSO_FAKE_SHARED_SECRET', 'dev-shared-secret'); // ganti di produksi

5.2 Routing
case 'sso_login':   require __DIR__.'/pages/auth/sso_login.php'; break;
case 'sso_callback':require __DIR__.'/pages/auth/sso_callback.php'; break;

Tambahkan tombol pada halaman login (pages/auth/login.php) jika diinginkan:
<?php if (SSO_ENABLED): ?>

<a class="btn btn-outline-dark w-100 mt-2" href="<?= e(BASE_URL) ?>/index.php?page=sso_login">Masuk via SSO (Stub)</a>

<?php endif; ?>

5.3 Implementasi Stub
pages/auth/sso_login.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../lib/helpers.php';

// Di sistem nyata, ini redirect ke IdP. Di stub, kita tampilkan form "ticket" + email.
?>
<?php include __DIR__.'/../../partials/header.php'; include __DIR__.'/../../partials/navbar.php'; ?>
<div class="card shadow-sm">
  <div class="card-header bg-white"><h6 class="mb-0">SSO Stub</h6></div>
  <div class="card-body">
    <form method="post" action="<?= e(BASE_URL) ?>/index.php?page=sso_callback">
      <div class="mb-2"><label class="form-label">Email Institusi</label><input name="email" type="email" class="form-control" required></div>
      <div class="mb-2"><label class="form-label">Nama</label><input name="nama" class="form-control" required></div>
      <div class="mb-2"><label class="form-label">Ticket</label><input name="ticket" class="form-control" placeholder="isi apa saja untuk prototipe" required></div>
      <input type="hidden" name="sig" value="<?= hash('sha256', SSO_FAKE_SHARED_SECRET) ?>">
      <button class="btn btn-primary">Lanjut</button>
    </form>
  </div>
</div>
<?php include __DIR__.'/../../partials/footer.php'; ?>

pages/auth/sso_callback.php

<?php
require_once __DIR__.'/../../config/config.php';
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../lib/flash.php';
require_once __DIR__.'/../../lib/helpers.php';
require_once __DIR__.'/../../lib/audit.php';

if (!SSO_ENABLED) { http_response_code(404); exit; }
$email = strtolower(trim($_POST['email'] ?? ''));
$nama  = trim($_POST['nama'] ?? '');
$ticket= trim($_POST['ticket'] ?? '');
$sig   = $_POST['sig'] ?? '';

if (!$email || !$nama || !$ticket || $sig !== hash('sha256', SSO_FAKE_SHARED_SECRET)) {
  flash_set('app','SSO gagal: parameter tidak valid','danger');
  redirect('index.php?page=login');
}

// Cari user, jika tidak ada → buat user role default "dosen"
$st=$pdo->prepare("SELECT * FROM users WHERE email=?"); $st->execute([$email]); $u=$st->fetch();
if (!$u) {
  $pdo->prepare("INSERT INTO users (email,password_hash,nama_lengkap,roles,is_active) VALUES (?,?,?,?,1)")
      ->execute([$email,password_hash(bin2hex(random_bytes(8)), PASSWORD_BCRYPT),$nama,'dosen']);
  $uid = (int)$pdo->lastInsertId();
  audit_log($pdo,'sso.create_user','users',$uid,null,['email'=>$email,'roles'=>'dosen']);
  $st=$pdo->prepare("SELECT * FROM users WHERE id=?"); $st->execute([$uid]); $u=$st->fetch();
}

if ((int)$u['is_active']!==1) {
  flash_set('app','Akun tidak aktif','danger'); redirect('index.php?page=login');
}

// Login
$_SESSION['user'] = [
  'id'=>(int)$u['id'], 'email'=>$u['email'], 'nama_lengkap'=>$u['nama_lengkap'],
  'roles'=>$u['roles']
];
audit_log($pdo,'sso.login','users',$u['id'],null,['ticket'=>$ticket]);
redirect('index.php?page=dashboard');

Nanti saat integrasi OIDC/SAML, ganti sso_login untuk redirect ke IdP dan sso_callback untuk memverifikasi token (ID Token/JWT atau SAML assertion) dan mapping atribut (email, nama, prodi, role).

Kesimpulan / Rekomendasi
RAB kini dapat diisi cepat via editor massal dan CSV import/export, mempermudah onboarding proposal.


Audit ditingkatkan dengan diff field-level sehingga jejak perubahan lebih diagnostik.


Policy middleware menyatukan aturan role + prodi/jurusan (view/edit), memudahkan konsistensi keamanan.


Data master dapat dikelola lewat CSV sederhana (jurusan/prodi/skema) agar sinkronisasi dengan data institusi cepat.


SSO stub mempersiapkan integrasi autentikasi institusional tanpa menghambat prototyping.
