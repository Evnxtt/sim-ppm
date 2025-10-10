<?php
// modules/review/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

try {
    $pdo = $db->getConnection();
    
    // Get proposals for review based on user role
    $proposals = [];
    
    if ($user_role === 'reviewer') {
        // Reviewer sees only assigned proposals
        $stmt = $pdo->prepare("
            SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
            FROM proposal p
            JOIN skema_hibah s ON p.skema_hibah_id = s.id
            JOIN kegiatan k ON s.kegiatan_id = k.id
            JOIN users u ON p.dosen_ketua_id = u.id
            JOIN penugasan_reviewer pr ON p.id = pr.proposal_id
            WHERE pr.reviewer_id = ?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $proposals = $stmt->fetchAll();
    } elseif ($user_role === 'koordinator') {
        // Koordinator sees all proposals pending review
        $stmt = $pdo->prepare("
            SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
            FROM proposal p
            JOIN skema_hibah s ON p.skema_hibah_id = s.id
            JOIN kegiatan k ON s.kegiatan_id = k.id
            JOIN users u ON p.dosen_ketua_id = u.id
            WHERE p.status IN ('diajukan', 'proses_review')
            ORDER BY p.created_at DESC
        ");
        $stmt->execute();
        $proposals = $stmt->fetchAll();
    } else {
        // Other roles may have different access
        $stmt = $pdo->prepare("
            SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
            FROM proposal p
            JOIN skema_hibah s ON p.skema_hibah_id = s.id
            JOIN kegiatan k ON s.kegiatan_id = k.id
            JOIN users u ON p.dosen_ketua_id = u.id
            ORDER BY p.created_at DESC
        ");
        $stmt->execute();
        $proposals = $stmt->fetchAll();
    }

} catch (PDOException $e) {
    error_log("Review List Error: " . $e->getMessage());
    $proposals = [];
}

$title = "Penilaian Proposal";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Penilaian Proposal</h1>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Proposal untuk Dinilai</h6>
            <?php if($user_role === 'koordinator'): ?>
                <a href="#" class="btn btn-primary">Tugaskan Reviewer</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($proposals)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">
                        <?php 
                        if ($user_role === 'reviewer') {
                            echo 'Tidak ada proposal ditugaskan untuk Anda';
                        } elseif ($user_role === 'koordinator') {
                            echo 'Tidak ada proposal menunggu review';
                        } else {
                            echo 'Tidak ada proposal terdaftar';
                        }
                        ?>
                    </p>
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
                                        <a href="../proposal/detail.php?id=<?php echo $proposal['id']; ?>">
                                            <?php echo htmlspecialchars(substr($proposal['judul_proposal'], 0, 40)) . (strlen($proposal['judul_proposal']) > 40 ? '...' : ''); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($proposal['dosen_nama']); ?></td>
                                    <td><?php echo htmlspecialchars($proposal['nama_skema']); ?></td>
                                    <td><?php echo getStatusBadge($proposal['status']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($proposal['created_at'])); ?></td>
                                    <td>
                                        <?php if($user_role === 'reviewer'): ?>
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
                                                <span class="badge bg-success">Sudah Dinilai</span>
                                            <?php else: ?>
                                                <a href="nilai.php?id=<?php echo $proposal['id']; ?>" class="btn btn-sm btn-outline-primary">Nilai</a>
                                            <?php endif; ?>
                                        <?php elseif($user_role === 'koordinator'): ?>
                                            <a href="nilai.php?id=<?php echo $proposal['id']; ?>" class="btn btn-sm btn-outline-primary">Tinjau</a>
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