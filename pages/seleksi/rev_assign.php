<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/notify.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator']);

$pid = (int)($_GET['id'] ?? 0);
$p = $pdo->prepare("SELECT p.*, s.nama_skema FROM proposal p LEFT JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=?");
$p->execute([$pid]);
$prop = $p->fetch();
if (!$prop) {
    // Let's also check if the proposal exists at all, regardless of joins
    $checkStmt = $pdo->prepare("SELECT id, kode, status FROM proposal WHERE id=?");
    $checkStmt->execute([$pid]);
    $checkProp = $checkStmt->fetch();
    
    if ($checkProp) {
        flash_set('app', 'Proposal tidak dapat diakses saat ini (status: ' . $checkProp['status'] . ')', 'warning');
    } else {
        flash_set('app', 'Proposal tidak ditemukan', 'warning');
    }
    redirect('index.php?page=rev_penugasan');
}

// rekomendasi via prosedur (top 10), fallback ke kosong bila tidak tersedia
$rekom = [];
try {
    $stmt = $pdo->prepare("CALL sp_rekomendasi_reviewer(?, 10)");
    $stmt->execute([$pid]);
    $rekom = $stmt->fetchAll();
    do {
        $stmt->fetch();
    } while ($stmt->nextRowset());
} catch (Throwable $e) {
    // abaikan; mungkin prosedur belum ada di dev
}

// daftar reviewer umum
$rv = $pdo->query("SELECT u.id, u.nama_lengkap, u.email
                   FROM users u
                   JOIN user_role ur ON ur.user_id=u.id
                   JOIN roles r ON r.id=ur.role_id
                   WHERE r.name='reviewer' AND u.is_active=1
                   ORDER BY u.nama_lengkap")->fetchAll();

// penugasan existing
$pen = $pdo->prepare("SELECT rp.id, u.nama_lengkap, u.email
                      FROM penugasan_reviewer rp JOIN users u ON u.id=rp.reviewer_id
                      WHERE rp.proposal_id=? ORDER BY rp.id");
$pen->execute([$pid]);
$assigns = $pen->fetchAll();

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $action = $_POST['action'] ?? '';

    if ($action === 'assign' && !$errors) {
        $rid = (int)($_POST['reviewer_id'] ?? 0);
        if ($rid <= 0) $errors[] = 'Pilih reviewer.';
        if (!$errors) {
            try {
                $stmt = $pdo->prepare("INSERT INTO penugasan_reviewer (proposal_id, reviewer_id, assigned_by) VALUES (?,?,?)");
                $stmt->execute([$pid, $rid, $_SESSION['user']['id']]);
                
                // Get reviewer info for notification
                $rvInfo = $pdo->prepare("SELECT nama_lengkap,email FROM users WHERE id=?");
                $rvInfo->execute([$rid]);
                $rvI = $rvInfo->fetch();
                
                // Notify reviewer
                notify_user($pdo, $rid, "Penugasan Review", "Anda ditugaskan mereview proposal " . $prop['kode'], BASE_URL . "/index.php?page=rev_nilai&assign_id=" . $pdo->lastInsertId());
                queue_email($pdo, $rvI['email'], "[PPM] Penugasan Review", "Anda ditugaskan mereview: " . $prop['kode']);
                
                // Notify ketua
                $ketua = $pdo->prepare("SELECT u.id uid FROM proposal p JOIN users u ON u.id=p.dosen_ketua_id WHERE p.id=?");
                $ketua->execute([$pid]);
                $k = $ketua->fetch();
                notify_user($pdo, (int)$k['uid'], "Reviewer Ditugaskan", "Reviewer telah ditugaskan untuk proposal Anda.", BASE_URL . "/index.php?page=proposal_view&id=" . $pid);
                
                flash_set('app', 'Reviewer ditugaskan', 'success');
                redirect('index.php?page=rev_assign&id=' . $pid);
            } catch (Throwable $e) {
                $errors[] = 'Gagal assign: ' . $e->getMessage();
            }
        }
    }

    if ($action === 'del' && !$errors) {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM penugasan_reviewer WHERE id=? AND proposal_id=?")
            ->execute([$id, $pid]);
        flash_set('app', 'Penugasan dihapus (jika belum dinilai)', 'success');
        redirect('index.php?page=rev_assign&id=' . $pid);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Assign Reviewer — <?= e($prop['kode']) ?> (<?= e($prop['nama_skema'] ?? 'Skema Tidak Ditemukan') ?>)</h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <h6>Rekomendasi (Top 10)</h6>
        <div class="table-responsive mb-3">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Skor Kecocokan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekom as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['nama_lengkap'] ?? '') ?></td>
                            <td><?= e($r['email'] ?? '') ?></td>
                            <td><?= e((string)($r['score'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$rekom): ?>
                        <tr>
                            <td colspan="4" class="text-muted">Tidak ada rekomendasi tersedia</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h6>Assign Reviewer</h6>
        <form class="row g-3 align-items-end mb-3" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="assign">
            <div class="col-md-6">
                <label class="form-label">Reviewer</label>
                <select name="reviewer_id" class="form-select">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($rv as $u): ?>
                        <option value="<?= (int)$u['id'] ?>"><?= e($u['nama_lengkap'] . ' — ' . $u['email']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Assign</button></div>
        </form>

        <h6>Penugasan Aktif</h6>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Reviewer</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assigns as $i => $a): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($a['nama_lengkap']) ?></td>
                            <td><?= e($a['email']) ?></td>
                            <td><span class="badge text-bg-primary">Assigned</span></td>
                            <td>
                                <form method="post" class="d-inline" onsubmit="return confirm('Hapus penugasan?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="del">
                                    <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$assigns): ?>
                        <tr>
                            <td colspan="5" class="text-muted">Belum ada penugasan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <a class="btn btn-secondary mt-3" href="<?= e(BASE_URL) ?>/index.php?page=rev_penugasan">Kembali</a>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>