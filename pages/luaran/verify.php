<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/audit.php';
require_once __DIR__ . '/../../lib/notify_tpl.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$id = (int)($_GET['id'] ?? 0);
$row = $pdo->prepare("SELECT l.*, p.kode FROM luaran l JOIN proposal p ON p.id=l.proposal_id WHERE l.id=?");
$row->execute([$id]);
$lu = $row->fetch();
if (!$lu) {
    flash_set('app', 'Luaran tidak ditemukan', 'warning');
    redirect('index.php?page=luaran_index');
}

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $status = $_POST['status_verifikasi'] ?? 'diajukan';
    $cat = trim($_POST['catatan'] ?? '');
    if (!in_array($status, ['diajukan', 'valid', 'invalid'], true)) $errors[] = 'Status tidak valid.';
    if (!$errors) {
        $pdo->prepare("UPDATE luaran SET status_verifikasi=?, diverifikasi_oleh=?, diverifikasi_pada=NOW(), keterangan=CONCAT(COALESCE(keterangan,''), '\n[Catatan verifikasi] ', ?) WHERE id=?")
            ->execute([$status, $_SESSION['user']['id'], $cat, $id]);
        flash_set('app', 'Status verifikasi disimpan', 'success');
        redirect('index.php?page=luaran_index');
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Verifikasi Luaran — #<?= (int)$lu['id'] ?> (<?= e($lu['kode']) ?>)</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Status</label>
                    <select name="status_verifikasi" class="form-select">
                        <option value="diajukan" <?= $lu['status_verifikasi'] === 'diajukan' ? 'selected' : '' ?>>Diajukan</option>
                        <option value="valid" <?= $lu['status_verifikasi'] === 'valid' ? 'selected' : '' ?>>Valid</option>
                        <option value="invalid" <?= $lu['status_verifikasi'] === 'invalid' ? 'selected' : '' ?>>Invalid</option>
                    </select>
                </div>
                <div class="col-12"><label class="form-label">Catatan</label><textarea name="catatan" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=luaran_index">Kembali</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>