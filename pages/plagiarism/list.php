<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

$pid = (int)($_GET['proposal_id'] ?? 0);
$stmt = $pdo->prepare("SELECT pc.*, p.kode FROM plagiarism_check pc JOIN proposal p ON p.id=pc.proposal_id WHERE pc.proposal_id=? ORDER BY pc.id DESC");
$stmt->execute([$pid]);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0">Hasil Cek Plagiarisme</h6>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=plag_check&proposal_id=<?= (int)$pid ?>">Cek Baru</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Sumber</th>
                        <th>Similarity</th>
                        <th>Dokumen</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['source']) ?></td>
                            <td class="<?= (float)$r['similarity'] >= 40 ? 'text-danger fw-semibold' : '' ?>"><?= (float)$r['similarity'] ?>%</td>
                            <td><?= $r['file_url'] ? '<a target="_blank" href="' . e($r['file_url']) . '">Buka</a>' : '-' ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td><?= e($r['checked_at']) ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="6" class="text-muted">Belum ada hasil</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>