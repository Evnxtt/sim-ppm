<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'pimpinan']);

// ringkasan dari view agregat
$sql = "SELECT p.id, p.kode, p.judul, p.status, s.nama_skema, k.tahun_anggaran,
               x.jumlah_review, x.rerata_skor, x.vote_terima, x.vote_revisi, x.vote_tolak
        FROM proposal p
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan k ON k.id=s.kegiatan_id
        LEFT JOIN vw_review_summary x ON x.proposal_id=p.id
        WHERE p.status IN ('dinilai','revisi','ditolak','diterima')";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Keputusan Pleno</h6>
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
                        <th>Review</th>
                        <th>Rerata</th>
                        <th>✔</th>
                        <th>~</th>
                        <th>✖</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['kode']) ?></td>
                            <td style="max-width:520px"><?= e($r['judul']) ?></td>
                            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
                            <td><?= (int)($r['jumlah_review'] ?? 0) ?></td>
                            <td><?= number_format((float)($r['rerata_skor'] ?? 0), 1) ?></td>
                            <td><?= (int)($r['vote_terima'] ?? 0) ?></td>
                            <td><?= (int)($r['vote_revisi'] ?? 0) ?></td>
                            <td><?= (int)($r['vote_tolak'] ?? 0) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=pleno_final&id=<?= (int)$r['id'] ?>&d=terima">Tetapkan: Terima</a>
                                <a class="btn btn-sm btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=pleno_final&id=<?= (int)$r['id'] ?>&d=revisi">Tetapkan: Revisi</a>
                                <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=pleno_final&id=<?= (int)$r['id'] ?>&d=tolak">Tetapkan: Tolak</a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="10" class="text-muted">Belum ada kandidat keputusan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>