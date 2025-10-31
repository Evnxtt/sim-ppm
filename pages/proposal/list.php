<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
if (!has_role('admin','manajer_skema','verifikator','dosen','reviewer','pimpinan','keuangan')) {
    include __DIR__ . '/../error/403.php'; 
    exit; 
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';

// Ambil daftar proposal ringkas
$sql = "SELECT p.id, p.kode, p.judul, p.status, u.nama_lengkap AS ketua, s.nama_skema
        FROM proposal p
        JOIN users u ON u.id = p.dosen_ketua_id
        JOIN skema_hibah s ON s.id = p.skema_hibah_id
        ORDER BY p.id DESC LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$rows = $stmt->fetchAll();
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Daftar Proposal</h6>
        <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_create">+ Buat Proposal</a>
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
                        <th>Kode</th>
                        <th>Judul</th>
                        <th>Skema</th>
                        <th>Ketua</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= e($r['kode']) ?></td>
                        <td style="max-width: 420px"><?= e($r['judul']) ?></td>
                        <td><?= e($r['nama_skema']) ?></td>
                        <td><?= e($r['ketua']) ?></td>
                        <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                        <td>
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
                            <?php if (can_manage_proposal($r)): ?>
                                <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_edit&id=<?= (int)$r['id'] ?>">Edit</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; if (!$rows): ?>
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