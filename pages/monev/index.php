<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

$params = [];
$sql = "SELECT p.id, p.kode, p.judul, p.status, s.nama_skema, k.tahun_anggaran
      FROM proposal p
      JOIN skema_hibah s ON s.id=p.skema_hibah_id
      JOIN kegiatan k ON k.id=s.kegiatan_id
      WHERE p.status IN ('dikontrak','berjalan','monev','selesai')";
if (!has_role('admin', 'manajer_skema', 'verifikator', 'pimpinan')) {
    $sql .= " AND p.dosen_ketua_id=:me";
    $params[':me'] = $_SESSION['user']['id'];
}
$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Monitoring & Evaluasi</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Judul</th>
                        <th>Skema (TA)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['kode']) ?></td>
                            <td class="text-truncate" style="max-width:520px"><?= e($r['judul']) ?></td>
                            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=monev_logbook&id=<?= (int)$r['id'] ?>">Logbook</a>
                                <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=monev_laporan&id=<?= (int)$r['id'] ?>">Laporan</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="6" class="text-muted">Tidak ada</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>