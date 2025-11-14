<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\Jurusan;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProdiController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        if (!auth()->user()->hasPermission('view_prodi')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $prodis = Prodi::with('jurusan')->orderBy('nama')->paginate(10);
        return view('master.prodi.index', compact('prodis'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        if (!auth()->user()->hasPermission('create_prodi')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $jurusans = Jurusan::orderBy('nama')->get();
        return view('master.prodi.create', compact('jurusans'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasPermission('create_prodi')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'jurusan_id' => 'required|exists:jurusan,id',
            'kode' => 'required|string|max:10|unique:prodi',
            'nama' => 'required|string|max:150',
            'jenjang' => 'required|in:D3,D4,S2,S3',
        ]);

        Prodi::create($request->only(['jurusan_id', 'kode', 'nama', 'jenjang']));

        return redirect()->route('prodi.index')->with('success', 'Program Studi berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Prodi $prodi): View
    {
        if (!auth()->user()->hasPermission('edit_prodi')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $jurusans = Jurusan::orderBy('nama')->get();
        return view('master.prodi.edit', compact('prodi', 'jurusans'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Prodi $prodi): RedirectResponse
    {
        if (!auth()->user()->hasPermission('edit_prodi')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'jurusan_id' => 'required|exists:jurusan,id',
            'kode' => 'required|string|max:10|unique:prodi,kode,' . $prodi->id,
            'nama' => 'required|string|max:150',
            'jenjang' => 'required|in:D3,D4,S2,S3',
        ]);

        $prodi->update($request->only(['jurusan_id', 'kode', 'nama', 'jenjang']));

        return redirect()->route('prodi.index')->with('success', 'Program Studi berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Prodi $prodi): RedirectResponse
    {
        if (!auth()->user()->hasPermission('delete_prodi')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        // Check if prodi is used by any users or proposals
        if ($prodi->users()->exists() || $prodi->proposals()->exists() || $prodi->skemaKuota()->exists()) {
            return redirect()->route('prodi.index')->with('error', 'Program Studi tidak dapat dihapus karena sedang digunakan.');
        }

        $prodi->delete();

        return redirect()->route('prodi.index')->with('success', 'Program Studi berhasil dihapus.');
    }
}
