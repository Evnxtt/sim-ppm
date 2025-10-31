<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/scope.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$q = trim($_GET['q'] ?? '');
$scope = user_scope_clause($pdo, 'p');
$params = $scope['params'];
$sql = "SELECT p.id, p.kode, p.judul, p.kata_kunci, p.status, s.nama_skema, k.tahun_anggaran,
        (SELECT COUNT(*) FROM penugasan_reviewer rp WHERE rp.proposal_id=p.id) AS jml_tugas
        FROM proposal p
        LEFT JOIN skema_hibah s ON s.id=p.skema_hibah_id
        LEFT JOIN kegiatan k ON k.id=s.kegiatan_id
        WHERE p.status IN ('lolos_adm','dinilai') AND {$scope['clause']}";
if ($q !== '') {
    $sql .= " AND (p.kode LIKE :kw OR p.judul LIKE :kw OR p.kata_kunci LIKE :kw)";
    $params[':kw'] = "%{$q}%";
}
$sql .= " ORDER BY k.tahun_anggaran DESC, p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// daftar reviewer umum (fallback)
$rv = $pdo->query("SELECT u.id, u.nama_lengkap, u.email
                   FROM users u
                   JOIN user_role ur ON ur.user_id=u.id
                   JOIN roles r ON r.id=ur.role_id
                   WHERE r.name='reviewer' AND u.is_active=1
                   ORDER BY u.nama_lengkap")->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0">Penugasan Reviewer</h6>
        <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
            <input type="hidden" name="page" value="rev_penugasan">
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
                        <th>Status</th>
                        <th>Tugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['kode']) ?></td>
                            <td style="max-width:500px"><?= e($r['judul']) ?></td>
                            <td><?= e($r['nama_skema'] ?? 'Skema Tidak Ditemukan') ?> (<?= e((string)($r['tahun_anggaran'] ?? 'N/A')) ?>)</td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td><?= (int)$r['jml_tugas'] ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=rev_assign&id=<?= (int)$r['id'] ?>">Assign & Rekomendasi</a>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="7" class="text-muted">Belum ada yang perlu ditugaskan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="alert alert-info mt-3">
            <strong>Catatan:</strong> Sistem butuh minimal 2 reviewer per proposal. Anda dapat melihat rekomendasi berbasis kata kunci pada halaman “Assign & Rekomendasi”.
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>