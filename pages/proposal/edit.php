<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/scope.php';

require_login();

$sc = user_scope_clause($pdo, 'p');
$sql = "SELECT ... FROM proposal p WHERE " . $sc['clause'] . " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($sc['params']);
$rows = $stmt->fetchAll();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM proposal WHERE id=?");
$stmt->execute([$id]);
$prop = $stmt->fetch();
if (!$prop) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=proposal_index');
}
if (!can_manage_proposal($prop)) {
    require __DIR__ . '/../error/403.php';
    exit;
}

$skema = $pdo->query("
  SELECT s.id, s.nama_skema, s.jenis, k.tahun_anggaran
  FROM skema_hibah s JOIN kegiatan k ON k.id=s.kegiatan_id
  WHERE s.status IN ('aktif','nonaktif') ORDER BY k.tahun_anggaran DESC, s.nama_skema
")->fetchAll();

$errors = [];
$skema_id = (int)$prop['skema_hibah_id'];
$judul = $prop['judul'];
$ringkasan = $prop['ringkasan'];
$bidang = $prop['bidang'];
$kata_kunci = $prop['kata_kunci'];
$mitra_required = (int)$prop['mitra_required'];

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $skema_id = (int)($_POST['skema_hibah_id'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $ringkasan = trim($_POST['ringkasan'] ?? '');
    $bidang = trim($_POST['bidang'] ?? '');
    $kata_kunci = trim($_POST['kata_kunci'] ?? '');
    $mitra_required = (int)($_POST['mitra_required'] ?? 0);

    if ($skema_id <= 0) $errors[] = 'Pilih skema.';
    if ($judul === '' || mb_strlen($judul) < 8) $errors[] = 'Judul minimal 8 karakter.';
    if ($ringkasan === '' || mb_strlen($ringkasan) < 30) $errors[] = 'Ringkasan minimal 30 karakter.';

    if (!$errors) {
        $stmt = $pdo->prepare("UPDATE proposal
      SET skema_hibah_id=?, judul=?, ringkasan=?, bidang=?, kata_kunci=?, mitra_required=?, updated_at=NOW(), updated_by=?
      WHERE id=?");
        $stmt->execute([$skema_id, $judul, $ringkasan, $bidang, $kata_kunci, $mitra_required, $_SESSION['user']['id'], $id]);
        flash_set('app', 'Identitas proposal disimpan. Lanjut isi Anggota/Mitra/RAB.', 'success');
        redirect('index.php?page=proposal_members&id=' . $id);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Edit Proposal (Step 1 — Identitas) — Kode: <?= e($prop['kode']) ?></h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Skema</label>
                    <select name="skema_hibah_id" class="form-select" required>
                        <?php foreach ($skema as $s): ?>
                            <option value="<?= (int)$s['id'] ?>" <?= $skema_id === (int)$s['id'] ? 'selected' : '' ?>>
                                <?= e($s['nama_skema']) ?> (<?= e(ucfirst($s['jenis'])) ?>, TA <?= e((string)$s['tahun_anggaran']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul</label>
                    <input name="judul" class="form-control" required minlength="8" value="<?= e($judul) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bidang</label>
                    <input name="bidang" class="form-control" value="<?= e($bidang) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kata Kunci</label>
                    <input name="kata_kunci" class="form-control" value="<?= e($kata_kunci) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Ringkasan</label>
                    <textarea name="ringkasan" class="form-control" rows="5" required><?= e($ringkasan) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Wajib Mitra?</label>
                    <select name="mitra_required" class="form-select">
                        <option value="0" <?= $mitra_required === 0 ? 'selected' : '' ?>>Tidak</option>
                        <option value="1" <?= $mitra_required === 1 ? 'selected' : '' ?>>Ya</option>
                    </select>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary" type="submit">Simpan & Lanjut</button>
                <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_index">Kembali</a>
            </div>
        </form>
        <hr>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_members&id=<?= (int)$prop['id'] ?>">Step 2 — Anggota</a>
            <a class="btn btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=proposal_mitra&id=<?= (int)$prop['id'] ?>">Step 3 — Mitra</a>
            <a class="btn btn-outline-dark" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= (int)$prop['id'] ?>">Step 4 — RAB</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>