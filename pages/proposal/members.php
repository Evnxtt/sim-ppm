<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT p.*, s.min_anggota, s.max_anggota, s.nama_skema
                       FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=?");
$stmt->execute([$pid]);
$p = $stmt->fetch();
if (!$p) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=proposal_index');
}
if (!can_manage_proposal($p)) {
    require __DIR__ . '/../error/403.php';
    exit;
}

// Ambil anggota saat ini
$anggota = $pdo->prepare("SELECT a.id, u.nama_lengkap, u.email, a.peran, a.kontribusi_persen, a.pbl_tefa_flag
                          FROM proposal_anggota a JOIN users u ON u.id=a.user_id WHERE a.proposal_id=? ORDER BY a.id ASC");
$anggota->execute([$pid]);
$rows = $anggota->fetchAll();

// Daftar user dosen/mahasiswa sederhana untuk dropdown
$users = $pdo->query("SELECT id, nama_lengkap, email FROM users ORDER BY nama_lengkap")->fetchAll();

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $action = $_POST['action'] ?? '';

    if ($action === 'add' && !$errors) {
        $uid = (int)($_POST['user_id'] ?? 0);
        $peran = $_POST['peran'] ?? 'anggota_dosen';
        $kontribusi = (float)($_POST['kontribusi_persen'] ?? 0);
        $pbl = (int)($_POST['pbl_tefa_flag'] ?? 0);

        if ($uid <= 0) $errors[] = 'Pilih pengguna.';
        if (!in_array($peran, ['anggota_dosen', 'mahasiswa', 'mitra'], true)) $errors[] = 'Peran tidak valid.';
        if ($kontribusi < 0 || $kontribusi > 100) $errors[] = 'Kontribusi 0–100.';

        // Calculate current total kontribusi to ensure it doesn't exceed 100%
        $currentTotalStmt = $pdo->prepare("SELECT COALESCE(SUM(kontribusi_persen), 0) as total FROM proposal_anggota WHERE proposal_id=?");
        $currentTotalStmt->execute([$pid]);
        $currentTotal = (float)$currentTotalStmt->fetchColumn();
        $newTotal = $currentTotal + $kontribusi;
        
        if ($newTotal > 100) {
            $errors[] = "Total kontribusi melebihi 100%. Jumlah kontribusi saat ini: {$currentTotal}%, tambahan kontribusi: {$kontribusi}%, total: {$newTotal}%.";
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare("INSERT INTO proposal_anggota (proposal_id,user_id,peran,kontribusi_persen,pbl_tefa_flag) VALUES (?,?,?,?,?)");
                $stmt->execute([$pid, $uid, $peran, $kontribusi, $pbl]);
                flash_set('app', 'Anggota ditambahkan', 'success');
                redirect('index.php?page=proposal_members&id=' . $pid);
            } catch (Throwable $e) {
                $errors[] = 'Gagal menambah anggota: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'del' && !$errors) {
        $aid = (int)($_POST['anggota_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM proposal_anggota WHERE id=? AND proposal_id=?");
        $stmt->execute([$aid, $pid]);
        flash_set('app', 'Anggota dihapus', 'success');
        redirect('index.php?page=proposal_members&id=' . $pid);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Step 2 — Anggota (Skema: <?= e($p['nama_skema']) ?>, Batas: <?= (int)$p['min_anggota'] ?>–<?= (int)$p['max_anggota'] ?>)</h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <form class="row g-3 align-items-end mb-3" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="col-md-5">
                <label class="form-label">Pilih Pengguna</label>
                <select name="user_id" class="form-select">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int)$u['id'] ?>"><?= e($u['nama_lengkap'] . ' — ' . $u['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Peran</label>
                <select name="peran" class="form-select">
                    <option value="anggota_dosen">Anggota Dosen</option>
                    <option value="mahasiswa">Mahasiswa</option>
                    <option value="mitra">Mitra</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">% Kontribusi</label>
                <input name="kontribusi_persen" type="number" class="form-control" min="0" max="100" step="1" value="0">
            </div>
            <div class="col-md-2">
                <label class="form-label">PBL/TeFa?</label>
                <select name="pbl_tefa_flag" class="form-select">
                    <option value="0">Tidak</option>
                    <option value="1">Ya</option>
                </select>
            </div>
            <div class="col-12 d-flex">
                <button class="btn btn-primary">Tambah</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>%</th>
                        <th>PBL/TeFa</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['nama_lengkap']) ?></td>
                            <td><?= e($r['email']) ?></td>
                            <td><?= e($r['peran']) ?></td>
                            <td><?= e((string)$r['kontribusi_persen']) ?></td>
                            <td><?= $r['pbl_tefa_flag'] ? 'Ya' : '-' ?></td>
                            <td>
                                <form method="post" class="d-inline" onsubmit="return confirm('Hapus anggota ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del">
                                    <input type="hidden" name="anggota_id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rows): ?>
                        <tr>
                            <td colspan="7" class="text-muted">Belum ada anggota</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex gap-2 mt-3">
            <a class="btn btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_edit&id=<?= $pid ?>">Kembali</a>
            <a class="btn btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=proposal_mitra&id=<?= $pid ?>">Lanjut — Step 3 (Mitra)</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>