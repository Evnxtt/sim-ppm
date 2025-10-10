-- Database: sim_ppm
CREATE DATABASE IF NOT EXISTS sim_ppm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sim_ppm;

-- Tabel Jurusan
CREATE TABLE jurusan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_jurusan VARCHAR(10) UNIQUE NOT NULL,
    nama_jurusan VARCHAR(100) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- Tabel Program Studi
CREATE TABLE program_studi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_prodi VARCHAR(10) UNIQUE NOT NULL,
    nama_prodi VARCHAR(100) NOT NULL,
    jurusan_id INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (jurusan_id) REFERENCES jurusan(id)
);

-- Tabel Users & Roles
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nidn VARCHAR(20) NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    role ENUM('wadir', 'koordinator', 'admin', 'dosen', 'reviewer', 'auditor') NOT NULL,
    homebase_jurusan_id INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (homebase_jurusan_id) REFERENCES jurusan(id)
);

-- Tabel User Sessions
CREATE TABLE user_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabel Pagu Anggaran
CREATE TABLE pagu_anggaran (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tahun_anggaran YEAR NOT NULL,
    total_pagu DECIMAL(15,2) NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Tabel Kegiatan
CREATE TABLE kegiatan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kegiatan VARCHAR(200) NOT NULL,
    tahun_anggaran YEAR NOT NULL,
    tanggal_buka DATE NOT NULL,
    tanggal_tutup DATE NOT NULL,
    status ENUM('draft', 'active', 'closed') DEFAULT 'draft',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Tabel Skema Hibah
CREATE TABLE skema_hibah (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kegiatan_id INT NOT NULL,
    nama_skema VARCHAR(100) NOT NULL,
    plafon_anggaran DECIMAL(15,2) NOT NULL,
    deskripsi TEXT,
    aturan_keanggotaan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id)
);

-- Tabel Komponen RAB
CREATE TABLE komponen_rab (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_komponen VARCHAR(100) NOT NULL,
    kategori ENUM('personil', 'alat', 'bahan', 'perjalanan', 'lainnya') NOT NULL,
    deskripsi TEXT,
    is_active BOOLEAN DEFAULT TRUE
);

-- Tabel Proposal
CREATE TABLE proposal (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_proposal VARCHAR(20) UNIQUE NOT NULL,
    judul_proposal TEXT NOT NULL,
    abstrak TEXT NOT NULL,
    skema_hibah_id INT NOT NULL,
    dosen_ketua_id INT NOT NULL,
    anggaran_diajukan DECIMAL(15,2) NOT NULL,
    file_proposal VARCHAR(255) NOT NULL,
    status ENUM('draft', 'diajukan', 'proses_review', 'revisi_diperlukan', 'disetujui', 'ditolak', 'didanai', 'selesai') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (skema_hibah_id) REFERENCES skema_hibah(id),
    FOREIGN KEY (dosen_ketua_id) REFERENCES users(id)
);

-- Tabel Proposal Anggota
CREATE TABLE proposal_anggota (
    id INT PRIMARY KEY AUTO_INCREMENT,
    proposal_id INT NOT NULL,
    user_id INT NOT NULL,
    peran ENUM('anggota_dosen', 'mahasiswa') NOT NULL,
    status_approval ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_at TIMESTAMP NULL,
    FOREIGN KEY (proposal_id) REFERENCES proposal(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabel RAB Proposal
CREATE TABLE rab_proposal (
    id INT PRIMARY KEY AUTO_INCREMENT,
    proposal_id INT NOT NULL,
    komponen_rab_id INT NOT NULL,
    volume DECIMAL(10,2) NOT NULL,
    satuan VARCHAR(20) NOT NULL,
    harga_satuan DECIMAL(15,2) NOT NULL,
    total DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (proposal_id) REFERENCES proposal(id),
    FOREIGN KEY (komponen_rab_id) REFERENCES komponen_rab(id)
);

-- Tabel Penugasan Reviewer
CREATE TABLE penugasan_reviewer (
    id INT PRIMARY KEY AUTO_INCREMENT,
    proposal_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    assigned_by INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (proposal_id) REFERENCES proposal(id),
    FOREIGN KEY (reviewer_id) REFERENCES users(id),
    FOREIGN KEY (assigned_by) REFERENCES users(id)
);

-- Tabel Kriteria Penilaian
CREATE TABLE kriteria_penilaian (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kriteria VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    bobot INT NOT NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- Tabel Penilaian Proposal
CREATE TABLE penilaian_proposal (
    id INT PRIMARY KEY AUTO_INCREMENT,
    penugasan_reviewer_id INT NOT NULL,
    kriteria_penilaian_id INT NOT NULL,
    skor INT NOT NULL,
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (penugasan_reviewer_id) REFERENCES penugasan_reviewer(id),
    FOREIGN KEY (kriteria_penilaian_id) REFERENCES kriteria_penilaian(id)
);

-- Tabel Jenis Luaran
CREATE TABLE jenis_luaran (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_luaran VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    is_active BOOLEAN DEFAULT TRUE
);

-- Tabel Laporan Monev
CREATE TABLE laporan_monev (
    id INT PRIMARY KEY AUTO_INCREMENT,
    proposal_id INT NOT NULL,
    jenis_laporan ENUM('progress_70', 'final_100') NOT NULL,
    deskripsi_kemajuan TEXT NOT NULL,
    file_laporan VARCHAR(255) NOT NULL,
    status ENUM('draft', 'submitted', 'verified', 'rejected') DEFAULT 'draft',
    submitted_at TIMESTAMP NULL,
    verified_by INT NULL,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (proposal_id) REFERENCES proposal(id),
    FOREIGN KEY (verified_by) REFERENCES users(id)
);

-- Tabel Luaran Proposal
CREATE TABLE luaran_proposal (
    id INT PRIMARY KEY AUTO_INCREMENT,
    proposal_id INT NOT NULL,
    jenis_luaran_id INT NOT NULL,
    deskripsi_luaran TEXT,
    bukti_luaran VARCHAR(255),
    status ENUM('planned', 'achieved') DEFAULT 'planned',
    achieved_at TIMESTAMP NULL,
    FOREIGN KEY (proposal_id) REFERENCES proposal(id),
    FOREIGN KEY (jenis_luaran_id) REFERENCES jenis_luaran(id)
);

-- Tabel Kontrak
CREATE TABLE kontrak (
    id INT PRIMARY KEY AUTO_INCREMENT,
    proposal_id INT NOT NULL,
    file_kontrak VARCHAR(255),
    tanggal_ttd_ketua DATE,
    tanggal_ttd_koordinator DATE,
    status ENUM('draft', 'final') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (proposal_id) REFERENCES proposal(id)
);

-- Tabel Log Aktivitas
CREATE TABLE log_aktivitas (
    id_log INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    aksi TEXT NOT NULL,
    waktu DATETIME NOT NULL,
    ip_address VARCHAR(50),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabel Notifikasi
CREATE TABLE notifikasi (
    id_notif INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    pesan TEXT NOT NULL,
    link VARCHAR(255),
    status_baca ENUM('belum', 'sudah') DEFAULT 'belum',
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert sample user data
INSERT INTO users (username, password, nama_lengkap, email, role, is_active) 
VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin P3M', 'admin@university.ac.id', 'admin', TRUE),
('dosen', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dr. Ahmad Wijaya, M.Kom.', 'ahmad@university.ac.id', 'dosen', TRUE),
('reviewer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Reviewer SIM-PPM', 'reviewer@university.ac.id', 'reviewer', TRUE),
('koordinator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Koordinator P3M', 'koordinator@university.ac.id', 'koordinator', TRUE);