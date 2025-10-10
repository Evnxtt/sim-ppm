<?php
// modules/users/edit.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin']);

$user_id = $_GET['id'] ?? 0;
if (!$user_id || $user_id == $_SESSION['user_id']) {
    header('Location: index.php');
    exit;
}

// Get user details
try {
    $pdo = $db->getConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Get User Error: " . $e->getMessage());
    header('Location: index.php');
    exit;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $nidn = $_POST['nidn'] ?? '';
    $homebase_jurusan_id = $_POST['homebase_jurusan_id'] ?? null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Password handling
    $password_update = '';
    if (!empty($_POST['password'])) {
        $password_update = ", password = '" . password_hash($_POST['password'], PASSWORD_DEFAULT) . "'";
    }

    try {
        $pdo = $db->getConnection();
        
        // Check if username already exists (excluding current user)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $user_id]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = "Username sudah digunakan";
        } else {
            // Update user
            $stmt = $pdo->prepare("
                UPDATE users 
                SET username = ?, nidn = ?, nama_lengkap = ?, email = ?, role = ?, 
                    homebase_jurusan_id = ?, is_active = ? 
                    $password_update
                WHERE id = ?
            ");
            
            $params = [
                $username, 
                $nidn, 
                $nama_lengkap, 
                $email, 
                $role, 
                $homebase_jurusan_id, 
                $is_active,
                $user_id
            ];
            
            $result = $stmt->execute($params);
            
            if ($result) {
                $_SESSION['success'] = "Pengguna berhasil diperbarui";
                header('Location: index.php');
                exit;
            } else {
                $_SESSION['error'] = "Gagal memperbarui pengguna";
            }
        }
    } catch (PDOException $e) {
        error_log("Update User Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

// Get departments for selection
try {
    $departments = $pdo->query("SELECT id, nama_jurusan FROM jurusan WHERE is_active = 1 ORDER BY nama_jurusan")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Departments Error: " . $e->getMessage());
    $departments = [];
}

$title = "Edit Pengguna - " . $user['nama_lengkap'];
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Edit Pengguna</h1>
    </div>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Edit Pengguna: <?php echo htmlspecialchars($user['nama_lengkap']); ?></h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="edit.php?id=<?php echo $user['id']; ?>">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password Baru (Opsional)</label>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Kosongkan jika tidak ingin mengganti password">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                                           value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nidn" class="form-label">NIDN</label>
                                    <input type="text" class="form-control" id="nidn" name="nidn" 
                                           value="<?php echo htmlspecialchars($user['nidn'] ?? ''); ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="role" class="form-label">Role</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Pilih Role</option>
                                        <option value="dosen" <?php echo $user['role'] === 'dosen' ? 'selected' : ''; ?>>Dosen</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin P3M</option>
                                        <option value="koordinator" <?php echo $user['role'] === 'koordinator' ? 'selected' : ''; ?>>Koordinator P3M</option>
                                        <option value="reviewer" <?php echo $user['role'] === 'reviewer' ? 'selected' : ''; ?>>Reviewer</option>
                                        <option value="wadir" <?php echo $user['role'] === 'wadir' ? 'selected' : ''; ?>>Wakil Direktur Akademik</option>
                                        <option value="auditor" <?php echo $user['role'] === 'auditor' ? 'selected' : ''; ?>>Auditor Internal</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="homebase_jurusan_id" class="form-label">Homebase Jurusan</label>
                                    <select class="form-select" id="homebase_jurusan_id" name="homebase_jurusan_id">
                                        <option value="">Pilih Jurusan (Opsional)</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['id']; ?>" 
                                                    <?php echo $user['homebase_jurusan_id'] == $dept['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($dept['nama_jurusan']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                           <?php echo $user['is_active'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">
                                        Aktif
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include '../../includes/footer.php';
?>