# SIM-PPM - Sistem Informasi Manajemen Program dan Kegiatan

SIM-PPM adalah aplikasi berbasis web yang dibangun dengan Laravel untuk mengelola pengajuan hibah/pendanaan penelitian dan pengabdian kepada masyarakat di lingkungan perguruan tinggi.

## Fitur Utama

- **Master Data**: Manajemen jurusan, program studi, kegiatan, dan skema hibah
- **Workflow Proposal**: Sistem pengajuan proposal dengan workflow verifikasi, review, dan seleksi
- **Manajemen Kontrak**: Pengelolaan kontrak kerjasama dan termin pembayaran
- **Sistem Keuangan**: Pengelolaan pencairan dana dan SPJ
- **Monitoring & Evaluasi**: Sistem pelaporan dan evaluasi pelaksanaan program
- **RBAC System**: Sistem Role Based Access Control dengan 136 permission berbeda
- **Laporan**: Berbagai jenis laporan untuk kebutuhan administrasi dan evaluasi

## Teknologi

- Laravel 12
- PHP 8.2+
- MySQL
- Bootstrap 5
- JavaScript

## Persyaratan Sistem

- PHP 8.2 atau lebih tinggi
- Composer
- MySQL/MariaDB
- Web server (Apache/Nginx)

## Instalasi

1. Clone repository ini:
   ```bash
   git clone <url-repository>
   cd sim-ppm
   ```

2. Install dependensi:
   ```bash
   composer install
   npm install
   ```

3. Salin file environment dan sesuaikan konfigurasi database:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Jalankan migrasi database dan seeding data awal:
   ```bash
   php artisan migrate --seed
   ```

5. Jalankan aplikasi:
   ```bash
   php artisan serve
   ```

## Konfigurasi Database

Edit file `.env` sesuaikan dengan konfigurasi database lokal Anda:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database_anda
DB_USERNAME=username_database
DB_PASSWORD=password_database
```

## Login Default

- **Admin**: `admin@polman.ac.id` / `admin`
- **Ketua Tim**: `ketua@polman.ac.id` / `password`
- **Anggota Tim**: `anggota@polman.ac.id` / `password`
- **Reviewer**: `review1@polman.ac.id` / `password`
- **Keuangan**: `keu@polman.ac.id` / `password`
- **Pimpinan**: `pimpinan@polman.ac.id` / `password`

## Struktur Hak Akses

Aplikasi ini menggunakan sistem RBAC (Role Based Access Control) yang kuat dengan:
- 7 role berbeda (admin, manajer_skema, verifikator, reviewer, pimpinan, keuangan, dosen)
- 136 permission yang mengatur akses ke setiap fitur
- Otentikasi dan otorisasi yang ketat untuk setiap fitur

## Kontribusi

Kami menyambut kontribusi dari komunitas. Silakan fork repository ini dan kirim pull request untuk perbaikan atau fitur baru.

## Lisensi

Project ini dilisensikan di bawah MIT License.

## Catatan Pengembangan

- Aplikasi ini dibangun untuk kebutuhan internal institusi pendidikan tinggi
- Didesain dengan arsitektur modular untuk skalabilitas
- Memiliki sistem permission yang sangat fleksibel dan terperinci