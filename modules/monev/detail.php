<?php
// modules/monev/detail.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();

$report_id = $_GET['id'] ?? 0;
if (!$report_id) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Get report details
    $stmt = $pdo->prepare("
        SELECT lm.*, p.judul_proposal, p.kode_proposal, p.status as proposal_status, u.nama_lengkap as dosen_nama
        FROM laporan_monev lm
        JOIN proposal p ON lm.proposal_id = p.id
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE lm.id = ?
    ");
    $stmt->execute([$report_id]);
    $report = $stmt->fetch();
    
    if (!$report) {
        header('Location: index.php');
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Monev Detail Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

$title = "Detail Laporan Monev - " . $report['kode_proposal'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Detail Laporan Monev</h1>
    </div>

    <!-- Report Info Card -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Laporan: <?php echo $report['jenis_laporan'] === 'progress_70' ? 'Progres 70%' : 'Akhir 100%'; ?></h5>
            <span class="badge bg-light text-dark fs-6"><?php echo getStatusBadge($report['status']); ?></span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <h5>Proposal: <?php echo htmlspecialchars($report['kode_proposal']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($report['judul_proposal']); ?></p>
                    <p class="text-muted">Oleh: <?php echo htmlspecialchars($report['dosen_nama']); ?></p>
                </div>
                <div class="col-md-4">
                    <div class="text-end">
                        <p class="text-muted">Status Proposal: <?php echo getStatusBadge($report['proposal_status']); ?></p>
                        <p class="text-muted">Dibuat: <?php echo date('d M Y', strtotime($report['created_at'])); ?></p>
                        <?php if ($report['submitted_at']): ?>
                            <p class="text-muted">Diajukan: <?php echo date('d M Y', strtotime($report['submitted_at'])); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="mt-3">
                <h6>Deskripsi Kemajuan</h6>
                <p><?php echo nl2br(htmlspecialchars($report['deskripsi_kemajuan'])); ?></p>
            </div>
            
            <?php if ($report['file_laporan']): ?>
            <div class="mt-3">
                <a href="../../assets/uploads/<?php echo $report['file_laporan']; ?>" class="btn btn-outline-primary btn-sm" target="_blank">
                    <i class="bi bi-file-earmark-pdf"></i> Lihat File Laporan
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="mt-4 d-flex justify-content-end gap-2">
        <?php if ($_SESSION['role'] === 'dosen' && $report['status'] === 'draft'): ?>
            <a href="edit.php?id=<?php echo $report['id']; ?>" class="btn btn-warning">Edit Laporan</a>
            <button id="btnSubmit" class="btn btn-success">Ajukan Laporan</button>
        <?php endif; ?>
        
        <a href="index.php" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<script>
// The submit functionality would be implemented here
document.getElementById('btnSubmit').addEventListener('click', function() {
    if (confirm('Apakah Anda yakin ingin mengajukan laporan ini?')) {
        // In a real implementation, this would submit the report
        // For now, just show an alert
        alert('Laporan berhasil diajukan! (Simulasi)');
        // In real implementation:
        // window.location.href = 'submit.php?id=' + <?php echo $report['id']; ?>;
    }
});
</script>

<?php
include '../../includes/footer.php';
?>