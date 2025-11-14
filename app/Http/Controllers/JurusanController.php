<?php

namespace App\Http\Controllers;

use App\Models\Jurusan;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JurusanController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        if (!auth()->user()->hasPermission('view_jurusan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $jurusans = Jurusan::orderBy('nama')->paginate(10);
        return view('master.jurusan.index', compact('jurusans'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        if (!auth()->user()->hasPermission('create_jurusan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return view('master.jurusan.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasPermission('create_jurusan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'kode' => 'required|string|max:10|unique:jurusan',
            'nama' => 'required|string|max:100',
        ]);

        Jurusan::create($request->only(['kode', 'nama']));

        return redirect()->route('jurusan.index')->with('success', 'Jurusan berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Jurusan $jurusan): View
    {
        if (!auth()->user()->hasPermission('edit_jurusan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return view('master.jurusan.edit', compact('jurusan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Jurusan $jurusan): RedirectResponse
    {
        if (!auth()->user()->hasPermission('edit_jurusan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'kode' => 'required|string|max:10|unique:jurusan,kode,' . $jurusan->id,
            'nama' => 'required|string|max:100',
        ]);

        $jurusan->update($request->only(['kode', 'nama']));

        return redirect()->route('jurusan.index')->with('success', 'Jurusan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Jurusan $jurusan): RedirectResponse
    {
        if (!auth()->user()->hasPermission('delete_jurusan')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        // Check if jurusan is used by any prodi or user
        if ($jurusan->prodi()->exists() || $jurusan->users()->exists()) {
            return redirect()->route('jurusan.index')->with('error', 'Jurusan tidak dapat dihapus karena sedang digunakan.');
        }

        $jurusan->delete();

        return redirect()->route('jurusan.index')->with('success', 'Jurusan berhasil dihapus.');
    }
}
