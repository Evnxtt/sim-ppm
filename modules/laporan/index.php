<?php
// modules/laporan/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

try {
    $pdo = $db->getConnection();
    
    // Get reports based on user role
    $reports = [];
    
    if ($user_role === 'dosen') {
        // Dosen can only see their outputs
        $stmt = $pdo->prepare("
            SELECT lp.*, p.judul_proposal, p.kode_proposal, jl.nama_luaran
            FROM luaran_proposal lp
            JOIN proposal p ON lp.proposal_id = p.id
            JOIN jenis_luaran jl ON lp.jenis_luaran_id = jl.id
            WHERE p.dosen_ketua_id = ?
            ORDER BY lp.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $reports = $stmt->fetchAll();
    } elseif ($user_role === 'wadir' || $user_role === 'auditor') {
        // Wadir or auditor can see all outputs with more detailed information
        $stmt = $pdo->query("
            SELECT lp.*, p.judul_proposal, p.kode_proposal, jl.nama_luaran, u.nama_lengkap as dosen_nama
            FROM luaran_proposal lp
            JOIN proposal p ON lp.proposal_id = p.id
            JOIN jenis_luaran jl ON lp.jenis_luaran_id = jl.id
            JOIN users u ON p.dosen_ketua_id = u.id
            ORDER BY lp.created_at DESC
        ");
        $reports = $stmt->fetchAll();
    } else {
        // Other roles
        $stmt = $pdo->prepare("
            SELECT lp.*, p.judul_proposal, p.kode_proposal, jl.nama_luaran
            FROM luaran_proposal lp
            JOIN proposal p ON lp.proposal_id = p.id
            JOIN jenis_luaran jl ON lp.jenis_luaran_id = jl.id
            WHERE p.dosen_ketua_id = ?
            ORDER BY lp.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $reports = $stmt->fetchAll();
    }

} catch (PDOException $e) {
    error_log("Laporan List Error: " . $e->getMessage());
    $reports = [];
}

$title = "Laporan & Luaran";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Laporan & Luaran</h1>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Luaran Proposal</h6>
            <?php if($user_role === 'dosen'): ?>
                <a href="baru.php" class="btn btn-primary">Tambah Luaran</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($reports)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">
                        <?php echo $user_role === 'dosen' ? 'Belum ada luaran terdaftar' : 'Belum ada luaran terdaftar'; ?>
                    </p>
                    <?php if($user_role === 'dosen'): ?>
                        <a href="baru.php" class="btn btn-primary">Tambah Luaran Pertama</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kode Proposal</th>
                                <th>Judul Proposal</th>
                                <th>Jenis Luaran</th>
                                <th>Deskripsi</th>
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
                                    <td><?php echo htmlspecialchars($report['nama_luaran']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($report['deskripsi_luaran'], 0, 50)) . (strlen($report['deskripsi_luaran']) > 50 ? '...' : ''); ?></td>
                                    <td>
                                        <?php 
                                        if ($report['status'] === 'achieved') {
                                            echo '<span class="badge bg-success">Tercapai</span>';
                                            if ($report['achieved_at']) {
                                                echo '<br><small class="text-muted">Tgl: ' . date('d M Y', strtotime($report['achieved_at'])) . '</small>';
                                            }
                                        } else {
                                            echo '<span class="badge bg-warning text-dark">Dipantau</span>';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo date('d M Y', strtotime($report['created_at'])); ?></td>
                                    <td>
                                        <a href="detail.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                        <?php if($user_role === 'dosen' && $report['status'] === 'planned'): ?>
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