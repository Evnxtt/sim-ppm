<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/audit.php';
require_once __DIR__ . '/../../lib/notify_tpl.php';

require_login();
require_any_role(['keuangan', 'admin', 'manajer_skema']);

$id = (int)($_GET['id'] ?? 0);
// Note: This query assumes the spj table has a kontrak_id field
// If getting 'Unknown column' error, the database schema needs to be updated to include this field
$spj = $pdo->prepare("SELECT s.*, k.nomor_kontrak FROM spj s JOIN kontrak k ON k.id=s.kontrak_id WHERE s.id=?");
$spj->execute([$id]);
$row = $spj->fetch();
if (!$row) {
    flash_set('app', 'SPJ tidak ditemukan', 'warning');
    redirect('index.php?page=spj_index');
}

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $status = $_POST['status'] ?? 'valid';
    $cat = trim($_POST['catatan_validasi'] ?? '');

    if (!in_array($status, ['valid', 'invalid'], true)) $errors[] = 'Status tidak valid.';
    if (!$errors) {
        $pdo->prepare("UPDATE spj SET status=?, catatan_validasi=? WHERE id=?")
            ->execute([$status, $cat, $id]);
        flash_set('app', 'Validasi SPJ disimpan', 'success');
        redirect('index.php?page=spj_index');
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Validasi SPJ — #<?= (int)$row['id'] ?> (Kontrak <?= e($row['nomor_kontrak']) ?>)</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="valid">Valid</option>
                        <option value="invalid">Invalid</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan_validasi" class="form-control" rows="4"><?= e($row['catatan_validasi'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index">Kembali</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>