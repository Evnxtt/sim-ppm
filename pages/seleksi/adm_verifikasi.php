<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT p.id, p.kode, p.judul, p.status, u.nama_lengkap AS ketua, s.nama_skema, k.tahun_anggaran
        FROM proposal p
        JOIN users u ON u.id=p.dosen_ketua_id
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan k ON k.id=s.kegiatan_id
        WHERE p.status IN ('submitted','revisi')";
if ($q !== '') {
    $sql .= " AND (p.kode LIKE :kw OR p.judul LIKE :kw OR u.nama_lengkap LIKE :kw)";
    $params[':kw'] = "%{$q}%";
}
$sql .= " ORDER BY k.tahun_anggaran DESC, p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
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
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Judul</th>
                        <th>Skema (TA)</th>
                        <th>Ketua</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['kode']) ?></td>
                            <td style="max-width:480px"><?= e($r['judul']) ?></td>
                            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
                            <td><?= e($r['ketua']) ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td class="d-flex gap-1">
                                <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=adm_do&id=<?= (int)$r['id'] ?>&act=lulus&csrf_token=<?= e(csrf_token()) ?>">Lolos Adm</a>
                                <a class="btn btn-sm btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=adm_do&id=<?= (int)$r['id'] ?>&act=perbaikan&csrf_token=<?= e(csrf_token()) ?>">Revisi</a>
                                <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=adm_do&id=<?= (int)$r['id'] ?>&act=tolak&csrf_token=<?= e(csrf_token()) ?>">Tolak</a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="7" class="text-muted">Tidak ada proposal menunggu verifikasi</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>