<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

$params = [];
$sql = "SELECT l.id, l.jenis, l.judul, l.tahun, l.status_verifikasi, p.kode
      FROM luaran l JOIN proposal p ON p.id=l.proposal_id WHERE 1=1";
if (!has_role('admin', 'manajer_skema', 'verifikator', 'pimpinan')) {
    $sql .= " AND p.dosen_ketua_id=:me";
    $params[':me'] = $_SESSION['user']['id'];
}
$sql .= " ORDER BY l.id DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// proposal aktif saya / semua
$ops = [];
if (has_role('admin', 'manajer_skema', 'verifikator', 'pimpinan')) {
    $ops = $pdo->query("SELECT id,kode FROM proposal WHERE status IN ('berjalan','monev','selesai','dikontrak') ORDER BY id DESC")->fetchAll();
} else {
    $q = $pdo->prepare("SELECT id,kode FROM proposal WHERE dosen_ketua_id=? AND status IN ('berjalan','monev','selesai','dikontrak') ORDER BY id DESC");
    $q->execute([$_SESSION['user']['id']]);
    $ops = $q->fetchAll();
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Luaran</h6>
    <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=luaran_add">+ Tambah Luaran</a>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Proposal</th>
                        <th>Jenis</th>
                        <th>Judul</th>
                        <th>Tahun</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['kode']) ?></td>
                            <td><?= e($r['jenis']) ?></td>
                            <td class="text-truncate" style="max-width:520px"><?= e($r['judul']) ?></td>
                            <td><?= e((string)$r['tahun']) ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status_verifikasi']) ?></span></td>
                            <td>
                                <?php if (has_role('admin', 'manajer_skema', 'verifikator')): ?>
                                    <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=luaran_verify&id=<?= (int)$r['id'] ?>">Verifikasi</a>
                                <?php endif; ?>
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