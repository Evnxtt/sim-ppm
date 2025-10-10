<?php
// modules/proposal/anggota_approval.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Process approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $proposal_id = $_POST['proposal_id'] ?? 0;
    $action = $_POST['action']; // 'approve' or 'reject'
    
    if ($proposal_id > 0) {
        try {
            $pdo = $db->getConnection();
            
            // Check if this user is actually invited as a member
            $stmt = $pdo->prepare("
                SELECT id, status_approval 
                FROM proposal_anggota 
                WHERE proposal_id = ? AND user_id = ? AND status_approval = 'pending'
            ");
            $stmt->execute([$proposal_id, $user_id]);
            $member = $stmt->fetch();
            
            if ($member) {
                // Update approval status
                $status = ($action === 'approve') ? 'approved' : 'rejected';
                $approved_at = ($action === 'approve') ? date('Y-m-d H:i:s') : null;
                
                $update_stmt = $pdo->prepare("
                    UPDATE proposal_anggota 
                    SET status_approval = ?, approved_at = ? 
                    WHERE id = ?
                ");
                
                $result = $update_stmt->execute([$status, $approved_at, $member['id']]);
                
                if ($result) {
                    if ($action === 'approve') {
                        $_SESSION['success'] = "Undangan proposal berhasil disetujui";
                    } else {
                        $_SESSION['success'] = "Undangan proposal berhasil ditolak";
                    }
                    
                    // Redirect to dashboard
                    header('Location: ../../dashboard/dosen.php');
                    exit;
                } else {
                    $_SESSION['error'] = "Gagal memperbarui status";
                }
            } else {
                $_SESSION['error'] = "Undangan tidak ditemukan atau sudah diproses";
            }
        } catch (PDOException $e) {
            error_log("Approval Error: " . $e->getMessage());
            $_SESSION['error'] = "Terjadi kesalahan sistem";
        }
    }
}

// Get pending invitations for this user
try {
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("
        SELECT pa.*, p.judul_proposal, p.kode_proposal, u.nama_lengkap as ketua_nama
        FROM proposal_anggota pa
        JOIN proposal p ON pa.proposal_id = p.id
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE pa.user_id = ? AND pa.status_approval = 'pending'
        ORDER BY pa.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $pending_invites = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Get Invites Error: " . $e->getMessage());
    $pending_invites = [];
}

$title = "Undangan Sebagai Anggota";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Undangan Sebagai Anggota Proposal</h1>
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

    <?php if (empty($pending_invites)): ?>
        <div class="text-center py-4">
            <i class="bi bi-inbox fs-1 text-muted"></i>
            <p class="text-muted mt-2">Tidak ada undangan sebagai anggota proposal</p>
            <a href="../../dashboard/dosen.php" class="btn btn-primary">Kembali ke Dashboard</a>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($pending_invites as $invite): ?>
                <div class="col-md-12 mb-4">
                    <div class="card">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><?php echo htmlspecialchars($invite['kode_proposal']); ?></h5>
                            <span class="badge bg-light text-dark">Undangan Baru</span>
                        </div>
                        <div class="card-body">
                            <h6><?php echo htmlspecialchars($invite['judul_proposal']); ?></h6>
                            <p class="text-muted">Oleh: <?php echo htmlspecialchars($invite['ketua_nama']); ?></p>
                            <p class="text-muted small">Diterima: <?php echo date('d M Y', strtotime($invite['created_at'])); ?></p>
                            
                            <div class="mt-3">
                                <strong>Peran:</strong> 
                                <?php echo $invite['peran'] === 'anggota_dosen' ? 'Dosen Anggota' : 'Mahasiswa'; ?>
                            </div>
                            
                            <div class="mt-4 d-flex justify-content-end gap-2">
                                <form method="POST" action="anggota_approval.php" class="d-inline">
                                    <input type="hidden" name="proposal_id" value="<?php echo $invite['proposal_id']; ?>">
                                    <button type="submit" name="action" value="reject" class="btn btn-outline-danger">Tolak</button>
                                </form>
                                <form method="POST" action="anggota_approval.php" class="d-inline">
                                    <input type="hidden" name="proposal_id" value="<?php echo $invite['proposal_id']; ?>">
                                    <button type="submit" name="action" value="approve" class="btn btn-primary">Setujui</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php
include '../../includes/footer.php';
?>