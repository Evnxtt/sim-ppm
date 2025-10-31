# Petunjuk Penggunaan Sistem Informasi Manajemen Program PPM (SIM-PPM)

## 1. Pendahuluan

SIM-PPM (Sistem Informasi Manajemen Program PPM) adalah aplikasi berbasis web yang dirancang untuk mengelola seluruh siklus kegiatan Penelitian dan Pengabdian kepada Masyarakat (PPM) di perguruan tinggi. Sistem ini mencakup proses dari pengajuan proposal hingga pelaporan akhir dan pencapaian luaran.

## 2. Teknologi yang Digunakan

- **Backend**: PHP 8.1+ (Native PHP tanpa framework)
- **Frontend**: HTML5, CSS3, JavaScript (Bootstrap 5.3.3)
- **Database**: MySQL 8+ / MariaDB 10.4+
- **Web Server**: Apache (XAMPP environment)
- **Keamanan**: Otentikasi berbasis sesi, perlindungan CSRF, prepared statements

## 3. Peran Pengguna dan Hak Akses

### 3.1 Daftar Peran
- **Admin**: Akses penuh ke sistem, mengelola pengguna dan pengaturan
- **Manajer Skema**: Mengelola skema, meninjau proposal, menangani kontrak
- **Verifikator**: Verifikasi administrasi, penugasan reviewer
- **Reviewer**: Meninjau proposal dan memberikan nilai
- **Keuangan**: Menangani aspek keuangan, pencairan, validasi SPJ
- **Pimpinan**: Akses ke laporan dan dashboard
- **Dosen**: Mengajukan dan mengelola proposal sendiri

### 3.2 Hak Akses Berdasarkan Peran
- **Admin**: Semua fungsi sistem
- **Manajer Skema**: Mengelola skema, meninjau proposal, mengelola kontrak
- **Verifikator**: Verifikasi administrasi, penugasan reviewer, laporan
- **Reviewer**: Hanya akses penilaian
- **Keuangan**: Keuangan, termin, pencairan, SPJ
- **Pimpinan**: Dashboard, laporan
- **Dosen**: Proposal milik sendiri

## 4. Panduan Penggunaan Berdasarkan Peran

### 4.1 Dosen

#### A. Pendaftaran dan Login
1. Buka browser dan akses `http://localhost/sim-ppm/`
2. Jika memiliki akun, klik "Login" dan masukkan email dan password
3. Jika belum memiliki akun, hubungi admin untuk pembuatan akun

#### B. Membuat Proposal Baru
1. Setelah login, klik menu "PPM" → "Proposal"
2. Klik tombol "+ Buat Proposal"
3. Pilih skema yang tersedia (aktif dan dibuka untuk pendaftaran)
4. Isi informasi proposal (judul, ringkasan, bidang, dll)
5. Lanjut ke Step 2 - Anggota untuk menambahkan tim
6. Lanjut ke Step 3 - Mitra untuk menambahkan mitra (jika diperlukan)
7. Lanjut ke Step 4 - RAB untuk membuat anggaran
8. Klik "Submit Proposal" untuk mengirimkan proposal

#### C. Mengelola Anggota Proposal
1. Dalam halaman proposal, klik "Anggota"
2. Pilih pengguna dari daftar untuk ditambahkan ke tim
3. Tentukan peran (dosen, mahasiswa, mitra)
4. Tetapkan kontribusi dalam persen
5. Klik "Tambah" untuk menyimpan anggota

#### D. Menambahkan Mitra
1. Dalam halaman proposal, klik "Mitra"
2. Pilih dari daftar mitra yang sudah terdaftar
3. Atau buat mitra baru dengan mengisi nama, jenis, dan kontak
4. Klik "Simpan" untuk menyimpan

#### E. Membuat RAB (Rencana Anggaran Biaya)
1. Dalam halaman proposal, klik "RAB"
2. Tentukan komponen biaya (honor, bahan, perjalanan, dll)
3. Isi uraian, jumlah, dan harga satuan
4. Klik "Tambah" untuk menambahkan item RAB
5. Lakukan sampai RAB lengkap sesuai kebutuhan

#### F. Menyusun Output Rencana
1. Dalam halaman detail proposal, klik "Output Rencana"
2. Isi luaran yang direncanakan sesuai skema
3. Pastikan semua luaran wajib diisi sebelum submit

#### G. Menyubmit Proposal
1. Pastikan semua informasi lengkap (anggota, mitra, RAB, output)
2. Klik tombol "Submit Proposal"
3. Proposal akan masuk ke proses verifikasi administrasi

#### H. Melihat Status dan Aktivitas Proposal
1. Kembali ke halaman daftar proposal
2. Klik "Detail" pada proposal untuk melihat status
3. Lihat riwayat status dan catatan

### 4.2 Verifikator

#### A. Verifikasi Administrasi
1. Login sebagai Verifikator
2. Klik menu "Seleksi" → "Verifikasi Administrasi"
3. Lihat daftar proposal yang menunggu verifikasi
4. Klik "Lolos Adm", "Revisi", atau "Tolak" tergantung hasil verifikasi
5. Proposal yang lolos akan masuk ke tahap penugasan reviewer

#### B. Penugasan Reviewer
1. Klik menu "Seleksi" → "Penugasan Reviewer"
2. Pilih proposal untuk ditugaskan reviewer
3. Sistem akan memberikan rekomendasi reviewer berdasarkan kesesuaian
4. Pilih reviewer dari daftar atau asign manual
5. Klik "Assign" untuk menugaskan

### 4.3 Reviewer

#### A. Melakukan Penilaian
1. Login sebagai Reviewer
2. Klik menu "Seleksi" → "Penilaian Reviewer"
3. Lihat daftar proposal yang ditugaskan
4. Klik "Nilai" untuk memberikan penilaian
5. Isi skor total (0-100), rekomendasi (terima/revisi/tolak), dan komentar
6. Klik "Simpan" untuk menyimpan penilaian

### 4.4 Manajer Skema

#### A. Mengelola Skema & Kuota
1. Klik menu "PPM" → "Kegiatan & Skema"
2. Klik "Skema & Kuota" untuk mengelola skema hibah
3. Pilih skema untuk mengelola kuota per prodi
4. Tambahkan kuota dan plafon per prodi sesuai kebutuhan

#### B. Keputusan Pleno
1. Klik menu "Seleksi" → "Keputusan Pleno"
2. Lihat daftar proposal yang telah dinilai
3. Klik "Tetapkan" untuk menetapkan keputusan akhir (diterima/ditolak/revisi)

#### C. Membuat Kontrak
1. Klik menu "Pelaksanaan" → "Kontrak & Termin"
2. Klik tombol "+ Buat Kontrak"
3. Pilih proposal yang diterima
4. Isi informasi kontrak (nomor, tanggal, nilai)
5. Atur termin pembayaran (jumlah dan presentase)
6. Klik "Simpan" untuk membuat kontrak

### 4.5 Keuangan

#### A. Validasi SPJ
1. Klik menu "Pelaksanaan" → "SPJ"
2. Lihat daftar SPJ yang menunggu validasi
3. Klik "Validasi" untuk meninjau SPJ
4. Tentukan status (valid/invalid) dan tambahkan catatan
5. Klik "Simpan" untuk menyimpan validasi

#### B. Pencairan Termin
1. Dalam halaman kontrak, lihat daftar termin
2. Klik "Cairkan" pada termin yang siap dicairkan
3. Pastikan termin sebelumnya sudah dicairkan (urutan pencairan harus sesuai)

### 4.6 Pimpinan

#### A. Mengakses Dashboard
1. Klik menu "Dashboard" untuk melihat ringkasan
2. Lihat informasi jumlah proposal, penyerapan anggaran, dan luaran
3. Gunakan filter tahun untuk melihat data periodik

## 5. Alur Bisnis Utama

### 5.1 Alur Pengajuan Proposal
1. **Draf Pembuatan**: Dosen membuat proposal draf
2. **Pengelolaan Tim**: Tambahkan anggota tim (dosen/mahasiswa/mitra)
3. **Pengelolaan Mitra**: Tambahkan mitra kolaborasi (jika diperlukan)
4. **Perencanaan Anggaran**: Buat RAB dengan validasi terhadap aturan skema
5. **Pengisian Output**: Tentukan luaran yang direncanakan
6. **Pengajuan**: Submit ke sistem untuk verifikasi
7. **Verifikasi Administrasi**: Cek kelengkapan dan kepatuhan
8. **Penugasan Reviewer**: Asign reviewer berdasarkan bidang keahlian
9. **Proses Review**: Reviewer mengevaluasi dan memberikan skor
10. **Keputusan Pleno**: Finalisasi keputusan
11. **Pembuatan Kontrak**: Proposal diterima menjadi kontrak
12. **Implementasi**: Pelaksanaan proyek dan monitoring
13. **Pelaporan Akhir**: Laporan kemajuan dan akhir
14. **Verifikasi Luaran**: Pencapaian dan verifikasi hasil

### 5.2 Alur Keuangan
1. **Persetujuan Anggaran**: Disetujui total anggaran proyek
2. **Pembuatan Kontrak**: Konversi proposal diterima menjadi kontrak
3. **Jadwal Pembayaran**: Penetapan termin pembayaran (misal 70%-30%)
4. **Permintaan Pencairan**: Submit permintaan dengan dokumentasi
5. **Review Keuangan**: Validasi dokumentasi oleh pihak keuangan
6. **Proses Pembayaran**: Proses pembayaran ke penerima
7. **Pengajuan SPJ**: Laporan keuangan dengan bukti-bukti
8. **Rekonsiliasi**: Cocokkan pengeluaran dengan anggaran

## 6. Fitur-Fitur Utama

### 6.1 Manajemen Data Master
- Jurusan: Create, edit, dan delete jurusan akademik
- Program Studi: Create, edit, dan delete program studi
- Kegiatan: Definisikan aktivitas/tahun program
- Skema: Konfigurasi skema pendanaan dengan aturan dan kuota

### 6.2 Manajemen Proposal
- Multi-step Workflow: Pembuatan proposal dalam 4 langkah
  1. Identifikasi proposal dan informasi dasar
  2. Pengelolaan anggota tim
  3. Pengelolaan mitra kolaborasi
  4. Perencanaan anggaran (RAB)
- Editor RAB: Penyusunan anggaran dengan validasi terhadap aturan skema
- Impor/Ekspor Massal: Operasi RAB dalam jumlah besar
- Dokumentasi: Upload dan manajemen dokumen pendukung
- Pemeriksaan Plagiarisme: Integrasi untuk verifikasi orisinalitas

### 6.3 Proses Review dan Seleksi
- Verifikasi Administrasi: Cek kelengkapan dan kepatuhan proposal
- Penugasan Reviewer: Sistem rekomendasi dan asign manual reviewer
- Proses Review: Penilaian proposal dan pemberian skor
- Keputusan Pleno: Finalisasi keputusan dengan berbagai opsi
- Sistem Notifikasi: Pemberitahuan otomatis untuk perubahan status

### 6.4 Kontrak dan Keuangan
- Pembuatan Kontrak: Konversi proposal diterima menjadi kontrak
- Termin Pembayaran: Definisi jadwal dan jumlah pembayaran
- Proses Pencairan: Proses pembayaran dengan dokumentasi
- SPJ Management: Laporan keuangan dan validasi
- Rekonsiliasi: Pelacakan pengeluaran terhadap anggaran

### 6.5 Monitoring dan Evaluasi
- Logbook: Pelacakan progres kegiatan secara berkala
- Laporan Progres: Laporan kemajuan dan akhir periodik
- Dashboard Monev: Visualisasi progres dan pelacakan
- Tracking Luaran: Pencatatan dan verifikasi hasil yang dicapai

### 6.6 Laporan dan Analitik
- Dashboard Eksekutif: Ringkasan metrik utama
- Laporan Keuangan: Analisis penggunaan anggaran
- Laporan Progres: Detail status proyek
- Fungsi Ekspor: CSV/Excel untuk analisis lanjutan
- Rekonsiliasi Laporan: Verifikasi pengeluaran dan anggaran

## 7. Panduan Administratif

### 7.1 Membuat Pengguna Baru
1. Login sebagai Admin
2. Klik menu "Master" → "Users & Roles"
3. Klik "+ Tambah" untuk membuat akun baru
4. Isi informasi pengguna (nama, email, password, peran)
5. Klik "Simpan" untuk membuat pengguna

### 7.2 Mengelola Hak Akses
1. Login sebagai Admin
2. Kelola peran dan hak akses pengguna
3. Gunakan peran yang telah ditentukan (admin, manajer_skema, verifikator, dll)

### 7.3 Audit dan Log Aktivitas
- Semua aktivitas penting tercatat di audit log
- Informasi siapa/apa/kapan dilakukan
- Gunakan untuk keperluan audit dan troubleshooting

## 8. Panduan Troubleshooting

### 8.1 Masalah Login
- Pastikan email dan password benar
- Pastikan akun dalam status aktif
- Hubungi admin jika masalah berlanjut

### 8.2 Masalah Submit Proposal
- Pastikan semua langkah diisi lengkap
- Cek persyaratan skema (jumlah anggota, mitra, dll)
- Cek plafon anggaran tidak melebihi batas

### 8.3 Masalah Keuangan
- Pastikan termin sebelumnya sudah dicairkan
- Pastikan total SPJ tidak melebihi nilai kontrak
- Cek status validasi SPJ

## 9. Tips dan Trik

### 9.1 Tips untuk Dosen
- Isi proposal secara lengkap dan jelas
- Gunakan fitur RAB massal untuk kecepatan
- Jaga proposal tetap dalam batas plafon skema
- Simpan draf sebelum submit

### 9.2 Tips untuk Administrator
- Gunakan impor CSV untuk data master besar
- Gunakan fitur export untuk backup data
- Monitor status proposal secara berkala
- Gunakan dashboard untuk analisis data

## 10. Penutup

SIM-PPM merupakan sistem lengkap untuk mengelola seluruh proses PPM dari hulu ke hilir. Dengan mengikuti panduan ini, pengguna dapat memanfaatkan sistem secara optimal untuk mendukung kegiatan penelitian dan pengabdian masyarakat di perguruan tinggi.

Untuk informasi lebih lanjut atau bantuan teknis, silakan hubungi administrator sistem Anda.