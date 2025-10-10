<?php
// modules/skema/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin', 'koordinator']);

$user_role = $_SESSION['role'];

try {
    $pdo = $db->getConnection();
    
    // Get all schemes with related activity
    $schemes = $pdo->query("
        SELECT s.*, k.nama_kegiatan
        FROM skema_hibah s
        JOIN kegiatan k ON s.kegiatan_id = k.id
        ORDER BY k.tahun_anggaran DESC, s.created_at DESC
    ")->fetchAll();

} catch (PDOException $e) {
    error_log("Skema List Error: " . $e->getMessage());
    $schemes = [];
}

$title = "Manajemen Skema Hibah";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Skema Hibah</h1>
    </div>

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Daftar Skema Hibah</h6>
            <?php if(in_array($user_role, ['admin', 'koordinator'])): ?>
                <a href="tambah.php" class="btn btn-primary">Tambah Skema</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($schemes)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada skema hibah terdaftar</p>
                    <?php if(in_array($user_role, ['admin', 'koordinator'])): ?>
                        <a href="tambah.php" class="btn btn-primary">Tambah Skema Pertama</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nama Skema</th>
                                <th>Kegiatan</th>
                                <th>Plafon Anggaran</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schemes as $scheme): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($scheme['nama_skema']); ?></td>
                                    <td><?php echo htmlspecialchars($scheme['nama_kegiatan']); ?></td>
                                    <td class="currency-format"><?php echo $scheme['plafon_anggaran']; ?></td>
                                    <td><?php echo date('d M Y', strtotime($scheme['created_at'])); ?></td>
                                    <td>
                                        <a href="detail.php?id=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                                        <a href="edit.php?id=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-outline-warning">Edit</a>
                                        <a href="hapus.php?id=<?php echo $scheme['id']; ?>" class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Apakah Anda yakin ingin menghapus skema ini?')">Hapus</a>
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