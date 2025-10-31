<?php
// partials/navbar.php
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/index.php">SIM-PPM</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topnav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div id="topnav" class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if (!empty($_SESSION['user'])): ?>

                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/index.php?page=dashboard">Dashboard</a></li>

                    <?php if (has_role('admin', 'manajer_skema', 'verifikator')): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Master</a>
                            <ul class="dropdown-menu">
                                <?php if (has_role('admin', 'manajer_skema')): ?>
                                    <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=master_index">Data Master</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=jurusan_index">Jurusan</a></li>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=prodi_index">Prodi</a></li>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=users_index">Users & Roles</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <?php if (has_role('admin', 'manajer_skema', 'verifikator')): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">PPM</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=kegiatan_index">Kegiatan</a></li>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=skema_index">Skema & Kuota</a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=proposal_index">Proposal</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <?php if (has_role('admin', 'manajer_skema', 'verifikator', 'reviewer', 'pimpinan')): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Seleksi</a>
                            <ul class="dropdown-menu">
                                <?php if (has_role('admin', 'manajer_skema', 'verifikator')): ?>
                                    <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=adm_verifikasi">Verifikasi Administrasi</a></li>
                                    <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=rev_penugasan">Penugasan Reviewer</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=rev_daftar">Penilaian Reviewer</a></li>
                                <?php if (has_role('admin', 'manajer_skema', 'pimpinan')): ?>
                                    <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=pleno_index">Keputusan Pleno</a></li>
                                <?php endif; ?>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <?php if (has_role('admin', 'manajer_skema', 'verifikator', 'keuangan', 'pimpinan', 'dosen')): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Pelaksanaan</a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=kontrak_index">Kontrak & Termin</a></li>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=spj_index">SPJ</a></li>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=monev_index">Monev</a></li>
                                <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/index.php?page=luaran_index">Luaran</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>


                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto align-items-center">
                <?php if (!empty($_SESSION['user'])): ?>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-bell"></i>
                                <?php
                                if (isset($pdo) && isset($_SESSION['user'])) {
                                    $uid = $_SESSION['user']['id'];
                                    $cnt = $pdo->prepare("SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND read_at IS NULL");
                                    $cnt->execute([$uid]);
                                    $n = (int)$cnt->fetchColumn();
                                    if ($n > 0) echo '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">' . $n . '</span>';
                                }
                                ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" style="min-width:360px; max-height:380px; overflow:auto;">
                                <?php
                                if (isset($pdo) && isset($_SESSION['user'])) {
                                    $uid = $_SESSION['user']['id'];
                                    $list = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id=? ORDER BY id DESC LIMIT 20");
                                    $list->execute([$uid]);
                                    $notes = $list->fetchAll();
                                    foreach ($notes as $nt) {
                                        echo '<li><a class="dropdown-item small" href="' . e(BASE_URL) . '/index.php?page=notif_read&id=' . (int)$nt['id'] . '">'
                                            . '<div class="fw-semibold">' . e($nt['judul']) . '</div>'
                                            . '<div class="text-muted">' . e(mb_strimwidth($nt['pesan'], 0, 120, '…')) . '</div>'
                                            . '</a></li>';
                                    }
                                    if (!$notes) echo '<li><span class="dropdown-item text-muted">Tidak ada notifikasi</span></li>';
                                } else {
                                    echo '<li><span class="dropdown-item text-muted">Tidak ada notifikasi</span></li>';
                                }
                                ?>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item text-center" href="<?= e(BASE_URL) ?>/index.php?page=notif_all">Lihat semua</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <span class="navbar-text me-3">Halo, <?= e($_SESSION['user']['name']) ?></span>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/pages/logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(BASE_URL) ?>/pages/login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<div class="container">
    <?php if ($f = flash_get('app')): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endif; ?>