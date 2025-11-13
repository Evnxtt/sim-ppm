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
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Master data routes
    Route::resource('jurusan', JurusanController::class)->middleware('role:admin,manajer_skema,verifikator');
    Route::resource('prodi', ProdiController::class)->middleware('role:admin,manajer_skema,verifikator');
    Route::resource('kegiatan', KegiatanController::class)->middleware('role:admin,manajer_skema');
    Route::resource('skema', SkemaController::class)->middleware('role:admin,manajer_skema');

    // Skema specific route for kuota
    Route::get('/skema/{skema}/kuota', [SkemaController::class, 'kuota'])
        ->name('skema.kuota')
        ->middleware('role:admin,manajer_skema');

    // Proposal routes
    Route::resource('proposal', ProposalController::class);

    // Proposal specific steps
    Route::get('/proposal/{proposal}/members', [ProposalController::class, 'members'])
        ->name('proposal.members');
    Route::post('/proposal/{proposal}/members', [ProposalController::class, 'addMember'])
        ->name('proposal.members.add');
    Route::delete('/proposal/{proposal}/members/{anggota}', [ProposalController::class, 'removeMember'])
        ->name('proposal.members.remove');
    Route::put('/proposal/{proposal}/members/{anggota}/update', [ProposalController::class, 'updateMember'])
        ->name('proposal.members.update');

    Route::get('/proposal/{proposal}/mitra', [ProposalController::class, 'mitra'])
        ->name('proposal.mitra');
    Route::post('/proposal/{proposal}/mitra', [ProposalController::class, 'addMitra'])
        ->name('proposal.mitra.add');
    Route::delete('/proposal/{proposal}/mitra/{mitra}', [ProposalController::class, 'removeMitra'])
        ->name('proposal.mitra.remove');

    Route::get('/proposal/{proposal}/rab', [ProposalController::class, 'rab'])
        ->name('proposal.rab');
    Route::post('/proposal/{proposal}/rab', [ProposalController::class, 'addRabItem'])
        ->name('proposal.rab.add');
    Route::delete('/proposal/{proposal}/rab/{rabItem}', [ProposalController::class, 'removeRabItem'])
        ->name('proposal.rab.remove');

    Route::get('/proposal/{proposal}/output-planned', [ProposalController::class, 'outputPlanned'])
        ->name('proposal.output_planned');

    Route::post('/proposal/{proposal}/submit', [ProposalController::class, 'submit'])
        ->name('proposal.submit');

    // Seleksi (Review & Selection) routes
    // Administrative verification
    Route::get('/seleksi/adm-verifikasi', [SeleksiController::class, 'admVerifikasi'])
        ->name('seleksi.adm_verifikasi');
    Route::post('/seleksi/adm-verifikasi/{proposal}', [SeleksiController::class, 'admDo'])
        ->name('seleksi.adm_do');

    // Reviewer assignment
    Route::get('/seleksi/rev-penugasan', [SeleksiController::class, 'revPenugasan'])
        ->name('seleksi.rev_penugasan');
    Route::post('/seleksi/rev-penugasan/{proposal}', [SeleksiController::class, 'revAssign'])
        ->name('seleksi.rev_assign');

    // Review process
    Route::get('/seleksi/rev-daftar', [SeleksiController::class, 'revDaftar'])
        ->name('seleksi.rev_daftar');
    Route::match(['get', 'post'], '/seleksi/rev-nilai/{penugasan}', [SeleksiController::class, 'revNilai'])
        ->name('seleksi.rev_nilai');

    // Pleno decision
    Route::get('/seleksi/pleno', [SeleksiController::class, 'plenoIndex'])
        ->name('seleksi.pleno_index');
    Route::post('/seleksi/pleno/{proposal}', [SeleksiController::class, 'plenoFinal'])
        ->name('seleksi.pleno_final');

    // Kontrak routes
    Route::resource('kontrak', KontrakController::class)->middleware('role:admin,manajer_skema,keuangan');

    // Update termin
    Route::put('/kontrak/{kontrak}/termin/{termin}', [KontrakController::class, 'updateTermin'])
        ->name('kontrak.termin.update');

    // Kontrak termin disbursement
    Route::post('/kontrak/{kontrak}/termin/{termin}/cair', [KontrakController::class, 'terminCair'])
        ->name('kontrak.termin_cair');
    Route::put('/kontrak/{kontrak}/finish', [KontrakController::class, 'finish'])
        ->name('kontrak.finish');

    // SPJ routes
    Route::resource('spj', SpjController::class);

    Route::get('/spj/create/{proposalId}', [SpjController::class, 'create'])
        ->name('spj.create.with_proposal');
    Route::post('/spj/{spj}/submit', [SpjController::class, 'submit'])
        ->name('spj.submit');
    Route::post('/spj/{spj}/validasi', [SpjController::class, 'validasi'])
        ->name('spj.validasi');
    
    // API route for getting termin by kontrak
    Route::get('/api/kontrak/{kontrak}/termin', [SpjController::class, 'getTerminByKontrak'])
        ->name('api.kontrak.termin');
    
    // SPJ item routes
    Route::get('/spj/{spj}/items', [SpjController::class, 'showItems'])
        ->name('spj.items.index');
    Route::post('/spj/{spj}/items', [SpjController::class, 'addItem'])
        ->name('spj.items.add');
    Route::delete('/spj/items/{spjItem}', [SpjController::class, 'deleteItem'])
        ->name('spj.items.delete');

    // Monev routes
    Route::get('/monev', [MonevController::class, 'index'])->name('monev.index');

    Route::get('/monev/{proposal}/logbook', [MonevController::class, 'logbook'])
        ->name('monev.logbook');
    Route::post('/monev/{proposal}/logbook', [MonevController::class, 'addLogbook'])
        ->name('monev.logbook.add');
    Route::put('/monev/logbook/{logbook}', [MonevController::class, 'updateLogbook'])
        ->name('monev.logbook.update');
    Route::delete('/monev/logbook/{logbook}', [MonevController::class, 'deleteLogbook'])
        ->name('monev.logbook.delete');

    Route::get('/monev/{proposal}/laporan', [MonevController::class, 'laporan'])
        ->name('monev.laporan');
    Route::post('/monev/{proposal}/laporan', [MonevController::class, 'addLaporan'])
        ->name('monev.laporan.add');

    // Luaran routes
    Route::resource('luaran', LuaranController::class);

    Route::get('/luaran/create/{proposalId}', [LuaranController::class, 'createWithProposal'])
        ->name('luaran.create.with_proposal');
    Route::post('/luaran/{luaran}/verify', [LuaranController::class, 'verify'])
        ->name('luaran.verify');
    Route::post('/luaran/{luaran}/submit', [LuaranController::class, 'submit'])
        ->name('luaran.submit');
    Route::post('/luaran-planned/{proposalId}', [LuaranController::class, 'addPlanned'])
        ->name('luaran.planned.add');

    // Report routes
    Route::get('/report', function () {
        if (!auth()->user()->hasAnyRole('admin', 'pimpinan')) {
            abort(403, 'Akses ditolak.');
        }
        return view('report.index');
    })->name('report.index');

    // Permission management (for admin) - will have manual permission checks in controller
    Route::get('/permissions', [PermissionController::class, 'index'])->middleware('role:admin')->name('permissions.index');
    Route::get('/permissions/create', [PermissionController::class, 'create'])->middleware('role:admin')->name('permissions.create');
    Route::post('/permissions', [PermissionController::class, 'store'])->middleware('role:admin')->name('permissions.store');
    Route::get('/permissions/{permission}/edit', [PermissionController::class, 'edit'])->middleware('role:admin')->name('permissions.edit');
    Route::put('/permissions/{permission}', [PermissionController::class, 'update'])->middleware('role:admin')->name('permissions.update');
    Route::delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->middleware('role:admin')->name('permissions.destroy');
    Route::get('/roles/{role}/permissions', [PermissionController::class, 'manageRolePermissions'])
        ->middleware('role:admin')->name('permissions.role-permissions');
    Route::put('/roles/{role}/permissions', [PermissionController::class, 'updateRolePermissions'])
        ->middleware('role:admin')->name('permissions.role-permissions.update');

    // Role management (for admin) - will have manual permission checks in controller
    Route::resource('roles', RoleController::class)->middleware('role:admin');

    // User management (for admin) - will have manual permission checks in controller
    Route::resource('users', UsersController::class)->middleware('role:admin');
    Route::patch('/users/{user}/toggle-status', [UsersController::class, 'toggleStatus'])
        ->middleware('role:admin')->name('users.toggle-status');
    Route::post('/users/{user}/update-roles', [UsersController::class, 'updateRoles'])
        ->middleware('role:admin')->name('users.update-roles');

    // Luaran planned routes
    Route::post('/luaran-planned/{proposalId}', [LuaranController::class, 'addPlanned'])
        ->name('luaran.planned.add');
    Route::delete('/luaran-planned/{proposal}/{luaranPlanned}', [LuaranController::class, 'removePlanned'])
        ->name('luaran.planned.remove');
});

require __DIR__.'/auth.php';