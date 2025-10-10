<?php
// modules/users/tambah.php
require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

// Check authentication and role
checkAuth();
checkRole(['admin']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $nama_lengkap = $_POST['nama_lengkap'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $nidn = $_POST['nidn'] ?? '';
    $homebase_jurusan_id = $_POST['homebase_jurusan_id'] ?? null;
    
    // Password generation
    $password = $_POST['password'] ?? '';
    if (empty($password)) {
        $password = 'password'; // Default password
    }
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $pdo = $db->getConnection();
        
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetchColumn() > 0) {
            $_SESSION['error'] = "Username sudah digunakan";
        } else {
            // Insert new user
            $stmt = $pdo->prepare("
                INSERT INTO users (username, password, nidn, nama_lengkap, email, role, homebase_jurusan_id, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, TRUE)
            ");
            $result = $stmt->execute([
                $username, 
                $hashed_password, 
                $nidn, 
                $nama_lengkap, 
                $email, 
                $role, 
                $homebase_jurusan_id
            ]);
            
            if ($result) {
                $_SESSION['success'] = "Pengguna berhasil ditambahkan";
                header('Location: index.php');
                exit;
            } else {
                $_SESSION['error'] = "Gagal menambahkan pengguna";
            }
        }
    } catch (PDOException $e) {
        error_log("Add User Error: " . $e->getMessage());
        $_SESSION['error'] = "Terjadi kesalahan sistem";
    }
}

// Get departments for selection
try {
    $pdo = $db->getConnection();
    $departments = $pdo->query("SELECT id, nama_jurusan FROM jurusan WHERE is_active = 1 ORDER BY nama_jurusan")->fetchAll();
} catch (PDOException $e) {
    error_log("Get Departments Error: " . $e->getMessage());
    $departments = [];
}

$title = "Tambah Pengguna";
include '../../includes/header.php';
?>

<div class="container-fluid p-4">
    <div class="page-header">
        <h1>Tambah Pengguna Baru</h1>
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
                    <h6 class="mb-0">Formulir Pengguna</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="tambah.php">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" placeholder="Kosongkan jika ingin menggunakan password default">
                                    <div class="form-text">Kosongkan untuk password default 'password'</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nidn" class="form-label">NIDN (Opsional)</label>
                                    <input type="text" class="form-control" id="nidn" name="nidn">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="role" class="form-label">Role</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Pilih Role</option>
                                        <option value="dosen">Dosen</option>
                                        <option value="admin">Admin P3M</option>
                                        <option value="koordinator">Koordinator P3M</option>
                                        <option value="reviewer">Reviewer</option>
                                        <option value="wadir">Wakil Direktur Akademik</option>
                                        <option value="auditor">Auditor Internal</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="homebase_jurusan_id" class="form-label">Homebase Jurusan</label>
                                    <select class="form-select" id="homebase_jurusan_id" name="homebase_jurusan_id">
                                        <option value="">Pilih Jurusan (Opsional)</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['id']; ?>">
                                                <?php echo htmlspecialchars($dept['nama_jurusan']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end gap-2">
                            <a href="index.php" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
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