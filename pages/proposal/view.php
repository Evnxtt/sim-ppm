<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';

require_login();

$pid = (int)($_GET['id'] ?? 0);
$sql = "SELECT p.*, s.nama_skema, s.jenis, s.plafon_maks, k.tahun_anggaran, u.nama_lengkap AS ketua
        FROM proposal p
        JOIN skema_hibah s ON s.id=p.skema_hibah_id
        JOIN kegiatan k ON k.id=s.kegiatan_id
        JOIN users u ON u.id=p.dosen_ketua_id
        WHERE p.id=?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$pid]);
$p = $stmt->fetch();
if (!$p) {
    require __DIR__ . '/../error/403.php';
    exit;
}

// anggota
$angg = $pdo->prepare("SELECT u.nama_lengkap, u.email, a.peran, a.kontribusi_persen, a.pbl_tefa_flag
                       FROM proposal_anggota a JOIN users u ON u.id=a.user_id WHERE proposal_id=? ORDER BY a.id");
$angg->execute([$pid]);
$anggota = $angg->fetchAll();

// mitra
$mit = $pdo->prepare("SELECT m.nama, m.jenis, pm.bentuk_kerjasama FROM proposal_mitra pm JOIN mitra m ON m.id=pm.mitra_id WHERE pm.proposal_id=?");
$mit->execute([$pid]);
$mitra = $mit->fetchAll();

// RAB
$rab = $pdo->prepare("SELECT kr.nama, kr.kategori, rb.uraian, rb.qty, rb.harga_satuan, rb.subtotal
                      FROM rab_proposal rb JOIN komponen_rab kr ON kr.id=rb.komponen_rab_id
                      WHERE rb.proposal_id=? ORDER BY rb.id");
$rab->execute([$pid]);
$rabrows = $rab->fetchAll();

// status log
$log = $pdo->prepare("SELECT l.status, l.noted_at, u.nama_lengkap, l.reason
                      FROM proposal_status_log l JOIN users u ON u.id=l.noted_by
                      WHERE l.proposal_id=? ORDER BY l.noted_at ASC");
$log->execute([$pid]);
$logs = $log->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between">
        <h6 class="mb-0">Detail Proposal — <?= e($p['kode']) ?></h6>
        <div>
            <?php if (can_manage_proposal($p)): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_edit&id=<?= $pid ?>">Edit</a>
                <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=proposal_submit&id=<?= $pid ?>">Submit</a>
                <a class="btn btn-sm btn-outline-info" href="<?= e(BASE_URL) ?>/index.php?page=proposal_output_planned&id=<?= (int)$p['id'] ?>">Output Rencana</a>
                <div class="d-flex gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_rab&id=<?= (int)$p['id'] ?>">RAB</a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_files&id=<?= (int)$p['id'] ?>">Lampiran</a>
                    <a class="btn btn-sm btn-outline-danger" href="<?= e(BASE_URL) ?>/index.php?page=plag_list&proposal_id=<?= (int)$p['id'] ?>">Cek Plagiarisme</a>
                    <?php if (has_role('verifikator', 'admin', 'manajer_skema')): ?>
                        <a class="btn btn-sm btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=rev_assign&proposal_id=<?= (int)$p['id'] ?>">Assign Reviewer</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <a class="btn btn-sm btn-secondary" href="<?= e(BASE_URL) ?>/index.php?page=proposal_index">Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <div class="alert alert-light border mt-2">
            <div><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($p['status']) ?></span></div>
            <div><strong>Total RAB:</strong> Rp <?= currency_idr((float)(function() use ($pdo, $p) {
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM proposal_rab_item WHERE proposal_id=?");
                $stmt->execute([(int)$p['id']]);
                return $stmt->fetchColumn();
            })()) ?></div>
        </div>
        <div class="row g-3">
            <div class="col-lg-7">
                <div class="mb-2"><strong>Judul:</strong> <?= e($p['judul']) ?></div>
                <div class="mb-2"><strong>Skema:</strong> <?= e($p['nama_skema']) ?> (<?= e(ucfirst($p['jenis'])) ?>, TA <?= e((string)$p['tahun_anggaran']) ?>)</div>
                <div class="mb-2"><strong>Ketua:</strong> <?= e($p['ketua']) ?></div>
                <div class="mb-2"><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($p['status']) ?></span></div>
                <div class="mb-2"><strong>Bidang:</strong> <?= e($p['bidang']) ?></div>
                <div class="mb-2"><strong>Kata Kunci:</strong> <?= e($p['kata_kunci']) ?></div>
                <div class="mb-2"><strong>Ringkasan:</strong><br><?= nl2br(e($p['ringkasan'])) ?></div>
            </div>
            <div class="col-lg-5">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <span><strong>Total Usulan</strong></span>
                            <span class="fw-bold">Rp <?= currency_idr((float)$p['total_usulan']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Plafon Skema</span>
                            <span>Rp <?= currency_idr((float)$p['plafon_maks']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Wajib Mitra</span>
                            <span><?= $p['mitra_required'] ? 'Ya' : 'Tidak' ?></span>
                        </div>
                        <div class="text-muted small mt-2">Tgl Usul: <?= e($p['tgl_usul']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <hr>
        <h6>Anggota</h6>
        <div class="table-responsive mb-3">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>%</th>
                        <th>PBL/TeFa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($anggota as $a): ?>
                        <tr>
                            <td><?= e($a['nama_lengkap']) ?></td>
                            <td><?= e($a['email']) ?></td>
                            <td><?= e($a['peran']) ?></td>
                            <td><?= e((string)$a['kontribusi_persen']) ?></td>
                            <td><?= $a['pbl_tefa_flag'] ? 'Ya' : '-' ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$anggota): ?>
                        <tr>
                            <td colspan="5" class="text-muted">Belum ada</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h6>Mitra</h6>
        <div class="table-responsive mb-3">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Bentuk Kerjasama</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($mitra as $m): ?>
                        <tr>
                            <td><?= e($m['nama']) ?></td>
                            <td><?= e($m['jenis']) ?></td>
                            <td><?= e($m['bentuk_kerjasama']) ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$mitra): ?>
                        <tr>
                            <td colspan="3" class="text-muted">Belum ada</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h6>RAB</h6>
        <div class="table-responsive mb-3">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Komponen</th>
                        <th>Uraian</th>
                        <th>Qty</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rabrows as $rb): ?>
                        <tr>
                            <td><?= e($rb['nama'] . ' (' . $rb['kategori'] . ')') ?></td>
                            <td><?= e($rb['uraian']) ?></td>
                            <td><?= e((string)$rb['qty']) ?></td>
                            <td><?= currency_idr((float)$rb['harga_satuan']) ?></td>
                            <td><?= currency_idr((float)$rb['subtotal']) ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$rabrows): ?>
                        <tr>
                            <td colspan="5" class="text-muted">Belum ada</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h6>Riwayat Status</h6>
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Status</th>
                        <th>Oleh</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td><?= e($l['noted_at']) ?></td>
                            <td><span class="badge text-bg-secondary"><?= e($l['status']) ?></span></td>
                            <td><?= e($l['nama_lengkap']) ?></td>
                            <td><?= e($l['reason']) ?></td>
                        </tr>
                    <?php endforeach;
                    if (!$logs): ?>
                        <tr>
                            <td colspan="4" class="text-muted">Belum ada</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h6>Output Rencana</h6>
        <div class="table-responsive mb-3">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Kanal</th>
                        <th>Judul</th>
                        <th>Level Mutu</th>
                        <th>Tanggal</th>
                        <th>Link Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $stmt = $pdo->prepare("SELECT * FROM luaran_proposal WHERE proposal_id=? ORDER BY created_at DESC");
                    $stmt->execute([$pid]);
                    $outputs = $stmt->fetchAll();
                    foreach ($outputs as $o): ?>
                        <tr>
                            <td><?= e(ucwords(str_replace('_', ' ', $o['kanal']))) ?></td>
                            <td><?= e($o['judul']) ?></td>
                            <td><?= e($o['level_mutu'] ?: '-') ?></td>
                            <td><?= e($o['tanggal']) ?></td>
                            <td>
                                <?php if ($o['link_bukti']): ?>
                                    <a href="<?= e($o['link_bukti']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">Lihat</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach;
                    if (!$outputs): ?>
                        <tr>
                            <td colspan="5" class="text-muted">Belum ada output direncanakan</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../partials/footer.php'; ?>