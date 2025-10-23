<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$prop = $pdo->prepare("SELECT id,kode,judul,status FROM proposal WHERE id=?");
$prop->execute([$pid]);
$p = $prop->fetch();
if (!$p) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=monev_index');
}
$stmt = $pdo->prepare("SELECT dosen_ketua_id FROM proposal WHERE id=?");
$stmt->execute([$pid]);
if (!has_role('admin', 'manajer_skema', 'verifikator') && (int)$_SESSION['user']['id'] !== (int)$stmt->fetchColumn()) {
    require __DIR__ . '/../error/403.php';
    exit;
}

$rows = $pdo->prepare("SELECT * FROM monev_logbook WHERE proposal_id=? ORDER BY tanggal DESC, id DESC");
$rows->execute([$pid]);
$log = $rows->fetchAll();

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $tgl = $_POST['tanggal'] ?? date('Y-m-d');
    $akt = trim($_POST['aktivitas'] ?? '');
    $prog = (float)($_POST['progres_persen'] ?? 0);
    $kend = trim($_POST['kendala'] ?? '');
    if ($akt === '') $errors[] = 'Aktivitas wajib.';
    if ($prog < 0 || $prog > 100) $errors[] = 'Progress 0–100.';
    if (!$errors) {
        $pdo->prepare("INSERT INTO monev_logbook (proposal_id,tanggal,aktivitas,progres_persen,kendala,created_by) VALUES (?,?,?,?,?,?)")
            ->execute([$pid, $tgl, $akt, $prog, $kend, $_SESSION['user']['id']]);
        flash_set('app', 'Logbook tersimpan', 'success');
        redirect('index.php?page=monev_logbook&id=' . $pid);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Logbook — <?= e($p['kode']) ?></h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <form class="row g-3 align-items-end mb-3" method="post">
            <?= csrf_field() ?>
            <div class="col-md-2"><label class="form-label">Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?= e(date('Y-m-d')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Aktivitas</label><input name="aktivitas" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label">Progress %</label><input name="progres_persen" type="number" min="0" max="100" step="0.1" class="form-control" value="0"></div>
            <div class="col-md-2"><label class="form-label">Kendala</label><input name="kendala" class="form-control"></div>
            <div class="col-12"><button class="btn btn-primary">Tambah</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tanggal</th>
                        <th>Aktivitas</th>
                        <th>Progress</th>
                        <th>Kendala</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($log as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['tanggal']) ?></td>
                            <td><?= e($r['aktivitas']) ?></td>
                            <td><?= (float)$r['progres_persen'] ?>%</td>
                            <td><?= e($r['kendala']) ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$log): ?><tr>
                            <td colspan="5" class="text-muted">Belum ada catatan</td>
                        </tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>