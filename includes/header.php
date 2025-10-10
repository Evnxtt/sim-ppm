<?php
// includes/header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Get user role for navigation (initialize with empty values if not set)
$user_role = $_SESSION['role'] ?? '';
$user_name = $_SESSION['nama_lengkap'] ?? '';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Determine the application base URL by looking at the SCRIPT_NAME
// The URL structure is: /sistem_informasi_manajemen_penelitian/sim-ppm/...
$script_name = $_SERVER['SCRIPT_NAME'];
// Find the position of 'sim-ppm' in the path
$pos = strpos($script_name, '/sim-ppm/');

if ($pos !== false) {
    // Extract the path up to and including 'sim-ppm'
    $base_path = substr($script_name, 0, $pos + 8); // +8 to include '/sim-ppm'
    // Ensure it ends with a slash
    if (substr($base_path, -1) !== '/') {
        $base_path .= '/';
    }
} else {
    // Fallback to relative path if sim-ppm is not found
    $base_path = './';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? $title . ' - SIM-PPM' : 'SIM-PPM'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
    <style>
        .sidebar { 
            background: #2c3e50; 
            min-height: 100vh; 
            color: white; 
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 100;
            transition: all 0.3s;
            width: 250px;
        }
        .sidebar.collapsed { 
            width: 60px;
        }
        .sidebar .nav-link { 
            color: #bdc3c7; 
            padding: 10px 15px; 
            margin: 2px 0; 
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { 
            color: white; 
            background: #34495e; 
        }
        .main-content { 
            margin-left: 250px; 
            background: #ecf0f1; 
            min-height: 100vh; 
            transition: margin-left 0.3s;
        }
        .main-content.sidebar-collapsed {
            margin-left: 60px;
        }
        .sidebar.collapsed .sidebar-text {
            display: none;
        }
        .sidebar .sidebar-text {
            display: inline;
        }
        .sidebar .nav-icon {
            width: 20px;
            text-align: center;
        }
        .stat-card { 
            border-radius: 10px; 
            border: none; 
            transition: transform 0.2s; 
        }
        .stat-card:hover { 
            transform: translateY(-5px); 
        }
        .page-header {
            background: white;
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
            margin-bottom: 20px;
        }
        .page-header h1 {
            font-size: 1.5rem;
            margin: 0;
            color: #2c3e50;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <!-- Sidebar -->
            <div class="col-auto col-md-3 col-lg-2 px-0 sidebar" id="sidebar">
                <div class="p-3 text-center border-bottom d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <h5 class="mb-0 me-3">SIM-PPM</h5>
                        <button class="btn btn-outline-light btn-sm d-md-none" id="sidebarToggle" type="button">
                            <i class="bi bi-list"></i>
                        </button>
                    </div>
                </div>
                
                <nav class="nav flex-column p-2">
                    <?php if($user_role === 'dosen'): ?>
                        <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) === 'dosen.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>dashboard/dosen.php">
                            <i class="bi bi-speedometer2 nav-icon me-2"></i>
                            <span class="sidebar-text">Dashboard</span>
                        </a>
                        <a class="nav-link <?php echo (strpos($_SERVER['REQUEST_URI'], 'modules/proposal') !== false) ? 'active' : ''; ?>" href="<?php echo $base_path; ?>modules/proposal/">
                            <i class="bi bi-file-earmark-text nav-icon me-2"></i>
                            <span class="sidebar-text">Proposal Saya</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/proposal/buat.php">
                            <i class="bi bi-plus-circle nav-icon me-2"></i>
                            <span class="sidebar-text">Buat Proposal</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/monev/">
                            <i class="bi bi-clipboard-check nav-icon me-2"></i>
                            <span class="sidebar-text">Laporan Monev</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/laporan/">
                            <i class="bi bi-graph-up nav-icon me-2"></i>
                            <span class="sidebar-text">Luaran & Laporan</span>
                        </a>
                    <?php elseif($user_role === 'koordinator'): ?>
                        <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) === 'koordinator.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>dashboard/koordinator.php">
                            <i class="bi bi-speedometer2 nav-icon me-2"></i>
                            <span class="sidebar-text">Dashboard</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/proposal/">
                            <i class="bi bi-file-earmark-text nav-icon me-2"></i>
                            <span class="sidebar-text">Daftar Proposal</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/review/">
                            <i class="bi bi-clipboard-check nav-icon me-2"></i>
                            <span class="sidebar-text">Penilaian Proposal</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/master-data/">
                            <i class="bi bi-database nav-icon me-2"></i>
                            <span class="sidebar-text">Master Data</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/laporan/">
                            <i class="bi bi-graph-up nav-icon me-2"></i>
                            <span class="sidebar-text">Laporan</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/kegiatan/">
                            <i class="bi bi-calendar-event nav-icon me-2"></i>
                            <span class="sidebar-text">Kegiatan</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/skema/">
                            <i class="bi bi-tags nav-icon me-2"></i>
                            <span class="sidebar-text">Skema Hibah</span>
                        </a>
                    <?php elseif($user_role === 'admin'): ?>
                        <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) === 'admin.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>dashboard/admin.php">
                            <i class="bi bi-speedometer2 nav-icon me-2"></i>
                            <span class="sidebar-text">Dashboard</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/master-data/">
                            <i class="bi bi-database nav-icon me-2"></i>
                            <span class="sidebar-text">Master Data</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/proposal/">
                            <i class="bi bi-file-earmark-text nav-icon me-2"></i>
                            <span class="sidebar-text">Proposal</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/users/">
                            <i class="bi bi-people nav-icon me-2"></i>
                            <span class="sidebar-text">Manajemen User</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/luaran/">
                            <i class="bi bi-gem nav-icon me-2"></i>
                            <span class="sidebar-text">Luaran</span>
                        </a>
                    <?php elseif($user_role === 'reviewer'): ?>
                        <a class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) === 'reviewer.php') ? 'active' : ''; ?>" href="<?php echo $base_path; ?>dashboard/reviewer.php">
                            <i class="bi bi-speedometer2 nav-icon me-2"></i>
                            <span class="sidebar-text">Dashboard</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/review/">
                            <i class="bi bi-clipboard-check nav-icon me-2"></i>
                            <span class="sidebar-text">Penilaian Saya</span>
                        </a>
                        <a class="nav-link" href="<?php echo $base_path; ?>modules/proposal/">
                            <i class="bi bi-file-earmark-text nav-icon me-2"></i>
                            <span class="sidebar-text">Daftar Proposal</span>
                        </a>
                    <?php endif; ?>
                    
                    <div class="mt-3 pt-3 border-top">
                        <a class="nav-link" href="<?php echo $base_path; ?>auth/logout.php">
                            <i class="bi bi-box-arrow-right nav-icon me-2"></i>
                            <span class="sidebar-text">Logout</span>
                        </a>
                    </div>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col main-content" id="mainContent">
                <!-- Header -->
                <nav class="navbar navbar-light bg-white border-bottom">
                    <div class="container-fluid">
                        <div class="d-flex align-items-center">
                            <button class="btn btn-outline-secondary me-2 d-none d-md-block" id="sidebarCollapse" type="button">
                                <i class="bi bi-list"></i>
                            </button>
                            <button class="btn btn-outline-secondary me-2 d-md-none" id="sidebarMobileToggle" type="button">
                                <i class="bi bi-list"></i>
                            </button>
                            <span class="navbar-brand mb-0 h6">Selamat Datang, <?php echo htmlspecialchars($user_name); ?></span>
                        </div>
                        <div class="d-flex">
                            <span class="badge bg-primary me-3"><?php echo getRoleName($user_role); ?></span>
                            
                            <!-- Notifications -->
                            <div class="dropdown me-2">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle position-relative" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-bell"></i>
                                    <?php 
                                    $unread_notifications = getUnreadNotifications($_SESSION['user_id']);
                                    if (count($unread_notifications) > 0): 
                                    ?>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                            <?php echo count($unread_notifications); ?>
                                        </span>
                                    <?php endif; ?>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" style="min-width: 300px;">
                                    <li><h6 class="dropdown-header">Notifikasi</h6></li>
                                    <?php if (empty($unread_notifications)): ?>
                                        <li><a class="dropdown-item text-muted" href="#">Tidak ada notifikasi baru</a></li>
                                    <?php else: ?>
                                        <?php foreach ($unread_notifications as $notif): ?>
                                            <li>
                                                <a class="dropdown-item <?php echo $notif['status_baca'] === 'belum' ? 'fw-bold' : ''; ?>" 
                                                   href="<?php echo $notif['link']; ?>">
                                                    <?php echo htmlspecialchars($notif['pesan']); ?>
                                                    <div class="small text-muted"><?php echo date('d M H:i', strtotime($notif['created_at'])); ?></div>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="../modules/notif/">Lihat Semua</a></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle me-1"></i>Profil
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
                                    <li><a class="dropdown-item" href="#"><i class="bi bi-lock me-2"></i>Ubah Password</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </nav>