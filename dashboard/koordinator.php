<?php
// dashboard/koordinator.php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['koordinator']);

$user_id = $_SESSION['user_id'];

try {
    $pdo = $db->getConnection();

    // Get proposal statistics
    $stats = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM proposal) as total_proposals,
            (SELECT COUNT(*) FROM proposal WHERE status = 'diajukan' OR status = 'proses_review') as pending_review,
            (SELECT COUNT(*) FROM proposal WHERE status = 'disetujui') as approved_proposals,
            (SELECT COUNT(*) FROM proposal WHERE status = 'ditolak') as rejected_proposals,
            (SELECT COUNT(*) FROM proposal WHERE status = 'didanai') as funded_proposals
    ")->fetch();

    // Get proposals for review
    $proposals_for_review = $pdo->query("
        SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN kegiatan k ON s.kegiatan_id = k.id
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE p.status IN ('diajukan', 'proses_review')
        ORDER BY p.created_at DESC
        LIMIT 5
    ")->fetchAll();

    // Get recent activities
    $recent_activities = $pdo->query("
        SELECT *
        FROM kegiatan
        ORDER BY created_at DESC
        LIMIT 3
    ")->fetchAll();
    
    // Get pending contracts
    $pending_contracts = $pdo->query("
        SELECT p.kode_proposal, p.judul_proposal, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE p.status = 'disetujui'
        ORDER BY p.updated_at DESC
        LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Coordinator Dashboard Error: " . $e->getMessage());
    $stats = ['total_proposals' => 0, 'pending_review' => 0, 'approved_proposals' => 0, 'rejected_proposals' => 0, 'funded_proposals' => 0];
    $proposals_for_review = [];
    $recent_activities = [];
    $pending_contracts = [];
}

$title = "Dashboard Koordinator";
include '../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Dashboard Koordinator P3M</h1>
    </div>

    <!-- Statistik Cepat -->
    <div class="row mb-4">
        <div class="col-md-2-4 mb-3">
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
        <div class="col-md-2-4 mb-3">
            <div class="card stat-card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo $stats['pending_review']; ?></h5>
                            <p class="card-text">Perlu Ditinjau</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-search fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2-4 mb-3">
            <div class="card stat-card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo $stats['approved_proposals']; ?></h5>
                            <p class="card-text">Disetujui</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-check-circle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2-4 mb-3">
            <div class="card stat-card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo $stats['rejected_proposals']; ?></h5>
                            <p class="card-text">Ditolak</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-x-circle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-2-4 mb-3">
            <div class="card stat-card bg-info text-white">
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
    </div>

    <!-- Content -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Proposal Menunggu Review</h6>
                    <a href="../modules/proposal/" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($proposals_for_review)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Tidak ada proposal menunggu review</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Dosen</th>
                                        <th>Skema</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($proposals_for_review as $proposal): ?>
                                        <tr>
                                            <td>
                                                <a href="../modules/proposal/detail.php?id=<?php echo $proposal['id']; ?>">
                                                    <?php echo htmlspecialchars($proposal['kode_proposal']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo htmlspecialchars($proposal['dosen_nama']); ?></td>
                                            <td><?php echo htmlspecialchars($proposal['nama_skema']); ?></td>
                                            <td><?php echo getStatusBadge($proposal['status']); ?></td>
                                            <td>
                                                <a href="../modules/review/assign.php" class="btn btn-sm btn-outline-primary">Tugaskan Reviewer</a>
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
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Kegiatan Terbaru</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_activities)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Belum ada kegiatan</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_activities as $activity): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($activity['nama_kegiatan']); ?></h6>
                                        <small><?php echo date('d M Y', strtotime($activity['created_at'])); ?></small>
                                    </div>
                                    <p class="mb-1 text-muted small">
                                        <?php echo $activity['tanggal_buka']; ?> - <?php echo $activity['tanggal_tutup']; ?>
                                    </p>
                                    <span class="badge <?php echo $activity['status'] === 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo $activity['status'] === 'active' ? 'Aktif' : ucfirst($activity['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Proposal Menunggu Kontrak</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($pending_contracts)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Tidak ada proposal menunggu kontrak</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($pending_contracts as $proposal): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($proposal['kode_proposal']); ?></h6>
                                    </div>
                                    <p class="mb-1 text-muted small"><?php echo htmlspecialchars($proposal['dosen_nama']); ?></p>
                                    <a href="../modules/proposal/kontrak.php?id=<?php echo $proposal['id']; ?>" class="btn btn-sm btn-outline-primary">Buat Kontrak</a>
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