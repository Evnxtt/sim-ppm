<?php
// dashboard/dosen.php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['dosen']);

$user_id = $_SESSION['user_id'];

try {
    $pdo = $db->getConnection();

    // Get proposal statistics
    $stats = $pdo->prepare("
        SELECT
            COUNT(*) as total,
            SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
            SUM(CASE WHEN status = 'diajukan' THEN 1 ELSE 0 END) as diajukan,
            SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
            SUM(CASE WHEN status = 'didanai' THEN 1 ELSE 0 END) as didanai,
            SUM(CASE WHEN status = 'revisi_diperlukan' THEN 1 ELSE 0 END) as revisi
        FROM proposal
        WHERE dosen_ketua_id = ?
    ");
    $stats->execute([$user_id]);
    $proposal_stats = $stats->fetch();

    // Get recent proposals
    $recent = $pdo->prepare("
        SELECT p.*, s.nama_skema, k.nama_kegiatan
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN kegiatan k ON s.kegiatan_id = k.id
        WHERE p.dosen_ketua_id = ?
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    $recent->execute([$user_id]);
    $recent_proposals = $recent->fetchAll();

    // Get upcoming deadlines
    $deadlines = $pdo->prepare("
        (SELECT 'monev_70' as jenis, p.judul_proposal, p.kode_proposal,
                DATE_ADD(p.created_at, INTERVAL 3 MONTH) as deadline
         FROM proposal p
         WHERE p.dosen_ketua_id = ? AND p.status = 'didanai'
         AND DATE_ADD(p.created_at, INTERVAL 3 MONTH) BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)
         AND NOT EXISTS (SELECT 1 FROM laporan_monev lm WHERE lm.proposal_id = p.id AND lm.jenis_laporan = 'progress_70'))

        UNION ALL

        (SELECT 'revisi' as jenis, p.judul_proposal, p.kode_proposal,
                DATE_ADD(p.updated_at, INTERVAL 14 DAY) as deadline
         FROM proposal p
         WHERE p.dosen_ketua_id = ? AND p.status = 'revisi_diperlukan'
         AND DATE_ADD(p.updated_at, INTERVAL 14 DAY) BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY))

        ORDER BY deadline ASC
    ");
    $deadlines->execute([$user_id, $user_id]);
    $upcoming_deadlines = $deadlines->fetchAll();

} catch (PDOException $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    $proposal_stats = ['total' => 0, 'draft' => 0, 'diajukan' => 0, 'disetujui' => 0, 'didanai' => 0, 'revisi' => 0];
    $recent_proposals = [];
    $upcoming_deadlines = [];
}

$title = "Dashboard Dosen";
include '../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Dashboard Dosen</h1>
    </div>

    <!-- Statistik Cepat -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo $proposal_stats['total']; ?></h5>
                            <p class="card-text">Total Proposal</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-folder-check fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo $proposal_stats['didanai']; ?></h5>
                            <p class="card-text">Didanai</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-check-circle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo $proposal_stats['revisi']; ?></h5>
                            <p class="card-text">Perlu Revisi</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-exclamation-triangle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo count($upcoming_deadlines); ?></h5>
                            <p class="card-text">Tugas Mendesak</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-clock fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Proposal Terbaru -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Proposal Terbaru</h6>
                    <a href="../modules/proposal/" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_proposals)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Belum ada proposal</p>
                            <a href="../modules/proposal/buat.php" class="btn btn-primary">Buat Proposal Pertama</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Judul</th>
                                        <th>Skema</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_proposals as $proposal): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($proposal['kode_proposal']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($proposal['judul_proposal'], 0, 50)) . (strlen($proposal['judul_proposal']) > 50 ? '...' : ''); ?></td>
                                            <td><?php echo htmlspecialchars($proposal['nama_skema']); ?></td>
                                            <td>
                                                <?php echo getStatusBadge($proposal['status']); ?>
                                            </td>
                                            <td>
                                                <a href="../modules/proposal/detail.php?id=<?php echo $proposal['id']; ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Tugas & Tenggat Waktu</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($upcoming_deadlines)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-check-circle text-success fs-1"></i>
                            <p class="text-muted mt-2">Tidak ada tugas mendesak</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcoming_deadlines as $task): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <small class="text-primary">
                                            <?php echo $task['jenis'] == 'monev_70' ? 'Laporan Monev 70%' : 'Revisi Proposal'; ?>
                                        </small>
                                        <p class="mb-0 small"><?php echo htmlspecialchars($task['judul_proposal']); ?></p>
                                    </div>
                                    <span class="badge bg-danger">
                                        <?php echo date_diff(new DateTime(), new DateTime($task['deadline']))->format('%a hari'); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include '../includes/footer.php';
?>