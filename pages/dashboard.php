<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/helpers.php';

require_login();

include __DIR__ . '/../partials/header.php';
include __DIR__ . '/../partials/navbar.php';

// Kartu ringkas
$stats = [
    'proposal_total' => 0,
    'proposal_diterima' => 0,
    'serapan_total' => 0.0,
    'luaran_total' => 0
];

// Hitung proposal total & diterima
$stmt = $pdo->query("SELECT COUNT(*) AS c FROM proposal");
$stats['proposal_total'] = (int)$stmt->fetch()['c'];

$stmt = $pdo->query("SELECT COUNT(*) AS c FROM proposal WHERE status='diterima' OR status='dikontrak' OR status='berjalan' OR status='monev' OR status='selesai'");
$stats['proposal_diterima'] = (int)$stmt->fetch()['c'];

// Serapan dari view
$stmt = $pdo->query("SELECT SUM(total_disbursement) AS total FROM vw_dashboard_serapan");
$stats['serapan_total'] = (float)($stmt->fetch()['total'] ?? 0);

// Luaran total
$stmt = $pdo->query("SELECT COUNT(*) AS c FROM luaran_proposal");
$stats['luaran_total'] = (int)$stmt->fetch()['c'];

// Top skema berdasarkan serapan (view)
$rowsSkema = $pdo->query("
  SELECT nama_skema, tahun_anggaran, total_disbursement
  FROM vw_dashboard_serapan
  ORDER BY total_disbursement DESC
  LIMIT 5
")->fetchAll();

// Ringkasan review (view)
$rowsReview = $pdo->query("
  SELECT kode, judul, jumlah_review, rerata_skor, vote_terima, vote_tolak, vote_revisi
  FROM vw_review_summary
  ORDER BY jumlah_review DESC, rerata_skor DESC
  LIMIT 5
")->fetchAll();
?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Total Proposal</div>
                <div class="fs-3 fw-bold"><?= e((string)$stats['proposal_total']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Proposal Didanai/Proses</div>
                <div class="fs-3 fw-bold"><?= e((string)$stats['proposal_diterima']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Serapan (Rp)</div>
                <div class="fs-5 fw-bold"><?= number_format($stats['serapan_total'], 0, ',', '.') ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted small">Total Luaran</div>
                <div class="fs-3 fw-bold"><?= e((string)$stats['luaran_total']) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Top Skema berdasarkan Serapan</h6>
                <a class="small" href="#">Lihat semua</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Skema</th>
                                <th>Tahun</th>
                                <th>Serapan (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rowsSkema as $row): ?>
                                <tr>
                                    <td><?= e($row['nama_skema']) ?></td>
                                    <td><?= e((string)$row['tahun_anggaran']) ?></td>
                                    <td><?= number_format((float)$row['total_disbursement'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach;
                            if (!$rowsSkema): ?>
                                <tr>
                                    <td colspan="3" class="text-muted">Belum ada data</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Ringkasan Review Terbanyak</h6>
                <a class="small" href="#">Lihat semua</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Judul</th>
                                <th>Review</th>
                                <th>Rerata</th>
                                <th>✔</th>
                                <th>✖</th>
                                <th>~</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rowsReview as $row): ?>
                                <tr>
                                    <td><?= e($row['kode']) ?></td>
                                    <td><?= e($row['judul']) ?></td>
                                    <td><?= e((string)$row['jumlah_review']) ?></td>
                                    <td><?= e(number_format((float)$row['rerata_skor'], 1)) ?></td>
                                    <td><?= e((string)$row['vote_terima']) ?></td>
                                    <td><?= e((string)$row['vote_tolak']) ?></td>
                                    <td><?= e((string)$row['vote_revisi']) ?></td>
                                </tr>
                            <?php endforeach;
                            if (!$rowsReview): ?>
                                <tr>
                                    <td colspan="7" class="text-muted">Belum ada data</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity and Quick Stats Section -->
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0">Aktivitas Terbaru</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Proposal</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th>Petugas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $recentLogs = $pdo->prepare("
                                SELECT l.status, l.noted_at, u.nama_lengkap, p.kode, p.judul 
                                FROM proposal_status_log l 
                                JOIN users u ON u.id = l.noted_by 
                                JOIN proposal p ON p.id = l.proposal_id 
                                ORDER BY l.noted_at DESC 
                                LIMIT 8
                            ");
                            $recentLogs->execute();
                            $logs = $recentLogs->fetchAll();
                            foreach ($logs as $log): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($log['kode']) ?></div>
                                        <small class="text-muted"><?= e(mb_strimwidth($log['judul'], 0, 30, '...')) ?></small>
                                    </td>
                                    <td><span class="badge text-bg-secondary"><?= e($log['status']) ?></span></td>
                                    <td><?= e(substr($log['noted_at'], 0, 16)) ?></td>
                                    <td><?= e($log['nama_lengkap']) ?></td>
                                </tr>
                            <?php endforeach;
                            if (!$logs): ?>
                                <tr>
                                    <td colspan="4" class="text-muted">Belum ada aktivitas</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0">Status Proposal</h6>
            </div>
            <div class="card-body">
                <?php
                $statusCounts = $pdo->query("
                    SELECT status, COUNT(*) as count 
                    FROM proposal 
                    GROUP BY status 
                    ORDER BY count DESC
                ")->fetchAll();
                ?>
                <div class="d-flex flex-column">
                    <?php foreach ($statusCounts as $status): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-capitalize"><?= e($status['status']) ?>:</span>
                            <span class="badge bg-primary rounded-pill"><?= e((string)$status['count']) ?></span>
                        </div>
                    <?php endforeach;
                    if (!$statusCounts): ?>
                        <div class="text-muted">Belum ada data</div>
                    <?php endif; ?>
                </div>
                
                <div class="mt-4">
                    <h6 class="mb-3">Kategori Proposal</h6>
                    <?php
                    $kategoriCounts = $pdo->query("
                        SELECT s.nama_skema, COUNT(*) as count 
                        FROM proposal p 
                        JOIN skema_hibah s ON s.id = p.skema_hibah_id 
                        GROUP BY s.nama_skema 
                        ORDER BY count DESC
                        LIMIT 5
                    ")->fetchAll();
                    ?>
                    <div class="d-flex flex-column">
                        <?php foreach ($kategoriCounts as $kategori): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-truncate" title="<?= e($kategori['nama_skema']) ?>"><?= e(mb_strimwidth($kategori['nama_skema'], 0, 20, '...')) ?>:</span>
                                <span class="badge bg-secondary rounded-pill"><?= e((string)$kategori['count']) ?></span>
                            </div>
                        <?php endforeach;
                        if (!$kategoriCounts): ?>
                            <div class="text-muted">Belum ada data</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>