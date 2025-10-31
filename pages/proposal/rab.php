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
        // Ambil nilai harga dari raw input jika tersedia, jika tidak dari harga satuan
        $harga_raw = $_POST['harga_satuan_raw'] ?? $_POST['harga_satuan'] ?? 0;
        $harga = (float)(preg_replace('/[^0-9]/', '', $harga_raw) ?: 0);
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
    elseif ($act === 'update') {
        $iid = (int)($_POST['id'] ?? 0);
        $harga_raw = $_POST['harga_baru'] ?? 0;
        $harga = (float)(preg_replace('/[^0-9]/', '', $harga_raw) ?: 0);
        
        if ($harga < 0) $errors[] = 'Harga tidak valid.';
        
        if (!$errors) {
            $pdo->prepare("UPDATE proposal_rab_item SET harga_satuan=?, subtotal=jumlah*? WHERE id=? AND proposal_id=?")
                ->execute([$harga, $harga, $iid, $pid]);
            flash_set('app', 'Item RAB diperbarui', 'success');
            header('Location: ' . BASE_URL . '/index.php?page=proposal_rab&id=' . $pid);
            exit;
        }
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
                <div class="col-md-2"><label class="form-label">Harga Satuan (Rp)</label><input name="harga_satuan" id="harga_satuan" type="text" class="form-control" placeholder="Rp 0" value="<?= isset($_POST['harga_satuan']) ? 'Rp '.currency_idr((float)preg_replace('/[^0-9]/', '', $_POST['harga_satuan'])) : 'Rp 0' ?>"></div>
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
                        <th>Harga (Rp)</th>
                        <th>Subtotal (Rp)</th>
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
                            <td class="harga-satuan-display" data-id="<?= (int)$r['id'] ?>">Rp <?= currency_idr((float)$r['harga_satuan']) ?></td>
                            <td class="fw-semibold">Rp <?= currency_idr((float)$r['subtotal']) ?></td>
                            <td>
                                <?php if ($writable): ?>
                                    <button class="btn btn-sm btn-outline-warning edit-harga-btn" data-id="<?= (int)$r['id'] ?>" data-harga="<?= (int)$r['harga_satuan'] ?>" data-uraian="<?= e($r['uraian']) ?>">Edit</button>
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
                        <th colspan="5" class="text-end">TOTAL (Rp)</th>
                        <th>Rp <?= currency_idr($total) ?></th>
                        <th></th>
                    </tr>
                    <?php
                    // Ambil rule skema untuk validasi pagu
                    $skema = $pdo->prepare("SELECT sh.id skema_id FROM proposal p JOIN skema_hibah sh ON sh.id=p.skema_hibah_id WHERE p.id=?");
                    $skema->execute([$pid]);
                    $sk = $skema->fetch();
                    $rule = null;
                    if ($sk) {
                        $qr = $pdo->prepare("SELECT * FROM skema_rab_rule WHERE skema_hibah_id=?");
                        $qr->execute([$sk['skema_id']]);
                        $rule = $qr->fetch();
                    }
                    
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
        
        <!-- Modal untuk edit harga satuan -->
        <div class="modal fade" id="editHargaModal" tabindex="-1" aria-labelledby="editHargaModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editHargaModalLabel">Edit Harga Satuan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="form-edit-harga">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="id" id="edit_item_id" value="">
                            <div class="mb-3">
                                <label for="uraian_item" class="form-label">Uraian</label>
                                <input type="text" class="form-control" id="uraian_item" readonly>
                            </div>
                            <div class="mb-3">
                                <label for="harga_baru" class="form-label">Harga Satuan (Rp)</label>
                                <input type="text" class="form-control" id="harga_baru" name="harga_baru" placeholder="Rp 0" required>
                                <div class="form-text">Contoh format: 1.000.000 untuk Rp 1.000.000</div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" id="simpan-harga-btn">Simpan</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Format input harga satuan sebagai currency IDR
    const hargaSatuanInput = document.getElementById('harga_satuan');
    if (hargaSatuanInput) {
        hargaSatuanInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, ''); // Hapus semua karakter kecuali angka
            let formattedValue = formatRupiah(value, 'Rp ');
            e.target.value = formattedValue;
        });
    }

    // Format semua input harga satuan yang mungkin ada di form edit
    const allHargaInputs = document.querySelectorAll('input[name="harga_satuan"]');
    allHargaInputs.forEach(input => {
        if (input.id !== 'harga_satuan') { // Jangan proses input yang sudah ditangani di atas
            input.addEventListener('input', function(e) {
                let value = e.target.value.replace(/[^0-9]/g, '');
                let formattedValue = formatRupiah(value, 'Rp ');
                e.target.value = formattedValue;
            });
        }
    });

    // Fungsi untuk format rupiah
    function formatRupiah(angka, prefix) {
        if (!angka) return prefix ? prefix + '0' : '0';
        // Hapus angka di depan yang mungkin sudah diformat
        let number_string = angka.toString().replace(/[^0-9]/g, '');
        let split = number_string.split('.');
        let sisa = split[0].length % 3;
        let rupiah = split[0].substr(0, sisa);
        let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }

        rupiah = split[1] !== undefined ? rupiah + '.' + split[1] : rupiah;
        return prefix ? prefix + rupiah : rupiah;
    }

    // Tambahkan hidden input untuk menyimpan nilai asli (angka tanpa format) sebelum submit form
    const forms = document.querySelectorAll('form[method="post"]');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const hargaInput = form.querySelector('input[name="harga_satuan"]');
            if (hargaInput && hargaInput.type !== 'hidden') {
                // Buat hidden input untuk menyimpan nilai asli
                let hiddenInput = form.querySelector('input[name="harga_satuan_raw"]');
                if (!hiddenInput) {
                    hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'harga_satuan_raw';
                    form.appendChild(hiddenInput);
                }
                // Ambil nilai numerik dari input
                const numericValue = hargaInput.value.replace(/[^0-9]/g, '');
                hiddenInput.value = numericValue;
                // Update value harga_satuan menjadi nilai numerik
                hargaInput.value = numericValue;
            }
        });
    });
    
    // Fungsi untuk membuka modal edit harga
    document.querySelectorAll('.edit-harga-btn').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const harga = this.dataset.harga;
            const uraian = this.dataset.uraian;
            
            // Set nilai ke modal
            document.getElementById('edit_item_id').value = id;
            document.getElementById('uraian_item').value = uraian;
            document.getElementById('harga_baru').value = formatRupiah(harga, 'Rp ');
            
            // Tampilkan modal
            const modal = new bootstrap.Modal(document.getElementById('editHargaModal'));
            modal.show();
        });
    });
    
    // Format input harga untuk edit modal
    const hargaBaruInput = document.getElementById('harga_baru');
    if (hargaBaruInput) {
        hargaBaruInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/[^0-9]/g, '');
            let formattedValue = formatRupiah(value, 'Rp ');
            e.target.value = formattedValue;
        });
    }
    
    // Simpan perubahan harga dari modal
    document.getElementById('simpan-harga-btn').addEventListener('click', function() {
        const formData = new FormData(document.getElementById('form-edit-harga'));
        
        // Ambil nilai numerik dari input harga
        const hargaFormatted = document.getElementById('harga_baru').value;
        const hargaNumerik = hargaFormatted.replace(/[^0-9]/g, '');
        
        // Buat form data baru dengan nilai numerik
        const newFormData = new FormData();
        newFormData.append('action', 'update');
        newFormData.append('id', document.getElementById('edit_item_id').value);
        newFormData.append('harga_baru', hargaNumerik);
        newFormData.append('csrf_token', formData.get('csrf_token'));
        
        // Kirim request
        fetch('', {
            method: 'POST',
            body: newFormData
        })
        .then(response => response.text())
        .then(html => {
            // Ganti halaman dengan response
            document.open();
            document.write(html);
            document.close();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat memperbarui data');
        });
    });
    
    // Fungsi untuk format rupiah
    function formatRupiah(angka, prefix) {
        if (!angka) return prefix ? prefix + '0' : '0';
        // Hapus angka di depan yang mungkin sudah diformat
        let number_string = angka.toString().replace(/[^0-9]/g, '');
        let split = number_string.split('.');
        let sisa = split[0].length % 3;
        let rupiah = split[0].substr(0, sisa);
        let ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }

        rupiah = split[1] !== undefined ? rupiah + '.' + split[1] : rupiah;
        return prefix ? prefix + rupiah : rupiah;
    }
});
</script>

<?php include __DIR__ . '/../../partials/footer.php'; ?>