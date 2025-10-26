-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 26, 2025 at 12:59 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sim_ppm`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_cair_termin` (IN `p_proposal_id` INT, IN `p_termin` TINYINT, IN `p_nilai` DECIMAL(16,2), IN `p_user_keu` INT)   BEGIN
  INSERT INTO pencairan (proposal_id, termin_ke, nilai_disetujui, status, created_by)
  VALUES (p_proposal_id, p_termin, p_nilai, 'disetujui', p_user_keu);

  -- tandai cair & buat SPJ header draft
  UPDATE pencairan 
  SET tgl_cair = CURDATE(), status='dicairkan', bukti_transfer='/files/auto_bukti_tf.pdf'
  WHERE proposal_id = p_proposal_id AND termin_ke = p_termin;

  INSERT INTO spj (proposal_id, pencairan_id, total_realisasi, status_verifikasi)
  VALUES (p_proposal_id,
          (SELECT id FROM pencairan WHERE proposal_id=p_proposal_id AND termin_ke=p_termin),
          0, 'draft');
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_finalisasi_keputusan` (IN `p_proposal_id` INT, IN `p_decider` INT, IN `p_rekom` ENUM('diterima','ditolak','revisi'), IN `p_note` TEXT)   BEGIN
  DECLARE v_avg DECIMAL(5,2);

  SELECT AVG(total_skor) INTO v_avg
  FROM penilaian n
  JOIN penugasan_reviewer t ON t.id = n.penugasan_id
  WHERE t.proposal_id = p_proposal_id;

  IF v_avg IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Belum ada penilaian';
  END IF;

  INSERT INTO proposal_keputusan (proposal_id, final_score, rekomendasi, decided_by, catatan)
  VALUES (p_proposal_id, v_avg, p_rekom, p_decider, p_note)
  ON DUPLICATE KEY UPDATE
    final_score = VALUES(final_score),
    rekomendasi = VALUES(rekomendasi),
    decided_by  = VALUES(decided_by),
    decided_at  = NOW(),
    catatan     = VALUES(catatan);

  -- Ubah status sesuai rekomendasi
  CALL sp_proposal_set_status(p_proposal_id, 
      CASE p_rekom
        WHEN 'diterima' THEN 'diterima'
        WHEN 'ditolak'  THEN 'ditolak'
        ELSE 'revisi'
      END,
      p_decider, 'Keputusan pleno');
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proposal_set_status` (IN `p_proposal_id` INT, IN `p_next` ENUM('draft','submitted','lolos_adm','dinilai','revisi','ditolak','diterima','dikontrak','berjalan','monev','selesai','arsip'), IN `p_user` INT, IN `p_reason` TEXT)   BEGIN
  DECLARE v_curr ENUM('draft','submitted','lolos_adm','dinilai','revisi','ditolak','diterima','dikontrak','berjalan','monev','selesai','arsip');

  SELECT status INTO v_curr FROM proposal WHERE id = p_proposal_id FOR UPDATE;

  -- Validasi transisi minimal
  IF v_curr='draft' AND p_next NOT IN ('submitted') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transisi tidak valid dari draft';
  END IF;

  IF v_curr='submitted' AND p_next NOT IN ('lolos_adm','ditolak','revisi') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transisi tidak valid dari submitted';
  END IF;

  IF v_curr='lolos_adm' AND p_next NOT IN ('dinilai','revisi') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transisi tidak valid dari lolos_adm';
  END IF;

  IF v_curr='dinilai' AND p_next NOT IN ('ditolak','revisi','diterima') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transisi tidak valid dari dinilai';
  END IF;

  IF v_curr='diterima' AND p_next NOT IN ('dikontrak') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transisi tidak valid dari diterima';
  END IF;

  IF v_curr='dikontrak' AND p_next NOT IN ('berjalan') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transisi tidak valid dari dikontrak';
  END IF;

  IF v_curr='berjalan' AND p_next NOT IN ('monev') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transisi tidak valid dari berjalan';
  END IF;

  IF v_curr='monev' AND p_next NOT IN ('selesai','revisi') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transisi tidak valid dari monev';
  END IF;

  UPDATE proposal SET status=p_next, updated_at=NOW(), updated_by=p_user WHERE id=p_proposal_id;
  INSERT INTO proposal_status_log(proposal_id, status, noted_by, reason)
  VALUES (p_proposal_id, p_next, p_user, COALESCE(p_reason,'Update status'));
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_proposal_submit` (IN `p_proposal_id` INT, IN `p_user` INT, IN `p_reason` TEXT)   BEGIN
  DECLARE v_skema INT;
  DECLARE v_min, v_max TINYINT;
  DECLARE v_total DECIMAL(16,2);
  DECLARE v_plafon DECIMAL(16,2);
  DECLARE v_plafon_prodi DECIMAL(16,2);
  DECLARE v_mitra_required TINYINT;
  DECLARE v_cnt_anggota INT;
  DECLARE v_cnt_mitra INT;
  DECLARE v_msg TEXT DEFAULT '';

  SELECT skema_hibah_id, total_usulan, mitra_required
    INTO v_skema, v_total, v_mitra_required
  FROM proposal WHERE id = p_proposal_id;

  SELECT min_anggota, max_anggota, plafon_maks
    INTO v_min, v_max, v_plafon
  FROM skema_hibah WHERE id = v_skema;

  SELECT COALESCE(MAX(k.max_plafon_per_proposal),0) INTO v_plafon_prodi
  FROM skema_kuota k
  WHERE k.skema_id = v_skema
    AND k.prodi_id IN (
      SELECT pr.id
      FROM prodi pr
      JOIN jurusan j ON j.id = pr.jurusan_id
      WHERE j.id = (
        SELECT u.homebase_jurusan_id FROM users u
        WHERE u.id = (SELECT dosen_ketua_id FROM proposal WHERE id = p_proposal_id)
      )
    );

  IF v_plafon_prodi > 0 THEN
    SET v_plafon = LEAST(v_plafon, v_plafon_prodi);
  END IF;

  SELECT COUNT(*) INTO v_cnt_anggota FROM proposal_anggota WHERE proposal_id = p_proposal_id;
  IF v_cnt_anggota < v_min THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Anggota belum memenuhi minimum skema';
  END IF;

  IF v_mitra_required = 1 THEN
    SELECT COUNT(*) INTO v_cnt_mitra FROM proposal_mitra WHERE proposal_id = p_proposal_id;
    IF v_cnt_mitra = 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Skema mewajibkan mitra, namun belum diisi';
    END IF;
  END IF;

  IF v_plafon > 0 AND v_total > v_plafon THEN
    SET v_msg = CONCAT('Total usulan (', CAST(v_total AS CHAR), ') melebihi plafon (', CAST(v_plafon AS CHAR), ')');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
  END IF;

  UPDATE proposal SET status='submitted', updated_at=NOW(), updated_by=p_user WHERE id=p_proposal_id;
  INSERT INTO proposal_status_log(proposal_id, status, noted_by, reason)
  VALUES (p_proposal_id, 'submitted', p_user, COALESCE(p_reason,'Submit'));
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_rekomendasi_reviewer` (IN `p_proposal_id` INT, IN `p_max` INT)   BEGIN
  -- Daftar reviewer diurutkan oleh jumlah kecocokan kata kunci
  SELECT u.id AS reviewer_id, u.nama_lengkap,
         COUNT(*) AS score_match
  FROM reviewer_kepakaran rk
  JOIN users u ON u.id = rk.user_id
  JOIN proposal p ON p.id = p_proposal_id
  WHERE u.id IN (SELECT ur.user_id FROM user_role ur JOIN roles r ON r.id=ur.role_id AND r.name='reviewer')
    AND (
      FIND_IN_SET(rk.kata_kunci, REPLACE(p.kata_kunci,' ','')) > 0 OR
      p.judul LIKE CONCAT('%', rk.kata_kunci, '%')
    )
  GROUP BY u.id, u.nama_lengkap
  ORDER BY score_match DESC, u.id
  LIMIT p_max;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` bigint(20) NOT NULL,
  `occured_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` bigint(20) DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `target_table` varchar(64) DEFAULT NULL,
  `target_id` bigint(20) DEFAULT NULL,
  `before_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`before_data`)),
  `after_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`after_data`)),
  `ip_addr` varchar(64) DEFAULT NULL,
  `ua` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id`, `occured_at`, `user_id`, `action`, `target_table`, `target_id`, `before_data`, `after_data`, `ip_addr`, `ua`) VALUES
(1, '2025-10-24 06:24:49', 1, 'monev.upload_report', 'monev_laporan', 0, NULL, '{\"jenis\":null}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36'),
(2, '2025-10-24 06:24:49', 1, 'monev.upload_report', 'monev_laporan', 0, NULL, '{\"jenis\":null}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Table structure for table `dokumen`
--

CREATE TABLE `dokumen` (
  `id` int(11) NOT NULL,
  `owner_type` enum('proposal','laporan_monev','kontrak','spj','luaran','lainnya') NOT NULL,
  `owner_id` int(11) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `storage_uri` varchar(255) NOT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `size` bigint(20) DEFAULT NULL,
  `hash` varchar(128) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dokumen`
--

INSERT INTO `dokumen` (`id`, `owner_type`, `owner_id`, `kategori`, `original_name`, `storage_uri`, `mime`, `size`, `hash`, `uploaded_by`, `uploaded_at`) VALUES
(1, 'proposal', 1, 'proposal_pdf', 'proposal_AI_QC.pdf', '/files/proposal_AI_QC.pdf', 'application/pdf', 123456, 'hash123', 2, '2025-10-19 13:57:14'),
(2, 'kontrak', 1, 'kontrak_pdf', 'kontrak_123.pdf', '/files/kontrak_123.pdf', 'application/pdf', 234567, 'hash456', 1, '2025-10-19 13:57:14'),
(3, 'spj', 1, 'bukti_spj', 'bukti_t1.zip', '/files/bukti_t1.zip', 'application/zip', 345678, 'hash789', 6, '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `jurusan`
--

CREATE TABLE `jurusan` (
  `id` int(11) NOT NULL,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jurusan`
--

INSERT INTO `jurusan` (`id`, `kode`, `nama`, `created_at`) VALUES
(1, 'TI', 'Teknik Informatika', '2025-10-19 13:57:14'),
(2, 'TM', 'Teknik Mesin', '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `kegiatan`
--

CREATE TABLE `kegiatan` (
  `id` int(11) NOT NULL,
  `nama` varchar(200) NOT NULL,
  `tahun_anggaran` year(4) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `status` enum('draft','dibuka','ditutup','arsip') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kegiatan`
--

INSERT INTO `kegiatan` (`id`, `nama`, `tahun_anggaran`, `tanggal_mulai`, `tanggal_selesai`, `status`, `created_at`) VALUES
(1, 'PPM Internal 2025', '2025', '2025-01-15', '2025-12-15', 'dibuka', '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `komponen_rab`
--

CREATE TABLE `komponen_rab` (
  `id` int(11) NOT NULL,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(200) NOT NULL,
  `kategori` enum('honor','peralatan','bahan','perjalanan','jasa','lainnya') NOT NULL DEFAULT 'lainnya'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `komponen_rab`
--

INSERT INTO `komponen_rab` (`id`, `kode`, `nama`, `kategori`) VALUES
(1, 'HNR', 'Honorarium', 'honor'),
(2, 'PRJ', 'Perjalanan', 'perjalanan'),
(3, 'PRL', 'Peralatan', 'peralatan'),
(4, 'BHN', 'Bahan', 'bahan'),
(5, 'JSJ', 'Jasa', 'jasa');

-- --------------------------------------------------------

--
-- Table structure for table `kontrak`
--

CREATE TABLE `kontrak` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `nomor` varchar(100) NOT NULL,
  `tanggal` date NOT NULL,
  `nilai_disetujui` decimal(16,2) NOT NULL,
  `dokumen_kontrak` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kontrak`
--

INSERT INTO `kontrak` (`id`, `proposal_id`, `nomor`, `tanggal`, `nilai_disetujui`, `dokumen_kontrak`) VALUES
(1, 1, '123/PPM/2025', '2025-03-01', 48000000.00, '/files/kontrak_123.pdf');

-- --------------------------------------------------------

--
-- Table structure for table `kontrak_termin`
--

CREATE TABLE `kontrak_termin` (
  `id` bigint(20) NOT NULL,
  `kontrak_id` int(11) NOT NULL,
  `termin_no` int(11) NOT NULL,
  `persentase` decimal(5,2) NOT NULL,
  `nilai` decimal(18,2) NOT NULL DEFAULT 0.00,
  `target_tanggal` date DEFAULT NULL,
  `status` enum('rencana','siap_cair','dicairkan') NOT NULL DEFAULT 'rencana',
  `dicairkan_pada` datetime DEFAULT NULL,
  `dicairkan_oleh` int(11) DEFAULT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_monev`
--

CREATE TABLE `laporan_monev` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `periode` enum('kemajuan','akhir') NOT NULL,
  `persentase` tinyint(4) NOT NULL DEFAULT 0,
  `tanggal_lapor` date NOT NULL,
  `status` enum('draft','submitted','dinilai','revisi','disetujui') NOT NULL DEFAULT 'draft',
  `catatan` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `laporan_monev`
--

INSERT INTO `laporan_monev` (`id`, `proposal_id`, `periode`, `persentase`, `tanggal_lapor`, `status`, `catatan`, `created_by`, `created_at`) VALUES
(1, 1, 'kemajuan', 70, '2025-06-15', 'submitted', 'Progres sesuai rencana', 2, '2025-10-19 13:57:14'),
(2, 1, 'akhir', 100, '2025-11-30', 'submitted', 'Kegiatan selesai sesuai kontrak', 2, '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `laporan_monev_luaran`
--

CREATE TABLE `laporan_monev_luaran` (
  `id` int(11) NOT NULL,
  `laporan_monev_id` int(11) NOT NULL,
  `luaran_proposal_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `laporan_monev_luaran`
--

INSERT INTO `laporan_monev_luaran` (`id`, `laporan_monev_id`, `luaran_proposal_id`) VALUES
(1, 1, 1),
(2, 1, 2);

-- --------------------------------------------------------

--
-- Table structure for table `luaran`
--

CREATE TABLE `luaran` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `jenis` enum('artikel_jurnal','prosiding','hki','paten','produk','prototipe','buku','modul','hak_cipta','model','teknologi_tepat_guna','lainnya') NOT NULL,
  `judul` varchar(255) NOT NULL,
  `tahun` int(11) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `no_dokumen` varchar(100) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `status_verifikasi` enum('draft','diajukan','valid','invalid') NOT NULL DEFAULT 'draft',
  `diverifikasi_oleh` bigint(20) DEFAULT NULL,
  `diverifikasi_pada` datetime DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `luaran_proposal`
--

CREATE TABLE `luaran_proposal` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `kanal` enum('jurnal','prosiding','paten','hak_cipta','buku','produk','ttg') NOT NULL,
  `judul` varchar(300) NOT NULL,
  `level_mutu` varchar(50) DEFAULT NULL,
  `link_bukti` varchar(255) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `luaran_proposal`
--

INSERT INTO `luaran_proposal` (`id`, `proposal_id`, `kanal`, `judul`, `level_mutu`, `link_bukti`, `tanggal`, `created_at`) VALUES
(1, 1, 'jurnal', 'Deteksi Cacat Visual untuk QC Produk', 'SINTA 2', 'https://doi.org/10.xxxx/abcd', '2025-09-20', '2025-10-19 13:57:14'),
(2, 1, 'produk', 'Prototype Sistem QC Berbasis Kamera Industri', 'TRL 6', 'https://repo.polman.ac.id/prototype-qc', '2025-09-25', '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `mitra`
--

CREATE TABLE `mitra` (
  `id` int(11) NOT NULL,
  `nama` varchar(200) NOT NULL,
  `jenis` enum('industri','masyarakat','pemerintah','asosiasi','lainnya') NOT NULL DEFAULT 'industri',
  `kontak` varchar(150) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mitra`
--

INSERT INTO `mitra` (`id`, `nama`, `jenis`, `kontak`, `alamat`, `created_at`) VALUES
(1, 'PT Inovasi Industri', 'industri', '021-123456', 'Jl. Industri No.1, Kota', '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `monev_laporan`
--

CREATE TABLE `monev_laporan` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `jenis` enum('kemajuan','akhir') NOT NULL,
  `tanggal_upload` date NOT NULL,
  `file_url` varchar(255) DEFAULT NULL,
  `ringkasan` text DEFAULT NULL,
  `diverifikasi_oleh` bigint(20) DEFAULT NULL,
  `diverifikasi_pada` datetime DEFAULT NULL,
  `status` enum('diajukan','valid','perbaikan') NOT NULL DEFAULT 'diajukan',
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `monev_logbook`
--

CREATE TABLE `monev_logbook` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `aktivitas` varchar(255) NOT NULL,
  `progres_persen` decimal(5,2) NOT NULL DEFAULT 0.00,
  `kendala` text DEFAULT NULL,
  `created_by` bigint(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `monev_logbook`
--

INSERT INTO `monev_logbook` (`id`, `proposal_id`, `tanggal`, `aktivitas`, `progres_persen`, `kendala`, `created_by`, `created_at`) VALUES
(1, 1, '2025-10-24', 'Buat Database', 76.00, '-', 1, '2025-10-24 06:25:37');

-- --------------------------------------------------------

--
-- Table structure for table `notification_digest`
--

CREATE TABLE `notification_digest` (
  `id` bigint(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `period_start` datetime NOT NULL,
  `period_end` datetime NOT NULL,
  `item_count` int(11) NOT NULL,
  `sent_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notification_template`
--

CREATE TABLE `notification_template` (
  `id` int(11) NOT NULL,
  `code` varchar(100) DEFAULT NULL,
  `channel` enum('inapp','email','both') DEFAULT 'both',
  `subject_tpl` varchar(200) DEFAULT NULL,
  `body_tpl` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notification_template`
--

INSERT INTO `notification_template` (`id`, `code`, `channel`, `subject_tpl`, `body_tpl`) VALUES
(1, 'PROPOSAL_STATUS_CHANGED', 'both', '[PPM] Status {{kode}} -> {{status}}', 'Status proposal {{kode}} berubah menjadi {{status}} oleh {{petugas}}.'),
(2, 'REVIEW_ASSIGNED', 'both', '[PPM] Tugas review: {{kode}}', 'Anda ditugaskan mereview {{kode}} — {{judul}}.');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `jenis` enum('system','deadline','review','keuangan','informasi') NOT NULL DEFAULT 'system',
  `judul` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `jenis`, `judul`, `pesan`, `read_at`, `created_at`) VALUES
(1, 2, 'review', 'Status Proposal', 'Proposal Anda diteruskan ke reviewer.', NULL, '2025-10-19 13:57:14'),
(2, 2, 'informasi', 'Kontrak Disetujui', 'Silakan unduh kontrak dan tanda tangani.', NULL, '2025-10-19 13:57:14'),
(3, 6, 'keuangan', 'SPJ Masuk', 'SPJ termin 1 telah diajukan untuk verifikasi.', NULL, '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `pencairan`
--

CREATE TABLE `pencairan` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `termin_ke` tinyint(4) NOT NULL,
  `nilai_disetujui` decimal(16,2) NOT NULL,
  `tgl_cair` date DEFAULT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `status` enum('draft','diajukan','disetujui','dicairkan','ditolak') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pencairan`
--

INSERT INTO `pencairan` (`id`, `proposal_id`, `termin_ke`, `nilai_disetujui`, `tgl_cair`, `bukti_transfer`, `status`, `created_at`, `created_by`) VALUES
(1, 1, 1, 19200000.00, '2025-03-10', '/files/bukti_tf_t1.pdf', 'dicairkan', '2025-10-19 13:57:14', 6),
(2, 1, 2, 28800000.00, NULL, NULL, 'diajukan', '2025-10-19 13:57:14', 6);

--
-- Triggers `pencairan`
--
DELIMITER $$
CREATE TRIGGER `trg_pencairan_bi_cap` BEFORE INSERT ON `pencairan` FOR EACH ROW BEGIN
  DECLARE v_kontrak DECIMAL(16,2);
  DECLARE v_terpakai DECIMAL(16,2);

  SELECT k.nilai_disetujui INTO v_kontrak FROM kontrak k WHERE k.proposal_id = NEW.proposal_id;
  IF v_kontrak IS NULL THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Kontrak belum dibuat untuk proposal ini';
  END IF;

  SELECT COALESCE(SUM(nilai_disetujui),0) INTO v_terpakai
  FROM pencairan WHERE proposal_id = NEW.proposal_id;

  IF (v_terpakai + NEW.nilai_disetujui) > v_kontrak THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Total pencairan melebihi nilai kontrak';
  END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_pencairan_bu_cap` BEFORE UPDATE ON `pencairan` FOR EACH ROW BEGIN
  DECLARE v_kontrak DECIMAL(16,2);
  DECLARE v_terpakai_lain DECIMAL(16,2);

  SELECT k.nilai_disetujui INTO v_kontrak FROM kontrak k WHERE k.proposal_id = NEW.proposal_id;

  SELECT COALESCE(SUM(nilai_disetujui),0) INTO v_terpakai_lain
  FROM pencairan
  WHERE proposal_id = NEW.proposal_id
    AND id <> NEW.id;

  IF (v_terpakai_lain + NEW.nilai_disetujui) > v_kontrak THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Update menyebabkan total pencairan melebihi nilai kontrak';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `penilaian`
--

CREATE TABLE `penilaian` (
  `id` int(11) NOT NULL,
  `penugasan_id` int(11) NOT NULL,
  `total_skor` decimal(5,2) NOT NULL,
  `rekomendasi` enum('diterima','ditolak','revisi') NOT NULL,
  `catatan` text DEFAULT NULL,
  `dinilai_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penilaian`
--

INSERT INTO `penilaian` (`id`, `penugasan_id`, `total_skor`, `rekomendasi`, `catatan`, `dinilai_at`) VALUES
(1, 1, 85.00, 'diterima', 'Metode kuat, dampak industri jelas', '2025-10-19 13:57:14'),
(2, 2, 82.50, 'diterima', 'Layak didanai, mohon penajaman jadwal', '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `penugasan_reviewer`
--

CREATE TABLE `penugasan_reviewer` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `reviewer_id` int(11) NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `penugasan_reviewer`
--

INSERT INTO `penugasan_reviewer` (`id`, `proposal_id`, `reviewer_id`, `assigned_by`, `assigned_at`) VALUES
(1, 1, 4, 1, '2025-10-19 13:57:14'),
(2, 1, 5, 1, '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `plagiarism_check`
--

CREATE TABLE `plagiarism_check` (
  `id` bigint(20) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `source` enum('proposal','laporan_kemajuan','laporan_akhir') NOT NULL DEFAULT 'proposal',
  `file_url` varchar(255) DEFAULT NULL,
  `similarity` decimal(5,2) DEFAULT NULL,
  `report_url` varchar(255) DEFAULT NULL,
  `status` enum('queued','done','failed') DEFAULT 'queued',
  `checked_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `prodi`
--

CREATE TABLE `prodi` (
  `id` int(11) NOT NULL,
  `jurusan_id` int(11) NOT NULL,
  `kode` varchar(10) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `jenjang` enum('D3','D4','S2','S3') NOT NULL DEFAULT 'D4'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `prodi`
--

INSERT INTO `prodi` (`id`, `jurusan_id`, `kode`, `nama`, `jenjang`) VALUES
(1, 1, 'TRIN', 'Teknologi Rekayasa Informatika Industri', 'D4');

-- --------------------------------------------------------

--
-- Table structure for table `proposal`
--

CREATE TABLE `proposal` (
  `id` int(11) NOT NULL,
  `kode` varchar(30) NOT NULL,
  `skema_hibah_id` int(11) NOT NULL,
  `dosen_ketua_id` int(11) NOT NULL,
  `judul` varchar(300) NOT NULL,
  `ringkasan` text NOT NULL,
  `bidang` varchar(150) DEFAULT NULL,
  `kata_kunci` varchar(255) DEFAULT NULL,
  `tgl_usul` date NOT NULL,
  `status` enum('draft','submitted','lolos_adm','dinilai','revisi','ditolak','diterima','dikontrak','berjalan','monev','selesai','arsip') NOT NULL DEFAULT 'draft',
  `total_usulan` decimal(16,2) NOT NULL DEFAULT 0.00,
  `mitra_required` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `prodi_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `proposal`
--

INSERT INTO `proposal` (`id`, `kode`, `skema_hibah_id`, `dosen_ketua_id`, `judul`, `ringkasan`, `bidang`, `kata_kunci`, `tgl_usul`, `status`, `total_usulan`, `mitra_required`, `created_at`, `updated_at`, `created_by`, `updated_by`, `prodi_id`) VALUES
(1, 'PEN-TR-001', 1, 2, 'Sistem Monitoring Kualitas Produk berbasis AI', 'Pengembangan sistem terapan untuk inspeksi kualitas di lini produksi menggunakan visi komputer.', 'AI-Manufaktur', 'AI,Visi Komputer,QC', '2025-02-01', 'selesai', 48000000.00, 1, '2025-10-19 13:57:14', '2025-10-19 13:57:14', 2, 1, NULL),
(2, 'PEN-2025-002', 1, 1, 'Proposal Pembuatan UKM K3', 'uquidhqwudhqwdhjqwhdkjqwhuquidhqwudhqwdhjqwhdkjqwhuquidhqwudhqwdhjqwhdkjqwhuquidhqwudhqwdhjqwhdkjqwh', 'Al-Manufaktur', 'AI', '2025-10-24', 'submitted', 0.00, 0, '2025-10-24 05:56:28', '2025-10-24 06:19:48', 1, 1, NULL),
(3, 'PEN-2025-003', 1, 1, 'Proposal Pembuatan UKM K3', 'Fatal error: Uncaught PDOException: SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near \'... FROM proposal p WHERE 1=1 ORDER BY p.id DESC\' at line 1 in C:\\xampp\\htdocs\\sim-ppm\\pages\\proposal\\edit.php:14 Stack trace: #0 C:\\xampp\\htdocs\\sim-ppm\\pages\\proposal\\edit.php(14): PDOStatement->execute(Array) #1 C:\\xampp\\htdocs\\sim-ppm\\index.php(85): require(\'C:\\\\xampp\\\\htdocs...\') #2 {main} thrown in C:\\xampp\\htdocs\\sim-ppm\\pages\\proposal\\edit.php on line 14', 'Al-Manufaktur', 'UKM', '2025-10-24', 'draft', 0.00, 0, '2025-10-24 05:59:45', NULL, 1, NULL, NULL),
(4, 'PEN-2025-004', 1, 1, '1234153251312312', 'saddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddqwwqeewqeqweqw', 'Al-Manufaktur', 'UKM', '2025-10-24', 'draft', 0.00, 0, '2025-10-24 06:11:58', '2025-10-24 06:12:29', 1, 1, NULL);

--
-- Triggers `proposal`
--
DELIMITER $$
CREATE TRIGGER `trg_proposal_chk_plafon_bu` BEFORE UPDATE ON `proposal` FOR EACH ROW BEGIN
  -- DECLARE harus di sini, langsung setelah BEGIN
  DECLARE v_plafon DECIMAL(16,2) DEFAULT 0;
  DECLARE v_plafon_prodi DECIMAL(16,2) DEFAULT 0;
  DECLARE v_msg TEXT DEFAULT '';

  -- plafon dasar skema
  SELECT s.plafon_maks INTO v_plafon
  FROM skema_hibah s
  WHERE s.id = NEW.skema_hibah_id
  LIMIT 1;

  -- plafon khusus prodi (jika ada)
  SELECT COALESCE(MAX(k.max_plafon_per_proposal), 0) INTO v_plafon_prodi
  FROM skema_kuota k
  WHERE k.skema_id = NEW.skema_hibah_id
    AND k.prodi_id IN (
      SELECT pr.id
      FROM prodi pr
      JOIN jurusan j ON j.id = pr.jurusan_id
      WHERE j.id = (
        SELECT u.homebase_jurusan_id FROM users u WHERE u.id = NEW.dosen_ketua_id
      )
    );

  IF v_plafon_prodi > 0 THEN
    SET v_plafon = LEAST(v_plafon, v_plafon_prodi);
  END IF;

  IF NEW.total_usulan > v_plafon AND v_plafon > 0 THEN
    SET v_msg = CONCAT('Total usulan (', CAST(NEW.total_usulan AS CHAR), ') melebihi plafon (', CAST(v_plafon AS CHAR), ')');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `proposal_anggota`
--

CREATE TABLE `proposal_anggota` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `peran` enum('anggota_dosen','mahasiswa','mitra') NOT NULL,
  `kontribusi_persen` decimal(5,2) DEFAULT NULL,
  `pbl_tefa_flag` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `proposal_anggota`
--

INSERT INTO `proposal_anggota` (`id`, `proposal_id`, `user_id`, `peran`, `kontribusi_persen`, `pbl_tefa_flag`) VALUES
(1, 1, 2, 'anggota_dosen', 60.00, 0),
(2, 1, 3, 'anggota_dosen', 20.00, 0),
(3, 1, 8, 'mahasiswa', 20.00, 1),
(4, 2, 1, 'anggota_dosen', 60.00, 0),
(5, 3, 1, 'anggota_dosen', 60.00, 0),
(6, 3, 7, 'anggota_dosen', 2.00, 1),
(7, 4, 1, 'anggota_dosen', 60.00, 0),
(8, 2, 2, 'mahasiswa', 54.00, 0),
(9, 2, 8, 'mahasiswa', 54.00, 0);

--
-- Triggers `proposal_anggota`
--
DELIMITER $$
CREATE TRIGGER `trg_panggota_bi_limit` BEFORE INSERT ON `proposal_anggota` FOR EACH ROW BEGIN
  DECLARE v_skema INT;
  DECLARE v_max TINYINT;
  DECLARE v_jml INT;

  SELECT p.skema_hibah_id INTO v_skema FROM proposal p WHERE p.id = NEW.proposal_id;
  SELECT max_anggota INTO v_max FROM skema_hibah WHERE id = v_skema;

  SELECT COUNT(*) INTO v_jml FROM proposal_anggota WHERE proposal_id = NEW.proposal_id;

  IF v_jml >= v_max THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Jumlah anggota melebihi batas maksimum skema';
  END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `proposal_file`
--

CREATE TABLE `proposal_file` (
  `id` bigint(20) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `jenis` enum('surat_pernyataan','biodata','surat_mitra','dokumen_lain') NOT NULL DEFAULT 'dokumen_lain',
  `file_url` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `proposal_keputusan`
--

CREATE TABLE `proposal_keputusan` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `final_score` decimal(5,2) NOT NULL,
  `rekomendasi` enum('diterima','ditolak','revisi') NOT NULL,
  `decided_by` int(11) NOT NULL,
  `decided_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `proposal_keputusan`
--

INSERT INTO `proposal_keputusan` (`id`, `proposal_id`, `final_score`, `rekomendasi`, `decided_by`, `decided_at`, `catatan`) VALUES
(1, 1, 83.80, 'diterima', 1, '2025-10-19 13:57:14', 'Disetujui dengan plafon 48 juta');

-- --------------------------------------------------------

--
-- Table structure for table `proposal_mitra`
--

CREATE TABLE `proposal_mitra` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `mitra_id` int(11) NOT NULL,
  `bentuk_kerjasama` varchar(200) DEFAULT NULL,
  `surat_pernyataan_doc` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `proposal_mitra`
--

INSERT INTO `proposal_mitra` (`id`, `proposal_id`, `mitra_id`, `bentuk_kerjasama`, `surat_pernyataan_doc`) VALUES
(1, 1, 1, 'Validasi kebutuhan & uji coba di pabrik', '/files/surat_mitra_pti.pdf');

-- --------------------------------------------------------

--
-- Table structure for table `proposal_rab_item`
--

CREATE TABLE `proposal_rab_item` (
  `id` bigint(20) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `kategori` enum('honor','bahan','perjalanan','jasa','lainnya') NOT NULL DEFAULT 'lainnya',
  `uraian` varchar(255) NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `harga_satuan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(18,2) GENERATED ALWAYS AS (`jumlah` * `harga_satuan`) STORED,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `proposal_rab_item`
--

INSERT INTO `proposal_rab_item` (`id`, `proposal_id`, `kategori`, `uraian`, `jumlah`, `harga_satuan`, `created_at`) VALUES
(1, 3, 'honor', '2', 1, 4000.00, '2025-10-24 06:04:13'),
(2, 2, 'honor', 'bis', 1, 20000000.00, '2025-10-24 06:17:40');

-- --------------------------------------------------------

--
-- Table structure for table `proposal_status_log`
--

CREATE TABLE `proposal_status_log` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `status` enum('draft','submitted','lolos_adm','dinilai','revisi','ditolak','diterima','dikontrak','berjalan','monev','selesai','arsip') NOT NULL,
  `noted_by` int(11) NOT NULL,
  `noted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `proposal_status_log`
--

INSERT INTO `proposal_status_log` (`id`, `proposal_id`, `status`, `noted_by`, `noted_at`, `reason`) VALUES
(1, 1, 'submitted', 1, '2025-10-19 13:57:14', 'Pengajuan awal'),
(2, 1, 'lolos_adm', 1, '2025-10-19 13:57:14', 'Administrasi lengkap'),
(3, 1, 'dinilai', 1, '2025-10-19 13:57:14', 'Diteruskan untuk review'),
(4, 1, 'diterima', 1, '2025-10-19 13:57:14', 'Rapat pleno'),
(5, 1, 'dikontrak', 1, '2025-10-19 13:57:14', 'Kontrak ditandatangani'),
(6, 1, 'berjalan', 1, '2025-10-19 13:57:14', 'Mulai pelaksanaan'),
(7, 1, 'selesai', 1, '2025-10-19 13:57:14', 'Laporan akhir diterima'),
(8, 2, 'submitted', 1, '2025-10-24 06:18:53', 'Submit via prototipe'),
(9, 2, 'submitted', 1, '2025-10-24 06:19:21', 'Submit via prototipe'),
(10, 2, 'submitted', 1, '2025-10-24 06:19:46', 'Submit via prototipe'),
(11, 2, 'submitted', 1, '2025-10-24 06:19:48', 'Submit via prototipe');

-- --------------------------------------------------------

--
-- Table structure for table `rab_proposal`
--

CREATE TABLE `rab_proposal` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `komponen_rab_id` int(11) NOT NULL,
  `uraian` varchar(255) NOT NULL,
  `qty` decimal(10,2) NOT NULL DEFAULT 1.00,
  `harga_satuan` decimal(16,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(16,2) GENERATED ALWAYS AS (`qty` * `harga_satuan`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rab_proposal`
--

INSERT INTO `rab_proposal` (`id`, `proposal_id`, `komponen_rab_id`, `uraian`, `qty`, `harga_satuan`) VALUES
(1, 1, 1, 'Honor Peneliti', 6.00, 2000000.00),
(2, 1, 4, 'Bahan pendukung eksperimen', 1.00, 5000000.00),
(3, 1, 3, 'Camera industrial + lighting', 1.00, 18000000.00),
(4, 1, 2, 'Kunjungan pabrik (transport)', 4.00, 1000000.00),
(5, 1, 5, 'Jasa cloud compute', 6.00, 1500000.00);

--
-- Triggers `rab_proposal`
--
DELIMITER $$
CREATE TRIGGER `trg_rab_ad_sum` AFTER DELETE ON `rab_proposal` FOR EACH ROW BEGIN
  UPDATE proposal p
  SET p.total_usulan = (
    SELECT COALESCE(SUM(subtotal),0)
    FROM rab_proposal rp WHERE rp.proposal_id = OLD.proposal_id
  )
  WHERE p.id = OLD.proposal_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rab_ai_sum` AFTER INSERT ON `rab_proposal` FOR EACH ROW BEGIN
  UPDATE proposal p
  SET p.total_usulan = (
    SELECT COALESCE(SUM(subtotal),0)
    FROM rab_proposal rp WHERE rp.proposal_id = NEW.proposal_id
  )
  WHERE p.id = NEW.proposal_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_rab_au_sum` AFTER UPDATE ON `rab_proposal` FOR EACH ROW BEGIN
  UPDATE proposal p
  SET p.total_usulan = (
    SELECT COALESCE(SUM(subtotal),0)
    FROM rab_proposal rp WHERE rp.proposal_id = NEW.proposal_id
  )
  WHERE p.id = NEW.proposal_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `reviewer_kepakaran`
--

CREATE TABLE `reviewer_kepakaran` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `kata_kunci` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviewer_kepakaran`
--

INSERT INTO `reviewer_kepakaran` (`id`, `user_id`, `kata_kunci`) VALUES
(1, 4, 'AI'),
(2, 4, 'IoT'),
(3, 5, 'Manufaktur'),
(4, 5, 'Robotika');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`) VALUES
(1, 'admin'),
(7, 'dosen'),
(6, 'keuangan'),
(2, 'manajer_skema'),
(5, 'pimpinan'),
(4, 'reviewer'),
(3, 'verifikator');

-- --------------------------------------------------------

--
-- Table structure for table `skema_hibah`
--

CREATE TABLE `skema_hibah` (
  `id` int(11) NOT NULL,
  `kegiatan_id` int(11) NOT NULL,
  `nama_skema` varchar(200) NOT NULL,
  `jenis` enum('penelitian','pengabdian') NOT NULL,
  `pagu_total` decimal(16,2) NOT NULL DEFAULT 0.00,
  `plafon_maks` decimal(16,2) NOT NULL DEFAULT 0.00,
  `min_anggota` tinyint(4) NOT NULL DEFAULT 1,
  `max_anggota` tinyint(4) NOT NULL DEFAULT 5,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `skema_hibah`
--

INSERT INTO `skema_hibah` (`id`, `kegiatan_id`, `nama_skema`, `jenis`, `pagu_total`, `plafon_maks`, `min_anggota`, `max_anggota`, `status`, `created_at`) VALUES
(1, 1, 'Penelitian Terapan Unggulan', 'penelitian', 200000000.00, 50000000.00, 2, 5, 'aktif', '2025-10-19 13:57:14'),
(2, 1, 'Pengabdian Kemitraan Industri', 'pengabdian', 150000000.00, 30000000.00, 2, 5, 'aktif', '2025-10-19 13:57:14');

-- --------------------------------------------------------

--
-- Table structure for table `skema_kuota`
--

CREATE TABLE `skema_kuota` (
  `id` int(11) NOT NULL,
  `skema_id` int(11) NOT NULL,
  `prodi_id` int(11) NOT NULL,
  `kuota` int(11) NOT NULL DEFAULT 0,
  `max_plafon_per_proposal` decimal(16,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `skema_kuota`
--

INSERT INTO `skema_kuota` (`id`, `skema_id`, `prodi_id`, `kuota`, `max_plafon_per_proposal`) VALUES
(1, 1, 1, 10, 50000000.00),
(2, 2, 1, 10, 30000000.00);

-- --------------------------------------------------------

--
-- Table structure for table `skema_rab_rule`
--

CREATE TABLE `skema_rab_rule` (
  `id` int(11) NOT NULL,
  `skema_hibah_id` int(11) NOT NULL,
  `cap_total` decimal(18,2) DEFAULT NULL,
  `cap_honor` decimal(18,2) DEFAULT NULL,
  `cap_bahan` decimal(18,2) DEFAULT NULL,
  `cap_perjalanan` decimal(18,2) DEFAULT NULL,
  `cap_jasa` decimal(18,2) DEFAULT NULL,
  `pct_honor_max` decimal(5,2) DEFAULT NULL,
  `pct_perjalanan_max` decimal(5,2) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `skema_rab_rule`
--

INSERT INTO `skema_rab_rule` (`id`, `skema_hibah_id`, `cap_total`, `cap_honor`, `cap_bahan`, `cap_perjalanan`, `cap_jasa`, `pct_honor_max`, `pct_perjalanan_max`, `updated_at`) VALUES
(1, 1, 50000000.00, 20000000.00, NULL, 10000000.00, NULL, 40.00, 20.00, '2025-10-23 14:28:07'),
(2, 2, 50000000.00, 20000000.00, NULL, 10000000.00, NULL, 40.00, 20.00, '2025-10-23 14:28:07');

-- --------------------------------------------------------

--
-- Table structure for table `spj`
--

CREATE TABLE `spj` (
  `id` int(11) NOT NULL,
  `proposal_id` int(11) NOT NULL,
  `pencairan_id` int(11) DEFAULT NULL,
  `total_realisasi` decimal(16,2) NOT NULL DEFAULT 0.00,
  `status_verifikasi` enum('draft','submitted','verified','rejected') NOT NULL DEFAULT 'draft',
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `kontrak_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `spj`
--

INSERT INTO `spj` (`id`, `proposal_id`, `pencairan_id`, `total_realisasi`, `status_verifikasi`, `verified_by`, `verified_at`, `kontrak_id`) VALUES
(1, 1, 1, 18700000.00, 'verified', 6, '2025-10-19 13:57:14', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `spj_item`
--

CREATE TABLE `spj_item` (
  `id` int(11) NOT NULL,
  `spj_id` int(11) NOT NULL,
  `rab_proposal_id` int(11) DEFAULT NULL,
  `uraian` varchar(255) NOT NULL,
  `qty` decimal(10,2) NOT NULL,
  `harga_satuan` decimal(16,2) NOT NULL,
  `total` decimal(16,2) GENERATED ALWAYS AS (`qty` * `harga_satuan`) STORED,
  `bukti_uri` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `spj_item`
--

INSERT INTO `spj_item` (`id`, `spj_id`, `rab_proposal_id`, `uraian`, `qty`, `harga_satuan`, `bukti_uri`) VALUES
(1, 1, 1, 'Honor Peneliti', 6.00, 2000000.00, '/files/bukti_item1.pdf'),
(2, 1, 4, 'Kunjungan pabrik (transport)', 4.00, 1000000.00, '/files/bukti_item1.pdf');

--
-- Triggers `spj_item`
--
DELIMITER $$
CREATE TRIGGER `trg_spjitem_ad_sum` AFTER DELETE ON `spj_item` FOR EACH ROW BEGIN
  UPDATE spj s
  SET s.total_realisasi = (
    SELECT COALESCE(SUM(total),0) FROM spj_item i WHERE i.spj_id = OLD.spj_id
  )
  WHERE s.id = OLD.spj_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_spjitem_ai_sum` AFTER INSERT ON `spj_item` FOR EACH ROW BEGIN
  UPDATE spj s
  SET s.total_realisasi = (
    SELECT COALESCE(SUM(total),0) FROM spj_item i WHERE i.spj_id = NEW.spj_id
  )
  WHERE s.id = NEW.spj_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_spjitem_au_sum` AFTER UPDATE ON `spj_item` FOR EACH ROW BEGIN
  UPDATE spj s
  SET s.total_realisasi = (
    SELECT COALESCE(SUM(total),0) FROM spj_item i WHERE i.spj_id = NEW.spj_id
  )
  WHERE s.id = NEW.spj_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `nidn` varchar(30) DEFAULT NULL,
  `npp` varchar(30) DEFAULT NULL,
  `homebase_jurusan_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `prodi_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `nama_lengkap`, `nidn`, `npp`, `homebase_jurusan_id`, `is_active`, `created_at`, `updated_at`, `prodi_id`) VALUES
(1, 'admin@polman.ac.id', '$2y$10$admindummy', 'Admin P3M', NULL, 'P3M-001', 1, 1, '2025-10-19 13:57:14', NULL, NULL),
(2, 'ketua@polman.ac.id', '$2y$10$dosendummy', 'Dr. Andi Ketua', '0123456789', 'D-001', 1, 1, '2025-10-19 13:57:14', NULL, NULL),
(3, 'anggota@polman.ac.id', '$2y$10$dosendummy', 'Ir. Budi Anggota', '9876543210', 'D-002', 1, 1, '2025-10-19 13:57:14', NULL, NULL),
(4, 'review1@polman.ac.id', '$2y$10$revdummy', 'Dr. Citra Reviewer', NULL, 'R-001', 1, 1, '2025-10-19 13:57:14', NULL, NULL),
(5, 'review2@polman.ac.id', '$2y$10$revdummy', 'Dr. Dedi Reviewer', NULL, 'R-002', 1, 1, '2025-10-19 13:57:14', NULL, NULL),
(6, 'keu@polman.ac.id', '$2y$10$keudummy', 'Sari Keuangan', NULL, 'K-001', 1, 1, '2025-10-19 13:57:14', NULL, NULL),
(7, 'pimpinan@polman.ac.id', '$2y$10$pimdumm', 'Wadir I', NULL, 'P-001', 1, 1, '2025-10-19 13:57:14', NULL, NULL),
(8, 'mhs@polman.ac.id', '$2y$10$mhsdummy', 'Mahasiswa TRIN', NULL, 'M-001', 1, 1, '2025-10-19 13:57:14', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_pref_notify`
--

CREATE TABLE `user_pref_notify` (
  `user_id` int(11) NOT NULL,
  `inapp_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `email_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `digest_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `digest_day` enum('Mon','Tue','Wed','Thu','Fri','Sat','Sun') DEFAULT 'Mon',
  `digest_hour` tinyint(3) UNSIGNED DEFAULT 8
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_role`
--

CREATE TABLE `user_role` (
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_role`
--

INSERT INTO `user_role` (`user_id`, `role_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(2, 7),
(3, 7),
(4, 4),
(5, 4),
(6, 6),
(7, 5),
(8, 7);

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_token` char(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `revoked_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `user_id`, `session_token`, `created_at`, `expires_at`, `revoked_at`) VALUES
(1, 2, 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', '2025-10-19 13:57:14', '2025-10-26 13:57:14', NULL);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_dashboard_serapan`
-- (See below for the actual view)
--
CREATE TABLE `vw_dashboard_serapan` (
`skema_id` int(11)
,`nama_skema` varchar(200)
,`tahun_anggaran` year(4)
,`total_disbursement` decimal(38,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_luaran_per_jurusan`
-- (See below for the actual view)
--
CREATE TABLE `vw_luaran_per_jurusan` (
`jurusan_id` int(11)
,`jurusan` varchar(100)
,`level_mutu` varchar(50)
,`jumlah` bigint(21)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_progress_proposal`
-- (See below for the actual view)
--
CREATE TABLE `vw_progress_proposal` (
`id` int(11)
,`kode` varchar(30)
,`judul` varchar(300)
,`nama_skema` varchar(200)
,`status` enum('draft','submitted','lolos_adm','dinilai','revisi','ditolak','diterima','dikontrak','berjalan','monev','selesai','arsip')
,`total_usulan` decimal(16,2)
,`tahun_anggaran` year(4)
,`last_update` timestamp
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_review_summary`
-- (See below for the actual view)
--
CREATE TABLE `vw_review_summary` (
`proposal_id` int(11)
,`kode` varchar(30)
,`judul` varchar(300)
,`jumlah_review` bigint(21)
,`rerata_skor` decimal(9,6)
,`vote_terima` decimal(23,0)
,`vote_tolak` decimal(23,0)
,`vote_revisi` decimal(23,0)
);

-- --------------------------------------------------------

--
-- Structure for view `vw_dashboard_serapan`
--
DROP TABLE IF EXISTS `vw_dashboard_serapan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_dashboard_serapan`  AS SELECT `s`.`id` AS `skema_id`, `s`.`nama_skema` AS `nama_skema`, `k`.`tahun_anggaran` AS `tahun_anggaran`, sum(coalesce(`pc`.`nilai_disetujui`,0)) AS `total_disbursement` FROM (((`skema_hibah` `s` join `kegiatan` `k` on(`k`.`id` = `s`.`kegiatan_id`)) left join `proposal` `p` on(`p`.`skema_hibah_id` = `s`.`id`)) left join `pencairan` `pc` on(`pc`.`proposal_id` = `p`.`id`)) GROUP BY `s`.`id`, `s`.`nama_skema`, `k`.`tahun_anggaran` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_luaran_per_jurusan`
--
DROP TABLE IF EXISTS `vw_luaran_per_jurusan`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_luaran_per_jurusan`  AS SELECT `j`.`id` AS `jurusan_id`, `j`.`nama` AS `jurusan`, `lp`.`level_mutu` AS `level_mutu`, count(0) AS `jumlah` FROM (((`luaran_proposal` `lp` join `proposal` `p` on(`p`.`id` = `lp`.`proposal_id`)) join `users` `u` on(`u`.`id` = `p`.`dosen_ketua_id`)) join `jurusan` `j` on(`j`.`id` = `u`.`homebase_jurusan_id`)) GROUP BY `j`.`id`, `j`.`nama`, `lp`.`level_mutu` ;

-- --------------------------------------------------------

--
-- Structure for view `vw_progress_proposal`
--
DROP TABLE IF EXISTS `vw_progress_proposal`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_progress_proposal`  AS SELECT `p`.`id` AS `id`, `p`.`kode` AS `kode`, `p`.`judul` AS `judul`, `s`.`nama_skema` AS `nama_skema`, `p`.`status` AS `status`, `p`.`total_usulan` AS `total_usulan`, `k`.`tahun_anggaran` AS `tahun_anggaran`, (select max(`l`.`noted_at`) from `proposal_status_log` `l` where `l`.`proposal_id` = `p`.`id`) AS `last_update` FROM ((`proposal` `p` join `skema_hibah` `s` on(`s`.`id` = `p`.`skema_hibah_id`)) join `kegiatan` `k` on(`k`.`id` = `s`.`kegiatan_id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `vw_review_summary`
--
DROP TABLE IF EXISTS `vw_review_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_review_summary`  AS SELECT `p`.`id` AS `proposal_id`, `p`.`kode` AS `kode`, `p`.`judul` AS `judul`, count(`n`.`id`) AS `jumlah_review`, avg(`n`.`total_skor`) AS `rerata_skor`, sum(`n`.`rekomendasi` = 'diterima') AS `vote_terima`, sum(`n`.`rekomendasi` = 'ditolak') AS `vote_tolak`, sum(`n`.`rekomendasi` = 'revisi') AS `vote_revisi` FROM ((`proposal` `p` left join `penugasan_reviewer` `t` on(`t`.`proposal_id` = `p`.`id`)) left join `penilaian` `n` on(`n`.`penugasan_id` = `t`.`id`)) GROUP BY `p`.`id`, `p`.`kode`, `p`.`judul` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `action` (`action`,`target_table`,`target_id`),
  ADD KEY `occured_at` (`occured_at`);

--
-- Indexes for table `dokumen`
--
ALTER TABLE `dokumen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_dok_owner` (`owner_type`,`owner_id`),
  ADD KEY `fk_dok_upby` (`uploaded_by`);

--
-- Indexes for table `jurusan`
--
ALTER TABLE `jurusan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indexes for table `kegiatan`
--
ALTER TABLE `kegiatan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `komponen_rab`
--
ALTER TABLE `komponen_rab`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indexes for table `kontrak`
--
ALTER TABLE `kontrak`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `proposal_id` (`proposal_id`);

--
-- Indexes for table `kontrak_termin`
--
ALTER TABLE `kontrak_termin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_kontrak_termin` (`kontrak_id`,`termin_no`),
  ADD KEY `idx_kontrak_termin_status` (`kontrak_id`,`status`);

--
-- Indexes for table `laporan_monev`
--
ALTER TABLE `laporan_monev`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_monev_prop` (`proposal_id`),
  ADD KEY `fk_monev_cby` (`created_by`);

--
-- Indexes for table `laporan_monev_luaran`
--
ALTER TABLE `laporan_monev_luaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_lml` (`laporan_monev_id`,`luaran_proposal_id`),
  ADD KEY `fk_lml_luaran` (`luaran_proposal_id`);

--
-- Indexes for table `luaran`
--
ALTER TABLE `luaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_luaran_proposal` (`proposal_id`),
  ADD KEY `idx_luaran_status` (`status_verifikasi`);

--
-- Indexes for table `luaran_proposal`
--
ALTER TABLE `luaran_proposal`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_luaran_prop` (`proposal_id`),
  ADD KEY `ix_luaran_level` (`level_mutu`);

--
-- Indexes for table `mitra`
--
ALTER TABLE `mitra`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `monev_laporan`
--
ALTER TABLE `monev_laporan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_laporan_proposal` (`proposal_id`);

--
-- Indexes for table `monev_logbook`
--
ALTER TABLE `monev_logbook`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_monev_logbook` (`proposal_id`,`tanggal`);

--
-- Indexes for table `notification_digest`
--
ALTER TABLE `notification_digest`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`,`sent_at`);

--
-- Indexes for table `notification_template`
--
ALTER TABLE `notification_template`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_notif_user` (`user_id`);

--
-- Indexes for table `pencairan`
--
ALTER TABLE `pencairan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pencairan` (`proposal_id`,`termin_ke`),
  ADD KEY `fk_pencairan_cby` (`created_by`),
  ADD KEY `ix_pencairan_prop_status` (`proposal_id`,`status`);

--
-- Indexes for table `penilaian`
--
ALTER TABLE `penilaian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_nilai_tugas` (`penugasan_id`),
  ADD KEY `ix_penilaian_rek` (`rekomendasi`);

--
-- Indexes for table `penugasan_reviewer`
--
ALTER TABLE `penugasan_reviewer`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_penugasan` (`proposal_id`,`reviewer_id`),
  ADD KEY `fk_tugas_reviewer` (`reviewer_id`),
  ADD KEY `fk_tugas_assigner` (`assigned_by`);

--
-- Indexes for table `plagiarism_check`
--
ALTER TABLE `plagiarism_check`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_plag_proposal` (`proposal_id`);

--
-- Indexes for table `prodi`
--
ALTER TABLE `prodi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prodi_kode` (`kode`),
  ADD KEY `fk_prodi_jurusan` (`jurusan_id`);

--
-- Indexes for table `proposal`
--
ALTER TABLE `proposal`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`),
  ADD KEY `fk_prop_ketua` (`dosen_ketua_id`),
  ADD KEY `fk_prop_cby` (`created_by`),
  ADD KEY `fk_prop_uby` (`updated_by`),
  ADD KEY `ix_proposal_skema_status` (`skema_hibah_id`,`status`),
  ADD KEY `fk_prop_prodi` (`prodi_id`),
  ADD KEY `idx_proposal_status` (`status`);

--
-- Indexes for table `proposal_anggota`
--
ALTER TABLE `proposal_anggota`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prop_user` (`proposal_id`,`user_id`),
  ADD KEY `fk_panggota_user` (`user_id`);

--
-- Indexes for table `proposal_file`
--
ALTER TABLE `proposal_file`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pfile_proposal` (`proposal_id`);

--
-- Indexes for table `proposal_keputusan`
--
ALTER TABLE `proposal_keputusan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `proposal_id` (`proposal_id`),
  ADD KEY `fk_pk_decider` (`decided_by`);

--
-- Indexes for table `proposal_mitra`
--
ALTER TABLE `proposal_mitra`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_prop_mitra` (`proposal_id`,`mitra_id`),
  ADD KEY `fk_pmitra_mitra` (`mitra_id`);

--
-- Indexes for table `proposal_rab_item`
--
ALTER TABLE `proposal_rab_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_prab_proposal` (`proposal_id`);

--
-- Indexes for table `proposal_status_log`
--
ALTER TABLE `proposal_status_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_psl_user` (`noted_by`),
  ADD KEY `ix_psl_prop_time` (`proposal_id`,`noted_at`);

--
-- Indexes for table `rab_proposal`
--
ALTER TABLE `rab_proposal`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_rab_komp` (`komponen_rab_id`),
  ADD KEY `ix_rab_prop_komp` (`proposal_id`,`komponen_rab_id`);

--
-- Indexes for table `reviewer_kepakaran`
--
ALTER TABLE `reviewer_kepakaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_kepakaran_user` (`user_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `skema_hibah`
--
ALTER TABLE `skema_hibah`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_skema_kegiatan` (`kegiatan_id`);

--
-- Indexes for table `skema_kuota`
--
ALTER TABLE `skema_kuota`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_skema_kuota` (`skema_id`,`prodi_id`),
  ADD KEY `fk_skema_kuota_prodi` (`prodi_id`);

--
-- Indexes for table `skema_rab_rule`
--
ALTER TABLE `skema_rab_rule`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_rule` (`skema_hibah_id`);

--
-- Indexes for table `spj`
--
ALTER TABLE `spj`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_spj_penc` (`pencairan_id`),
  ADD KEY `fk_spj_vby` (`verified_by`),
  ADD KEY `ix_spj_prop_status` (`proposal_id`,`status_verifikasi`),
  ADD KEY `idx_spj_status` (`status_verifikasi`),
  ADD KEY `idx_kontrak_id` (`kontrak_id`);

--
-- Indexes for table `spj_item`
--
ALTER TABLE `spj_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_spjitem_spj` (`spj_id`),
  ADD KEY `fk_spjitem_rab` (`rab_proposal_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_jurusan` (`homebase_jurusan_id`),
  ADD KEY `fk_user_prodi` (`prodi_id`);

--
-- Indexes for table `user_pref_notify`
--
ALTER TABLE `user_pref_notify`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `user_role`
--
ALTER TABLE `user_role`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `fk_ur_role` (`role_id`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_session_token` (`session_token`),
  ADD KEY `fk_sess_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `dokumen`
--
ALTER TABLE `dokumen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `jurusan`
--
ALTER TABLE `jurusan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kegiatan`
--
ALTER TABLE `kegiatan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `komponen_rab`
--
ALTER TABLE `komponen_rab`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kontrak`
--
ALTER TABLE `kontrak`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `kontrak_termin`
--
ALTER TABLE `kontrak_termin`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `laporan_monev`
--
ALTER TABLE `laporan_monev`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `laporan_monev_luaran`
--
ALTER TABLE `laporan_monev_luaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `luaran`
--
ALTER TABLE `luaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `luaran_proposal`
--
ALTER TABLE `luaran_proposal`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `mitra`
--
ALTER TABLE `mitra`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `monev_laporan`
--
ALTER TABLE `monev_laporan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `monev_logbook`
--
ALTER TABLE `monev_logbook`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notification_digest`
--
ALTER TABLE `notification_digest`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notification_template`
--
ALTER TABLE `notification_template`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pencairan`
--
ALTER TABLE `pencairan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `penilaian`
--
ALTER TABLE `penilaian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `penugasan_reviewer`
--
ALTER TABLE `penugasan_reviewer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `plagiarism_check`
--
ALTER TABLE `plagiarism_check`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `prodi`
--
ALTER TABLE `prodi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `proposal`
--
ALTER TABLE `proposal`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `proposal_anggota`
--
ALTER TABLE `proposal_anggota`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `proposal_file`
--
ALTER TABLE `proposal_file`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `proposal_keputusan`
--
ALTER TABLE `proposal_keputusan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `proposal_mitra`
--
ALTER TABLE `proposal_mitra`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `proposal_rab_item`
--
ALTER TABLE `proposal_rab_item`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `proposal_status_log`
--
ALTER TABLE `proposal_status_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `rab_proposal`
--
ALTER TABLE `rab_proposal`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `reviewer_kepakaran`
--
ALTER TABLE `reviewer_kepakaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `skema_hibah`
--
ALTER TABLE `skema_hibah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `skema_kuota`
--
ALTER TABLE `skema_kuota`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `skema_rab_rule`
--
ALTER TABLE `skema_rab_rule`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `spj`
--
ALTER TABLE `spj`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `spj_item`
--
ALTER TABLE `spj_item`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dokumen`
--
ALTER TABLE `dokumen`
  ADD CONSTRAINT `fk_dok_upby` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `kontrak`
--
ALTER TABLE `kontrak`
  ADD CONSTRAINT `fk_kontrak_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kontrak_termin`
--
ALTER TABLE `kontrak_termin`
  ADD CONSTRAINT `fk_termin_kontrak` FOREIGN KEY (`kontrak_id`) REFERENCES `kontrak` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `laporan_monev`
--
ALTER TABLE `laporan_monev`
  ADD CONSTRAINT `fk_monev_cby` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_monev_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`);

--
-- Constraints for table `laporan_monev_luaran`
--
ALTER TABLE `laporan_monev_luaran`
  ADD CONSTRAINT `fk_lml_luaran` FOREIGN KEY (`luaran_proposal_id`) REFERENCES `luaran_proposal` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_lml_monev` FOREIGN KEY (`laporan_monev_id`) REFERENCES `laporan_monev` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `luaran`
--
ALTER TABLE `luaran`
  ADD CONSTRAINT `fk_luaran_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `luaran_proposal`
--
ALTER TABLE `luaran_proposal`
  ADD CONSTRAINT `fk_luaran_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `monev_laporan`
--
ALTER TABLE `monev_laporan`
  ADD CONSTRAINT `fk_laporan_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `monev_logbook`
--
ALTER TABLE `monev_logbook`
  ADD CONSTRAINT `fk_logbook_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_digest`
--
ALTER TABLE `notification_digest`
  ADD CONSTRAINT `fk_nd_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `pencairan`
--
ALTER TABLE `pencairan`
  ADD CONSTRAINT `fk_pencairan_cby` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pencairan_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`);

--
-- Constraints for table `penilaian`
--
ALTER TABLE `penilaian`
  ADD CONSTRAINT `fk_nilai_tugas` FOREIGN KEY (`penugasan_id`) REFERENCES `penugasan_reviewer` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `penugasan_reviewer`
--
ALTER TABLE `penugasan_reviewer`
  ADD CONSTRAINT `fk_tugas_assigner` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_tugas_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tugas_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `plagiarism_check`
--
ALTER TABLE `plagiarism_check`
  ADD CONSTRAINT `fk_plag_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `prodi`
--
ALTER TABLE `prodi`
  ADD CONSTRAINT `fk_prodi_jurusan` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`);

--
-- Constraints for table `proposal`
--
ALTER TABLE `proposal`
  ADD CONSTRAINT `fk_prop_cby` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_prop_ketua` FOREIGN KEY (`dosen_ketua_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_prop_prodi` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`),
  ADD CONSTRAINT `fk_prop_skema` FOREIGN KEY (`skema_hibah_id`) REFERENCES `skema_hibah` (`id`),
  ADD CONSTRAINT `fk_prop_uby` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `proposal_anggota`
--
ALTER TABLE `proposal_anggota`
  ADD CONSTRAINT `fk_panggota_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_panggota_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `proposal_file`
--
ALTER TABLE `proposal_file`
  ADD CONSTRAINT `fk_pfile_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `proposal_keputusan`
--
ALTER TABLE `proposal_keputusan`
  ADD CONSTRAINT `fk_pk_decider` FOREIGN KEY (`decided_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pk_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `proposal_mitra`
--
ALTER TABLE `proposal_mitra`
  ADD CONSTRAINT `fk_pmitra_mitra` FOREIGN KEY (`mitra_id`) REFERENCES `mitra` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pmitra_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `proposal_rab_item`
--
ALTER TABLE `proposal_rab_item`
  ADD CONSTRAINT `fk_prab_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `proposal_status_log`
--
ALTER TABLE `proposal_status_log`
  ADD CONSTRAINT `fk_psl_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_psl_user` FOREIGN KEY (`noted_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `rab_proposal`
--
ALTER TABLE `rab_proposal`
  ADD CONSTRAINT `fk_rab_komp` FOREIGN KEY (`komponen_rab_id`) REFERENCES `komponen_rab` (`id`),
  ADD CONSTRAINT `fk_rab_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviewer_kepakaran`
--
ALTER TABLE `reviewer_kepakaran`
  ADD CONSTRAINT `fk_kepakaran_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `skema_hibah`
--
ALTER TABLE `skema_hibah`
  ADD CONSTRAINT `fk_skema_kegiatan` FOREIGN KEY (`kegiatan_id`) REFERENCES `kegiatan` (`id`);

--
-- Constraints for table `skema_kuota`
--
ALTER TABLE `skema_kuota`
  ADD CONSTRAINT `fk_skema_kuota_prodi` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_skema_kuota_skema` FOREIGN KEY (`skema_id`) REFERENCES `skema_hibah` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `skema_rab_rule`
--
ALTER TABLE `skema_rab_rule`
  ADD CONSTRAINT `fk_rule_skema` FOREIGN KEY (`skema_hibah_id`) REFERENCES `skema_hibah` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `spj`
--
ALTER TABLE `spj`
  ADD CONSTRAINT `fk_spj_penc` FOREIGN KEY (`pencairan_id`) REFERENCES `pencairan` (`id`),
  ADD CONSTRAINT `fk_spj_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`id`),
  ADD CONSTRAINT `fk_spj_vby` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `spj_item`
--
ALTER TABLE `spj_item`
  ADD CONSTRAINT `fk_spjitem_rab` FOREIGN KEY (`rab_proposal_id`) REFERENCES `rab_proposal` (`id`),
  ADD CONSTRAINT `fk_spjitem_spj` FOREIGN KEY (`spj_id`) REFERENCES `spj` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_prodi` FOREIGN KEY (`prodi_id`) REFERENCES `prodi` (`id`),
  ADD CONSTRAINT `fk_users_jurusan` FOREIGN KEY (`homebase_jurusan_id`) REFERENCES `jurusan` (`id`);

--
-- Constraints for table `user_pref_notify`
--
ALTER TABLE `user_pref_notify`
  ADD CONSTRAINT `fk_upn_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_role`
--
ALTER TABLE `user_role`
  ADD CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `fk_sess_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
