<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

$me = $_SESSION['user']['id'];
$params = [];
$sql = "SELECT rp.id AS penugasan_id, p.id AS proposal_id, p.kode, p.judul, p.status, s.nama_skema, k.tahun_anggaran, 
               CASE WHEN n.id IS NOT NULL THEN 'completed' ELSE 'assigned' END AS status_tugas
        FROM penugasan_reviewer rp
        JOIN proposal p ON p.id=rp.proposal_id
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan k ON k.id=s.kegiatan_id
        LEFT JOIN penilaian n ON n.penugasan_id = rp.id
        WHERE (rp.reviewer_id = :me OR " . (has_role('admin', 'manajer_skema', 'verifikator') ? '1=1' : '0=1') . ")
        ORDER BY rp.id DESC
";
$params[':me'] = $me;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Penilaian Reviewer</h6>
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
                        <th>Status Proposal</th>
                        <th>Status Tugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['kode']) ?></td>
                            <td style="max-width:500px"><?= e($r['judul']) ?></td>
                            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status_tugas']) ?></span></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=rev_nilai&assign_id=<?= (int)$r['penugasan_id'] ?>">Nilai</a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['proposal_id'] ?>">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="7" class="text-muted">Tidak ada penugasan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>