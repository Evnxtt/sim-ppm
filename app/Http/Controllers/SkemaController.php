<?php

namespace App\Http\Controllers;

use App\Models\SkemaHibah;
use App\Models\Kegiatan;
use App\Models\KomponenRab;
use App\Models\SkemaKuota;
use App\Models\SkemaRabRule;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SkemaController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        if (!auth()->user()->hasPermission('view_skema')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $skemas = SkemaHibah::with('kegiatan')->orderBy('nama_skema')->paginate(10);
        return view('skema.index', compact('skemas'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        if (!auth()->user()->hasPermission('create_skema')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $kegiatans = Kegiatan::orderBy('nama')->get();
        $komponen_rabs = KomponenRab::orderBy('nama')->get();
        return view('skema.create', compact('kegiatans', 'komponen_rabs'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasPermission('create_skema')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'kegiatan_id' => 'required|exists:kegiatan,id',
            'nama_skema' => 'required|string|max:200',
            'jenis' => 'required|in:penelitian,pengabdian',
            'pagu_total' => 'required|numeric|min:0',
            'plafon_maks' => 'required|numeric|min:0',
            'min_anggota' => 'required|integer|min:1|max:10',
            'max_anggota' => 'required|integer|min:1|max:10',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $skema = SkemaHibah::create($request->only([
            'kegiatan_id', 'nama_skema', 'jenis', 'pagu_total', 
            'plafon_maks', 'min_anggota', 'max_anggota', 'status'
        ]));

        // Create rab rule if provided
        if ($request->has(['cap_total', 'cap_honor', 'cap_bahan', 'cap_perjalanan', 'cap_jasa', 'pct_honor_max', 'pct_perjalanan_max'])) {
            $data = [
                'skema_hibah_id' => $skema->id,
                'cap_total' => $request->cap_total,
                'cap_honor' => $request->cap_honor,
                'cap_bahan' => $request->cap_bahan,
                'cap_perjalanan' => $request->cap_perjalanan,
                'cap_jasa' => $request->cap_jasa,
                'pct_honor_max' => $request->pct_honor_max,
                'pct_perjalanan_max' => $request->pct_perjalanan_max,
            ];

            SkemaRabRule::create($data);
        }

        return redirect()->route('kegiatan.index')->with('success', 'Skema hibah berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(SkemaHibah $skema): View
    {
        if (!auth()->user()->hasPermission('view_skema')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $skema->load(['kegiatan', 'skemaKuota.prodi', 'skemaRabRule']);
        return view('skema.show', compact('skema'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SkemaHibah $skema): View
    {
        if (!auth()->user()->hasPermission('edit_skema')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $kegiatans = Kegiatan::orderBy('nama')->get();
        $komponen_rabs = KomponenRab::orderBy('nama')->get();
        $skema->load('skemaRabRule');
        return view('skema.edit', compact('skema', 'kegiatans', 'komponen_rabs'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SkemaHibah $skema): RedirectResponse
    {
        if (!auth()->user()->hasPermission('edit_skema')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $request->validate([
            'kegiatan_id' => 'required|exists:kegiatan,id',
            'nama_skema' => 'required|string|max:200',
            'jenis' => 'required|in:penelitian,pengabdian',
            'pagu_total' => 'required|numeric|min:0',
            'plafon_maks' => 'required|numeric|min:0',
            'min_anggota' => 'required|integer|min:1|max:10',
            'max_anggota' => 'required|integer|min:1|max:10',
            'status' => 'required|in:aktif,nonaktif',
        ]);

        $skema->update($request->only([
            'kegiatan_id', 'nama_skema', 'jenis', 'pagu_total',
            'plafon_maks', 'min_anggota', 'max_anggota', 'status'
        ]));

        // Update or create rab rule if provided
        if ($request->has(['cap_total', 'cap_honor', 'cap_bahan', 'cap_perjalanan', 'cap_jasa', 'pct_honor_max', 'pct_perjalanan_max'])) {
            $data = [
                'cap_total' => $request->cap_total,
                'cap_honor' => $request->cap_honor,
                'cap_bahan' => $request->cap_bahan,
                'cap_perjalanan' => $request->cap_perjalanan,
                'cap_jasa' => $request->cap_jasa,
                'pct_honor_max' => $request->pct_honor_max,
                'pct_perjalanan_max' => $request->pct_perjalanan_max,
            ];

            // Don't include timestamps in the data since the table doesn't have them
            $skema->skemaRabRule()->updateOrCreate(
                ['skema_hibah_id' => $skema->id],
                $data
            );
        }

        return redirect()->route('kegiatan.index')->with('success', 'Skema hibah berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SkemaHibah $skema): RedirectResponse
    {
        if (!auth()->user()->hasPermission('delete_skema')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        // Check if skema has associated proposals
        if ($skema->proposals()->exists()) {
            return redirect()->route('kegiatan.index')->with('error', 'Skema tidak dapat dihapus karena memiliki proposal terkait.');
        }

        $skema->delete();

        return redirect()->route('kegiatan.index')->with('success', 'Skema hibah berhasil dihapus.');
    }

    /**
     * Show the form for managing kuota for the specified skema.
     */
    public function kuota(SkemaHibah $skema): View
    {
        if (!auth()->user()->hasPermission('view_skema_kuota')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $skema->load(['kegiatan', 'skemaKuota.prodi']);
        return view('skema.kuota', compact('skema'));
    }
}
