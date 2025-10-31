<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/audit.php';
require_once __DIR__ . '/../../lib/notify_tpl.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'keuangan']);

$id = (int)($_GET['id'] ?? 0);
$act = $_GET['act'] ?? '';

// Handle create action - adding new termin to existing kontrak
if ($act === 'create' && $id > 0) {
    // Check if kontrak exists
    $cek = $pdo->prepare("SELECT k.id, k.nomor, p.kode, p.judul FROM kontrak k JOIN proposal p ON p.id=k.proposal_id WHERE k.id=?");
    $cek->execute([$id]);
    $kontrakData = $cek->fetch();
    if (!$kontrakData) {
        flash_set('app', 'Kontrak tidak ditemukan', 'warning');
        redirect('index.php?page=kontrak_index');
        exit;
    }
    
    $errors = [];
    // Handle form submission for creating new termin
    if (is_post()) {
        if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
        $termin_no = (int)($_POST['termin_no'] ?? 0);
        $persentase = (float)($_POST['persentase'] ?? 0);
        $nilai = (float)($_POST['nilai'] ?? 0);
        $target_tanggal = trim($_POST['target_tanggal'] ?? '');
        $status = $_POST['status'] ?? 'rencana';
        
        if ($termin_no <= 0) $errors[] = 'Nomor termin wajib.';
        if ($persentase <= 0 || $persentase > 100) $errors[] = 'Persentase harus antara 0-100.';
        if ($nilai <= 0) $errors[] = 'Nilai termin harus > 0.';
        if (!in_array($status, ['rencana', 'siap_cair', 'dicairkan'], true)) $errors[] = 'Status tidak valid.';
        
        if (!$errors) {
            try {
                $pdo->prepare("INSERT INTO kontrak_termin (kontrak_id, termin_no, persentase, nilai, target_tanggal, status) VALUES (?,?,?,?,?,?)")
                    ->execute([$id, $termin_no, $persentase, $nilai, $target_tanggal ?: null, $status]);
                flash_set('app', 'Termin berhasil ditambahkan', 'success');
                redirect('index.php?page=kontrak_view&id=' . $id);
            } catch (Throwable $e) {
                $errors[] = 'Gagal menambahkan termin: ' . $e->getMessage();
            }
        }
    }
    
    // Show form for creating new termin
    include __DIR__ . '/../../partials/header.php';
    include __DIR__ . '/../../partials/navbar.php';
    ?>
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h6 class="mb-0">Tambah Termin - Kontrak <?= e($kontrakData['nomor']) ?></h6>
        </div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
                </div>
            <?php endif; ?>
            
            <div class="mb-3">
                <strong>Proposal:</strong> <?= e($kontrakData['kode']) ?> - <?= e($kontrakData['judul']) ?>
            </div>
            
            <form method="post">
                <?= csrf_field() ?>
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Nomor Termin *</label>
                        <input type="number" name="termin_no" class="form-control" min="1" required value="<?= e($_POST['termin_no'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Persentase (%) *</label>
                        <input type="number" name="persentase" class="form-control" min="0" max="100" step="0.01" required value="<?= e($_POST['persentase'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nilai (Rp) *</label>
                        <input type="number" name="nilai" class="form-control" min="0" step="1000" required value="<?= e($_POST['nilai'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="rencana" <?= (($_POST['status'] ?? '') === 'rencana') ? 'selected' : '' ?>>Rencana</option>
                            <option value="siap_cair" <?= (($_POST['status'] ?? '') === 'siap_cair') ? 'selected' : '' ?>>Siap Cair</option>
                            <option value="dicairkan" <?= (($_POST['status'] ?? '') === 'dicairkan') ? 'selected' : '' ?>>Dicairkan</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Target Tanggal</label>
                        <input type="date" name="target_tanggal" class="form-control" value="<?= e($_POST['target_tanggal'] ?? '') ?>">
                    </div>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button class="btn btn-primary">Tambah Termin</button>
                    <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_view&id=<?= (int)$id ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <?php
    include __DIR__ . '/../../partials/footer.php';
    exit;
}

// Handle existing termin cashing logic
$cek = $pdo->prepare("SELECT kontrak_id, termin_no FROM kontrak_termin WHERE id=?");
$cek->execute([$id]);
$row = $cek->fetch();

if (!$row) {
    flash_set('app', 'Termin tidak ditemukan', 'warning');
    redirect('index.php?page=kontrak_index');
    exit;
}

$prev = $pdo->prepare("SELECT COUNT(*) FROM kontrak_termin WHERE kontrak_id=? AND termin_no < ? AND status <> 'dicairkan'");
$prev->execute([$row['kontrak_id'], $row['termin_no']]);
$belum = (int)$prev->fetchColumn();
if ($belum > 0) {
    flash_set('app', 'Termin sebelumnya belum dicairkan.', 'warning');
    redirect('index.php?page=kontrak_view&id=' . (int)$row['kontrak_id']);
    exit;
}

try {
    $stmt = $pdo->prepare("CALL sp_cair_termin(?, ?, ?)");
    $stmt->execute([$id, $_SESSION['user']['id'], 'Pencairan termin via prototipe']);
    do {
        $stmt->fetch();
    } while ($stmt->nextRowset());
    // ambil kontrak id untuk redirect
    $k = $pdo->prepare("SELECT kontrak_id FROM kontrak_termin WHERE id=?");
    $k->execute([$id]);
    $kid = (int)$k->fetchColumn();
    flash_set('app', 'Termin dicairkan', 'success');
    redirect('index.php?page=kontrak_view&id=' . $kid);
} catch (Throwable $e) {
    flash_set('app', 'Gagal mencairkan termin: ' . $e->getMessage(), 'danger');
    // fallback redirect
    $k = $pdo->prepare("SELECT kontrak_id FROM kontrak_termin WHERE id=?");
    $k->execute([$id]);
    $kid = (int)$k->fetchColumn();
    redirect('index.php?page=kontrak_view&id=' . $kid);
}
