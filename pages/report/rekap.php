<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/scope.php';
require_login();
require_any_role(['admin', 'manajer_skema', 'pimpinan', 'verifikator']);

$year = (int)($_GET['year'] ?? 0);
$skema = (int)($_GET['skema_id'] ?? 0);
$prodi = (int)($_GET['prodi_id'] ?? 0);
$st   = ($_GET['status'] ?? '');

$sc = user_scope_clause($pdo, 'p');
$w = [$sc['clause']];
$pr = $sc['params'];
if ($year > 0) {
    $w[] = "ky.tahun_anggaran=:yr";
    $pr[':yr'] = $year;
}
if ($skema > 0) {
    $w[] = "sh.id=:sid";
    $pr[':sid'] = $skema;
}
if ($prodi > 0) {
    $w[] = "p.prodi_id=:pd";
    $pr[':pd'] = $prodi;
}
if ($st !== '') {
    $w[] = "p.status=:st";
    $pr[':st'] = $st;
}

$sql = "SELECT p.id,p.kode,p.judul,p.status,sh.nama_skema,ky.tahun_anggaran,pr.nama AS prodi,j.nama AS jurusan,
             COALESCE( (SELECT SUM(subtotal) FROM proposal_rab_item WHERE proposal_id=p.id), 0) AS total_rab,
             COALESCE( (SELECT SUM(nilai_kontrak) FROM kontrak WHERE proposal_id=p.id), 0) AS total_kontrak
      FROM proposal p
      JOIN skema_hibah sh ON sh.id=p.skema_hibah_id
      JOIN kegiatan ky ON ky.id=sh.kegiatan_id
      LEFT JOIN prodi pr ON pr.id=p.prodi_id
      LEFT JOIN jurusan j ON j.id=pr.jurusan_id
      WHERE " . implode(' AND ', $w) . "
      ORDER BY ky.tahun_anggaran DESC, sh.nama_skema, j.nama, pr.nama, p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($pr);
$rows = $stmt->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0">Rekap Proposal</h6>
        <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=export_excel_like&<?= http_build_query($_GET) ?>">Export</a>
    </div>
    <div class="card-body">
        <form class="row g-2 mb-3">
            <input type="hidden" name="page" value="report_rekap">
            <div class="col-md-2"><label class="form-label">Tahun</label>
                <select name="year" class="form-select">
                    <option value="0">Semua</option>
                    <?php foreach ($pdo->query("SELECT DISTINCT tahun_anggaran FROM kegiatan ORDER BY tahun_anggaran DESC")->fetchAll(PDO::FETCH_COLUMN) as $y) echo '<option ' . ($year == $y ? 'selected' : '') . ' value="' . $y . '">' . $y . '</option>'; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Skema</label>
                <select name="skema_id" class="form-select">
                    <option value="0">Semua</option>
                    <?php foreach ($pdo->query("SELECT id,nama_skema FROM skema_hibah ORDER BY nama_skema")->fetchAll() as $s) echo '<option ' . ($skema == $s['id'] ? 'selected' : '') . ' value="' . $s['id'] . '">' . e($s['nama_skema']) . '</option>'; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Prodi</label>
                <select name="prodi_id" class="form-select">
                    <option value="0">Semua</option>
                    <?php foreach ($pdo->query("SELECT p.id, CONCAT(j.nama,' - ',p.nama) nm FROM prodi p JOIN jurusan j ON j.id=p.jurusan_id ORDER BY j.nama,p.nama")->fetchAll() as $pd) echo '<option ' . ($prodi == $pd['id'] ? 'selected' : '') . ' value="' . $pd['id'] . '">' . e($pd['nm']) . '</option>'; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <?php foreach (['draft', 'submitted', 'adm_lulus', 'adm_tolak', 'adm_perbaikan', 'diterima', 'ditolak', 'revisi', 'dikontrak', 'berjalan', 'monev', 'selesai'] as $x) echo '<option ' . ($st === $x ? 'selected' : '') . ' value="' . $x . '">' . $x . '</option>'; ?>
                </select>
            </div>
            <div class="col-md-2"><label class="form-label">&nbsp;</label><button class="btn btn-primary w-100">Terapkan</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Judul</th>
                        <th>Skema</th>
                        <th>Tahun</th>
                        <th>Jurusan/Prodi</th>
                        <th>Status</th>
                        <th>Total RAB</th>
                        <th>Total Kontrak</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><a href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$r['id'] ?>"><?= e($r['kode']) ?></a></td>
                            <td><?= e($r['judul']) ?></td>
                            <td><?= e($r['nama_skema']) ?></td>
                            <td><?= (int)$r['tahun_anggaran'] ?></td>
                            <td><?= e(($r['jurusan'] ?? '-') . '/' . ($r['prodi'] ?? '-')) ?></td>
                            <td><span class="badge text-bg-light"><?= e($r['status']) ?></span></td>
                            <td><?= currency_idr((float)$r['total_rab']) ?></td>
                            <td><?= currency_idr((float)$r['total_kontrak']) ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?><tr>
                            <td colspan="8" class="text-muted">Tidak ada data</td>
                        </tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>