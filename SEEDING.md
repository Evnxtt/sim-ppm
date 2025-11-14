# Panduan Seeding Data untuk SIM-PPM

## Struktur Seeder

Aplikasi ini menggunakan dua jenis seeder:

### 1. Seeder Wajib (Master Data)
Seeder ini harus dijalankan saat instalasi awal dan dapat dijalankan berulang kali:

```bash
php artisan db:seed
```

Seeder ini mencakup:
- PermissionTableSeeder - Membuat semua 136 permission
- RolesTableSeeder - Membuat role-role
- PermissionSeeder - Memberikan permission default ke role (kecuali admin)
- AdminRolePermissionSeeder - Memberikan SEMUA permission ke role admin
- JurusanProdiTableSeeder - Membuat data master jurusan dan prodi
- KomponenRabTableSeeder - Membuat komponen RAB
- KegiatanSkemaTableSeeder - Membuat kegiatan dan skema hibah
- MitraTableSeeder - Membuat data mitra
- UsersTableSeeder - Membuat user dengan password yang benar
- UserRolesTableSeeder - Memberikan role ke user
- UpdateUserPasswordSeeder - Memastikan semua user memiliki password di kedua kolom

### 2. Seeder Opsional (Data Dummy)
Seeder ini hanya untuk membuat data contoh dan sebaiknya hanya dijalankan sekali:

```bash
php artisan db:seed --class=DummyDataSeeder
```

Seeder ini mencakup:
- ProposalTableSeeder - Membuat proposal contoh
- KontrakPencairanTableSeeder - Membuat kontrak dan pencairan contoh  
- DokumenNotifikasiTableSeeder - Membuat dokumen dan notifikasi contoh

## Struktur Password

Perhatikan bahwa aplikasi ini memiliki dua kolom password:
- `password` - Kolom standar Laravel
- `password_hash` - Kolom legacy yang tetap dipertahankan untuk kompatibilitas

Kedua kolom ini diisi dengan hash yang sama untuk memastikan semua fungsi login bekerja dengan baik.

## Login Default

Setelah seeding, Anda bisa login dengan akun-akun berikut:

### Admin (Full Access)
- Email: `admin@polman.ac.id`
- Password: `admin`

### User Lainnya
- Ketua: `ketua@polman.ac.id` / `password`
- Anggota: `anggota@polman.ac.id` / `password`
- Reviewer: `review1@polman.ac.id` / `password`
- Keuangan: `keu@polman.ac.id` / `password`
- Pimpinan: `pimpinan@polman.ac.id` / `password`
- Mahasiswa: `mhs@polman.ac.id` / `password`

## Catatan Penting

1. **Seeder Wajib** dirancang untuk dijalankan berulang kali tanpa error (idempotent)
2. **Seeder Opsional** sebaiknya hanya dijalankan sekali untuk mencegah konflik data
3. Sistem permission bekerja secara ketat - hanya admin yang bisa mengakses semua fitur
4. User non-admin hanya bisa mengakses fitur sesuai dengan permission yang dimiliki