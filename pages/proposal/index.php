<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/listing.php';

require_login();

$me = $_SESSION['user'];
$filter = $_GET['f'] ?? 'mine'; // mine|all|status:<status>
$q     = $_GET['q'] ?? null;
$status = $_GET['status'] ?? null;
$year  = (int)($_GET['year'] ?? 0);
$prodi = (int)($_GET['prodi_id'] ?? 0);
$page  = (int)($_GET['p'] ?? 1);

$list = proposal_listing($pdo, ['q' => $q, 'status' => $status, 'year' => $year, 'prodi_id' => $prodi, 'page' => $page, 'per' => 25]);
$rows = $list['rows'];
$pages = $list['pages'];
$cur = $list['page'];

$params = [];
$sql = "SELECT p.id, p.kode, p.judul, p.status, p.total_usulan,
               u.nama_lengkap AS ketua, s.nama_skema, k.tahun_anggaran
        FROM proposal p
        JOIN users u ON u.id = p.dosen_ketua_id
        JOIN skema_hibah s ON s.id = p.skema_hibah_id
        JOIN kegiatan k ON k.id = s.kegiatan_id
        WHERE 1=1 ";

if ($q !== '') {
    $sql .= " AND (p.kode LIKE :kw OR p.judul LIKE :kw OR s.nama_skema LIKE :kw) ";
    $params[':kw'] = "%{$q}%";
}

if (strpos($filter, 'status:') === 0) {
    $st = substr($filter, 7);
    $sql .= " AND p.status = :st ";
    $params[':st'] = $st;
} else {
    if ($filter === 'mine' && !has_role('admin', 'manajer_skema', 'verifikator')) {
        $sql .= " AND p.dosen_ketua_id = :me ";
        $params[':me'] = $me['id'];
    } elseif ($filter === 'mine') {
        $sql .= " AND p.dosen_ketua_id = :me ";
        $params[':me'] = $me['id'];
    } // 'all' -> no extra
}

$sql .= " ORDER BY k.tahun_anggaran DESC, p.id DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Proposal</h6>
    <div class="d-flex gap-2">
        <form class="d-inline-flex" method="get" action="<?= e(BASE_URL) ?>/index.php">
            <input type="hidden" name="page" value="proposal_index">
            <input class="form-control form-control-sm me-2" name="q" placeholder="Cari kode/judul/skema..." value="<?= e($q) ?>">
            <select name="f" class="form-select form-select-sm me-2">
                <option value="mine" <?= $filter === 'mine' ? 'selected' : '' ?>>Milik Saya</option>
                <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Semua</option>
                <?php foreach (['draft', 'submitted', 'lolos_adm', 'dinilai', 'revisi', 'ditolak', 'diterima', 'dikontrak', 'berjalan', 'monev', 'selesai'] as $st): ?>
                    <option value="status:<?= e($st) ?>" <?= $filter === "status:$st" ? 'selected' : '' ?>>Status: <?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-outline-secondary">Terapkan</button>
        </form>
        <a class="btn btn-sm btn-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_create">+ Buat Proposal</a>
    </div>
</div>

<?php if ($f = flash_get('app')): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=export_proposal_csv">Export CSV</a>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Judul</th>
                        <th>Skema (TA)</th>
                        <th>Ketua</th>
                        <th>Total (Rp)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['kode']) ?></td>
                            <td style="max-width:460px"><?= e($r['judul']) ?></td>
                            <td><?= e($r['nama_skema']) ?> (<?= e((string)$r['tahun_anggaran']) ?>)</td>
                            <td><?= e($r['ketua']) ?></td>
                            <td><?= currency_idr((float)$r['total_usulan']) ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td class="d-flex flex-wrap gap-1">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>">Detail</a>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_edit&id=<?= (int)$r['id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_members&id=<?= (int)$r['id'] ?>">Anggota</a>
                                <a class="btn btn-sm btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=proposal_mitra&id=<?= (int)$r['id'] ?>">Mitra</a>
                                <a class="btn btn-sm btn-outline-dark" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= (int)$r['id'] ?>">RAB</a>
                                <a class="btn btn-sm btn-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_submit&id=<?= (int)$r['id'] ?>">Submit</a>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="8" class="text-muted">Belum ada data</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>