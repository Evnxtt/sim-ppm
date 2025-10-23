<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();

$kontrak_id = (int)($_GET['kontrak_id'] ?? 0);
$params = [];
// Note: This query assumes the spj table has a kontrak_id field
// If getting 'Unknown column' error, the database schema needs to be updated to include this field
// The field should link spj records to kontrak records
$params = [];
$sql = "SELECT s.id, s.kontrak_id, s.status_verifikasi AS status, p.created_at, NULL AS catatan_validasi,
               k.nomor AS nomor_kontrak, p.kode, p.judul
        FROM spj s
        JOIN kontrak k ON k.id=s.kontrak_id
        JOIN proposal p ON p.id=k.proposal_id
        WHERE 1=1";
if ($kontrak_id > 0) {
    $sql .= " AND s.kontrak_id=:kid";
    $params[':kid'] = $kontrak_id;
}
$page = max(1, (int)($_GET['p'] ?? 1));
$per = 25;
$offset = ($page - 1) * $per;
$sql .= " ORDER BY s.id DESC LIMIT " . (int)$per . " OFFSET " . (int)$offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();


// daftar kontrak milik saya (dosen ketua) atau semua untuk admin/keuangan
$ops = [];
if (has_role('admin', 'manajer_skema', 'keuangan')) {
    $ops = $pdo->query("SELECT k.id, k.nomor AS nomor_kontrak, p.kode FROM kontrak k JOIN proposal p ON p.id=k.proposal_id ORDER BY k.id DESC")->fetchAll();
} else {
    $me = $_SESSION['user']['id'];
    $q2 = $pdo->prepare("SELECT k.id, k.nomor AS nomor_kontrak, p.kode FROM kontrak k JOIN proposal p ON p.id=k.proposal_id WHERE p.dosen_ketua_id=? ORDER BY k.id DESC");
    $q2->execute([$me]);
    $ops = $q2->fetchAll();
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>


<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">SPJ</h6>
    <div>
        <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
            <input type="hidden" name="page" value="spj_index">
            <select name="kontrak_id" class="form-select form-select-sm me-2">
                <option value="0">Semua Kontrak</option>
                <?php foreach ($ops as $o): ?>
                    <option value="<?= (int)$o['id'] ?>" <?= $kontrak_id === (int)$o['id'] ? 'selected' : '' ?>>
                        <?= e($o['nomor_kontrak'] . ' — ' . $o['kode']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-secondary">Terapkan</button>
        </form>
        <a class="btn btn-sm btn-primary ms-2" href="<?= e(BASE_URL) ?>/index.php?page=spj_add">+ Buat SPJ</a>
    </div>
</div>

<?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kontrak</th>
                        <th>Proposal</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['nomor_kontrak']) ?></td>
                            <td><?= e($r['kode']) ?> — <span class="text-truncate d-inline-block" style="max-width:380px"><?= e($r['judul']) ?></span></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td><?= e($r['catatan_validasi'] ?? '') ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=spj_detail&id=<?= (int)$r['id'] ?>">Detail</a>
                                <?php if (has_role('keuangan', 'admin', 'manajer_skema')): ?>
                                    <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=spj_validasi&id=<?= (int)$r['id'] ?>">Validasi</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="6" class="text-muted">Belum ada SPJ</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>