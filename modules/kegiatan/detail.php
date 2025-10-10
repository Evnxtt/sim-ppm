<?php
// modules/kegiatan/detail.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['admin', 'koordinator']);

$kegiatan_id = $_GET['id'] ?? 0;
if (!$kegiatan_id) {
    header('Location: index.php');
    exit;
}

try {
    $pdo = $db->getConnection();
    
    // Get kegiatan details
    $stmt = $pdo->prepare("
        SELECT k.*, u.nama_lengkap as created_by_name
        FROM kegiatan k
        JOIN users u ON k.created_by = u.id
        WHERE k.id = ?
    ");
    $stmt->execute([$kegiatan_id]);
    $kegiatan = $stmt->fetch();
    
    if (!$kegiatan) {
        header('Location: index.php');
        exit;
    }
    
    // Get related schemes
    $schemes = $pdo->prepare("
        SELECT s.*
        FROM skema_hibah s
        WHERE s.kegiatan_id = ?
        ORDER BY s.created_at DESC
    ")->execute([$kegiatan_id]);
    $schemes = $pdo->fetchAll();
    
    // Get related proposals
    $proposals = $pdo->prepare("
        SELECT p.*, u.nama_lengkap as dosen_nama
        FROM proposal p
        JOIN skema_hibah s ON p.skema_hibah_id = s.id
        JOIN users u ON p.dosen_ketua_id = u.id
        WHERE s.kegiatan_id = ?
        ORDER BY p.created_at DESC
    ")->execute([$kegiatan_id]);
    $proposals = $pdo->fetchAll();

} catch (PDOException $e) {
    error_log("Kegiatan Detail Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

$title = "Detail Kegiatan - " . $kegiatan['nama_kegiatan'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Detail Kegiatan</h1>
    </div>

    <!-- Kegiatan Info -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?php echo htmlspecialchars($kegiatan['nama_kegiatan']); ?></h5>
            <span class="badge bg-light text-dark fs-6"><?php echo ucfirst($kegiatan['status']); ?></span>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <td width="30%"><strong>Tahun Anggaran</strong></td>
                            <td><?php echo $kegiatan['tahun_anggaran']; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal Buka</strong></td>
                            <td><?php echo date('d M Y', strtotime($kegiatan['tanggal_buka'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Tanggal Tutup</strong></td>
                            <td><?php echo date('d M Y', strtotime($kegiatan['tanggal_tutup'])); ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <td width="30%"><strong>Dibuat Oleh</strong></td>
                            <td><?php echo htmlspecialchars($kegiatan['created_by_name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Dibuat Tanggal</strong></td>
                            <td><?php echo date('d M Y H:i', strtotime($kegiatan['created_at'])); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Schemes -->
    <div class="card mb-4">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Skema Hibah Terkait</h6>
            <a href="../skema/tambah.php?kegiatan_id=<?php echo $kegiatan['id']; ?>" class="btn btn-primary btn-sm">Tambah Skema</a>
        </div>
        <div class="card-body">
            <?php if (empty($schemes)): ?>
                <p class="text-muted">Belum ada skema hibah untuk kegiatan ini</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Skema</th>
                                <th>Plafon Anggaran</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schemes as $scheme): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($scheme['nama_skema']); ?></td>
                                    <td class="currency-format"><?php echo $scheme['plafon_anggaran']; ?></td>
                                    <td><?php echo date('d M Y', strtotime($scheme['created_at'])); ?></td>
                                    <td>
                                        <a href="../skema/edit.php?id=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-outline-warning">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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
                <p class="text-muted">Belum ada proposal untuk skema dalam kegiatan ini</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Judul</th>
                                <th>Dosen</th>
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
        <a href="edit.php?id=<?php echo $kegiatan['id']; ?>" class="btn btn-warning">Edit Kegiatan</a>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>