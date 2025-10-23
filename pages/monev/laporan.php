<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/audit.php';

audit_log($pdo, 'monev.upload_report', 'monev_laporan', $pdo->lastInsertId(), null, ['jenis' => $jenis]);

require_login();

$pid = (int)($_GET['id'] ?? 0);
$pr = $pdo->prepare("SELECT id,kode,judul FROM proposal WHERE id=?");
$pr->execute([$pid]);
$p = $pr->fetch();
if (!$p) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=monev_index');
}

$rows = $pdo->prepare("SELECT * FROM monev_laporan WHERE proposal_id=? ORDER BY id DESC");
$rows->execute([$pid]);
$lap = $rows->fetchAll();

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $jenis = $_POST['jenis'] ?? 'kemajuan';
    $tgl = $_POST['tanggal_upload'] ?? date('Y-m-d');
    $url = trim($_POST['file_url'] ?? '');
    $ring = trim($_POST['ringkasan'] ?? '');
    if (!in_array($jenis, ['kemajuan', 'akhir'], true)) $errors[] = 'Jenis tidak valid.';
    if ($url === '') $errors[] = 'Link file wajib.';
    if (!$errors) {
        $pdo->prepare("INSERT INTO monev_laporan (proposal_id, jenis, tanggal_upload, file_url, ringkasan) VALUES (?,?,?,?,?)")
            ->execute([$pid, $jenis, $tgl, $url, $ring]);
        flash_set('app', 'Laporan diunggah', 'success');
        redirect('index.php?page=monev_laporan&id=' . $pid);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Laporan — <?= e($p['kode']) ?></h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <form class="row g-3 align-items-end mb-3" method="post">
            <?= csrf_field() ?>
            <div class="col-md-3"><label class="form-label">Jenis</label>
                <select name="jenis" class="form-select">
                    <option value="kemajuan">Kemajuan</option>
                    <option value="akhir">Akhir</option>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Tanggal</label><input type="date" name="tanggal_upload" class="form-control" value="<?= e(date('Y-m-d')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Link File</label><input name="file_url" class="form-control" placeholder="URL drive/repo"></div>
            <div class="col-12"><label class="form-label">Ringkasan</label><textarea name="ringkasan" rows="3" class="form-control"></textarea></div>
            <div class="col-12"><button class="btn btn-primary">Unggah</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th>File</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lap as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['jenis']) ?></td>
                            <td><?= e($r['tanggal_upload']) ?></td>
                            <td><?= $r['file_url'] ? '<a target="_blank" href="' . e($r['file_url']) . '">Buka</a>' : '-' ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($r['status']) ?></span></td>
                            <td><?= e($r['catatan'] ?? '') ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$lap): ?>
                        <tr>
                            <td colspan="6" class="text-muted">Belum ada laporan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>