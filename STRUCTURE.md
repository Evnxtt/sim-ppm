# Aplikasi SIM-PPM (Sistem Informasi Manajemen Program dan Kegiatan)

## Deskripsi
SIM-PPM adalah aplikasi berbasis web yang dibangun dengan Laravel untuk mengelola pengajuan hibah/pendanaan penelitian dan pengabdian kepada masyarakat di lingkungan Politeknik Negeri Madura.

## Fitur Utama
- Manajemen pengajuan proposal hibah (penelitian & pengabdian)
- Sistem workflow administrasi verifikasi, review, dan seleksi
- Manajemen kontrak dan termin
- Sistem pelaporan SPJ (Surat Pertanggungjawaban)
- Sistem monev (monitoring & evaluasi)
- Sistem RBAC (Role Based Access Control) yang lengkap

## Teknologi
- Laravel 12
- PHP 8.2+
- MySQL
- Bootstrap 5
- JavaScript

## Instalasi

1. Clone repository
2. Jalankan perintah:
   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```
3. Konfigurasi database di file `.env`
4. Jalankan migrasi dan seeding:
   ```bash
   php artisan migrate --seed
   ```
5. Jalankan aplikasi:
   ```bash
   php artisan serve
   ```

## Login Default
- Admin: admin@polman.ac.id / password: admin
- Role lain: email sesuai role / password: password

## Hak Akses
Sistem memiliki 136 permission yang mengatur akses ke semua fitur aplikasi.