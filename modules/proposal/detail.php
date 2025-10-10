<?php
// modules/proposal/detail.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();

$proposal_id = $_GET['id'] ?? 0;
if (!$proposal_id) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Get proposal details
    $stmt = $pdo->prepare("
        SELECT p.*, s.nama_skema, s.plafon_anggaran, k.nama_kegiatan, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN kegiatan k ON s.kegiatan_id = k.id
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$proposal_id]);
    $proposal = $stmt->fetch();
    
    if (!$proposal) {
        header('Location: index.php');
        exit;
    }
    
    // Get proposal team members
    $team_stmt = $pdo->prepare("
        SELECT pa.*, u.nama_lengkap, u.email
        FROM proposal_anggota pa
        JOIN users u ON pa.user_id = u.id
        WHERE pa.proposal_id = ?
    ");
    $team_stmt->execute([$proposal_id]);
    $team_members = $team_stmt->fetchAll();
    
    // Get RAB components
    $rab_stmt = $pdo->prepare("
        SELECT r.*, k.nama_komponen, k.kategori
        FROM rab_proposal r
        JOIN komponen_rab k ON r.komponen_rab_id = k.id
        WHERE r.proposal_id = ?
    ");
    $rab_stmt->execute([$proposal_id]);
    $rab_items = $rab_stmt->fetchAll();
    
    // Get assigned reviewers
    $reviewers_stmt = $pdo->prepare("
        SELECT pr.*, u.nama_lengkap, p.penilaian_rata
        FROM penugasan_reviewer pr
        JOIN users u ON pr.reviewer_id = u.id
        LEFT JOIN (
            SELECT 
                ptr.id as penugasan_id,
                AVG(pp.skor) as penilaian_rata
            FROM penugasan_reviewer ptr
            JOIN penilaian_proposal pp ON ptr.id = pp.penugasan_reviewer_id
            GROUP BY ptr.id
        ) p ON pr.id = p.penugasan_id
        WHERE pr.proposal_id = ?
    ");
    $reviewers_stmt->execute([$proposal_id]);
    $reviewers = $reviewers_stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Proposal Detail Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

$title = "Detail Proposal - " . $proposal['kode_proposal'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Detail Proposal</h1>
    </div>

    <!-- Proposal Info Card -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?php echo htmlspecialchars($proposal['kode_proposal']); ?></h5>
            <span class="badge bg-light text-dark fs-6"><?php echo getStatusBadge($proposal['status']); ?></span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <h5><?php echo htmlspecialchars($proposal['judul_proposal']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($proposal['dosen_nama']); ?></p>
                    <p><?php echo htmlspecialchars($proposal['nama_kegiatan']); ?> - <?php echo htmlspecialchars($proposal['nama_skema']); ?></p>
                </div>
                <div class="col-md-4">
                    <div class="text-end">
                        <h5 class="text-primary"><?php echo formatRupiah($proposal['anggaran_diajukan']); ?></h5>
                        <p class="text-muted">Maks Anggaran: <?php echo formatRupiah($proposal['plafon_anggaran']); ?></p>
                        <p class="text-muted">Dibuat: <?php echo date('d M Y', strtotime($proposal['created_at'])); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="mt-3">
                <h6>Abstrak</h6>
                <p><?php echo nl2br(htmlspecialchars($proposal['abstrak'])); ?></p>
            </div>
            
            <?php if ($proposal['file_proposal']): ?>
            <div class="mt-3">
                <a href="../../assets/uploads/<?php echo $proposal['file_proposal']; ?>" class="btn btn-outline-primary btn-sm" target="_blank">
                    <i class="bi bi-file-earmark-pdf"></i> Lihat File Proposal
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <!-- Team Members -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Tim Anggota</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($team_members)): ?>
                        <p class="text-muted">Belum ada anggota tim</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Peran</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($team_members as $member): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($member['nama_lengkap']); ?></td>
                                            <td><?php echo $member['peran'] === 'anggota_dosen' ? 'Dosen' : 'Mahasiswa'; ?></td>
                                            <td>
                                                <?php if ($member['status_approval'] === 'approved'): ?>
                                                    <span class="badge bg-success">Disetujui</span>
                                                <?php elseif ($member['status_approval'] === 'rejected'): ?>
                                                    <span class="badge bg-danger">Ditolak</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Menunggu</span>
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
        
        <!-- RAB -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Rencana Anggaran Biaya</h6>
                    <strong>Total: <?php echo formatRupiah(array_sum(array_column($rab_items, 'total'))); ?></strong>
                </div>
                <div class="card-body">
                    <?php if (empty($rab_items)): ?>
                        <p class="text-muted">Belum ada komponen RAB</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Komponen</th>
                                        <th>Volume</th>
                                        <th>Satuan</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rab_items as $item): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['nama_komponen']); ?></td>
                                            <td><?php echo $item['volume']; ?> <?php echo $item['satuan']; ?></td>
                                            <td><?php echo $item['satuan']; ?></td>
                                            <td class="currency-format"><?php echo $item['total']; ?></td>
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
    
    <!-- Reviewers -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Reviewer</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($reviewers)): ?>
                        <p class="text-muted">Belum ada reviewer ditugaskan</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Ditugaskan Oleh</th>
                                        <th>Tanggal Ditugaskan</th>
                                        <th>Nilai Rata-rata</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reviewers as $reviewer): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($reviewer['nama_lengkap']); ?></td>
                                            <td>Admin</td>
                                            <td><?php echo date('d M Y', strtotime($reviewer['assigned_at'])); ?></td>
                                            <td>
                                                <?php if ($reviewer['penilaian_rata']): ?>
                                                    <span class="badge bg-primary"><?php printf("%.2f", $reviewer['penilaian_rata']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Belum Dinilai</span>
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
    </div>
    
    <!-- Action Buttons -->
    <div class="mt-4 d-flex justify-content-end gap-2">
        <?php if ($_SESSION['role'] === 'dosen' && $proposal['dosen_ketua_id'] == $_SESSION['user_id'] && $proposal['status'] === 'draft'): ?>
            <a href="edit.php?id=<?php echo $proposal['id']; ?>" class="btn btn-warning">Edit Proposal</a>
            <button id="btnSubmit" class="btn btn-success">Ajukan Proposal</button>
        <?php endif; ?>
        
        <?php if (in_array($_SESSION['role'], ['koordinator', 'admin']) || 
                 ($_SESSION['role'] === 'reviewer' && in_array($_SESSION['user_id'], array_column($reviewers, 'reviewer_id')))): ?>
            <a href="../review/nilai.php?id=<?php echo $proposal['id']; ?>" class="btn btn-primary">Nilai Proposal</a>
        <?php endif; ?>
        
        <a href="index.php" class="btn btn-secondary">Kembali</a>
    </div>
</div>

<script>
document.getElementById('btnSubmit').addEventListener('click', function() {
    if (confirm('Apakah Anda yakin ingin mengajukan proposal ini?')) {
        window.location.href = 'submit.php?id=<?php echo $proposal['id']; ?>';
    }
});
</script>

<?php
include '../../includes/footer.php';
?>