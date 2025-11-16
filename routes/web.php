<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JurusanController;
use App\Http\Controllers\ProdiController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\SkemaController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\SeleksiController;
use App\Http\Controllers\KontrakController;
use App\Http\Controllers\SpjController;
use App\Http\Controllers\MonevController;
use App\Http\Controllers\LuaranController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Master data routes using resource with individual routes for specific permissions
    Route::resource('jurusan', JurusanController::class);
    Route::resource('prodi', ProdiController::class);
    Route::resource('kegiatan', KegiatanController::class);
    Route::resource('skema', SkemaController::class);

    // Skema specific route for kuota
    Route::get('/skema/{skema}/kuota', [SkemaController::class, 'kuota'])
        ->name('skema.kuota')
        ->middleware('can:view_skema_kuota');

    // Proposal routes
    Route::get('/proposal', [ProposalController::class, 'index'])->middleware('can:view_proposals')->name('proposal.index');
    Route::get('/proposal/create', [ProposalController::class, 'create'])->middleware('can:create_proposals')->name('proposal.create');
    Route::post('/proposal', [ProposalController::class, 'store'])->middleware('can:create_proposals')->name('proposal.store');
    Route::get('/proposal/{proposal}', [ProposalController::class, 'show'])->middleware('can:view_proposals')->name('proposal.show');
    Route::get('/proposal/{proposal}/edit', [ProposalController::class, 'edit'])->middleware('can:edit_proposals')->name('proposal.edit');
    Route::put('/proposal/{proposal}', [ProposalController::class, 'update'])->middleware('can:edit_proposals')->name('proposal.update');
    Route::delete('/proposal/{proposal}', [ProposalController::class, 'destroy'])->middleware('can:delete_proposals')->name('proposal.destroy');

    // Proposal specific steps
    Route::get('/proposal/{proposal}/members', [ProposalController::class, 'members'])
        ->middleware('can:manage_proposal_members')
        ->name('proposal.members');
    Route::post('/proposal/{proposal}/members', [ProposalController::class, 'addMember'])
        ->middleware('can:manage_proposal_members')
        ->name('proposal.members.add');
    Route::delete('/proposal/{proposal}/members/{anggota}', [ProposalController::class, 'removeMember'])
        ->middleware('can:manage_proposal_members')
        ->name('proposal.members.remove');
    Route::put('/proposal/{proposal}/members/{anggota}/update', [ProposalController::class, 'updateMember'])
        ->middleware('can:manage_proposal_members')
        ->name('proposal.members.update');

    Route::get('/proposal/{proposal}/mitra', [ProposalController::class, 'mitra'])
        ->middleware('can:manage_proposal_mitra')
        ->name('proposal.mitra');
    Route::post('/proposal/{proposal}/mitra', [ProposalController::class, 'addMitra'])
        ->middleware('can:manage_proposal_mitra')
        ->name('proposal.mitra.add');
    Route::delete('/proposal/{proposal}/mitra/{mitra}', [ProposalController::class, 'removeMitra'])
        ->middleware('can:manage_proposal_mitra')
        ->name('proposal.mitra.remove');

    Route::get('/proposal/{proposal}/rab', [ProposalController::class, 'rab'])
        ->middleware('can:manage_proposal_rab')
        ->name('proposal.rab');
    Route::post('/proposal/{proposal}/rab', [ProposalController::class, 'addRabItem'])
        ->middleware('can:manage_proposal_rab')
        ->name('proposal.rab.add');
    Route::delete('/proposal/{proposal}/rab/{rabItem}', [ProposalController::class, 'removeRabItem'])
        ->middleware('can:manage_proposal_rab')
        ->name('proposal.rab.remove');

    Route::get('/proposal/{proposal}/output-planned', [ProposalController::class, 'outputPlanned'])
        ->middleware('can:manage_proposal_luaran')
        ->name('proposal.output_planned');

    Route::post('/proposal/{proposal}/submit', [ProposalController::class, 'submit'])
        ->middleware('can:submit_proposals')
        ->name('proposal.submit');

    // Seleksi (Review & Selection) routes
    // Administrative verification
    Route::get('/seleksi/adm-verifikasi', [SeleksiController::class, 'admVerifikasi'])
        ->middleware('can:administrative_verification')
        ->name('seleksi.adm_verifikasi');
    Route::post('/seleksi/adm-verifikasi/{proposal}', [SeleksiController::class, 'admDo'])
        ->middleware('can:administrative_verification')
        ->name('seleksi.adm_do');

    // Reviewer assignment
    Route::get('/seleksi/rev-penugasan', [SeleksiController::class, 'revPenugasan'])
        ->middleware('can:assign_reviewers')
        ->name('seleksi.rev_penugasan');
    Route::post('/seleksi/rev-penugasan/{proposal}', [SeleksiController::class, 'revAssign'])
        ->middleware('can:assign_reviewers')
        ->name('seleksi.rev_assign');

    // Review process
    Route::get('/seleksi/rev-daftar', [SeleksiController::class, 'revDaftar'])
        ->middleware('can:review_proposals')
        ->name('seleksi.rev_daftar');
    Route::match(['get', 'post'], '/seleksi/rev-nilai/{penugasan}', [SeleksiController::class, 'revNilai'])
        ->middleware('can:review_proposals')
        ->name('seleksi.rev_nilai');
    Route::get('/seleksi/rev-lihat/{penugasan}', [SeleksiController::class, 'revLihat'])
        ->middleware('can:review_proposals')
        ->name('seleksi.rev_lihat');

    // Pleno decision
    Route::get('/seleksi/pleno', [SeleksiController::class, 'plenoIndex'])
        ->middleware('can:pleno_decisions')
        ->name('seleksi.pleno_index');
    Route::post('/seleksi/pleno/{proposal}', [SeleksiController::class, 'plenoFinal'])
        ->middleware('can:pleno_decisions')
        ->name('seleksi.pleno_final');

    // Kontrak routes
    Route::get('/kontrak', [KontrakController::class, 'index'])->middleware('can:view_kontrak')->name('kontrak.index');
    Route::get('/kontrak/create', [KontrakController::class, 'create'])->middleware('can:create_kontrak')->name('kontrak.create');
    Route::post('/kontrak', [KontrakController::class, 'store'])->middleware('can:create_kontrak')->name('kontrak.store');
    Route::get('/kontrak/{kontrak}', [KontrakController::class, 'show'])->middleware('can:view_kontrak')->name('kontrak.show');
    Route::get('/kontrak/{kontrak}/edit', [KontrakController::class, 'edit'])->middleware('can:edit_kontrak')->name('kontrak.edit');
    Route::put('/kontrak/{kontrak}', [KontrakController::class, 'update'])->middleware('can:edit_kontrak')->name('kontrak.update');
    Route::delete('/kontrak/{kontrak}', [KontrakController::class, 'destroy'])->middleware('can:delete_kontrak')->name('kontrak.destroy');

    // Update termin
    Route::put('/kontrak/{kontrak}/termin/{termin}', [KontrakController::class, 'updateTermin'])
        ->middleware('can:edit_kontrak')
        ->name('kontrak.termin.update');

    // Kontrak termin disbursement
    Route::post('/kontrak/{kontrak}/termin/{termin}/cair', [KontrakController::class, 'terminCair'])
        ->middleware('can:disburse_kontrak')
        ->name('kontrak.termin_cair');
    Route::put('/kontrak/{kontrak}/finish', [KontrakController::class, 'finish'])
        ->middleware('can:edit_kontrak')
        ->name('kontrak.finish');

    // SPJ routes
    Route::get('/spj', [SpjController::class, 'index'])->middleware('can:view_spj')->name('spj.index');
    Route::get('/spj/create', [SpjController::class, 'create'])->middleware('can:create_spj')->name('spj.create');
    Route::post('/spj', [SpjController::class, 'store'])->middleware('can:create_spj')->name('spj.store');
    Route::get('/spj/{spj}', [SpjController::class, 'show'])->middleware('can:view_spj')->name('spj.show');
    Route::get('/spj/{spj}/edit', [SpjController::class, 'edit'])->middleware('can:edit_spj')->name('spj.edit');
    Route::put('/spj/{spj}', [SpjController::class, 'update'])->middleware('can:edit_spj')->name('spj.update');
    Route::delete('/spj/{spj}', [SpjController::class, 'destroy'])->middleware('can:delete_spj')->name('spj.destroy');

    Route::get('/spj/create/{proposalId}', [SpjController::class, 'create'])
        ->middleware('can:create_spj')
        ->name('spj.create.with_proposal');
    Route::post('/spj/{spj}/submit', [SpjController::class, 'submit'])
        ->middleware('can:submit_spj')
        ->name('spj.submit');
    Route::post('/spj/{spj}/validasi', [SpjController::class, 'validasi'])
        ->middleware('can:validate_spj')
        ->name('spj.validasi');

    // API route for getting termin by kontrak
    Route::get('/api/kontrak/{kontrak}/termin', [SpjController::class, 'getTerminByKontrak'])
        ->name('api.kontrak.termin');

    // SPJ item routes
    Route::get('/spj/{spj}/items', [SpjController::class, 'showItems'])
        ->middleware('can:view_spj')
        ->name('spj.items.index');
    Route::post('/spj/{spj}/items', [SpjController::class, 'addItem'])
        ->middleware('can:edit_spj')
        ->name('spj.items.add');
    Route::delete('/spj/items/{spjItem}', [SpjController::class, 'deleteItem'])
        ->middleware('can:edit_spj')
        ->name('spj.items.delete');

    // Monev routes
    Route::get('/monev', [MonevController::class, 'index'])->middleware('can:view_monev')->name('monev.index');

    Route::get('/monev/{proposal}/logbook', [MonevController::class, 'logbook'])
        ->middleware('can:manage_logbook')
        ->name('monev.logbook');
    Route::post('/monev/{proposal}/logbook', [MonevController::class, 'addLogbook'])
        ->middleware('can:manage_logbook')
        ->name('monev.logbook.add');
    Route::put('/monev/logbook/{logbook}', [MonevController::class, 'updateLogbook'])
        ->middleware('can:manage_logbook')
        ->name('monev.logbook.update');
    Route::delete('/monev/logbook/{logbook}', [MonevController::class, 'deleteLogbook'])
        ->middleware('can:manage_logbook')
        ->name('monev.logbook.delete');

    Route::get('/monev/{proposal}/laporan', [MonevController::class, 'laporan'])
        ->middleware('can:manage_laporan')
        ->name('monev.laporan');
    Route::post('/monev/{proposal}/laporan', [MonevController::class, 'addLaporan'])
        ->middleware('can:manage_laporan')
        ->name('monev.laporan.add');

    // Luaran routes
    Route::get('/luaran', [LuaranController::class, 'index'])->middleware('can:view_luaran')->name('luaran.index');
    Route::get('/luaran/create', [LuaranController::class, 'create'])->middleware('can:create_luaran')->name('luaran.create');
    Route::post('/luaran', [LuaranController::class, 'store'])->middleware('can:create_luaran')->name('luaran.store');
    Route::get('/luaran/{luaran}', [LuaranController::class, 'show'])->middleware('can:view_luaran')->name('luaran.show');
    Route::get('/luaran/{luaran}/edit', [LuaranController::class, 'edit'])->middleware('can:edit_luaran')->name('luaran.edit');
    Route::put('/luaran/{luaran}', [LuaranController::class, 'update'])->middleware('can:edit_luaran')->name('luaran.update');
    Route::delete('/luaran/{luaran}', [LuaranController::class, 'destroy'])->middleware('can:delete_luaran')->name('luaran.destroy');

    Route::get('/luaran/create/{proposalId}', [LuaranController::class, 'createWithProposal'])
        ->middleware('can:create_luaran')
        ->name('luaran.create.with_proposal');
    Route::post('/luaran/{luaran}/verify', [LuaranController::class, 'verify'])
        ->middleware('can:verify_luaran')
        ->name('luaran.verify');
    Route::post('/luaran/{luaran}/submit', [LuaranController::class, 'submit'])
        ->middleware('can:submit_proposal')
        ->name('luaran.submit');
    Route::post('/luaran-planned/{proposalId}', [LuaranController::class, 'addPlanned'])
        ->middleware('can:manage_proposal_luaran')
        ->name('luaran.planned.add');

    // Report routes
    Route::get('/report', [App\Http\Controllers\ReportController::class, 'index'])->middleware('can:view_reports')->name('report.index');

    // Report specific routes
    Route::get('/report/proposal', [App\Http\Controllers\ReportController::class, 'proposal'])->middleware('can:view_reports')->name('report.proposal');
    Route::get('/report/keuangan', [App\Http\Controllers\ReportController::class, 'keuangan'])->middleware('can:view_reports')->name('report.keuangan');
    Route::get('/report/progres', [App\Http\Controllers\ReportController::class, 'progres'])->middleware('can:view_reports')->name('report.progres');
    Route::get('/report/luaran', [App\Http\Controllers\ReportController::class, 'luaran'])->middleware('can:view_reports')->name('report.luaran');
    Route::get('/report/rekonsiliasi', [App\Http\Controllers\ReportController::class, 'rekonsiliasi'])->middleware('can:view_reports')->name('report.rekonsiliasi');

    // Report export routes - PDF
    Route::get('/report/proposal/pdf', [App\Http\Controllers\ReportController::class, 'exportProposalToPdf'])->middleware('can:view_reports')->name('report.proposal.pdf');
    Route::get('/report/proposal/detail/{proposal}/pdf', [App\Http\Controllers\ReportController::class, 'exportProposalDetailToPdf'])->middleware('can:view_reports')->name('report.proposal.detail.pdf');
    Route::get('/report/proposal/detail/{proposal}/excel', [App\Http\Controllers\ReportController::class, 'exportProposalDetailToExcel'])->middleware('can:view_reports')->name('report.proposal.detail.excel');
    Route::get('/report/proposal/single/{proposal}/pdf', [App\Http\Controllers\ReportController::class, 'exportProposalDetailToPdf'])->middleware('can:view_reports')->name('report.proposal.single.pdf');
    Route::get('/report/proposal/single/{proposal}/excel', [App\Http\Controllers\ReportController::class, 'exportSingleProposalToExcel'])->middleware('can:view_reports')->name('report.proposal.single.excel');
    Route::get('/report/keuangan/pdf', [App\Http\Controllers\ReportController::class, 'exportKeuanganToPdf'])->middleware('can:view_reports')->name('report.keuangan.pdf');
    Route::get('/report/progres/pdf', [App\Http\Controllers\ReportController::class, 'exportProgresToPdf'])->middleware('can:view_reports')->name('report.progres.pdf');
    Route::get('/report/luaran/pdf', [App\Http\Controllers\ReportController::class, 'exportLuaranToPdf'])->middleware('can:view_reports')->name('report.luaran.pdf');
    Route::get('/report/rekonsiliasi/pdf', [App\Http\Controllers\ReportController::class, 'exportRekonsiliasiToPdf'])->middleware('can:view_reports')->name('report.rekonsiliasi.pdf');

    // Report export routes - Excel
    Route::get('/report/proposal/excel', [App\Http\Controllers\ReportController::class, 'exportProposalToExcel'])->middleware('can:view_reports')->name('report.proposal.excel');
    Route::get('/report/proposal/single/{proposal}/excel', [App\Http\Controllers\ReportController::class, 'exportSingleProposalToExcel'])->middleware('can:view_reports')->name('report.proposal.single.excel');
    Route::get('/report/keuangan/excel', [App\Http\Controllers\ReportController::class, 'exportKeuanganToExcel'])->middleware('can:view_reports')->name('report.keuangan.excel');
    Route::get('/report/keuangan/single/{spj}/pdf', [App\Http\Controllers\ReportController::class, 'exportSingleSpjToPdf'])->middleware('can:view_reports')->name('report.keuangan.single.pdf');
    Route::get('/report/keuangan/single/{spj}/excel', [App\Http\Controllers\ReportController::class, 'exportSingleSpjToExcel'])->middleware('can:view_reports')->name('report.keuangan.single.excel');
    Route::get('/report/progres/excel', [App\Http\Controllers\ReportController::class, 'exportProgresToExcel'])->middleware('can:view_reports')->name('report.progres.excel');
    Route::get('/report/progres/single/{logbook}/pdf', [App\Http\Controllers\ReportController::class, 'exportSingleLogbookToPdf'])->middleware('can:view_reports')->name('report.progres.single.pdf');
    Route::get('/report/progres/single/{logbook}/excel', [App\Http\Controllers\ReportController::class, 'exportSingleLogbookToExcel'])->middleware('can:view_reports')->name('report.progres.single.excel');
    Route::get('/report/luaran/excel', [App\Http\Controllers\ReportController::class, 'exportLuaranToExcel'])->middleware('can:view_reports')->name('report.luaran.excel');
    Route::get('/report/luaran/single/{luaran}/pdf', [App\Http\Controllers\ReportController::class, 'exportSingleLuaranToPdf'])->middleware('can:view_reports')->name('report.luaran.single.pdf');
    Route::get('/report/luaran/single/{luaran}/excel', [App\Http\Controllers\ReportController::class, 'exportSingleLuaranToExcel'])->middleware('can:view_reports')->name('report.luaran.single.excel');
    Route::get('/report/rekonsiliasi/excel', [App\Http\Controllers\ReportController::class, 'exportRekonsiliasiToExcel'])->middleware('can:view_reports')->name('report.rekonsiliasi.excel');

    // Permission management (for admin) - will have manual permission checks in controller
    Route::get('/permissions', [PermissionController::class, 'index'])->middleware('can:view_permissions')->name('permissions.index');
    Route::get('/permissions/create', [PermissionController::class, 'create'])->middleware('can:create_permissions')->name('permissions.create');
    Route::post('/permissions', [PermissionController::class, 'store'])->middleware('can:create_permissions')->name('permissions.store');
    Route::get('/permissions/{permission}/edit', [PermissionController::class, 'edit'])->middleware('can:edit_permissions')->name('permissions.edit');
    Route::put('/permissions/{permission}', [PermissionController::class, 'update'])->middleware('can:edit_permissions')->name('permissions.update');
    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->middleware('can:delete_permissions')->name('permissions.destroy');
    Route::get('/roles/{role}/permissions', [PermissionController::class, 'manageRolePermissions'])
        ->middleware('can:view_permissions')->name('permissions.role-permissions');
    Route::put('/roles/{role}/permissions', [PermissionController::class, 'updateRolePermissions'])
        ->middleware('can:edit_permissions')->name('permissions.role-permissions.update');

    // Role management (for admin) - will have manual permission checks in controller
    Route::get('/roles', [RoleController::class, 'index'])->middleware('can:view_permissions')->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->middleware('can:create_permissions')->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('can:create_permissions')->name('roles.store');
    Route::get('/roles/{role}', [RoleController::class, 'show'])->middleware('can:view_permissions')->name('roles.show');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->middleware('can:edit_permissions')->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('can:edit_permissions')->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->middleware('can:delete_permissions')->name('roles.destroy');

    // User management (for admin) - will have manual permission checks in controller
    Route::get('/users', [UsersController::class, 'index'])->middleware('can:view_users')->name('users.index');
    Route::get('/users/create', [UsersController::class, 'create'])->middleware('can:create_users')->name('users.create');
    Route::post('/users', [UsersController::class, 'store'])->middleware('can:create_users')->name('users.store');
    Route::get('/users/{user}', [UsersController::class, 'show'])->middleware('can:view_users')->name('users.show');
    Route::get('/users/{user}/edit', [UsersController::class, 'edit'])->middleware('can:edit_users')->name('users.edit');
    Route::put('/users/{user}', [UsersController::class, 'update'])->middleware('can:edit_users')->name('users.update');
    Route::delete('/users/{user}', [UsersController::class, 'destroy'])->middleware('can:delete_users')->name('users.destroy');
    Route::patch('/users/{user}/toggle-status', [UsersController::class, 'toggleStatus'])
        ->middleware('can:edit_users')->name('users.toggle-status');
    Route::post('/users/{user}/update-roles', [UsersController::class, 'updateRoles'])
        ->middleware('can:edit_users')->name('users.update-roles');

    // Luaran planned routes
    Route::post('/luaran-planned/{proposalId}', [LuaranController::class, 'addPlanned'])
        ->middleware('can:manage_proposal_luaran')
        ->name('luaran.planned.add');
    Route::delete('/luaran-planned/{proposal}/{luaranPlanned}', [LuaranController::class, 'removePlanned'])
        ->middleware('can:manage_proposal_luaran')
        ->name('luaran.planned.remove');
});

require __DIR__.'/auth.php';