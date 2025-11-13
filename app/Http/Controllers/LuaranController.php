<?php

namespace App\Http\Controllers;

use App\Models\Luaran;
use App\Models\LuaranProposal;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LuaranController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $luarans = Luaran::with(['proposal.dosenKetua', 'proposal.skemaHibah'])->orderBy('created_at', 'desc')->paginate(10);

        // Filter based on user role
        if (!auth()->user()->hasAnyRole('admin', 'manajer_skema', 'pimpinan')) {
            $luarans = Luaran::whereHas('proposal', function($q) {
                $q->where('dosen_ketua_id', auth()->id());
            })->with(['proposal.dosenKetua', 'proposal.skemaHibah'])->orderBy('created_at', 'desc')->paginate(10);
        }

        return view('luaran.index', compact('luarans'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        // Get all proposals accessible to the user
        $proposals = $this->getAccessibleProposals();
        $proposal = null;
        
        return view('luaran.create', compact('proposal', 'proposals'));
    }

    /**
     * Show the form for creating a new resource with specific proposal.
     */
    public function createWithProposal($proposalId): View
    {
        $proposal = Proposal::with(['dosenKetua', 'skemaHibah'])->findOrFail($proposalId);
        $proposals = $this->getAccessibleProposals();
        
        return view('luaran.create', compact('proposal', 'proposals'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'proposal_id' => 'required|exists:proposal,id',
            'jenis' => 'required|in:artikel_jurnal,prosiding,hki,paten,produk,prototipe,buku,modul,hak_cipta,model,teknologi_tepat_guna,lainnya',
            'judul' => 'required|string|max:255',
            'tahun' => 'nullable|integer|min:1900|max:2100',
            'url' => 'nullable|url',
            'no_dokumen' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
        ]);

        $luaran = Luaran::create([
            'proposal_id' => $request->proposal_id,
            'jenis' => $request->jenis,
            'judul' => $request->judul,
            'tahun' => $request->tahun,
            'url' => $request->url,
            'no_dokumen' => $request->no_dokumen,
            'keterangan' => $request->keterangan,
            'status_verifikasi' => 'draft', // Menyesuaikan dengan sistem lama
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('luaran.index')->with('success', 'Luaran berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Luaran $luaran): View
    {
        $this->authorizeLuaranAccess($luaran);
        $luaran->load(['proposal.dosenKetua', 'proposal.skemaHibah']);
        return view('luaran.show', compact('luaran'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Luaran $luaran): View
    {
        $this->authorizeLuaranAccess($luaran);
        $luaran->load(['proposal.dosenKetua', 'proposal.skemaHibah']);
        return view('luaran.edit', compact('luaran'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Luaran $luaran): RedirectResponse
    {
        $this->authorizeLuaranAccess($luaran);

        $request->validate([
            'jenis' => 'required|in:artikel_jurnal,prosiding,hki,paten,produk,prototipe,buku,modul,hak_cipta,model,teknologi_tepat_guna,lainnya',
            'judul' => 'required|string|max:255',
            'tahun' => 'nullable|integer|min:1900|max:2100',
            'url' => 'nullable|url',
            'no_dokumen' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
        ]);

        $luaran->update([
            'jenis' => $request->jenis,
            'judul' => $request->judul,
            'tahun' => $request->tahun,
            'url' => $request->url,
            'no_dokumen' => $request->no_dokumen,
            'keterangan' => $request->keterangan,
        ]);

        return redirect()->route('luaran.show', $luaran)->with('success', 'Luaran berhasil diperbarui.');
    }
    
    /**
     * Submit luaran for verification
     */
    public function submit(Luaran $luaran): RedirectResponse
    {
        $this->authorizeLuaranAccess($luaran);
        
        // Only allow submitting if status is draft or invalid
        if (!in_array($luaran->status_verifikasi, ['draft', 'invalid'])) {
            return redirect()->back()->with('error', 'Luaran tidak dapat diajukan untuk verifikasi.');
        }

        $luaran->update([
            'status_verifikasi' => 'diajukan',
        ]);

        return redirect()->back()->with('success', 'Luaran berhasil diajukan untuk verifikasi.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Luaran $luaran): RedirectResponse
    {
        $this->authorizeLuaranAccess($luaran);

        $luaran->delete();

        return redirect()->route('luaran.index')->with('success', 'Luaran berhasil dihapus.');
    }

    /**
     * Verify luaran
     */
    public function verify(Request $request, Luaran $luaran): RedirectResponse
    {
        $user = auth()->user();
        if (!$user->hasAnyRole('admin', 'manajer_skema', 'verifikator')) {
            abort(403);
        }

        $request->validate([
            'status_verifikasi' => 'required|in:valid,invalid',
            'keterangan' => 'nullable|string',
        ]);

        $luaran->update([
            'status_verifikasi' => $request->status_verifikasi,
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
            'keterangan' => $request->keterangan,
        ]);

        $statusLabel = $request->status_verifikasi === 'valid' ? 'divalidasi' : 'ditolak';
        return redirect()->back()->with('success', "Luaran berhasil {$statusLabel}.");
    }

    /**
     * Add planned output to proposal
     */
    public function addPlanned(Request $request, $proposalId): RedirectResponse
    {
        $proposal = Proposal::findOrFail($proposalId);
        $this->authorizeProposalAccess($proposal);

        $request->validate([
            'kanal' => 'required|in:jurnal,prosiding,paten,hak_cipta,buku,produk,ttg',
            'judul' => 'required|string|max:300',
            'level_mutu' => 'nullable|string|max:50',
            'link_bukti' => 'nullable|url',
            'tanggal' => 'nullable|date',
        ]);

        LuaranProposal::create([
            'proposal_id' => $proposalId,
            'kanal' => $request->kanal,
            'judul' => $request->judul,
            'level_mutu' => $request->level_mutu,
            'link_bukti' => $request->link_bukti,
            'tanggal' => $request->tanggal,
        ]);

        return redirect()->back()->with('success', 'Output rencana berhasil ditambahkan.');
    }

    /**
     * Remove planned output from proposal
     */
    public function removePlanned(Proposal $proposal, LuaranProposal $luaranPlanned): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);

        if ($luaranPlanned->proposal_id !== $proposal->id) {
            abort(403, 'Unauthorized access.');
        }

        $luaranPlanned->delete();
        return redirect()->back()->with('success', 'Output rencana berhasil dihapus.');
    }

    /**
     * Authorize access to luaran based on user role and ownership
     */
    private function authorizeLuaranAccess(Luaran $luaran): void
    {
        $user = auth()->user();

        if (!$user->hasAnyRole('admin', 'manajer_skema') &&
            $luaran->proposal->dosen_ketua_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke luaran ini.');
        }
    }

    /**
     * Get proposals accessible by the user
     */
    private function getAccessibleProposals()
    {
        $user = auth()->user();
        
        if ($user->hasAnyRole('admin', 'manajer_skema', 'verifikator', 'pimpinan')) {
            return Proposal::whereIn('status', ['dikontrak', 'berjalan', 'monev'])
                ->whereDoesntHave('kontrak', function($query) {
                    $query->where('status', 'selesai');
                })
                ->orderBy('id', 'desc')
                ->get();
        } else {
            return Proposal::where('dosen_ketua_id', $user->id)
                ->whereIn('status', ['dikontrak', 'berjalan', 'monev'])
                ->whereDoesntHave('kontrak', function($query) {
                    $query->where('status', 'selesai');
                })
                ->orderBy('id', 'desc')
                ->get();
        }
    }

    /**
     * Authorize access to proposal based on user role and ownership
     */
    private function authorizeProposalAccess(Proposal $proposal): void
    {
        $user = auth()->user();

        if (!$user->hasAnyRole('admin', 'manajer_skema') &&
            $proposal->dosen_ketua_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke proposal ini.');
        }
    }
}