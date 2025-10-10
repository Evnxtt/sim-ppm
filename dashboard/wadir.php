<?php
// dashboard/wadir.php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['wadir']);

$user_id = $_SESSION['user_id'];

try {
    $pdo = $db->getConnection();

    // Get summary statistics
    $stats = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM proposal) as total_proposals,
            (SELECT COUNT(*) FROM proposal WHERE status = 'didanai') as funded_proposals,
            (SELECT SUM(anggaran_diajukan) FROM proposal WHERE status = 'didanai') as total_funded,
            (SELECT COUNT(*) FROM users WHERE role = 'dosen') as total_dosen
    ")->fetch();

    // Get funded proposals
    $funded_proposals = $pdo->query("
        SELECT p.*, s.nama_skema, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE p.status = 'didanai'
        ORDER BY p.created_at DESC
        LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Wadir Dashboard Error: " . $e->getMessage());
    $stats = ['total_proposals' => 0, 'funded_proposals' => 0, 'total_funded' => 0, 'total_dosen' => 0];
    $funded_proposals = [];
}

$title = "Dashboard Wakil Direktur";
include '../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Dashboard Wakil Direktur Akademik</h1>
    </div>

    <!-- Statistik Cepat -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo $stats['total_proposals']; ?></h5>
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
                            <h5 class="card-title"><?php echo $stats['funded_proposals']; ?></h5>
                            <p class="card-text">Didanai</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-cash fs-1"></i>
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
                            <h5 class="card-title"><?php echo $stats['total_dosen']; ?></h5>
                            <p class="card-text">Jumlah Dosen</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-people fs-1"></i>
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
                            <h5 class="card-title"><?php echo 'Rp ' . number_format($stats['total_funded'] ?? 0, 0, ',', '.'); ?></h5>
                            <p class="card-text">Total Anggaran</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-wallet fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Content -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Proposal Didanai Terbaru</h6>
                    <a href="../modules/laporan/" class="btn btn-sm btn-outline-primary">Lihat Laporan</a>
                </div>
                <div class="card-body">
                    <?php if (empty($funded_proposals)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Tidak ada proposal didanai</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Judul</th>
                                        <th>Dosen</th>
                                        <th>Skema</th>
                                        <th>Anggaran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($funded_proposals as $proposal): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($proposal['kode_proposal']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($proposal['judul_proposal'], 0, 40)) . (strlen($proposal['judul_proposal']) > 40 ? '...' : ''); ?></td>
                                            <td><?php echo htmlspecialchars($proposal['dosen_nama']); ?></td>
                                            <td><?php echo htmlspecialchars($proposal['nama_skema']); ?></td>
                                            <td class="currency-format"><?php echo $proposal['anggaran_diajukan']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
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