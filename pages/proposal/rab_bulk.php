<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/scope.php';
require_login();

$pid = (int)($_GET['id'] ?? 0);
$sc = user_scope_clause($pdo, 'p');
$st = $pdo->prepare("SELECT p.id,p.kode,p.judul,p.status FROM proposal p WHERE p.id=:id AND (" . $sc['clause'] . ")");
$pr = array_merge([':id' => $pid], $sc['params']);
$st->execute($pr);
$prop = $st->fetch();
if (!$prop) {
    require __DIR__ . '/../error/403.php';
    exit;
}

$writable = in_array($prop['status'], ['draft', 'revisi', 'submitted'], true);
$errors = [];

if (is_post() && $writable) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $raw = trim($_POST['bulk'] ?? '');
    if ($raw === '') $errors[] = 'Data tidak boleh kosong.';
    if (!$errors) {
        // Format: satu baris = kategori | uraian | jumlah | harga_satuan (dipisah TAB atau ;)
        $lines = preg_split('/\R/u', $raw);
        $inserted = 0;
        $updated = 0;
        $pdo->beginTransaction();
        try {
            foreach ($lines as $ln) {
                if (trim($ln) === '') continue;
                $parts = preg_split('/\t|;|,/', $ln);
                $kat = strtolower(trim($parts[0] ?? 'lainnya'));
                $ura = trim($parts[1] ?? '');
                $jml = (int)trim($parts[2] ?? '1');
                $hrg = (float)trim($parts[3] ?? '0');
                if ($ura === '') continue;
                // aturan kategori sah
                if (!in_array($kat, ['honor', 'bahan', 'perjalanan', 'jasa', 'lainnya'], true)) $kat = 'lainnya';
                $pdo->prepare("INSERT INTO proposal_rab_item (proposal_id,kategori,uraian,jumlah,harga_satuan) VALUES (?,?,?,?,?)")
                    ->execute([$pid, $kat, $ura, $jml, $hrg]);
                $inserted++;
            }
            $pdo->commit();
            flash_set('app', "Import selesai. Ditambahkan: $inserted item.", 'success');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal import: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0">Editor Massal RAB — <?= e($prop['kode']) ?></h6>
        <div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab_export&id=<?= (int)$pid ?>">Export CSV</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= (int)$pid ?>">Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <p class="small text-muted">Masukkan data per baris dengan format: <code>kategori; uraian; jumlah; harga_satuan</code>. Kategori: honor|bahan|perjalanan|jasa|lainnya. Pemisah boleh <code>;</code> atau <code>,</code> atau <code>TAB</code>.</p>
        <form method="post">
            <?= csrf_field() ?>
            <textarea name="bulk" class="form-control" rows="12" placeholder="bahan; Kertas A4; 5; 55000&#10;perjalanan; Tiket kereta; 1; 300000"></textarea>
            <button class="btn btn-primary mt-3" <?= $writable ? '' : 'disabled' ?>>Simpan Massal</button>
            <?php if (!$writable): ?><div class="text-muted small mt-2">RAB terkunci pada status: <?= e($prop['status']) ?></div><?php endif; ?>
        </form>

        <hr>
        <h6>Impor dari CSV</h6>
        <form class="row g-2" method="post" action="<?= e(BASE_URL) ?>/index.php?page=proposal_rab_import&id=<?= (int)$pid ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="col-md-6"><input type="file" name="file" class="form-control" accept=".csv" required></div>
            <div class="col-md-3"><button class="btn btn-outline-primary">Impor CSV</button></div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>