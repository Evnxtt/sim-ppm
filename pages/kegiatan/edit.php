<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM kegiatan WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    flash_set('app', 'Data tidak ditemukan', 'warning');
    redirect('index.php?page=kegiatan_index');
}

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
    if (!in_array($status, ['draft', 'dibuka', 'ditutup', 'arsip'], true)) $errors[] = 'Status tidak valid.';

    if (!$errors) {
        $stmt = $pdo->prepare("UPDATE kegiatan SET nama=?, tahun_anggaran=?, tanggal_mulai=?, tanggal_selesai=?, status=? WHERE id=?");
        $stmt->execute([$nama, $tahun, $tgl_mulai, $tgl_selesai, $status, $id]);
        flash_set('app', 'Perubahan disimpan', 'success');
        redirect('index.php?page=kegiatan_index');
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Edit Kegiatan</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>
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
                        <?php foreach (['draft', 'dibuka', 'ditutup', 'arsip'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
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