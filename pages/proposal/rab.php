<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/csrf.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$p = $pdo->prepare("SELECT id,kode,judul,status FROM proposal WHERE id=?");
$p->execute([$pid]);
$prop = $p->fetch();
if (!$prop) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=proposal_index');
}

$stmt = $pdo->prepare("SELECT dosen_ketua_id FROM proposal WHERE id=?");
$stmt->execute([$pid]);
$mine = (int)$stmt->fetchColumn() === (int)$_SESSION['user']['id'];
if (!has_role('admin', 'manajer_skema', 'verifikator') && !$mine) {
    require __DIR__ . '/../error/403.php';
    exit;
}
$writable = in_array($prop['status'], ['draft', 'revisi', 'submitted'], true);

$rows = $pdo->prepare("SELECT * FROM proposal_rab_item WHERE proposal_id=? ORDER BY id");
$rows->execute([$pid]);
$rab = $rows->fetchAll();

$sum = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=?");
$sum->execute([$pid]);
$total = (float)$sum->fetchColumn();

$errors = [];
if (is_post() && $writable) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) $errors[] = 'CSRF token tidak valid.';
    $act = $_POST['action'] ?? '';
    if ($act === 'add') {
        $kat = $_POST['kategori'] ?? 'lainnya';
        $ura = trim($_POST['uraian'] ?? '');
        $jml = (int)($_POST['jumlah'] ?? 1);
        $harga = (float)($_POST['harga_satuan'] ?? 0);
        if ($ura === '') $errors[] = 'Uraian wajib.';
        if ($jml <= 0 || $harga < 0) $errors[] = 'Jumlah/Harga tidak valid.';

        // --- VALIDASI RAB BERDASARKAN RULE SKEMA ---
        $skema = $pdo->prepare("SELECT sh.id skema_id FROM proposal p JOIN skema_hibah sh ON sh.id=p.skema_hibah_id WHERE p.id=?");
        $skema->execute([$pid]);
        $sk = $skema->fetch();
        $rule = null;
        if ($sk) {
            $qr = $pdo->prepare("SELECT * FROM skema_rab_rule WHERE skema_hibah_id=?");
            $qr->execute([$sk['skema_id']]);
            $rule = $qr->fetch();
        }

        if ($rule) {
            // Hitung agregat saat ini
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=?");
            $stmt->execute([$pid]);
            $aggAll = (float)$stmt->fetchColumn() ?: 0;
            $stAll = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=?");
            $stAll->execute([$pid]);
            $aggAll = (float)$stAll->fetchColumn();

            $subtotalBaru = $jml * $harga;
            $aggKategori = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=? AND kategori=?");
            $aggKategori->execute([$pid, $kat]);
            $sumKat = (float)$aggKategori->fetchColumn();
            $sumKatPlus = $sumKat + $subtotalBaru;
            $totalPlus  = $aggAll + $subtotalBaru;

            // 1) Cap total (rupiah)
            if ($rule['cap_total'] !== null && $totalPlus > (float)$rule['cap_total'] + 1) {
                $errors[] = 'Total RAB melebihi pagu total skema.';
            }

            // 2) Cap kategori (rupiah)
            $mapCap = [
                'honor'      => (float)($rule['cap_honor'] ?? 0),
                'bahan'      => (float)($rule['cap_bahan'] ?? 0),
                'perjalanan' => (float)($rule['cap_perjalanan'] ?? 0),
                'jasa'       => (float)($rule['cap_jasa'] ?? 0)
            ];
            if (isset($mapCap[$kat]) && $mapCap[$kat] > 0 && $sumKatPlus > $mapCap[$kat] + 1) {
                $errors[] = 'Pagu untuk kategori ' . $kat . ' terlampaui.';
            }

            // 3) Cap proporsional (% dari total)
            $mapPct = [
                'honor'      => (float)($rule['pct_honor_max'] ?? 0),
                'perjalanan' => (float)($rule['pct_perjalanan_max'] ?? 0)
            ];
            if (isset($mapPct[$kat]) && $mapPct[$kat] > 0 && $rule['cap_total'] !== null) {
                $batas = (float)$rule['cap_total'] * $mapPct[$kat] / 100.0;
                if ($sumKatPlus > $batas + 1) {
                    $errors[] = 'Porsi kategori ' . $kat . ' melebihi batas ' . $mapPct[$kat] . '% dari pagu.';
                }
            }
        }
        // --- END VALIDASI ---

        if (!$errors) {
            $pdo->prepare("INSERT INTO proposal_rab_item (proposal_id,kategori,uraian,jumlah,harga_satuan) VALUES (?,?,?,?,?)")
                ->execute([$pid, $kat, $ura, $jml, $harga]);
            flash_set('app', 'Item RAB ditambahkan', 'success');
            header('Location: ' . BASE_URL . '/index.php?page=proposal_rab&id=' . $pid);
            exit;
        }
    } elseif ($act === 'del') {
        $iid = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM proposal_rab_item WHERE id=? AND proposal_id=?")->execute([$iid, $pid]);
        flash_set('app', 'Item RAB dihapus', 'success');
        header('Location: ' . BASE_URL . '/index.php?page=proposal_rab&id=' . $pid);
        exit;
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0">RAB — <?= e($prop['kode']) ?></h6>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab_export&id=<?= (int)$pid ?>">Export CSV</a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab_bulk&id=<?= (int)$pid ?>">Editor Massal / Impor</a>
        </div>

    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger">
                <ul class="mb-0"><?php foreach ($errors as $e) echo '<li>' . e($e) . '</li>'; ?></ul>
            </div><?php endif; ?>

        <?php if ($writable): ?>
            <form class="row g-2 align-items-end mb-3" method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="add">
                <div class="col-md-2"><label class="form-label">Kategori</label>
                    <select class="form-select" name="kategori">
                        <?php foreach (['honor', 'bahan', 'perjalanan', 'jasa', 'lainnya'] as $k) echo '<option value="' . $k . '">' . $k . '</option>'; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Uraian</label><input name="uraian" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label">Jumlah</label><input name="jumlah" type="number" min="1" class="form-control" value="1"></div>
                <div class="col-md-2"><label class="form-label">Harga Satuan</label><input name="harga_satuan" type="number" min="0" step="1000" class="form-control" value="0"></div>
                <div class="col-md-2"><button class="btn btn-primary">Tambah</button></div>
            </form>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kategori</th>
                        <th>Uraian</th>
                        <th>Jumlah</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1;
                    foreach ($rab as $r): ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= e($r['kategori']) ?></td>
                            <td class="text-truncate" style="max-width:420px"><?= e($r['uraian']) ?></td>
                            <td><?= (int)$r['jumlah'] ?></td>
                            <td><?= currency_idr((float)$r['harga_satuan']) ?></td>
                            <td class="fw-semibold"><?= currency_idr((float)$r['subtotal']) ?></td>
                            <td>
                                <?php if ($writable): ?>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus item?')">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="del"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$rab): ?><tr>
                            <td colspan="7" class="text-muted">Belum ada item</td>
                        </tr><?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-end">TOTAL</th>
                        <th><?= currency_idr($total) ?></th>
                        <th></th>
                    </tr>
                    <?php
                    $warn = [];
                    if ($rule) {
                        if ($rule['cap_total'] && $total > (float)$rule['cap_total']) $warn[] = 'Total melebihi pagu skema';
                        // contoh indikator kategori HONOR & PERJALANAN
                        $stmt = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=? AND kategori='honor'");
                        $stmt->execute([$pid]);
                        $sumHonor = (float)$stmt->fetchColumn();
                        if ($rule['pct_honor_max'] && $rule['cap_total']) {
                            if ($sumHonor > (float)$rule['cap_total'] * (float)$rule['pct_honor_max'] / 100.0) $warn[] = 'Honor melebihi porsi % maksimum';
                        }
                    }
                    ?>
                    <?php if ($warn): ?>
                        <div class="alert alert-warning mt-3"><?= e(implode('; ', $warn)) ?></div>
                    <?php endif; ?>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>