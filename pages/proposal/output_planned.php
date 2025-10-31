<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';
require_once __DIR__ . '/../../lib/csrf.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$p = $pdo->prepare("SELECT p.*, s.nama_skema, s.id as skema_id FROM proposal p JOIN skema_hibah s ON s.id=p.skema_hibah_id WHERE p.id=?");
$p->execute([$pid]);
$prop = $p->fetch();

if (!$prop) {
    flash_set('app', 'Proposal tidak ditemukan', 'warning');
    redirect('index.php?page=proposal_index');
}

// Check if user can manage this proposal
if (!can_manage_proposal($prop) && !has_role('admin', 'manajer_skema', 'verifikator')) {
    require __DIR__ . '/../error/403.php';
    exit;
}

// Get existing planned outputs
$stmt = $pdo->prepare("SELECT * FROM luaran_proposal WHERE proposal_id=? ORDER BY created_at DESC");
$stmt->execute([$pid]);
$planned_outputs = $stmt->fetchAll();

// Get mandatory outputs based on scheme (from specification)
$mandatory_outputs = $pdo->prepare("SELECT * FROM skema_hibah WHERE id=?");
$mandatory_outputs->execute([$prop['skema_id']]);
$skema = $mandatory_outputs->fetch();

// Handle add or delete operations
$errors = [];
$operation = $_POST['operation'] ?? '';

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'CSRF token tidak valid.';
    }
    
    if ($operation === 'add' && !$errors) {
        $kanal = $_POST['kanal'] ?? '';
        $judul = trim($_POST['judul'] ?? '');
        $level_mutu = trim($_POST['level_mutu'] ?? '');
        $link_bukti = trim($_POST['link_bukti'] ?? '');
        $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
        
        if (!in_array($kanal, ['jurnal', 'prosiding', 'paten', 'hak_cipta', 'buku', 'produk', 'ttg'], true)) {
            $errors[] = 'Kanal output tidak valid.';
        }
        if (empty($judul)) {
            $errors[] = 'Judul output wajib diisi.';
        }
        
        if (!$errors) {
            try {
                $pdo->prepare("INSERT INTO luaran_proposal (proposal_id, kanal, judul, level_mutu, link_bukti, tanggal, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, NOW())")
                    ->execute([$pid, $kanal, $judul, $level_mutu, $link_bukti, $tanggal]);
                flash_set('app', 'Output rencana berhasil ditambahkan', 'success');
                redirect('index.php?page=proposal_output_planned&id=' . $pid);
            } catch (Exception $e) {
                $errors[] = 'Gagal menambahkan output: ' . $e->getMessage();
            }
        }
    } elseif ($operation === 'delete' && !$errors) {
        $output_id = (int)($_POST['output_id'] ?? 0);
        if ($output_id > 0) {
            try {
                $pdo->prepare("DELETE FROM luaran_proposal WHERE id=? AND proposal_id=?")
                    ->execute([$output_id, $pid]);
                flash_set('app', 'Output rencana berhasil dihapus', 'success');
                redirect('index.php?page=proposal_output_planned&id=' . $pid);
            } catch (Exception $e) {
                $errors[] = 'Gagal menghapus output: ' . $e->getMessage();
            }
        } else {
            $errors[] = 'ID output tidak valid.';
        }
    }
}

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0">Output Rencana - <?= e($prop['kode']) ?></h6>
        <div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_view&id=<?= (int)$pid ?>">Kembali ke Proposal</a>
        </div>
    </div>
    <div class="card-body">
        <?php if ($f = flash_get('app')): ?>
            <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endif; ?>
        
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $e): ?>
                        <li><?= e($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="mb-4">
            <h6>Info Proposal</h6>
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Kode:</strong> <?= e($prop['kode']) ?></p>
                    <p><strong>Judul:</strong> <?= e($prop['judul']) ?></p>
                    <p><strong>Skema:</strong> <?= e($prop['nama_skema']) ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($prop['status']) ?></span></p>
                    <p><strong>Tanggal Usulan:</strong> <?= e($prop['tgl_usul']) ?></p>
                </div>
            </div>
        </div>
        
        <!-- Mandatory Outputs Section -->
        <div class="mb-4">
            <h6>Output Wajib Berdasarkan Skema</h6>
            <div class="alert alert-info">
                <p><strong>Skema:</strong> <?= e($prop['nama_skema']) ?></p>
                <p><strong>Output Wajib:</strong> 
                <?php 
                // This would need more detailed configuration in a real system
                echo "Output wajib ditentukan berdasarkan jenis skema (lihat konfigurasi skema)";
                ?>
                </p>
            </div>
        </div>
        
        <!-- Form to Add Planned Output -->
        <div class="mb-4">
            <h6>Tambah Output Rencana</h6>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="operation" value="add">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Kanal Output *</label>
                        <select name="kanal" class="form-select" required>
                            <option value="">Pilih kanal</option>
                            <option value="jurnal">Artikel Jurnal</option>
                            <option value="prosiding">Prosiding</option>
                            <option value="paten">Paten</option>
                            <option value="hak_cipta">Hak Cipta</option>
                            <option value="buku">Buku/Modul</option>
                            <option value="produk">Produk/Prototipe</option>
                            <option value="ttg">Teknologi Tepat Guna</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Judul Output *</label>
                        <input name="judul" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Level Mutu</label>
                        <input name="level_mutu" class="form-control" placeholder="Contoh: Sinta 2, Scopus Q4, dll.">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal</label>
                        <input name="tanggal" type="date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Link Bukti</label>
                        <input name="link_bukti" class="form-control" type="url" placeholder="https://...">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Tambah Output</button>
                        <small class="text-muted">* Wajib diisi</small>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- List of Planned Outputs -->
        <div>
            <h6>Daftar Output Rencana</h6>
            <?php if ($planned_outputs): ?>
                <div class="table-responsive">
                    <table class="table table-striped align-middle">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th>Kanal</th>
                                <th>Judul</th>
                                <th>Level Mutu</th>
                                <th>Tanggal</th>
                                <th>Link Bukti</th>
                                <th width="15%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($planned_outputs as $i => $output): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>
                                        <span class="badge text-bg-secondary">
                                            <?= e(ucwords(str_replace('_', ' ', $output['kanal']))) ?>
                                        </span>
                                    </td>
                                    <td><?= e($output['judul']) ?></td>
                                    <td><?= e($output['level_mutu'] ?: '-') ?></td>
                                    <td><?= e($output['tanggal']) ?></td>
                                    <td>
                                        <?php if ($output['link_bukti']): ?>
                                            <a href="<?= e($output['link_bukti']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                Lihat
                                            </a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Hapus output ini?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="operation" value="delete">
                                            <input type="hidden" name="output_id" value="<?= (int)$output['id'] ?>">
                                            <input type="hidden" name="proposal_id" value="<?= (int)$pid ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-light text-center">Belum ada output direncanakan untuk proposal ini</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../partials/footer.php'; ?>