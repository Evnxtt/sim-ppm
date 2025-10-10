<?php
// dashboard/reviewer.php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['reviewer']);

$user_id = $_SESSION['user_id'];

try {
    $pdo = $db->getConnection();

    // Get assigned proposals
    $assigned_proposals = $pdo->prepare("
        SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN kegiatan k ON s.kegiatan_id = k.id
        JOIN users u ON p.dosen_ketua_id = u.id
        JOIN penugasan_reviewer pr ON p.id = pr.proposal_id
        WHERE pr.reviewer_id = ?
        ORDER BY p.created_at DESC
    ");
    $assigned_proposals->execute([$user_id]);
    $assigned = $assigned_proposals->fetchAll();

    // Get completed reviews
    $completed_reviews = $pdo->prepare("
        SELECT p.*, s.nama_skema, pr2.created_at as review_date
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN penugasan_reviewer pr ON p.id = pr.proposal_id
        JOIN penilaian_proposal pr2 ON pr.id = pr2.penugasan_reviewer_id
        WHERE pr.reviewer_id = ?
        GROUP BY p.id
        ORDER BY pr2.created_at DESC
        LIMIT 5
    ");
    $completed_reviews->execute([$user_id]);
    $completed = $completed_reviews->fetchAll();

} catch (PDOException $e) {
    error_log("Reviewer Dashboard Error: " . $e->getMessage());
    $assigned = [];
    $completed = [];
}

$title = "Dashboard Reviewer";
include '../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Dashboard Reviewer</h1>
    </div>

    <!-- Statistik Cepat -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo count($assigned); ?></h5>
                            <p class="card-text">Proposal Ditugaskan</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-folder-check fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card stat-card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo count($completed); ?></h5>
                            <p class="card-text">Telah Direview</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-check-circle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card stat-card bg-warning text-dark">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo count($assigned) - count($completed); ?></h5>
                            <p class="card-text">Perlu Ditinjau</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-search fs-1"></i>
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
                    <h6 class="mb-0">Proposal Ditugaskan</h6>
                    <a href="../modules/review/" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($assigned)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Tidak ada proposal ditugaskan</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Judul</th>
                                        <th>Dosen</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assigned as $proposal): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($proposal['kode_proposal']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($proposal['judul_proposal'], 0, 40)) . (strlen($proposal['judul_proposal']) > 40 ? '...' : ''); ?></td>
                                            <td><?php echo htmlspecialchars($proposal['dosen_nama']); ?></td>
                                            <td><?php echo getStatusBadge($proposal['status']); ?></td>
                                            <td>
                                                <?php
                                                // Check if already reviewed
                                                $check_review = $pdo->prepare("
                                                    SELECT COUNT(*) as count
                                                    FROM penilaian_proposal pr
                                                    JOIN penugasan_reviewer ptr ON pr.penugasan_reviewer_id = ptr.id
                                                    WHERE ptr.proposal_id = ? AND ptr.reviewer_id = ?
                                                ");
                                                $check_review->execute([$proposal['id'], $user_id]);
                                                $reviewed = $check_review->fetch();
                                                ?>
                                                <?php if ($reviewed['count'] > 0): ?>
                                                    <span class="badge bg-success">Sudah Direview</span>
                                                <?php else: ?>
                                                    <a href="../modules/review/nilai.php?id=<?php echo $proposal['id']; ?>" class="btn btn-sm btn-outline-primary">Nilai</a>
                                                <?php endif; ?>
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
                    <h6 class="mb-0">Review Terbaru</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($completed)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Belum ada review</p>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($completed as $proposal): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($proposal['kode_proposal']); ?></h6>
                                        <small><?php echo date('d M Y', strtotime($proposal['review_date'])); ?></small>
                                    </div>
                                    <p class="mb-1 text-muted small">
                                        <?php echo htmlspecialchars($proposal['nama_skema']); ?>
                                    </p>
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