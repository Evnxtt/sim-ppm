# Sistem Permission di SIM-PPM

## Overview
SIM-PPM menggunakan sistem Role-Based Access Control (RBAC) yang sangat lengkap. Terdapat total 136 permission berbeda yang mengatur akses ke setiap fitur aplikasi.

## Daftar Permission

### User Management
- `view_users` - Lihat daftar pengguna
- `create_users` - Tambah pengguna baru
- `edit_users` - Edit pengguna
- `delete_users` - Hapus pengguna

### Role Management
- `view_roles` - Lihat daftar role
- `create_roles` - Tambah role baru
- `edit_roles` - Edit role
- `delete_roles` - Hapus role

### Permission Management
- `view_permissions` - Lihat daftar permission
- `create_permissions` - Tambah permission baru
- `edit_permissions` - Edit permission
- `delete_permissions` - Hapus permission

### Master Data
- `view_jurusan` - Lihat jurusan
- `create_jurusan` - Tambah jurusan
- `edit_jurusan` - Edit jurusan
- `delete_jurusan` - Hapus jurusan

- `view_prodi` - Lihat program studi
- `create_prodi` - Tambah program studi
- `edit_prodi` - Edit program studi
- `delete_prodi` - Hapus program studi

- `view_kegiatan` - Lihat kegiatan
- `create_kegiatan` - Tambah kegiatan
- `edit_kegiatan` - Edit kegiatan
- `delete_kegiatan` - Hapus kegiatan

- `view_skema` - Lihat skema hibah
- `create_skema` - Tambah skema hibah
- `edit_skema` - Edit skema hibah
- `delete_skema` - Hapus skema hibah

### Proposal Management
- `view_proposals` - Lihat proposal
- `create_proposals` - Buat proposal baru
- `edit_proposals` - Edit proposal
- `delete_proposals` - Hapus proposal
- `submit_proposals` - Submit proposal
- `review_proposals` - Review proposal
- `approve_proposals` - Approve proposal
- `view_all_proposals` - Lihat semua proposal

### Kontrak Management
- `view_kontrak` - Lihat kontrak
- `create_kontrak` - Tambah kontrak
- `edit_kontrak` - Edit kontrak
- `delete_kontrak` - Hapus kontrak
- `disburse_kontrak` - Cairkan dana kontrak

### SPJ (Surat Pertanggungjawaban)
- `view_spj` - Lihat SPJ
- `create_spj` - Tambah SPJ
- `edit_spj` - Edit SPJ
- `delete_spj` - Hapus SPJ
- `submit_spj` - Submit SPJ
- `validate_spj` - Validasi SPJ

### Monev (Monitoring dan Evaluasi)
- `view_monev` - Lihat data monev
- `manage_logbook` - Kelola logbook
- `manage_laporan` - Kelola laporan

### Luaran/Output
- `view_luaran` - Lihat luaran
- `create_luaran` - Tambah luaran
- `edit_luaran` - Edit luaran
- `delete_luaran` - Hapus luaran

## Role dan Permissionnya

### Admin (Super Admin)
Role admin memiliki **SEMUA** permission (136 permission). Ini adalah role super user yang bisa mengakses semua fitur aplikasi.

### Role Lainnya
Setiap role lain (manajer_skema, verifikator, reviewer, pimpinan, keuangan, dosen) memiliki subset dari semua permission sesuai dengan tanggung jawabnya.

## Konsep Penting

### 1. Hierarki Akses
- Admin memiliki akses ke semua fitur (melalui bypass role admin di model User)
- User non-admin hanya bisa mengakses fitur sesuai permission yang dimiliki

### 2. Implementasi Permission
Sistem permission diimplementasikan di 3 level:
1. **View Level**: Gunakan `@can('permission_name')` di blade template
2. **Route Level**: Gunakan `->middleware('can:permission_name')` di route definitions
3. **Controller Level**: Gunakan `auth()->user()->hasPermission('permission_name')` di controller methods

### 3. Fallback untuk Admin
Di model User, terdapat logika bypass untuk role admin:
```php
public function hasPermission($permissionName)
{
    // Admin role should have access to everything
    if ($this->hasRole('admin')) {
        return true;
    }
    
    return $this->permissions()->where('name', $permissionName)->exists();
}
```

## Penggunaan dalam Kode

### Di Blade Template
```blade
@can('create_proposals')
    <a href="{{ route('proposal.create') }}" class="btn btn-primary">Buat Proposal Baru</a>
@endcan
```

### Di Route Definition
```php
Route::resource('proposal', ProposalController::class)->middleware('can:view_proposals');
```

### Di Controller
```php
public function index()
{
    if (!auth()->user()->hasPermission('view_proposals')) {
        abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
    }
    // ... lanjutan controller logic
}
```

Sistem permission ini memastikan bahwa hanya pengguna dengan izin yang tepat yang bisa mengakses fitur-fitur tertentu, menjaga keamanan dan integritas data aplikasi.