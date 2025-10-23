<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$skema_id = (int)($_GET['skema_id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, k.nama AS nama_kegiatan, k.tahun_anggaran
                       FROM skema_hibah s JOIN kegiatan k ON k.id=s.kegiatan_id WHERE s.id=?");
$stmt->execute([$skema_id]);
$skema = $stmt->fetch();
if (!$skema) {
    flash_set('app', 'Skema tidak ditemukan', 'warning');
    redirect('index.php?page=skema_index');
}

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
        if ($prodi_id <= 0) $errors[] = 'Pilih prodi.';
        if ($kuota < 0) $errors[] = 'Kuota harus ≥ 0.';
        if (!is_numeric($max_plafon) || $max_plafon < 0) $errors[] = 'Plafon per proposal tidak valid.';
        if (!$errors) {
            // upsert sederhana
            $stmt = $pdo->prepare("INSERT INTO skema_kuota (skema_id, prodi_id, kuota, max_plafon_per_proposal)
                             VALUES (?,?,?,?)
                             ON DUPLICATE KEY UPDATE kuota=VALUES(kuota), max_plafon_per_proposal=VALUES(max_plafon_per_proposal)");
            $stmt->execute([$skema_id, $prodi_id, $kuota, $max_plafon]);
            flash_set('app', 'Kuota disimpan', 'success');
            redirect('index.php?page=skema_kuota&skema_id=' . $skema_id);
        }
    }

    if ($action === 'delete' && !$errors) {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM skema_kuota WHERE id=? AND skema_id=?");
        $stmt->execute([$id, $skema_id]);
        if ($stmt->rowCount() > 0) flash_set('app', 'Kuota dihapus', 'success');
        else flash_set('app', 'Data tidak ditemukan', 'warning');
        redirect('index.php?page=skema_kuota&skema_id=' . $skema_id);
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
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <form class="row g-3 align-items-end mb-4" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="col-md-5">
                <label class="form-label">Prodi</label>
                <select name="prodi_id" class="form-select" required>
                    <option value="">-- Pilih --</option>
                    <?php foreach ($prodi as $p): ?>
                        <option value="<?= (int)$p['id'] ?>">
                            <?= e($p['jurusan'] . ' — ' . $p['nama'] . ' (' . $p['kode'] . ')') ?>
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
                    <tr>
                        <th>#</th>
                        <th>Jurusan</th>
                        <th>Prodi</th>
                        <th>Kuota</th>
                        <th>Plafon/Proposal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kuota_rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['jurusan']) ?></td>
                            <td><?= e($r['prodi'] . ' (' . $r['kode'] . ')') ?></td>
                            <td><?= (int)$r['kuota'] ?></td>
                            <td><?= number_format((float)$r['max_plafon_per_proposal'], 0, ',', '.') ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Hapus baris kuota ini?')" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$kuota_rows): ?>
                        <tr>
                            <td colspan="6" class="text-muted">Belum ada kuota</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <a class="btn btn-secondary mt-3" href="<?= e(BASE_URL) ?>/index.php?page=skema_index">Kembali</a>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>