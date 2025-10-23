<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$aid = (int)($_GET['assign_id'] ?? 0);
$sql = "SELECT rp.*, p.kode, p.judul, s.nama_skema
        FROM penugasan_reviewer rp
        JOIN proposal p ON p.id=rp.proposal_id
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        WHERE rp.id=?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$aid]);
$as = $stmt->fetch();
if (!$as) {
    flash_set('app', 'Penugasan tidak ditemukan', 'warning');
    redirect('index.php?page=rev_daftar');
}
if (!has_role('admin', 'manajer_skema', 'verifikator') && ((int)$as['reviewer_id'] !== (int)$_SESSION['user']['id'])) {
    require __DIR__ . '/../error/403.php';
    exit;
}

// ambil penilaian existing (satu record per penugasan)
$nilai = $pdo->prepare("SELECT * FROM penilaian WHERE penugasan_id=?");
$nilai->execute([$aid]);
$rv = $nilai->fetch();

$errors = [];
$skor = $rv['total_skor'] ?? '';
$rekom = $rv['rekomendasi'] ?? 'revisi';
$komentar = $rv['catatan'] ?? '';

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $skor = (float)($_POST['skor_total'] ?? 0);
    $rekom = $_POST['rekomendasi'] ?? 'revisi';
    $komentar = trim($_POST['komentar'] ?? '');

    if ($skor < 0 || $skor > 100) $errors[] = 'Skor 0–100.';
    if (!in_array($rekom, ['terima', 'revisi', 'tolak'], true)) $errors[] = 'Rekomendasi tidak valid.';
    if (mb_strlen($komentar) < 10) $errors[] = 'Komentar minimal 10 karakter.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($rv) {
                $stmt = $pdo->prepare("UPDATE penilaian SET total_skor=?, rekomendasi=?, catatan=? WHERE id=?");
                $stmt->execute([$skor, $rekom, $komentar, $rv['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO penilaian (penugasan_id, total_skor, rekomendasi, catatan)
                               VALUES (?,?,?,?)");
                $stmt->execute([$aid, $skor, $rekom, $komentar]);
            }
            // tandai penugasan selesai
            $pdo->prepare("UPDATE penugasan_reviewer SET status='completed', completed_at=NOW() WHERE id=?")->execute([$aid]);
            // set status proposal -> dinilai (jika belum)
            $pdo->prepare("UPDATE proposal SET status='dinilai', updated_at=NOW(), updated_by=? WHERE id=? AND status<>'dinilai'")
                ->execute([$_SESSION['user']['id'], $as['proposal_id']]);
            // catat log
            $pdo->prepare("INSERT INTO proposal_status_log (proposal_id, status, noted_by, reason)
                     VALUES (?,?,?,?)")
                ->execute([$as['proposal_id'], 'dinilai', $_SESSION['user']['id'], 'Penilaian reviewer tersimpan']);
            $pdo->commit();
            flash_set('app', 'Penilaian disimpan', 'success');
            redirect('index.php?page=rev_daftar');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal menyimpan: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Nilai — <?= e($as['kode']) ?> (<?= e($as['nama_skema']) ?>)</h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Skor Total (0–100)</label>
                    <input name="skor_total" type="number" min="0" max="100" step="0.1" class="form-control" value="<?= e((string)$skor) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Rekomendasi</label>
                    <select name="rekomendasi" class="form-select">
                        <option value="terima" <?= $rekom === 'terima' ? 'selected' : '' ?>>Terima</option>
                        <option value="revisi" <?= $rekom === 'revisi' ? 'selected' : '' ?>>Revisi</option>
                        <option value="tolak" <?= $rekom === 'tolak' ? 'selected' : '' ?>>Tolak</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Komentar</label>
                    <textarea name="komentar" class="form-control" rows="5" required><?= e($komentar) ?></textarea>
                </div>
            </div>
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary" type="submit">Simpan</button>
                <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=rev_daftar">Kembali</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>