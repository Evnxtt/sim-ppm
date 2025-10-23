<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();
require_any_role(['admin', 'manajer_skema', 'verifikator', 'reviewer']);

$pid = (int)($_GET['proposal_id'] ?? 0);
$p = $pdo->prepare("SELECT id,kode,judul FROM proposal WHERE id=?");
$p->execute([$pid]);
$prop = $p->fetch();
if (!$prop) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=proposal_index');
}

$errors = [];
if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $src = $_POST['source'] ?? 'proposal';
    $url = trim($_POST['file_url'] ?? '');
    if (!in_array($src, ['proposal', 'laporan_kemajuan', 'laporan_akhir'], true)) $errors[] = 'Sumber tidak valid.';
    if ($url === '') $errors[] = 'URL dokumen wajib.';
    if (!$errors) {
        // STUB: hitung similarity dari hash judul + waktu (deterministik ringan)
        $seed = crc32($prop['judul'] . $url) % 51 + 20; // 20..70
        $sim  = (float)$seed;
        $pdo->prepare("INSERT INTO plagiarism_check (proposal_id,source,file_url,similarity,report_url,status,checked_at,created_by)
                   VALUES (?,?,?,?,?,'done',NOW(),?)")
            ->execute([$pid, $src, $url, $sim, '#', $_SESSION['user']['id']]);
        flash_set('app', 'Cek plagiarisme selesai (stub): similarity ' . $sim . '%', 'success');
        redirect('index.php?page=plag_list&proposal_id=' . $pid);
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">Cek Plagiarisme — <?= e($prop['kode']) ?></h6>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <form class="row g-3 align-items-end" method="post">
            <?= csrf_field() ?>
            <div class="col-md-4">
                <label class="form-label">Sumber Dokumen</label>
                <select name="source" class="form-select">
                    <option value="proposal">Proposal</option>
                    <option value="laporan_kemajuan">Laporan Kemajuan</option>
                    <option value="laporan_akhir">Laporan Akhir</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">URL Dokumen</label>
                <input name="file_url" class="form-control" placeholder="tautan ke dokumen Google Drive/dll">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary">Cek</button>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>