<?php

namespace App\Http\Controllers;

use App\Models\Spj;
use App\Models\SpjItem;
use App\Models\Kontrak;
use App\Models\KontrakTermin;
use App\Models\RabProposal;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SpjController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $spjs = Spj::with(['proposal.dosenKetua', 'proposal.skemaHibah'])->orderBy('created_at', 'desc')->paginate(10);
        
        // Filter based on user role
        if (!auth()->user()->hasAnyRole('admin', 'keuangan')) {
            $spjs = Spj::whereHas('proposal', function($q) {
                $q->where('dosen_ketua_id', auth()->id());
            })->with(['proposal.dosenKetua', 'proposal.skemaHibah'])->orderBy('created_at', 'desc')->paginate(10);
        }
        
        return view('spj.index', compact('spjs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        // Get all contracts that belong to proposals the user has access to
        $kontraks = $this->getAccessibleKontraks();
        return view('spj.create', compact('kontraks'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'kontrak_id' => 'required|exists:kontrak,id',
            'termin_id' => 'nullable|exists:kontrak_termin,id',
        ]);

        // Pastikan kontrak ada dan ambil proposal_id terkait
        $kontrak = Kontrak::find($request->kontrak_id);
        if (!$kontrak) {
            return redirect()->back()->withErrors(['kontrak_id' => 'Kontrak tidak ditemukan.']);
        }

        // Validasi bahwa termin_id sesuai dengan kontrak_id jika disediakan
        if ($request->termin_id) {
            $termin = KontrakTermin::find($request->termin_id);
            if (!$termin || $termin->kontrak_id != $request->kontrak_id) {
                return redirect()->back()->withErrors(['termin_id' => 'Termin tidak sesuai dengan kontrak yang dipilih.']);
            }
        }

        // Create SPJ header
        $spj = Spj::create([
            'proposal_id' => $kontrak->proposal_id,
            'kontrak_id' => $request->kontrak_id,
            'termin_id' => $request->termin_id,
            'status_verifikasi' => 'draft',
        ]);

        return redirect()->route('spj.index')->with('success', 'SPJ berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Spj $spj): View
    {
        $this->authorizeSpjAccess($spj);
        
        $spj->load(['proposal.dosenKetua', 'proposal.skemaHibah', 'spjItem', 'kontrak', 'termin']);
        return view('spj.show', compact('spj'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Spj $spj): View
    {
        $this->authorizeSpjAccess($spj);
        
        $spj->load(['proposal.dosenKetua', 'kontrak.termin']);
        $kontraks = $this->getAccessibleKontraks();
        return view('spj.edit', compact('spj', 'kontraks'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Spj $spj): RedirectResponse
    {
        $this->authorizeSpjAccess($spj);
        
        $request->validate([
            'kontrak_id' => 'required|exists:kontrak,id',
            'termin_id' => 'nullable|exists:kontrak_termin,id',
        ]);

        // Pastikan kontrak ada dan ambil proposal_id terkait
        $kontrak = Kontrak::find($request->kontrak_id);
        if (!$kontrak) {
            return redirect()->back()->withErrors(['kontrak_id' => 'Kontrak tidak ditemukan.']);
        }

        // Validasi bahwa termin_id sesuai dengan kontrak_id jika disediakan
        if ($request->termin_id) {
            $termin = KontrakTermin::find($request->termin_id);
            if (!$termin || $termin->kontrak_id != $request->kontrak_id) {
                return redirect()->back()->withErrors(['termin_id' => 'Termin tidak sesuai dengan kontrak yang dipilih.']);
            }
        }

        $spj->update([
            'proposal_id' => $kontrak->proposal_id,
            'kontrak_id' => $request->kontrak_id,
            'termin_id' => $request->termin_id,
        ]);

        return redirect()->route('spj.show', $spj)->with('success', 'SPJ berhasil diperbarui.');
    }

    /**
     * Submit SPJ for verification
     */
    public function submit(Spj $spj): RedirectResponse
    {
        $this->authorizeSpjAccess($spj);
        
        if ($spj->status_verifikasi !== 'draft') {
            return redirect()->back()->with('error', 'SPJ tidak dalam status draft.');
        }

        $spj->update(['status_verifikasi' => 'submitted']);

        return redirect()->route('spj.index')->with('success', 'SPJ berhasil diajukan untuk verifikasi.');
    }

    /**
     * Verify SPJ
     */
    public function validasi(Request $request, Spj $spj): RedirectResponse
    {
        $user = auth()->user();
        if (!$user->hasAnyRole('admin', 'keuangan')) {
            abort(403);
        }
        
        $request->validate([
            'status_verifikasi' => 'required|in:verified,rejected',
            'catatan' => 'nullable|string',
        ]);

        $spj->update([
            'status_verifikasi' => $request->status_verifikasi,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'catatan' => $request->catatan,
        ]);

        $statusLabel = $request->status_verifikasi === 'verified' ? 'divalidasi' : 'ditolak';
        return redirect()->route('spj.index')->with('success', "SPJ berhasil {$statusLabel}.");
    }

    /**
     * Authorize access to SPJ based on user role and ownership
     */
    private function authorizeSpjAccess(Spj $spj): void
    {
        $user = auth()->user();
        
        if (!$user->hasAnyRole('admin', 'keuangan') && 
            $spj->proposal->dosen_ketua_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke SPJ ini.');
        }
    }

    /**
     * Get termin by kontrak
     */
    public function getTerminByKontrak(Kontrak $kontrak)
    {
        $this->authorizeKontrakAccess($kontrak);
        
        $termins = $kontrak->termin()->orderBy('termin_no')->get();
        
        return response()->json($termins);
    }

    /**
     * Show SPJ items
     */
    public function showItems(Spj $spj): View
    {
        $this->authorizeSpjAccess($spj);
        
        $spj->load(['spjItem', 'kontrak']);
        return view('spj.items', compact('spj'));
    }

    /**
     * Add item to SPJ
     */
    public function addItem(Request $request, Spj $spj): RedirectResponse
    {
        $this->authorizeSpjAccess($spj);

        $request->validate([
            'uraian' => 'required|string',
            'qty' => 'required|numeric|min:0.01',
            'harga_satuan' => 'required|numeric|min:0',
            'bukti_uri' => 'nullable|string',
            'tanggal' => 'required|date',
        ]);

        // Calculate total
        $total = $request->qty * $request->harga_satuan;

        // Create SPJ item
        $spjItem = SpjItem::create([
            'spj_id' => $spj->id,
            'uraian' => $request->uraian,
            'qty' => $request->qty,
            'harga_satuan' => $request->harga_satuan,
            'total' => $total,
            'bukti_uri' => $request->bukti_uri,
        ]);

        // Update created_at to the specified date
        $spjItem->created_at = $request->tanggal;
        $spjItem->save();

        // Update total realisasi SPJ
        $totalRealisasi = $spj->spjItem()->sum('total');
        $spj->update(['total_realisasi' => $totalRealisasi]);

        return redirect()->back()->with('success', 'Item SPJ berhasil ditambahkan.');
    }

    /**
     * Delete SPJ item
     */
    public function deleteItem(SpjItem $spjItem): RedirectResponse
    {
        $spj = $spjItem->spj;
        $this->authorizeSpjAccess($spj);
        
        $spjItem->delete();

        // Update total realisasi SPJ
        $totalRealisasi = $spj->spjItem()->sum('total');
        $spj->update(['total_realisasi' => $totalRealisasi]);

        return redirect()->back()->with('success', 'Item SPJ berhasil dihapus.');
    }

    /**
     * Get contracts accessible by the user
     */
    private function getAccessibleKontraks()
    {
        $kontraks = Kontrak::with(['proposal.dosenKetua', 'proposal.skemaHibah'])
            ->whereHas('proposal', function($query) {
                $user = auth()->user();
                // Allow access if user is admin/finance or if user is the proposal owner
                if (!$user->hasAnyRole('admin', 'keuangan')) {
                    $query->where('dosen_ketua_id', $user->id);
                }
            })
            ->get();
        return $kontraks;
    }

    /**
     * Authorize access to Kontrak based on user role and ownership
     */
    private function authorizeKontrakAccess(Kontrak $kontrak): void
    {
        $user = auth()->user();

        if (!$user->hasAnyRole('admin', 'keuangan') &&
            $kontrak->proposal->dosen_ketua_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke kontrak ini.');
        }
    }
}
