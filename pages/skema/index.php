<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT s.id, s.nama_skema, s.jenis, s.pagu_total, s.plafon_maks, s.min_anggota, s.max_anggota, s.status,
               k.nama AS kegiatan, k.tahun_anggaran
        FROM skema_hibah s
        JOIN kegiatan k ON k.id = s.kegiatan_id";
if ($q !== '') {
    $sql .= " WHERE s.nama_skema LIKE :kw OR k.nama LIKE :kw OR k.tahun_anggaran = :thn";
    $params[':kw'] = "%{$q}%";
    $params[':thn'] = preg_match('/^\d{4}$/', $q) ? $q : -1;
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
                        <th>#</th>
                        <th>Skema</th>
                        <th>Jenis</th>
                        <th>Kegiatan (TA)</th>
                        <th>Plafon</th>
                        <th>Pagu</th>
                        <th>Anggota</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['nama_skema']) ?></td>
                            <td><?= e($r['jenis']) ?></td>
                            <td><?= e($r['kegiatan']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
                            <td><?= number_format((float)$r['plafon_maks'], 0, ',', '.') ?></td>
                            <td><?= number_format((float)$r['pagu_total'], 0, ',', '.') ?></td>
                            <td><?= (int)$r['min_anggota'] ?>–<?= (int)$r['max_anggota'] ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td class="d-flex gap-2">
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=skema_edit&id=<?= (int)$r['id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=skema_kuota&skema_id=<?= (int)$r['id'] ?>">Kuota</a>
                                <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=skema_delete&id=<?= (int)$r['id'] ?>"
                                    onclick="return confirm('Hapus skema ini? Data turunan (kuota) ikut terhapus.')">Hapus</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="9" class="text-muted">Belum ada data</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>