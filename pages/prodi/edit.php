<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM prodi WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    flash_set('app', 'Data tidak ditemukan', 'warning');
    redirect('index.php?page=prodi_index');
}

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
    if (!in_array($jenjang, ['D3', 'D4', 'S2', 'S3'], true)) $errors[] = 'Jenjang tidak valid.';
    if ($jurusan_id <= 0) $errors[] = 'Pilih jurusan.';

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM prodi WHERE kode = ? AND id <> ?");
        $stmt->execute([$kode, $id]);
        if ((int)$stmt->fetch()['c'] > 0) $errors[] = 'Kode prodi sudah digunakan.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("UPDATE prodi SET jurusan_id=?, kode=?, nama=?, jenjang=? WHERE id=?");
        $stmt->execute([$jurusan_id, $kode, $nama, $jenjang, $id]);
        flash_set('app', 'Perubahan disimpan', 'success');
        redirect('index.php?page=prodi_index');
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Edit Prodi</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div>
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
                        <?php foreach (['D3', 'D4', 'S2', 'S3'] as $jj): ?>
                            <option value="<?= e($jj) ?>" <?= $jenjang === $jj ? 'selected' : '' ?>><?= e($jj) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Jurusan</label>
                    <select name="jurusan_id" class="form-select" required>
                        <?php foreach ($jurusan as $j): ?>
                            <option value="<?= (int)$j['id'] ?>" <?= ((int)$jurusan_id === (int)$j['id']) ? 'selected' : '' ?>><?= e($j['nama']) ?></option>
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