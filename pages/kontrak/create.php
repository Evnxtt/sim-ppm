<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/notify_tpl.php';
require_once __DIR__ . '/../../lib/audit.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'keuangan']);

$pid = (int)($_GET['pid'] ?? 0);
$prop = null;
if ($pid > 0) {
    $stmt = $pdo->prepare("SELECT p.id, p.kode, p.judul, p.total_usulan, s.plafon_maks FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=? AND p.status='diterima'");
    $stmt->execute([$pid]);
    $prop = $stmt->fetch();
}

$errors = [];
$nomor = '';
$tanggal = date('Y-m-d');
$nilai = $prop ? min((float)$prop['total_usulan'], (float)$prop['plafon_maks']) : 0;
$termin_count = 2;
$persen1 = 70;
$persen2 = 30;
$persen3 = 0;
$tgl1 = $tanggal;
$tgl2 = $tanggal;
$tgl3 = $tanggal;

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $pid = (int)($_POST['proposal_id'] ?? 0);
    $nomor = trim($_POST['nomor_kontrak'] ?? '');
    $tanggal = trim($_POST['tanggal_kontrak'] ?? '');
    $nilai = (float)($_POST['nilai_kontrak'] ?? 0);
    $termin_count = (int)($_POST['termin_count'] ?? 2);
    $persen1 = (float)($_POST['persen1'] ?? 0);
    $persen2 = (float)($_POST['persen2'] ?? 0);
    $persen3 = (float)($_POST['persen3'] ?? 0);
    $tgl1 = trim($_POST['tgl1'] ?? '');
    $tgl2 = trim($_POST['tgl2'] ?? '');
    $tgl3 = trim($_POST['tgl3'] ?? '');

    if ($pid <= 0) $errors[] = 'Proposal tidak valid.';
    if ($nomor === '') $errors[] = 'Nomor kontrak wajib.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) $errors[] = 'Tanggal kontrak tidak valid.';
    if ($nilai <= 0) $errors[] = 'Nilai kontrak harus > 0.';
    if ($termin_count < 1 || $termin_count > 3) $errors[] = 'Termin 1–3.';
    $total_persen = $persen1 + $persen2 + ($termin_count == 3 ? $persen3 : 0);
    if (abs($total_persen - 100) > 0.001) $errors[] = 'Total persentase termin harus 100%.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            // buat kontrak
            $pdo->prepare("INSERT INTO kontrak (proposal_id, nomor_kontrak, tanggal_kontrak, nilai_kontrak, created_by)
                     VALUES (?,?,?,?,?)")
                ->execute([$pid, $nomor, $tanggal, $nilai, $_SESSION['user']['id']]);
            $kid = (int)$pdo->lastInsertId();
            // otomatis termin
            $vals = [];
            $vals[] = [$persen1, $tgl1];
            if ($termin_count >= 2) $vals[] = [$persen2, $tgl2];
            if ($termin_count == 3) $vals[] = [$persen3, $tgl3];
            $no = 1;
            foreach ($vals as [$pr, $tg]) {
                $pdo->prepare("INSERT INTO kontrak_termin (kontrak_id, termin_no, persentase, nilai, target_tanggal, status)
                       VALUES (?,?,?,?,?,?)")
                    ->execute([$kid, $no, $pr, round($nilai * $pr / 100, 2), $tg ?: null, $no == 1 ? 'siap_cair' : 'rencana']);
                $no++;
            }
            // ubah status proposal -> dikontrak
            $pdo->prepare("UPDATE proposal SET status='dikontrak', updated_at=NOW(), updated_by=? WHERE id=?")
                ->execute([$_SESSION['user']['id'], $pid]);
            $pdo->prepare("INSERT INTO proposal_status_log (proposal_id, status, noted_by, reason) VALUES (?,?,?,?)")
                ->execute([$pid, 'dikontrak', $_SESSION['user']['id'], 'Kontrak dibuat']);
            $pdo->commit();
            flash_set('app', 'Kontrak dibuat beserta termin', 'success');
            redirect('index.php?page=kontrak_view&id=' . $kid);
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal membuat kontrak: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Buat Kontrak</h6>
    </div>
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Proposal</label>
                    <select name="proposal_id" class="form-select" required>
                        <?php
                        $ops = $pdo->query("SELECT id,kode,judul FROM proposal WHERE status='diterima' ORDER BY id DESC")->fetchAll();
                        foreach ($ops as $o) {
                            $sel = ($prop && $prop['id'] == $o['id']) ? 'selected' : '';
                            echo '<option value="' . (int)$o['id'] . '" ' . $sel . '>' . e($o['kode'] . ' — ' . $o['judul']) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nomor Kontrak</label>
                    <input name="nomor_kontrak" class="form-control" required value="<?= e($nomor) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal_kontrak" class="form-control" required value="<?= e($tanggal) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nilai Kontrak (Rp)</label>
                    <input name="nilai_kontrak" type="number" min="0" step="1000" class="form-control" value="<?= e((string)$nilai) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Jumlah Termin</label>
                    <select name="termin_count" class="form-select">
                        <option value="1">1</option>
                        <option value="2" selected>2</option>
                        <option value="3">3</option>
                    </select>
                </div>
                <div class="col-12">
                    <hr class="my-2"><strong>Termin</strong>
                </div>

                <div class="col-md-2"><label class="form-label">Termin 1 (%)</label><input name="persen1" type="number" min="0" max="100" step="0.01" class="form-control" value="<?= e((string)$persen1) ?>"></div>
                <div class="col-md-3"><label class="form-label">Target Tgl 1</label><input type="date" name="tgl1" class="form-control" value="<?= e($tgl1) ?>"></div>

                <div class="col-md-2"><label class="form-label">Termin 2 (%)</label><input name="persen2" type="number" min="0" max="100" step="0.01" class="form-control" value="<?= e((string)$persen2) ?>"></div>
                <div class="col-md-3"><label class="form-label">Target Tgl 2</label><input type="date" name="tgl2" class="form-control" value="<?= e($tgl2) ?>"></div>

                <div class="col-md-2"><label class="form-label">Termin 3 (%)</label><input name="persen3" type="number" min="0" max="100" step="0.01" class="form-control" value="<?= e((string)$persen3) ?>"></div>
                <div class="col-md-3"><label class="form-label">Target Tgl 3</label><input type="date" name="tgl3" class="form-control" value="<?= e($tgl3) ?>"></div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-primary">Simpan</button>
                <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_index">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>