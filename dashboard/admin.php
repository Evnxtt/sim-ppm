<?php
// dashboard/admin.php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['admin']);

$user_id = $_SESSION['user_id'];

try {
    $pdo = $db->getConnection();

    // Get overall statistics
    $stats = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM users) as total_users,
            (SELECT COUNT(*) FROM proposal) as total_proposals,
            (SELECT COUNT(*) FROM proposal WHERE status = 'didanai') as funded_proposals,
            (SELECT COUNT(*) FROM kegiatan) as total_activities
    ")->fetch();

    // Get recent proposals
    $recent = $pdo->query("
        SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN kegiatan k ON s.kegiatan_id = k.id
        JOIN users u ON p.dosen_ketua_id = u.id
        ORDER BY p.created_at DESC
        LIMIT 5
    ")->fetchAll();

    // Get recent users
    $recent_users = $pdo->query("
        SELECT *
        FROM users
        ORDER BY created_at DESC
        LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Admin Dashboard Error: " . $e->getMessage());
    $stats = ['total_users' => 0, 'total_proposals' => 0, 'funded_proposals' => 0, 'total_activities' => 0];
    $recent = [];
    $recent_users = [];
}

$title = "Dashboard Admin";
include '../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Dashboard Admin P3M</h1>
    </div>

    <!-- Statistik Cepat -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card stat-card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5 class="card-title"><?php echo $stats['total_users']; ?></h5>
                            <p class="card-text">Total Pengguna</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-people fs-1"></i>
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
            <div class="card stat-card bg-warning text-dark">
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
                            <h5 class="card-title"><?php echo $stats['total_activities']; ?></h5>
                            <p class="card-text">Kegiatan Aktif</p>
                        </div>
                        <div class="align-self-center">
                            <i class="bi bi-calendar-check fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Items -->
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Proposal Terbaru</h6>
                    <a href="../modules/proposal/" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Belum ada proposal</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Dosen</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent as $proposal): ?>
                                        <tr>
                                            <td>
                                                <a href="../modules/proposal/detail.php?id=<?php echo $proposal['id']; ?>">
                                                    <?php echo htmlspecialchars($proposal['kode_proposal']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo htmlspecialchars($proposal['dosen_nama']); ?></td>
                                            <td><?php echo getStatusBadge($proposal['status']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Pengguna Terbaru</h6>
                    <a href="../modules/users/" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_users)): ?>
                        <div class="text-center py-3">
                            <i class="bi bi-inbox fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Belum ada pengguna baru</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_users as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['nama_lengkap']); ?></td>
                                            <td><?php echo getRoleName($user['role']); ?></td>
                                            <td>
                                                <span class="badge <?php echo $user['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo $user['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                                </span>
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
    </div>
</div>

<?php
include '../includes/footer.php';
?>