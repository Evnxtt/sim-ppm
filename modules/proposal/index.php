<?php
// modules/proposal/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

try {
    $pdo = $db->getConnection();
    
    // Get proposals based on user role
    $proposals = [];
    
    if ($user_role === 'dosen') {
        // Dosen can only see their own proposals
        $stmt = $pdo->prepare("
            SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
            FROM proposal p
            JOIN skema_hibah s ON p.skema_hibah_id = s.id
            JOIN kegiatan k ON s.kegiatan_id = k.id
            JOIN users u ON p.dosen_ketua_id = u.id
            WHERE p.dosen_ketua_id = ?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $proposals = $stmt->fetchAll();
    } else {
        // Other roles can see all proposals (with different access levels)
        $stmt = $pdo->query("
            SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
            FROM proposal p
            JOIN skema_hibah s ON p.skema_hibah_id = s.id
            JOIN kegiatan k ON s.kegiatan_id = k.id
            JOIN users u ON p.dosen_ketua_id = u.id
            ORDER BY p.created_at DESC
        ");
        $proposals = $stmt->fetchAll();
    }

} catch (PDOException $e) {
    error_log("Proposal List Error: " . $e->getMessage());
    $proposals = [];
}

$title = "Daftar Proposal";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Daftar Proposal</h1>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Proposal <?php echo $user_role === 'dosen' ? 'Saya' : 'Semua'; ?></h6>
            <?php if($user_role === 'dosen'): ?>
                <a href="buat.php" class="btn btn-primary">Buat Proposal Baru</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($proposals)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">
                        <?php echo $user_role === 'dosen' ? 'Belum ada proposal' : 'Belum ada proposal terdaftar'; ?>
                    </p>
                    <?php if($user_role === 'dosen'): ?>
                        <a href="buat.php" class="btn btn-primary">Buat Proposal Pertama</a>
                    <?php endif; ?>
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
                                <th>Status</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($proposals as $proposal): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($proposal['kode_proposal']); ?></td>
                                    <td>
                                        <a href="detail.php?id=<?php echo $proposal['id']; ?>">
                                            <?php echo htmlspecialchars(substr($proposal['judul_proposal'], 0, 40)) . (strlen($proposal['judul_proposal']) > 40 ? '...' : ''); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($proposal['dosen_nama']); ?></td>
                                    <td><?php echo htmlspecialchars($proposal['nama_skema']); ?></td>
                                    <td class="currency-format"><?php echo $proposal['anggaran_diajukan']; ?></td>
                                    <td><?php echo getStatusBadge($proposal['status']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($proposal['created_at'])); ?></td>
                                    <td>
                                        <a href="detail.php?id=<?php echo $proposal['id']; ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                        <?php if($user_role === 'dosen' && $proposal['status'] === 'draft'): ?>
                                            <a href="edit.php?id=<?php echo $proposal['id']; ?>" class="btn btn-sm btn-outline-warning">Edit</a>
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