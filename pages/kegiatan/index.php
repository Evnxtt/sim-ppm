<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT id, nama, tahun_anggaran, tanggal_mulai, tanggal_selesai, status, created_at
        FROM kegiatan";
if ($q !== '') {
    $sql .= " WHERE nama LIKE :kw OR tahun_anggaran = :thn";
    $params[':kw'] = "%{$q}%";
    if (preg_match('/^\d{4}$/', $q)) $params[':thn'] = $q;
    else $params[':thn'] = -1;
}
$sql .= " ORDER BY tahun_anggaran DESC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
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
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>TA</th>
                        <th>Mulai</th>
                        <th>Selesai</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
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
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="7" class="text-muted">Belum ada data</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>