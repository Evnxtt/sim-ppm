<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM skema_hibah WHERE id=?");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) {
    flash_set('app', 'Data tidak ditemukan', 'warning');
    redirect('index.php?page=skema_index');
}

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

    if ($kegiatan_id <= 0) $errors[] = 'Pilih kegiatan.';
    if ($nama_skema === '' || mb_strlen($nama_skema) < 3) $errors[] = 'Nama skema min 3 karakter.';
    if (!in_array($jenis, ['penelitian', 'pengabdian'], true)) $errors[] = 'Jenis tidak valid.';
    if (!is_numeric($pagu_total) || $pagu_total < 0) $errors[] = 'Pagu total tidak valid.';
    if (!is_numeric($plafon_maks) || $plafon_maks < 0) $errors[] = 'Plafon maks tidak valid.';
    if ($min_anggota < 1 || $max_anggota < $min_anggota) $errors[] = 'Rentang anggota tidak valid.';
    if (!in_array($status, ['aktif', 'nonaktif'], true)) $errors[] = 'Status tidak valid.';

    if (!$errors) {
        $stmt = $pdo->prepare("UPDATE skema_hibah
                           SET kegiatan_id=?, nama_skema=?, jenis=?, pagu_total=?, plafon_maks=?, min_anggota=?, max_anggota=?, status=?
                           WHERE id=?");
        $stmt->execute([$kegiatan_id, $nama_skema, $jenis, $pagu_total, $plafon_maks, $min_anggota, $max_anggota, $status, $id]);
        flash_set('app', 'Perubahan disimpan', 'success');
        redirect('index.php?page=skema_index');
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Edit Skema</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Kegiatan</label>
                    <select name="kegiatan_id" class="form-select" required>
                        <?php foreach ($kegiatan as $k): ?>
                            <option value="<?= (int)$k['id'] ?>" <?= ((int)$kegiatan_id === (int)$k['id']) ? 'selected' : '' ?>>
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
                        <?php foreach (['penelitian', 'pengabdian'] as $j): ?>
                            <option value="<?= e($j) ?>" <?= $jenis === $j ? 'selected' : '' ?>><?= e(ucfirst($j)) ?></option>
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
                        <?php foreach (['aktif', 'nonaktif'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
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