<?php
// modules/users/index.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication
checkAuth();
checkRole(['admin']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $pdo = $db->getConnection();
        
        if ($_POST['action'] === 'add') {
            $username = $_POST['username'];
            $nama_lengkap = $_POST['nama_lengkap'];
            $email = $_POST['email'];
            $role = $_POST['role'];
            $nidn = $_POST['nidn'] ?? '';
            $homebase_jurusan_id = $_POST['homebase_jurusan_id'] ?? null;
            $password = $_POST['password'] ?? 'password123';
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Check if username already exists
            $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE username = ?");
            $check_stmt->execute([$username]);
            $exists = $check_stmt->fetch();
            
            if ($exists['count'] > 0) {
                $_SESSION['error'] = "Username sudah digunakan";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, password, nidn, nama_lengkap, email, role, homebase_jurusan_id, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, TRUE)
                ");
                $result = $stmt->execute([$username, $hashed_password, $nidn, $nama_lengkap, $email, $role, $homebase_jurusan_id]);
                
                if ($result) {
                    $_SESSION['success'] = "Pengguna berhasil ditambahkan";
                } else {
                    $_SESSION['error'] = "Gagal menambahkan pengguna";
                }
            }
        } elseif ($_POST['action'] === 'update') {
            $id = $_POST['id'];
            $nama_lengkap = $_POST['nama_lengkap'];
            $email = $_POST['email'];
            $role = $_POST['role'];
            $nidn = $_POST['nidn'] ?? '';
            $homebase_jurusan_id = $_POST['homebase_jurusan_id'] ?? null;
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            // Update password if provided
            if (!empty($_POST['password'])) {
                $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET nama_lengkap = ?, email = ?, role = ?, nidn = ?, homebase_jurusan_id = ?, is_active = ?, password = ?
                    WHERE id = ?
                ");
                $result = $stmt->execute([$nama_lengkap, $email, $role, $nidn, $homebase_jurusan_id, $is_active, $hashed_password, $id]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET nama_lengkap = ?, email = ?, role = ?, nidn = ?, homebase_jurusan_id = ?, is_active = ?
                    WHERE id = ?
                ");
                $result = $stmt->execute([$nama_lengkap, $email, $role, $nidn, $homebase_jurusan_id, $is_active, $id]);
            }
            
            if ($result) {
                $_SESSION['success'] = "Pengguna berhasil diperbarui";
            } else {
                $_SESSION['error'] = "Gagal memperbarui pengguna";
            }
        } elseif ($_POST['action'] === 'delete') {
            $id = $_POST['id'];
            
            // Prevent deleting self
            if ($id == $_SESSION['user_id']) {
                $_SESSION['error'] = "Tidak dapat menghapus akun sendiri";
            } else {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $result = $stmt->execute([$id]);
                
                if ($result) {
                    $_SESSION['success'] = "Pengguna berhasil dihapus";
                } else {
                    $_SESSION['error'] = "Gagal menghapus pengguna";
                }
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch (PDOException $e) {
        error_log("Users CRUD Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get all users
try {
    $pdo = $db->getConnection();
    $users = $pdo->query("
        SELECT u.*, j.nama_jurusan
        FROM users u
        LEFT JOIN jurusan j ON u.homebase_jurusan_id = j.id
        ORDER BY u.role, u.nama_lengkap
    ")->fetchAll();
    
    // Get all departments for selection
    $jurusan = $pdo->query("SELECT id, nama_jurusan FROM jurusan WHERE is_active = 1 ORDER BY nama_jurusan")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Users Error: " . $e->getMessage());
    $users = [];
    $jurusan = [];
}

$title = "Manajemen Pengguna";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Manajemen Pengguna</h1>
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

    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0">Daftar Pengguna</h6>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                Tambah Pengguna
            </button>
        </div>
        <div class="card-body">
            <?php if (empty($users)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fs-1 text-muted"></i>
                    <p class="text-muted mt-2">Belum ada pengguna terdaftar</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Homebase</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                                    <td><?php echo htmlspecialchars($u['nama_lengkap']); ?></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><?php echo getRoleName($u['role']); ?></td>
                                    <td><?php echo htmlspecialchars($u['nama_jurusan'] ?? '-'); ?></td>
                                    <td>
                                        <span class="badge <?php echo $u['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $u['is_active'] ? 'Aktif' : 'Tidak Aktif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-outline-warning" 
                                                data-bs-toggle="modal" data-bs-target="#editUserModal<?php echo $u['id']; ?>">
                                            Edit
                                        </button>
                                        <form method="POST" action="" class="d-inline" 
                                              onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                
                                <!-- Edit Modal -->
                                <div class="modal fade" id="editUserModal<?php echo $u['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Pengguna</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label for="edit_username<?php echo $u['id']; ?>" class="form-label">Username</label>
                                                        <input type="text" class="form-control" id="edit_username<?php echo $u['id']; ?>" 
                                                               value="<?php echo htmlspecialchars($u['username']); ?>" readonly>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_nama<?php echo $u['id']; ?>" class="form-label">Nama Lengkap</label>
                                                        <input type="text" class="form-control" id="edit_nama<?php echo $u['id']; ?>" 
                                                               name="nama_lengkap" value="<?php echo htmlspecialchars($u['nama_lengkap']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_email<?php echo $u['id']; ?>" class="form-label">Email</label>
                                                        <input type="email" class="form-control" id="edit_email<?php echo $u['id']; ?>" 
                                                               name="email" value="<?php echo htmlspecialchars($u['email']); ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_nidn<?php echo $u['id']; ?>" class="form-label">NIDN (Opsional)</label>
                                                        <input type="text" class="form-control" id="edit_nidn<?php echo $u['id']; ?>" 
                                                               name="nidn" value="<?php echo htmlspecialchars($u['nidn'] ?? ''); ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_role<?php echo $u['id']; ?>" class="form-label">Role</label>
                                                        <select class="form-select" id="edit_role<?php echo $u['id']; ?>" name="role" required>
                                                            <option value="dosen" <?php echo $u['role'] === 'dosen' ? 'selected' : ''; ?>>Dosen</option>
                                                            <option value="koordinator" <?php echo $u['role'] === 'koordinator' ? 'selected' : ''; ?>>Koordinator P3M</option>
                                                            <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Admin P3M</option>
                                                            <option value="reviewer" <?php echo $u['role'] === 'reviewer' ? 'selected' : ''; ?>>Reviewer</option>
                                                            <option value="wadir" <?php echo $u['role'] === 'wadir' ? 'selected' : ''; ?>>Wakil Direktur Akademik</option>
                                                            <option value="auditor" <?php echo $u['role'] === 'auditor' ? 'selected' : ''; ?>>Auditor Internal</option>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_homebase<?php echo $u['id']; ?>" class="form-label">Homebase Jurusan</label>
                                                        <select class="form-select" id="edit_homebase<?php echo $u['id']; ?>" name="homebase_jurusan_id">
                                                            <option value="">Pilih Jurusan (Opsional)</option>
                                                            <?php foreach ($jurusan as $j): ?>
                                                                <option value="<?php echo $j['id']; ?>" 
                                                                        <?php echo $u['homebase_jurusan_id'] == $j['id'] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($j['nama_jurusan']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="edit_password<?php echo $u['id']; ?>" class="form-label">Password Baru (Kosongkan jika tidak ingin mengganti)</label>
                                                        <input type="password" class="form-control" id="edit_password<?php echo $u['id']; ?>" 
                                                               name="password">
                                                    </div>
                                                    <div class="form-check mb-3">
                                                        <input class="form-check-input" type="checkbox" id="edit_active<?php echo $u['id']; ?>" 
                                                               name="is_active" <?php echo $u['is_active'] ? 'checked' : ''; ?>>
                                                        <label class="form-check-label" for="edit_active<?php echo $u['id']; ?>">
                                                            Aktif
                                                        </label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary">Simpan</button>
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

<!-- Add Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="add_username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="add_username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_nama" class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" id="add_nama" name="nama_lengkap" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="add_email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_nidn" class="form-label">NIDN (Opsional)</label>
                        <input type="text" class="form-control" id="add_nidn" name="nidn">
                    </div>
                    <div class="mb-3">
                        <label for="add_role" class="form-label">Role</label>
                        <select class="form-select" id="add_role" name="role" required>
                            <option value="">Pilih Role</option>
                            <option value="dosen">Dosen</option>
                            <option value="koordinator">Koordinator P3M</option>
                            <option value="admin">Admin P3M</option>
                            <option value="reviewer">Reviewer</option>
                            <option value="wadir">Wakil Direktur Akademik</option>
                            <option value="auditor">Auditor Internal</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="add_homebase" class="form-label">Homebase Jurusan</label>
                        <select class="form-select" id="add_homebase" name="homebase_jurusan_id">
                            <option value="">Pilih Jurusan (Opsional)</option>
                            <?php foreach ($jurusan as $j): ?>
                                <option value="<?php echo $j['id']; ?>">
                                    <?php echo htmlspecialchars($j['nama_jurusan']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="add_password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="add_password" name="password" required>
                        <div class="form-text">Default password: password123</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>