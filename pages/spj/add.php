<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$ops = [];
if (has_role('admin', 'manajer_skema', 'keuangan')) {
    $ops = $pdo->query("SELECT k.id, k.nomor AS nomor_kontrak, p.kode FROM kontrak k JOIN proposal p ON p.id=k.proposal_id ORDER BY k.id DESC")->fetchAll();
} else {
    $me = $_SESSION['user']['id'];
    $q = $pdo->prepare("SELECT k.id, k.nomor AS nomor_kontrak, p.kode FROM kontrak k JOIN proposal p ON p.id=k.proposal_id WHERE p.dosen_ketua_id=? ORDER BY k.id DESC");
    $q->execute([$me]);
    $ops = $q->fetchAll();
}

$errors = [];
$kontrak_id = 0;
$termin_id = 0;
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $kontrak_id = (int)($_POST['kontrak_id'] ?? 0);
    $termin_id = (int)($_POST['termin_id'] ?? 0);

    if ($kontrak_id <= 0) $errors[] = 'Pilih kontrak.';
    if (!$errors) {
        $pdo->prepare("INSERT INTO spj (kontrak_id, termin_id, created_by) VALUES (?,?,?)")
            ->execute([$kontrak_id, $termin_id ?: null, $_SESSION['user']['id']]);
        $sid = (int)$pdo->lastInsertId();
        flash_set('app', 'SPJ dibuat. Tambahkan item bukti pengeluaran.', 'success');
        redirect('index.php?page=spj_detail&id=' . $sid);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Buat SPJ</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Kontrak</label>
                    <select name="kontrak_id" class="form-select" id="kontrakSel" required>
                        <option value="">-- pilih --</option>
                        <?php foreach ($ops as $o): ?>
                            <option value="<?= (int)$o['id'] ?>"><?= e($o['nomor_kontrak'] . ' — ' . $o['kode']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Termin (opsional)</label>
                    <select name="termin_id" class="form-select" id="terminSel">
                        <option value="0">—</option>
                        <?php // (opsional) dibiarkan kosong; bisa dipilih nanti di halaman detail 
                        ?>
                    </select>
                    <small class="text-muted">Termin otomatis dapat terisi di halaman detail jika memilih termin terkait.</small>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=spj_index">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>