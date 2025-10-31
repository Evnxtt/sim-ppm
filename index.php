<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/lib/helpers.php';

// Routing berbasis query string ?page=
$page = $_GET['page'] ?? '';

if (!$page) {
    // Jika belum login, arahkan ke login. Jika sudah, ke dashboard.
    if (empty($_SESSION['user'])) {
        redirect('pages/login.php');
    } else {
        redirect('index.php?page=dashboard');
    }
    exit;
}

switch ($page) {
    case 'proposal_list':
        require __DIR__ . '/pages/proposal/list.php';
        break;

    case 'jurusan_index':
        require __DIR__ . '/pages/jurusan/index.php';
        break;
    case 'jurusan_create':
        require __DIR__ . '/pages/jurusan/create.php';
        break;
    case 'jurusan_edit':
        require __DIR__ . '/pages/jurusan/edit.php';
        break;
    case 'jurusan_delete':
        require __DIR__ . '/pages/jurusan/delete.php';
        break;

    case 'prodi_index':
        require __DIR__ . '/pages/prodi/index.php';
        break;
    case 'prodi_create':
        require __DIR__ . '/pages/prodi/create.php';
        break;
    case 'prodi_edit':
        require __DIR__ . '/pages/prodi/edit.php';
        break;
    case 'prodi_delete':
        require __DIR__ . '/pages/prodi/delete.php';
        break;

    case 'kegiatan_index':
        require __DIR__ . '/pages/kegiatan/index.php';
        break;
    case 'kegiatan_create':
        require __DIR__ . '/pages/kegiatan/create.php';
        break;
    case 'kegiatan_edit':
        require __DIR__ . '/pages/kegiatan/edit.php';
        break;
    case 'kegiatan_delete':
        require __DIR__ . '/pages/kegiatan/delete.php';
        break;

    case 'skema_index':
        require __DIR__ . '/pages/skema/index.php';
        break;
    case 'skema_create':
        require __DIR__ . '/pages/skema/create.php';
        break;
    case 'skema_edit':
        require __DIR__ . '/pages/skema/edit.php';
        break;
    case 'skema_delete':
        require __DIR__ . '/pages/skema/delete.php';
        break;
    case 'skema_kuota':
        require __DIR__ . '/pages/skema/kuota.php';
        break;   // manage kuota per skema

    case 'proposal_index':
        require __DIR__ . '/pages/proposal/index.php';
        break;
    case 'proposal_create':
        require __DIR__ . '/pages/proposal/create.php';
        break;   // step1 (buat baru)
    case 'proposal_edit':
        require __DIR__ . '/pages/proposal/edit.php';
        break;     // step1 (edit)
    case 'proposal_members':
        require __DIR__ . '/pages/proposal/members.php';
        break;  // step2
    case 'proposal_mitra':
        require __DIR__ . '/pages/proposal/mitra.php';
        break;    // step3
    case 'proposal_rab':
        require __DIR__ . '/pages/proposal/rab.php';
        break;      // step4
    case 'proposal_submit':
        require __DIR__ . '/pages/proposal/submit.php';
        break;   // submit
    case 'proposal_view':
        require __DIR__ . '/pages/proposal/view.php';
        break;     // detail + status log
    case 'proposal_output_planned':
        require __DIR__ . '/pages/proposal/output_planned.php';
        break;     // planned outputs

    // Verifikasi Administrasi
    case 'adm_verifikasi':
        require __DIR__ . '/pages/seleksi/adm_verifikasi.php';
        break;
    case 'adm_do':
        require __DIR__ . '/pages/seleksi/adm_do.php';
        break;

    // Penugasan Reviewer
    case 'rev_penugasan':
        require __DIR__ . '/pages/seleksi/rev_penugasan.php';
        break;
    case 'rev_assign':
        require __DIR__ . '/pages/seleksi/rev_assign.php';
        break;

    // Penilaian Reviewer
    case 'rev_daftar':
        require __DIR__ . '/pages/seleksi/rev_daftar.php';
        break;
    case 'rev_nilai':
        require __DIR__ . '/pages/seleksi/rev_nilai.php';
        break;

    // Keputusan Pleno
    case 'pleno_index':
        require __DIR__ . '/pages/seleksi/pleno_index.php';
        break;
    case 'pleno_final':
        require __DIR__ . '/pages/seleksi/pleno_final.php';
        break;

    // KONTRAK & TERMIN
    case 'kontrak_index':
        require __DIR__ . '/pages/kontrak/index.php';
        break;
    case 'kontrak_create':
        require __DIR__ . '/pages/kontrak/create.php';
        break;
    case 'kontrak_view':
        require __DIR__ . '/pages/kontrak/view.php';
        break;
    case 'termin_cair':
        require __DIR__ . '/pages/kontrak/termin_cair.php';
        break;

    // SPJ
    case 'spj_index':
        require __DIR__ . '/pages/spj/index.php';
        break;
    case 'spj_detail':
        require __DIR__ . '/pages/spj/detail.php';
        break;
    case 'spj_add':
        require __DIR__ . '/pages/spj/add.php';
        break;
    case 'spj_validasi':
        require __DIR__ . '/pages/spj/validasi.php';
        break;

    // MONEV
    case 'monev_index':
        require __DIR__ . '/pages/monev/index.php';
        break;
    case 'monev_logbook':
        require __DIR__ . '/pages/monev/logbook.php';
        break;
    case 'monev_laporan':
        require __DIR__ . '/pages/monev/laporan.php';
        break;

    // LUARAN
    case 'luaran_index':
        require __DIR__ . '/pages/luaran/index.php';
        break;
    case 'luaran_add':
        require __DIR__ . '/pages/luaran/add.php';
        break;
    case 'luaran_verify':
        require __DIR__ . '/pages/luaran/verify.php';
        break;

    // USERS & ROLES
    case 'users_index':
        require __DIR__ . '/pages/users/index.php';
        break;
    case 'users_create':
        require __DIR__ . '/pages/users/create.php';
        break;
    case 'users_update':
        require __DIR__ . '/pages/users/update.php';
        break;
    case 'users_roles_update':
        require __DIR__ . '/pages/users/roles_update.php';
        break;
    case 'users_toggle':
        require __DIR__ . '/pages/users/toggle.php';
        break;

    case 'dashboard_api':
        require __DIR__ . '/pages/dashboard/api.php';
        break;

    case 'notif_read':
        require __DIR__ . '/pages/notify/read.php';
        break;
    case 'notif_all':
        require __DIR__ . '/pages/notify/all.php';
        break;

    case 'tpl_kontrak':
        require __DIR__ . '/pages/template/kontrak.php';
        break;
    case 'tpl_spj':
        require __DIR__ . '/pages/template/spj_ringkas.php';
        break;

    case 'export_proposal_csv':
        require __DIR__ . '/pages/export/proposal_csv.php';
        break;

    case 'settings_notify':
        require __DIR__ . '/pages/settings/notify.php';
        break;

    case 'plag_check':
        require __DIR__ . '/pages/plagiarism/check.php';
        break;
    case 'plag_list':
        require __DIR__ . '/pages/plagiarism/list.php';
        break;

    case 'dashboard':
        // Check user role to determine which dashboard to show
        if (has_role('admin', 'manajer_skema', 'pimpinan')) {
            require __DIR__ . '/pages/dashboard/index.php';
        } else {
            require __DIR__ . '/pages/dashboard.php';
        }
        break;
        
    case 'proposal_files':
        require __DIR__ . '/pages/proposal/files.php';
        break;

    case 'dashboard_api_fin_prodi':
        require __DIR__ . '/pages/dashboard/api_fin_prodi.php';
        break;

    case 'dashboard_fin_prodi':
        require __DIR__ . '/pages/dashboard/fin_prodi.php';
        break;

    case 'report_rekap':
        require __DIR__ . '/pages/report/rekap.php';
        break;
    case 'export_excel_like':
        require __DIR__ . '/pages/report/export_excel_like.php';
        break;

    case 'proposal_rab_bulk':
        require __DIR__ . '/pages/proposal/rab_bulk.php';
        break;
    case 'proposal_rab_export':
        require __DIR__ . '/pages/proposal/rab_export.php';
        break;
    case 'proposal_rab_import':
        require __DIR__ . '/pages/proposal/rab_import.php';
        break;

    case 'master_index':
        require __DIR__ . '/pages/master/index.php';
        break;
    case 'master_export':
        require __DIR__ . '/pages/master/export.php';
        break;
    case 'master_import':
        require __DIR__ . '/pages/master/import.php';
        break;

    case 'sso_login':
        require __DIR__ . '/pages/sso_login.php';
        break;
    case 'sso_callback':
        require __DIR__ . '/pages/sso_callback.php';
        break;


    default:
        http_response_code(404);
        require __DIR__ . '/partials/header.php';
        require __DIR__ . '/partials/navbar.php';
        echo '<div class="alert alert-warning">Halaman tidak ditemukan.</div>';
        require __DIR__ . '/partials/footer.php';
}
