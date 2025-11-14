# Panduan Instalasi SIM-PPM

## Persyaratan Sistem
- PHP 8.2 atau lebih tinggi
- Composer
- MySQL/MariaDB
- Web server (Apache/Nginx)

## Langkah-langkah Instalasi

### 1. Clone atau Download Repository
```bash
git clone <url-repository>
cd sim-ppm
```

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Konfigurasi Environment
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Konfigurasi Database
Edit file `.env` dan sesuaikan dengan konfigurasi database Anda:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database_anda
DB_USERNAME=username_database
DB_PASSWORD=password_database
```

### 5. Jalankan Migrasi dan Seeder
```bash
php artisan migrate --seed
```

### 6. Jalankan Aplikasi
```bash
php artisan serve
```

## Login Default
Setelah instalasi selesai, Anda bisa login menggunakan akun-akun berikut:

- **Admin**: admin@polman.ac.id / admin
- **Ketua Tim**: ketua@polman.ac.id / password  
- **Anggota Tim**: anggota@polman.ac.id / password
- **Reviewer**: review1@polman.ac.id / password
- **Keuangan**: keu@polman.ac.id / password
- **Pimpinan**: pimpinan@polman.ac.id / password

## Catatan Penting
- Aplikasi ini menggunakan sistem RBAC (Role Based Access Control) yang sangat ketat
- Setiap fitur dikontrol oleh permission yang spesifik
- Admin memiliki akses ke semua fitur
- User non-admin hanya bisa mengakses fitur sesuai permission yang dimiliki

## Troubleshooting
- Jika mendapat error saat migrasi, pastikan database kosong atau tidak memiliki tabel yang konflik
- Jika tidak bisa login, pastikan password sudah disesuaikan dengan format yang benar
- Pastikan semua dependency telah diinstall dengan benar