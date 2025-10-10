-- Sample data for SIM-PPM

USE sim_ppm;

-- Insert sample departments
INSERT INTO jurusan (kode_jurusan, nama_jurusan, is_active) VALUES
('TI', 'Teknik Informatika', TRUE),
('SI', 'Sistem Informasi', TRUE),
('MI', 'Manajemen Informatika', TRUE),
('TK', 'Teknik Komputer', TRUE);

-- Insert sample programs of study
INSERT INTO program_studi (kode_prodi, nama_prodi, jurusan_id, is_active) VALUES
('D4-TI', 'Teknik Informatika (D4)', 1, TRUE),
('D3-SI', 'Sistem Informasi (D3)', 2, TRUE),
('D3-MI', 'Manajemen Informatika (D3)', 3, TRUE),
('D3-TK', 'Teknik Komputer (D3)', 4, TRUE);

-- Insert sample activities
INSERT INTO kegiatan (nama_kegiatan, tahun_anggaran, tanggal_buka, tanggal_tutup, status, created_by) VALUES
('Hibah Penelitian Dosen', 2024, '2024-01-01', '2024-03-31', 'active', 1),
('Hibah Pengabdian Masyarakat', 2024, '2024-04-01', '2024-06-30', 'active', 1);

-- Insert sample grant schemes
INSERT INTO skema_hibah (kegiatan_id, nama_skema, plafon_anggaran, deskripsi, aturan_keanggotaan) VALUES
(1, 'Penelitian Dosen Pemula', 25000000, 'Hibah untuk dosen dengan jabatan asisten ahli atau lektor yang belum pernah mendapatkan hibah penelitian', 'Maksimal 3 orang tim, ketua tidak boleh pernah mendapatkan hibah sebelumnya'),
(1, 'Penelitian Berbasis Produk Terapan', 50000000, 'Hibah untuk penelitian yang menghasilkan produk terapan', 'Maksimal 5 orang tim, harus dilakukan kolaborasi dengan industri'),
(2, 'Pengabdian Masyarakat', 15000000, 'Hibah untuk kegiatan pengabdian kepada masyarakat', 'Maksimal 3 orang tim, harus melibatkan masyarakat sasaran');

-- Insert sample RAB components
INSERT INTO komponen_rab (nama_komponen, kategori, deskripsi) VALUES
('Honor Tim Peneliti', 'personil', 'Biaya honorarium untuk anggota tim peneliti'),
('Biaya Perjalanan', 'perjalanan', 'Biaya transportasi dan akomodasi'),
('Biaya Konsumsi', 'perjalanan', 'Biaya makan/minum dalam pertemuan'),
('Alat Laboratorium', 'alat', 'Biaya pembelian peralatan'),
('Bahan Habis Pakai', 'bahan', 'Biaya pembelian bahan habis pakai'),
('Biaya Publikasi', 'lainnya', 'Biaya publikasi hasil penelitian');

-- Insert sample evaluation criteria
INSERT INTO kriteria_penilaian (nama_kriteria, deskripsi, bobot) VALUES
('Relevansi', 'Tingkat relevansi usulan dengan program prioritas dan kebutuhan masyarakat', 25),
('Kualitas Metodologi', 'Kualitas dan kejelasan metodologi yang diusulkan', 30),
('Tim Peneliti', 'Kompetensi dan kapabilitas tim peneliti', 20),
('Dampak', 'Dampak yang diharapkan dari penelitian/pengabdian', 25);

-- Insert sample output types
INSERT INTO jenis_luaran (nama_luaran, deskripsi) VALUES
('Jurnal Ilmiah', 'Publikasi hasil penelitian dalam jurnal ilmiah'),
('Buku Ajar', 'Buku ajar hasil penelitian'),
('Paten', 'Hak kekayaan intelektual hasil penelitian'),
('HKI', 'Hak Kekayaan Intelektual'),
('Produk Terapan', 'Produk atau prototype hasil penelitian'),
('Modul Pelatihan', 'Modul pelatihan hasil pengabdian masyarakat'),
('Bahan Ajar', 'Bahan ajar hasil pengabdian masyarakat');

-- Insert sample proposals
INSERT INTO proposal (kode_proposal, judul_proposal, abstrak, skema_hibah_id, dosen_ketua_id, anggaran_diajukan, file_proposal, status) VALUES
('PPL/DPU/2024/001', 'Pengembangan Sistem IoT untuk Smart Campus', 'Penelitian ini bertujuan mengembangkan sistem IoT untuk mendukung konsep smart campus...', 1, 2, 25000000, 'proposal_1.pdf', 'didanai'),
('PPM/PDM/2024/001', 'Pelatihan Digital Marketing untuk UMKM', 'Kegiatan pengabdian masyarakat ini bertujuan memberikan pelatihan digital marketing...', 3, 2, 15000000, 'proposal_2.pdf', 'revisi_diperlukan');

-- Insert sample proposal team members
INSERT INTO proposal_anggota (proposal_id, user_id, peran, status_approval) VALUES
(1, 2, 'anggota_dosen', 'approved'),
(2, 2, 'anggota_dosen', 'approved');

-- Insert sample RAB for proposals
INSERT INTO rab_proposal (proposal_id, komponen_rab_id, volume, satuan, harga_satuan, total) VALUES
(1, 1, 3.00, 'bln', 1500000, 4500000),
(1, 2, 5.00, 'hari', 300000, 1500000),
(1, 4, 1.00, 'unit', 5000000, 5000000);

-- Insert sample reviewer assignments
INSERT INTO penugasan_reviewer (proposal_id, reviewer_id, assigned_by) VALUES
(1, 3, 1);

-- Insert sample proposal ratings
INSERT INTO penilaian_proposal (penugasan_reviewer_id, kriteria_penilaian_id, skor, catatan) VALUES
(1, 1, 85, 'Usulan sangat relevan dengan program prioritas'),
(1, 2, 78, 'Metodologi cukup jelas dan komprehensif'),
(1, 3, 82, 'Tim peneliti memiliki kompetensi yang baik'),
(1, 4, 75, 'Dampak yang diharapkan cukup signifikan');

-- Insert sample monitoring reports
INSERT INTO laporan_monev (proposal_id, jenis_laporan, deskripsi_kemajuan, file_laporan, status) VALUES
(1, 'progress_70', 'Saat ini tim telah menyelesaikan tahap pengumpulan data dan analisis kebutuhan...', 'monev_1.pdf', 'submitted');

-- Insert sample outputs
INSERT INTO luaran_proposal (proposal_id, jenis_luaran_id, deskripsi_luaran, status) VALUES
(1, 1, 'Jurnal hasil penelitian sistem IoT', 'planned'),
(1, 5, 'Prototype sistem IoT untuk smart campus', 'planned');