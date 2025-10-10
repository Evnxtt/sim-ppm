<?php
// includes/functions.php
require_once 'config.php';

function checkAuth() {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_token'])) {
        header('Location: ../index.php');
        exit;
    }
}

function checkRole($allowed_roles) {
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        $_SESSION['error'] = "Akses ditolak. Anda tidak memiliki izin untuk mengakses halaman ini.";
        header('Location: ../dashboard/');
        exit;
    }
}

function getStatusBadge($status) {
    $badge_classes = [
        'draft' => 'bg-secondary',
        'diajukan' => 'bg-info',
        'proses_review' => 'bg-warning',
        'revisi_diperlukan' => 'bg-warning text-dark',
        'disetujui' => 'bg-success',
        'ditolak' => 'bg-danger',
        'didanai' => 'bg-primary',
        'selesai' => 'bg-success'
    ];

    $status_text = [
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'proses_review' => 'Proses Review',
        'revisi_diperlukan' => 'Revisi Diperlukan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'didanai' => 'Didanai',
        'selesai' => 'Selesai'
    ];

    $class = $badge_classes[$status] ?? 'bg-secondary';
    $text = $status_text[$status] ?? $status;

    return "<span class='badge $class'>$text</span>";
}

function generateKodeProposal($skema_id, $pdo) {
    $prefix = date('Y') . '/';

    // Get skema info
    $stmt = $pdo->prepare("
        SELECT k.nama_kegiatan, s.nama_skema
        FROM skema_hibah s
        JOIN kegiatan k ON s.kegiatan_id = k.id
        WHERE s.id = ?
    ");
    $stmt->execute([$skema_id]);
    $skema = $stmt->fetch();

    if (!$skema) {
        return false;
    }

    // Generate prefix from kegiatan and skema
    $kegiatan_prefix = substr(strtoupper(preg_replace('/[^A-Z]/', '', $skema['nama_kegiatan'])), 0, 3);
    $skema_prefix = substr(strtoupper(preg_replace('/[^A-Z]/', '', $skema['nama_skema'])), 0, 3);
    $prefix = $kegiatan_prefix . '/' . $skema_prefix . '/' . date('Y') . '/';

    // Get last number
    $stmt = $pdo->prepare("
        SELECT kode_proposal
        FROM proposal
        WHERE kode_proposal LIKE ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetch();

    if ($last) {
        $last_number = intval(substr($last['kode_proposal'], strlen($prefix)));
        $new_number = str_pad($last_number + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $new_number = '001';
    }

    return $prefix . $new_number;
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function uploadFile($file, $allowed_types = ['pdf', 'doc', 'docx'], $max_size = 10485760) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error uploading file.');
    }

    if ($file['size'] > $max_size) {
        throw new Exception('File terlalu besar. Maksimal ' . ($max_size / 1024 / 1024) . 'MB.');
    }

    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_extension, $allowed_types)) {
        throw new Exception('Tipe file tidak diizinkan. Hanya: ' . implode(', ', $allowed_types));
    }

    $new_filename = uniqid() . '_' . preg_replace('/[^A-Za-z0-9\._-]/', '_', $file['name']);
    $upload_path = AppConfig::UPLOAD_PATH . $new_filename;

    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        throw new Exception('Gagal menyimpan file.');
    }

    return $new_filename;
}

function logAktivitas($user_id, $aksi) {
    global $db;
    
    try {
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO log_aktivitas (user_id, aksi, waktu, ip_address)
            VALUES (?, ?, NOW(), ?)
        ");
        $stmt->execute([$user_id, $aksi, $_SERVER['REMOTE_ADDR']]);
    } catch (PDOException $e) {
        error_log("Log Aktivitas Error: " . $e->getMessage());
    }
}

function kirimNotifikasi($user_id, $pesan, $link = '#') {
    global $db;
    
    try {
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO notifikasi (user_id, pesan, link, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $pesan, $link]);
    } catch (PDOException $e) {
        error_log("Kirim Notifikasi Error: " . $e->getMessage());
    }
}

function cekEligibility($id_dosen) {
    global $db;
    
    try {
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as aktif 
            FROM proposal
            WHERE (
                dosen_ketua_id = ? 
                OR EXISTS(
                    SELECT 1 FROM proposal_anggota 
                    WHERE proposal_anggota.proposal_id = proposal.id 
                    AND proposal_anggota.user_id = ?
                )
            ) 
            AND status NOT IN ('selesai', 'ditolak')
        ");
        $stmt->execute([$id_dosen, $id_dosen]);
        $result = $stmt->fetch();
        
        // Maximum 3 active proposals
        return $result['aktif'] < 3;
    } catch (PDOException $e) {
        error_log("Cek Eligibility Error: " . $e->getMessage());
        return true; // Default to true if there's an error
    }
}

function getUnreadNotifications($user_id) {
    global $db;
    
    try {
        $pdo = $db->getConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM notifikasi
            WHERE user_id = ? AND status_baca = 'belum'
            ORDER BY created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Get Notifications Error: " . $e->getMessage());
        return [];
    }
}

function getRoleName($role) {
    $roles = [
        'wadir' => 'Wakil Direktur Akademik',
        'koordinator' => 'Koordinator P3M',
        'admin' => 'Admin P3M',
        'dosen' => 'Dosen',
        'reviewer' => 'Reviewer',
        'auditor' => 'Auditor Internal'
    ];
    
    return $roles[$role] ?? $role;
}
?>