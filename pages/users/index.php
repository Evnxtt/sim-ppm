<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_once __DIR__ . '/../../lib/flash.php';

require_login();
require_any_role(['admin']);

// Get all users with their roles
$sql = "SELECT u.*, j.nama as jurusan, p.nama as prodi,
               GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR ', ') as roles_list
        FROM users u
        LEFT JOIN jurusan j ON j.id = u.homebase_jurusan_id
        LEFT JOIN prodi p ON p.id = u.prodi_id
        LEFT JOIN user_role ur ON ur.user_id = u.id
        LEFT JOIN roles r ON r.id = ur.role_id
        GROUP BY u.id
        ORDER BY u.id DESC
        LIMIT 100";

$stmt = $pdo->query($sql);
$users = $stmt->fetchAll();

// Get all roles for the role assignment form
$roles = $pdo->query("SELECT * FROM roles ORDER BY name")->fetchAll();

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Manajemen Pengguna & Peran</h5>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="fas fa-plus"></i> Tambah Pengguna
    </button>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>NIDN/NPP</th>
                        <th>Homebase</th>
                        <th>Prodi</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $i => $user): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($user['nama_lengkap']) ?></td>
                            <td><?= e($user['email']) ?></td>
                            <td><?= e($user['nidn'] ?: $user['npp'] ?: '-') ?></td>
                            <td><?= e($user['jurusan'] ?: '-') ?></td>
                            <td><?= e($user['prodi'] ?: '-') ?></td>
                            <td>
                                <?php if ($user['roles_list']): ?>
                                    <span class="badge bg-primary"><?= e($user['roles_list']) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Tidak ada peran</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($user['is_active']): ?>
                                    <span class="badge bg-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button class="btn btn-outline-primary" 
                                            onclick="editUser(<?= (int)$user['id'] ?>, '<?= e($user['nama_lengkap']) ?>', '<?= e($user['email']) ?>', '<?= e($user['nidn'] ?: '') ?>', '<?= e($user['npp'] ?: '') ?>', <?= (int)($user['homebase_jurusan_id'] ?: 0) ?>, <?= (int)($user['prodi_id'] ?: 0) ?>, <?= (int)$user['is_active'] ?>)"
                                            data-bs-toggle="modal" data-bs-target="#editUserModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-outline-info" 
                                            onclick="manageRoles(<?= (int)$user['id'] ?>, '<?= e($user['nama_lengkap']) ?>')"
                                            data-bs-toggle="modal" data-bs-target="#manageRolesModal">
                                        <i class="fas fa-user-tag"></i>
                                    </button>
                                    <?php if ($user['is_active']): ?>
                                        <a class="btn btn-outline-warning" href="<?= e(BASE_URL) ?>/index.php?page=users_toggle&id=<?= (int)$user['id'] ?>&action=deactivate" 
                                           onclick="return confirm('Nonaktifkan pengguna ini?')">
                                            <i class="fas fa-times"></i>
                                        </a>
                                    <?php else: ?>
                                        <a class="btn btn-outline-success" href="<?= e(BASE_URL) ?>/index.php?page=users_toggle&id=<?= (int)$user['id'] ?>&action=activate">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">Tidak ada data pengguna</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= e(BASE_URL) ?>/index.php?page=users_create">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">NIDN</label>
                                <input type="text" name="nidn" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">NPP</label>
                                <input type="text" name="npp" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Homebase Jurusan</label>
                                <select name="homebase_jurusan_id" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    <?php 
                                    $jurusan_list = $pdo->query("SELECT id, nama FROM jurusan ORDER BY nama")->fetchAll();
                                    foreach ($jurusan_list as $j): ?>
                                        <option value="<?= (int)$j['id'] ?>"><?= e($j['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Prodi</label>
                                <select name="prodi_id" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    <?php 
                                    $prodi_list = $pdo->query("SELECT id, nama FROM prodi ORDER BY nama")->fetchAll();
                                    foreach ($prodi_list as $p): ?>
                                        <option value="<?= (int)$p['id'] ?>"><?= e($p['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Awal *</label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                        <div class="form-text">Minimal 6 karakter</div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActiveAdd" checked>
                        <label class="form-check-label" for="isActiveAdd">Pengguna Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= e(BASE_URL) ?>/index.php?page=users_update">
                <input type="hidden" name="id" id="editUserId">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" id="editUserName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="editUserEmail" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">NIDN</label>
                                <input type="text" name="nidn" id="editUserNidn" class="form-control">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">NPP</label>
                                <input type="text" name="npp" id="editUserNpp" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Homebase Jurusan</label>
                                <select name="homebase_jurusan_id" id="editUserJurusan" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($jurusan_list as $j): ?>
                                        <option value="<?= (int)$j['id'] ?>"><?= e($j['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Prodi</label>
                                <select name="prodi_id" id="editUserProdi" class="form-select">
                                    <option value="">-- Pilih --</option>
                                    <?php foreach ($prodi_list as $p): ?>
                                        <option value="<?= (int)$p['id'] ?>"><?= e($p['nama']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_active" id="editUserActive">
                        <label class="form-check-label" for="editUserActive">Pengguna Aktif</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Manage Roles Modal -->
<div class="modal fade" id="manageRolesModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= e(BASE_URL) ?>/index.php?page=users_roles_update">
                <input type="hidden" name="user_id" id="rolesUserId">
                <div class="modal-header">
                    <h5 class="modal-title">Kelola Peran Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pengguna:</label>
                        <input type="text" id="rolesUserName" class="form-control-plaintext" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pilih Peran:</label>
                        <?php foreach ($roles as $role): ?>
                            <div class="form-check">
                                <input class="form-check-input role-checkbox" type="checkbox" 
                                       name="roles[]" value="<?= (int)$role['id'] ?>" 
                                       id="role_<?= (int)$role['id'] ?>">
                                <label class="form-check-label" for="role_<?= (int)$role['id'] ?>">
                                    <?= e($role['name']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Peran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editUser(id, name, email, nidn, npp, jurusanId, prodiId, isActive) {
    document.getElementById('editUserId').value = id;
    document.getElementById('editUserName').value = name;
    document.getElementById('editUserEmail').value = email;
    document.getElementById('editUserNidn').value = nidn;
    document.getElementById('editUserNpp').value = npp;
    document.getElementById('editUserJurusan').value = jurusanId;
    document.getElementById('editUserProdi').value = prodiId;
    document.getElementById('editUserActive').checked = isActive == 1;
}

function manageRoles(userId, userName) {
    document.getElementById('rolesUserId').value = userId;
    document.getElementById('rolesUserName').value = userName;
    
    // Clear all checkboxes first
    document.querySelectorAll('.role-checkbox').forEach(checkbox => {
        checkbox.checked = false;
    });
    
    // In a real implementation, we would fetch current roles via AJAX
    // For now, we'll just clear the selection
}

// In a real implementation, you would fetch current roles when opening the modal
// This is just a placeholder
document.getElementById('manageRolesModal').addEventListener('show.bs.modal', function (event) {
    // Fetch current roles via AJAX and set checkboxes
    // This would require an API endpoint to get user roles
});
</script>

<?php include __DIR__ . '/../../partials/footer.php'; ?>