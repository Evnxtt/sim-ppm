<?php
// modules/monev/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

try {
    $pdo = $db->getConnection();
    
    // Get monev reports based on user role
    $reports = [];
    
    if ($user_role === 'dosen') {
        // Dosen can only see their own proposal reports
        $stmt = $pdo->prepare("
            SELECT lm.*, p.judul_proposal, p.kode_proposal, p.status as proposal_status
            FROM laporan_monev lm
            JOIN proposal p ON lm.proposal_id = p.id
            WHERE p.dosen_ketua_id = ?
            ORDER BY lm.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $reports = $stmt->fetchAll();
    } else {
        // Other roles can see all reports
        $stmt = $pdo->query("
            SELECT lm.*, p.judul_proposal, p.kode_proposal, p.status as proposal_status, u.nama_lengkap as dosen_nama
            FROM laporan_monev lm
            JOIN proposal p ON lm.proposal_id = p.id
            JOIN users u ON p.dosen_ketua_id = u.id
            ORDER BY lm.created_at DESC
        ");
        $reports = $stmt->fetchAll();
    }

} catch (PDOException $e) {
    error_log("Monev List Error: " . $e->getMessage());
    $reports = [];
}

$title = "Laporan Monev";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Laporan Monitoring dan Evaluasi</h1>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Laporan Monev</h6>
            <?php if($user_role === 'dosen'): ?>
                <a href="buat.php" class="btn btn-primary">Buat Laporan Baru</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($reports)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">
                        <?php echo $user_role === 'dosen' ? 'Belum ada laporan monev' : 'Belum ada laporan monev terdaftar'; ?>
                    </p>
                    <?php if($user_role === 'dosen'): ?>
                        <a href="buat.php" class="btn btn-primary">Buat Laporan Pertama</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kode Proposal</th>
                                <th>Judul Proposal</th>
                                <th>Jenis Laporan</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($report['kode_proposal']); ?></td>
                                    <td>
                                        <?php if($user_role === 'dosen'): ?>
                                            <a href="../../modules/proposal/detail.php?id=<?php echo $report['proposal_id']; ?>">
                                                <?php echo htmlspecialchars(substr($report['judul_proposal'], 0, 40)) . (strlen($report['judul_proposal']) > 40 ? '...' : ''); ?>
                                            </a>
                                        <?php else: ?>
                                            <?php echo htmlspecialchars(substr($report['judul_proposal'], 0, 40)) . (strlen($report['judul_proposal']) > 40 ? '...' : ''); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($report['jenis_laporan'] === 'progress_70') {
                                            echo 'Laporan Progres 70%';
                                        } else {
                                            echo 'Laporan Akhir 100%';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo getStatusBadge($report['status']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($report['created_at'])); ?></td>
                                    <td>
                                        <a href="detail.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                        <?php if($user_role === 'dosen' && $report['status'] === 'draft'): ?>
                                            <a href="edit.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-outline-warning">Edit</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination would go here if needed -->
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>