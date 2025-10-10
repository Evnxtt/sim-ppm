<?php
// modules/review/assign.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

// Get all proposals that need review assignment
try {
    $pdo = $db->getConnection();
    
    $proposals = $pdo->query("
        SELECT p.*, s.nama_skema, k.nama_kegiatan, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN kegiatan k ON s.kegiatan_id = k.id
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE p.status IN ('diajukan', 'proses_review')
        ORDER BY p.created_at DESC
    ")->fetchAll();
    
    // Get all reviewers
    $reviewers = $pdo->query("
        SELECT id, nama_lengkap, email
        FROM users
        WHERE role = 'reviewer' AND is_active = 1
        ORDER BY nama_lengkap
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Review Assignment Error: " . $e->getMessage());
    $proposals = [];
    $reviewers = [];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign'])) {
    $proposal_id = $_POST['proposal_id'];
    $reviewer_id = $_POST['reviewer_id'];
    
    if ($proposal_id && $reviewer_id) {
        try {
            $pdo = $db->getConnection();
            
            // Check if assignment already exists
            $check_stmt = $pdo->prepare("
                SELECT COUNT(*) as count
                FROM penugasan_reviewer
                WHERE proposal_id = ? AND reviewer_id = ?
            ");
            $check_stmt->execute([$proposal_id, $reviewer_id]);
            $exists = $check_stmt->fetch();
            
            if ($exists['count'] > 0) {
                $_SESSION['error'] = "Reviewer sudah ditugaskan ke proposal ini";
            } else {
                // Create assignment
                $stmt = $pdo->prepare("
                    INSERT INTO penugasan_reviewer (proposal_id, reviewer_id, assigned_by)
                    VALUES (?, ?, ?)
                ");
                
                $result = $stmt->execute([$proposal_id, $reviewer_id, $_SESSION['user_id']]);
                
                if ($result) {
                    // Update proposal status to 'proses_review'
                    $update_status = $pdo->prepare("UPDATE proposal SET status = 'proses_review' WHERE id = ?");
                    $update_status->execute([$proposal_id]);
                    
                    $_SESSION['success'] = "Reviewer berhasil ditugaskan";
                } else {
                    $_SESSION['error'] = "Gagal menugaskan reviewer";
                }
            }
        } catch (PDOException $e) {
            error_log("Assign Reviewer Error: " . $e->getMessage());
            $_SESSION['error'] = "Terjadi kesalahan sistem";
        }
    }
    
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$title = "Penugasan Reviewer";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Penugasan Reviewer</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['success']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Daftar Proposal Menunggu Review</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($proposals)): ?>
                        <p class="text-muted">Tidak ada proposal menunggu review</p>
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
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($proposals as $proposal): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($proposal['kode_proposal']); ?></td>
                                            <td><?php echo htmlspecialchars(substr($proposal['judul_proposal'], 0, 40)) . (strlen($proposal['judul_proposal']) > 40 ? '...' : ''); ?></td>
                                            <td><?php echo htmlspecialchars($proposal['dosen_nama']); ?></td>
                                            <td><?php echo htmlspecialchars($proposal['nama_skema']); ?></td>
                                            <td><?php echo getStatusBadge($proposal['status']); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="modal" data-bs-target="#assignModal<?php echo $proposal['id']; ?>">
                                                    Tugaskan
                                                </button>
                                            </td>
                                        </tr>
                                        
                                        <!-- Assignment Modal -->
                                        <div class="modal fade" id="assignModal<?php echo $proposal['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <form method="POST" action="">
                                                    <input type="hidden" name="assign" value="1">
                                                    <input type="hidden" name="proposal_id" value="<?php echo $proposal['id']; ?>">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Tugaskan Reviewer</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p><strong>Proposal:</strong> <?php echo htmlspecialchars($proposal['judul_proposal']); ?></p>
                                                            <div class="mb-3">
                                                                <label for="reviewer_<?php echo $proposal['id']; ?>" class="form-label">Pilih Reviewer</label>
                                                                <select class="form-select" id="reviewer_<?php echo $proposal['id']; ?>" 
                                                                        name="reviewer_id" required>
                                                                    <option value="">Pilih Reviewer</option>
                                                                    <?php foreach ($reviewers as $reviewer): ?>
                                                                        <option value="<?php echo $reviewer['id']; ?>">
                                                                            <?php echo htmlspecialchars($reviewer['nama_lengkap']); ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-primary">Tugaskan</button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <!-- Review Assignment Stats -->
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Statistik Review</h6>
                </div>
                <div class="card-body">
                    <?php
                    // Get overall stats
                    $stats = $pdo->query("
                        SELECT 
                            (SELECT COUNT(*) FROM proposal WHERE status IN ('diajukan', 'proses_review')) as pending_proposals,
                            (SELECT COUNT(*) FROM penugasan_reviewer) as total_assignments,
                            (SELECT COUNT(DISTINCT reviewer_id) FROM penugasan_reviewer) as active_reviewers
                    ")->fetch();
                    ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Proposal Menunggu Review:</span>
                        <strong><?php echo $stats['pending_proposals']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Penugasan Aktif:</span>
                        <strong><?php echo $stats['total_assignments']; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Reviewer Aktif:</span>
                        <strong><?php echo $stats['active_reviewers']; ?></strong>
                    </div>
                </div>
            </div>
            
            <!-- Current Assignments -->
            <div class="card mt-4">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Penugasan Terbaru</h6>
                </div>
                <div class="card-body">
                    <?php
                    $recent_assignments = $pdo->query("
                        SELECT pa.*, p.kode_proposal, u.nama_lengkap as reviewer_name
                        FROM penugasan_reviewer pa
                        JOIN proposal p ON pa.proposal_id = p.id
                        JOIN users u ON pa.reviewer_id = u.id
                        ORDER BY pa.assigned_at DESC
                        LIMIT 5
                    ")->fetchAll();
                    ?>
                    <?php if (empty($recent_assignments)): ?>
                        <p class="text-muted mb-0">Belum ada penugasan</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recent_assignments as $assignment): ?>
                                <div class="list-group-item p-2">
                                    <div class="d-flex w-100 justify-content-between">
                                        <small class="mb-1"><?php echo $assignment['kode_proposal']; ?></small>
                                        <small><?php echo date('d M', strtotime($assignment['assigned_at'])); ?></small>
                                    </div>
                                    <p class="mb-1 small text-muted"><?php echo htmlspecialchars($assignment['reviewer_name']); ?></p>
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
include '../../includes/footer.php';
?>