<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/scope.php';

require_login();

$me = $_SESSION['user'];

$sc = user_scope_clause($pdo, 'p');
$sql = "SELECT ... FROM proposal p WHERE " . $sc['clause'] . " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($sc['params']);
$rows = $stmt->fetchAll();

// Skema aktif yang sedang "dibuka"
$skema = $pdo->query("
  SELECT s.id, s.nama_skema, s.jenis, s.plafon_maks, k.tahun_anggaran
  FROM skema_hibah s
  JOIN kegiatan k ON k.id=s.kegiatan_id
  WHERE s.status='aktif' AND k.status IN ('dibuka','draft')
  ORDER BY k.tahun_anggaran DESC, s.nama_skema
")->fetchAll();

$errors = [];
$skema_id = '';
$judul = '';
$ringkasan = '';
$bidang = '';
$kata_kunci = '';
$mitra_required = 0;

// helper kode
function gen_kode(PDO $pdo, int $skema_id): string
{
    $pref = 'PPM';
    $stmt = $pdo->prepare("SELECT jenis, kegiatan_id FROM skema_hibah WHERE id=?");
    $stmt->execute([$skema_id]);
    $s = $stmt->fetch();
    if ($s) $pref = ($s['jenis'] === 'pengabdian') ? 'PKM' : 'PEN';
    $stmt = $pdo->prepare("SELECT k.tahun_anggaran FROM kegiatan k JOIN skema_hibah s ON s.kegiatan_id=k.id WHERE s.id=?");
    $stmt->execute([$skema_id]);
    $th = $stmt->fetchColumn() ?: date('Y');
    // cari running number
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM proposal WHERE skema_hibah_id=?");
    $stmt->execute([$skema_id]);
    $n = (int)$stmt->fetchColumn() + 1;
    return sprintf('%s-%s-%03d', $pref, $th, $n);
}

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
        $kode = gen_kode($pdo, $skema_id);
        $stmt = $pdo->prepare("INSERT INTO proposal (kode, skema_hibah_id, dosen_ketua_id, judul, ringkasan, bidang, kata_kunci, tgl_usul, status, total_usulan, mitra_required, created_by)
                           VALUES (?,?,?,?,?,?,?,?, 'draft', 0, ?, ?)");
        $stmt->execute([$kode, $skema_id, $me['id'], $judul, $ringkasan, $bidang, $kata_kunci, date('Y-m-d'), $mitra_required, $me['id']]);
        $pid = (int)$pdo->lastInsertId();
        // otomatis catat ketua sebagai anggota (opsional)
        $pdo->prepare("INSERT IGNORE INTO proposal_anggota (proposal_id, user_id, peran, kontribusi_persen, pbl_tefa_flag)
                   VALUES (?,?,?,?,0)")->execute([$pid, $me['id'], 'anggota_dosen', 60]);
        flash_set('app', 'Draft proposal dibuat. Lanjut isi Anggota, Mitra, dan RAB.', 'success');
        redirect('index.php?page=proposal_edit&id=' . $pid);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Buat Proposal (Step 1 — Identitas)</h6>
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
                        <option value="">-- Pilih --</option>
                        <?php foreach ($skema as $s): ?>
                            <option value="<?= (int)$s['id'] ?>"><?= e($s['nama_skema']) ?> (<?= e(ucfirst($s['jenis'])) ?>, TA <?= e((string)$s['tahun_anggaran']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Judul</label>
                    <input name="judul" class="form-control" required minlength="8" value="<?= e($judul) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Bidang</label>
                    <input name="bidang" class="form-control" value="<?= e($bidang) ?>" placeholder="mis. AI-Manufaktur">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kata Kunci (pisah koma)</label>
                    <input name="kata_kunci" class="form-control" value="<?= e($kata_kunci) ?>" placeholder="AI,QC,Visi Komputer">
                </div>
                <div class="col-12">
                    <label class="form-label">Ringkasan</label>
                    <textarea name="ringkasan" class="form-control" rows="5" required><?= e($ringkasan) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Wajib Mitra?</label>
                    <select name="mitra_required" class="form-select">
                        <option value="0">Tidak</option>
                        <option value="1">Ya</option>
                    </select>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary">Simpan & Lanjut</button>
                <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_index">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>