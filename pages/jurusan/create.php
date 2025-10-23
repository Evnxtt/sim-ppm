<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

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
    <div class="card-header bg-white">
        <h6 class="mb-0">Tambah Jurusan</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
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