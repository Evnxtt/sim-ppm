<?php
// modules/skema/detail.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['admin', 'koordinator']);

$skema_id = $_GET['id'] ?? 0;
if (!$skema_id) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Get skema details
    $stmt = $pdo->prepare("
        SELECT s.*, k.nama_kegiatan, k.tahun_anggaran
        FROM skema_hibah s
        JOIN kegiatan k ON s.kegiatan_id = k.id
        WHERE s.id = ?
    ");
    $stmt->execute([$skema_id]);
    $skema = $stmt->fetch();
    
    if (!$skema) {
        header('Location: index.php');
        exit;
    }
    
    // Get related proposals
    $proposals = $pdo->prepare("
        SELECT p.*, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE p.skema_hibah_id = ?
        ORDER BY p.created_at DESC
    ")->execute([$skema_id]);
    $proposals = $pdo->fetchAll();

} catch (PDOException $e) {
    error_log("Skema Detail Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

$title = "Detail Skema - " . $skema['nama_skema'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Detail Skema Hibah</h1>
    </div>

    <!-- Skema Info -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><?php echo htmlspecialchars($skema['nama_skema']); ?></h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <td width="30%"><strong>Kegiatan</strong></td>
                            <td><?php echo htmlspecialchars($skema['nama_kegiatan']); ?> (<?php echo $skema['tahun_anggaran']; ?>)</td>
                        </tr>
                        <tr>
                            <td><strong>Plafon Anggaran</strong></td>
                            <td class="currency-format"><?php echo $skema['plafon_anggaran']; ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <?php if ($skema['deskripsi']): ?>
                        <h6>Deskripsi</h6>
                        <p><?php echo nl2br(htmlspecialchars($skema['deskripsi'])); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($skema['aturan_keanggotaan']): ?>
                <div class="mt-3">
                    <h6>Aturan Keanggotaan</h6>
                    <p><?php echo nl2br(htmlspecialchars($skema['aturan_keanggotaan'])); ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Related Proposals -->
    <div class="card">
        <div class="card-header bg-white">
            <h6 class="mb-0">Proposal Terkait</h6>
        </div>
        <div class="card-body">
            <?php if (empty($proposals)): ?>
                <p class="text-muted">Belum ada proposal untuk skema ini</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Judul</th>
                                <th>Dosen</th>
                                <th>Anggaran Diajukan</th>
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
                                    <td class="currency-format"><?php echo $proposal['anggaran_diajukan']; ?></td>
                                    <td><?php echo getStatusBadge($proposal['status']); ?></td>
                                    <td>
                                        <a href="../proposal/detail.php?id=<?php echo $proposal['id']; ?>" class="btn btn-sm btn-outline-primary">Lihat</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="mt-4 d-flex justify-content-end gap-2">
        <a href="index.php" class="btn btn-secondary">Kembali</a>
        <a href="edit.php?id=<?php echo $skema['id']; ?>" class="btn btn-warning">Edit Skema</a>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>