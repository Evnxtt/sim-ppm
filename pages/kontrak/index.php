<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT k.id, k.nomor AS nomor_kontrak, k.tanggal AS tanggal_kontrak, k.nilai_disetujui AS nilai_kontrak, 'aktif' AS status,
               p.id AS proposal_id, p.kode, p.judul, s.nama_skema, ky.tahun_anggaran,
               (SELECT COUNT(*) FROM kontrak_termin t WHERE t.kontrak_id=k.id) AS jml_termin
        FROM kontrak k
        JOIN proposal p ON p.id=k.proposal_id
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan ky ON ky.id=s.kegiatan_id
        WHERE 1=1";
if ($q !== '') {
    $sql .= " AND (k.nomor LIKE :kw OR p.kode LIKE :kw OR p.judul LIKE :kw)";
    $params[':kw'] = "%$q%";
}
// Calculate total pages for pagination
$countSql = "SELECT COUNT(*) FROM kontrak k
             JOIN proposal p ON p.id=k.proposal_id
             JOIN skema_hibah s ON s.id=p.skema_hibah_id
             JOIN kegiatan ky ON ky.id=s.kegiatan_id
             WHERE 1=1";
$countParams = [];
if ($q !== '') {
    $countSql .= " AND (k.nomor LIKE :kw OR p.kode LIKE :kw OR p.judul LIKE :kw)";
    $countParams[':kw'] = "%$q%";
}
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($countParams);
$total = (int)$countStmt->fetchColumn();
$total_pages = max(1, ceil($total / 25));

$page = max(1, (int)($_GET['p'] ?? 1));
$per = 25;
$off = ($page - 1) * $per;
$sql .= " ORDER BY k.id DESC LIMIT " . (int)$per . " OFFSET " . (int)$off;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// kandidat kontrak baru: proposal diterima tapi belum punya kontrak
$kandidat = $pdo->query("
  SELECT p.id, p.kode, p.judul, s.plafon_maks, p.total_usulan
  FROM proposal p
  JOIN skema_hibah s ON s.id=p.skema_hibah_id
  WHERE p.status='diterima' AND NOT EXISTS (SELECT 1 FROM kontrak k WHERE k.proposal_id=p.id)
  ORDER BY p.id DESC
")->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<nav>
    <ul class="pagination pagination-sm">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_index&p=<?= $i ?>"> <?= $i ?> </a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Kontrak & Termin</h6>
    <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
        <input type="hidden" name="page" value="kontrak_index">
        <input class="form-control form-control-sm me-2" name="q" placeholder="Cari kontrak/proposal..." value="<?= e($q) ?>">
        <button class="btn btn-sm btn-outline-secondary">Cari</button>
    </form>
</div>
<?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>

<div class="card shadow-sm mb-3">
    <div class="card-header bg-white d-flex justify-content-between">
        <span>Daftar Kontrak</span>
        <?php if (has_role('admin', 'manajer_skema', 'keuangan')): ?>
            <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_create">+ Buat Kontrak</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nomor</th>
                        <th>Tanggal</th>
                        <th>Nilai (Rp)</th>
                        <th>Status</th>
                        <th>Proposal</th>
                        <th>Termin</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['nomor_kontrak']) ?></td>
                            <td><?= e($r['tanggal_kontrak']) ?></td>
                            <td><?= currency_idr((float)$r['nilai_kontrak']) ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td><?= e($r['kode']) ?> — <span class="text-truncate d-inline-block" style="max-width:360px"><?= e($r['judul']) ?></span></td>
                            <td><?= (int)$r['jml_termin'] ?></td>
                            <td><a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_view&id=<?= (int)$r['id'] ?>">Detail</a></td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="8" class="text-muted">Belum ada kontrak</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (has_role('admin', 'manajer_skema', 'keuangan')): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white">Kandidat Kontrak Baru (status: diterima)</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th>Total Usulan</th>
                            <th>Plafon Skema</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kandidat as $k): ?>
                            <tr>
                                <td><?= e($k['kode']) ?></td>
                                <td class="text-truncate" style="max-width:520px"><?= e($k['judul']) ?></td>
                                <td><?= currency_idr((float)$k['total_usulan']) ?></td>
                                <td><?= currency_idr((float)$k['plafon_maks']) ?></td>
                                <td><a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_create&pid=<?= (int)$k['id'] ?>">Buat</a></td>
                            </tr>
                        <?php endforeach;
                        if (!$kandidat): ?>
                            <tr>
                                <td colspan="5" class="text-muted">Tidak ada</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../../partials/footer.php'; ?>