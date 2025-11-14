<?php

namespace App\Http\Controllers;

use App\Models\Kegiatan;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KegiatanController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        if (!auth()->user()->hasPermission('view_kegiatan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $kegiatans = Kegiatan::orderBy('tahun_anggaran', 'desc')->orderBy('nama')->paginate(10);
        $skemas = \App\Models\SkemaHibah::with(['kegiatan'])->orderBy('nama_skema')->get();
        return view('kegiatan.index', compact('kegiatans', 'skemas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        if (!auth()->user()->hasPermission('create_kegiatan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return view('kegiatan.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasPermission('create_kegiatan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'nama' => 'required|string|max:200',
            'tahun_anggaran' => 'required|integer|min:1900|max:2100',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'required|in:draft,dibuka,ditutup,arsip',
        ]);

        Kegiatan::create($request->only(['nama', 'tahun_anggaran', 'tanggal_mulai', 'tanggal_selesai', 'status']));

        return redirect()->route('kegiatan.index')->with('success', 'Kegiatan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Kegiatan $kegiatan): View
    {
        if (!auth()->user()->hasPermission('edit_kegiatan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return view('kegiatan.edit', compact('kegiatan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Kegiatan $kegiatan): RedirectResponse
    {
        if (!auth()->user()->hasPermission('edit_kegiatan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'nama' => 'required|string|max:200',
            'tahun_anggaran' => 'required|integer|min:1900|max:2100',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'status' => 'required|in:draft,dibuka,ditutup,arsip',
        ]);

        $kegiatan->update($request->only(['nama', 'tahun_anggaran', 'tanggal_mulai', 'tanggal_selesai', 'status']));

        return redirect()->route('kegiatan.index')->with('success', 'Kegiatan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Kegiatan $kegiatan): RedirectResponse
    {
        if (!auth()->user()->hasPermission('delete_kegiatan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        // Check if kegiatan has associated skema_hibah
        if ($kegiatan->skemaHibah()->exists()) {
            return redirect()->route('kegiatan.index')->with('error', 'Kegiatan tidak dapat dihapus karena memiliki skema hibah terkait.');
        }

        $kegiatan->delete();

        return redirect()->route('kegiatan.index')->with('success', 'Kegiatan berhasil dihapus.');
    }
}
