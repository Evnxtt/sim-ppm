# SIM-PPM - Sistem Informasi Manajemen Program dan Kegiatan

## Status: Siap untuk Upload ke GitHub

### Fitur Utama
- Sistem Manajemen Proposal Hibah (Penelitian & Pengabdian)
- Sistem Workflow Lengkap (Verifikasi - Review - Seleksi)
- Manajemen Kontrak dan Pencairan Dana
- Sistem SPJ (Surat Pertanggungjawaban)
- Sistem Monev (Monitoring dan Evaluasi)
- Sistem Luaran dan Output
- Sistem RBAC Lengkap dengan Role & Permission

### Sistem Authorization
- **155 permission** yang mengatur akses ke semua fitur
- **7 role berbeda** dengan hak akses berbeda:
  - Admin (Super user - akses semua fitur)
  - Manajer Skema
  - Verifikator
  - Reviewer
  - Pimpinan
  - Keuangan
  - Dosen
- Implementasi authorization di 3 level:
  - **View Level**: `@can('permission_name')`
  - **Route Level**: `->middleware('can:permission_name')`
  - **Controller Level**: `auth()->user()->hasPermission()`

### Password Handling
- Kedua kolom `password` dan `password_hash` diisi dengan hash yang sama
- Kolom `password` dijadikan nullable untuk mencegah error saat insert
- Semua user memiliki password default agar bisa login

### Struktur Seeder
- **Seeder Utama** (DatabaseSeeder): Data master dan struktur
- **Seeder Opsional** (DummyDataSeeder): Data contoh (hanya untuk development)

### Panduan Instalasi
1. `composer install`
2. `npm install` (jika perlu)
3. `cp .env.example .env`
4. Konfigurasi database di `.env`
5. `php artisan key:generate`
6. `php artisan migrate --seed`
7. `php artisan serve`

### Login Default
- **Admin**: admin@polman.ac.id / admin
- **User Lainnya**: [email]@[domain] / password

### File Dokumentasi Lengkap
- README.md - Panduan utama
- INSTALL.md - Instalasi
- PERMISSIONS.md - Sistem permission
- SEEDING.md - Panduan seeding data
- STRUCTURE.md - Arsitektur sistem