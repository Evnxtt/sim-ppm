<?php
// modules/kegiatan/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

$user_role = $_SESSION['role'];

try {
    $pdo = $db->getConnection();
    
    // Get all activities
    $activities = $pdo->query("
        SELECT k.*, u.nama_lengkap as created_by_name
        FROM kegiatan k
        JOIN users u ON k.created_by = u.id
        ORDER BY k.tanggal_buka DESC
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Kegiatan List Error: " . $e->getMessage());
    $activities = [];
}

$title = "Manajemen Kegiatan";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Kegiatan</h1>
    </h1>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Daftar Kegiatan</h6>
            <?php if(in_array($user_role, ['admin', 'koordinator'])): ?>
                <a href="tambah.php" class="btn btn-primary">Tambah Kegiatan</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($activities)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada kegiatan terdaftar</p>
                    <?php if(in_array($user_role, ['admin', 'koordinator'])): ?>
                        <a href="tambah.php" class="btn btn-primary">Tambah Kegiatan Pertama</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Tahun Anggaran</th>
                                <th>Tanggal Buka</th>
                                <th>Tanggal Tutup</th>
                                <th>Status</th>
                                <th>Dibuat Oleh</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $activity): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activity['nama_kegiatan']); ?></td>
                                    <td><?php echo $activity['tahun_anggaran']; ?></td>
                                    <td><?php echo date('d M Y', strtotime($activity['tanggal_buka'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($activity['tanggal_tutup'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo $activity['status'] === 'active' ? 'bg-success' : ($activity['status'] === 'closed' ? 'bg-secondary' : 'bg-warning'); ?>">
                                            <?php echo ucfirst($activity['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($activity['created_by_name']); ?></td>
                                    <td>
                                        <a href="detail.php?id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                        <a href="edit.php?id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-outline-warning">Edit</a>
                                        <a href="hapus.php?id=<?php echo $activity['id']; ?>" class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Apakah Anda yakin ingin menghapus kegiatan ini?')">Hapus</a>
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

<?php
include '../../includes/footer.php';
?>