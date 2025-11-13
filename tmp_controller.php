<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\User;
use App\Models\SkemaHibah;
use App\Models\Prodi;
use App\Models\Mitra;
use App\Models\RabProposal;
use App\Models\KomponenRab;
use App\Models\ProposalAnggota;
use App\Models\ProposalMitra;
use App\Models\LuaranProposal;
use App\Models\ProposalStatusLog;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProposalController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $query = Proposal::with(['dosenKetua', 'skemaHibah', 'prodi'])->orderBy('id', 'desc');
        
        // Filter based on user role
        if (!auth()->user()->hasAnyRole('admin', 'manajer_skema', 'verifikator', 'pimpinan')) {
            $query->where('dosen_ketua_id', auth()->id());
        }
        
        $proposals = $query->paginate(10);
        return view('proposal.index', compact('proposals'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $skemas = SkemaHibah::where('status', 'aktif')->get();
        $prodis = Prodi::orderBy('nama')->get();
        return view('proposal.create', compact('skemas', 'prodis'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'skema_hibah_id' => 'required|exists:skema_hibah,id',
            'judul' => 'required|string|max:300',
            'ringkasan' => 'required|string',
            'bidang' => 'nullable|string|max:150',
            'kata_kunci' => 'nullable|string|max:255',
        ]);

        $proposal = Proposal::create([
            'kode' => $this->generateProposalCode(),
            'skema_hibah_id' => $request->skema_hibah_id,
            'dosen_ketua_id' => auth()->id(),
            'judul' => $request->judul,
            'ringkasan' => $request->ringkasan,
            'bidang' => $request->bidang,
            'kata_kunci' => $request->kata_kunci,
            'tgl_usul' => now()->format('Y-m-d'),
            'prodi_id' => auth()->user()->prodi_id, // Assuming prodi from user
        ]);

        return redirect()->route('proposal.members', $proposal)->with('success', 'Proposal berhasil dibuat. Silakan lengkapi data anggota.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $skemas = SkemaHibah::where('status', 'aktif')->get();
        $prodis = Prodi::orderBy('nama')->get();
        return view('proposal.edit', compact('proposal', 'skemas', 'prodis'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        $request->validate([
            'skema_hibah_id' => 'required|exists:skema_hibah,id',
            'judul' => 'required|string|max:300',
            'ringkasan' => 'required|string',
            'bidang' => 'nullable|string|max:150',
            'kata_kunci' => 'nullable|string|max:255',
        ]);

        $proposal->update([
            'skema_hibah_id' => $request->skema_hibah_id,
            'judul' => $request->judul,
            'ringkasan' => $request->ringkasan,
            'bidang' => $request->bidang,
            'kata_kunci' => $request->kata_kunci,
        ]);

        return redirect()->route('proposal.members', $proposal)->with('success', 'Proposal berhasil diperbarui.');
    }

    /**
     * Show step 2: members management
     */
    public function members(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $dosenOptions = User::whereHas('roles', function ($query) {
            $query->where('name', 'dosen');
        })->where('id', '!=', auth()->id())->get();
        $proposal->load(['anggota.user']);
        return view('proposal.members', compact('proposal', 'dosenOptions'));
    }

    /**
     * Add member to proposal
     */
    public function addMember(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'peran' => 'required|in:anggota_dosen,mahasiswa,mitra',
            'kontribusi_persen' => 'required|numeric|min:0|max:100',
        ]);

        // Check if user is already added to the proposal
        $existing = $proposal->anggota()->where('user_id', $request->user_id)->first();
        if ($existing) {
            return redirect()->back()->with('error', 'User sudah ditambahkan sebagai anggota proposal ini.');
        }

        // Check max members limit based on skema
        $skema = $proposal->skemaHibah;
        if ($proposal->anggota()->count() >= $skema->max_anggota) {
            return redirect()->back()->with('error', 'Jumlah anggota sudah mencapai batas maksimum skema (' . $skema->max_anggota . ').');
        }

        ProposalAnggota::create([
            'proposal_id' => $proposal->id,
            'user_id' => $request->user_id,
            'peran' => $request->peran,
            'kontribusi_persen' => $request->kontribusi_persen,
            'pbl_tefa_flag' => $request->pbl_tefa_flag ?? 0,
        ]);

        return redirect()->back()->with('success', 'Anggota berhasil ditambahkan.');
    }

    /**
     * Remove member from proposal
     */
    public function removeMember(Proposal $proposal, ProposalAnggota $anggota): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        if ($anggota->proposal_id !== $proposal->id) {
            abort(403, 'Unauthorized access.');
        }

        $anggota->delete();
        return redirect()->back()->with('success', 'Anggota berhasil dihapus.');
    }

    /**
     * Show step 3: mitra management
     */
    public function mitra(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $mitras = Mitra::orderBy('nama')->get();
        $proposal->load(['mitra.mitra']);
        return view('proposal.mitra', compact('proposal', 'mitras'));
    }

    /**
     * Add mitra to proposal
     */
    public function addMitra(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        $request->validate([
            'mitra_id' => 'required|exists:mitra,id',
            'bentuk_kerjasama' => 'nullable|string|max:200',
        ]);

        // Check if mitra is already added to the proposal
        $existing = $proposal->mitra()->where('mitra_id', $request->mitra_id)->first();
        if ($existing) {
            return redirect()->back()->with('error', 'Mitra sudah ditambahkan ke proposal ini.');
        }

        ProposalMitra::create([
            'proposal_id' => $proposal->id,
            'mitra_id' => $request->mitra_id,
            'bentuk_kerjasama' => $request->bentuk_kerjasama,
        ]);

        return redirect()->back()->with('success', 'Mitra berhasil ditambahkan.');
    }

    /**
     * Remove mitra from proposal
     */
    public function removeMitra(Proposal $proposal, ProposalMitra $mitra): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        if ($mitra->proposal_id !== $proposal->id) {
            abort(403, 'Unauthorized access.');
        }

        $mitra->delete();
        return redirect()->back()->with('success', 'Mitra berhasil dihapus.');
    }

    /**
     * Show step 4: RAB management
     */
    public function rab(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $komponenRabs = KomponenRab::orderBy('nama')->get();
        $proposal->load(['rabItems', 'rabItems.komponenRab']);
        return view('proposal.rab', compact('proposal', 'komponenRabs'));
    }

    /**
     * Add RAB item to proposal
     */
    public function addRabItem(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        $request->validate([
            'komponen_rab_id' => 'required|exists:komponen_rab,id',
            'uraian' => 'required|string|max:255',
            'qty' => 'required|numeric|min:0.01',
            'harga_satuan' => 'required|numeric|min:0',
        ]);

        $subtotal = $request->qty * $request->harga_satuan;
        
        // Check if total doesn't exceed plafon
        $currentTotal = $proposal->rabItems()->sum('subtotal') + $subtotal;
        if ($proposal->skemaHibah->plafon_maks > 0 && $currentTotal > $proposal->skemaHibah->plafon_maks) {
            return redirect()->back()->with('error', 'Total RAB melebihi plafon skema (' . number_format($proposal->skemaHibah->plafon_maks, 0, ',', '.') . ').');
        }

        RabProposal::create([
            'proposal_id' => $proposal->id,
            'komponen_rab_id' => $request->komponen_rab_id,
            'uraian' => $request->uraian,
            'qty' => $request->qty,
            'harga_satuan' => $request->harga_satuan,
            'subtotal' => $subtotal,
        ]);

        // Update proposal total
        $proposal->update(['total_usulan' => $proposal->rabItems()->sum('subtotal')]);

        return redirect()->back()->with('success', 'Item RAB berhasil ditambahkan.');
    }

    /**
     * Remove RAB item from proposal
     */
    public function removeRabItem(Proposal $proposal, RabProposal $rabItem): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        if ($rabItem->proposal_id !== $proposal->id) {
            abort(403, 'Unauthorized access.');
        }

        $rabItem->delete();
        
        // Update proposal total
        $proposal->update(['total_usulan' => $proposal->rabItems()->sum('subtotal')]);

        return redirect()->back()->with('success', 'Item RAB berhasil dihapus.');
    }

    /**
     * Show output planning for the proposal
     */
    public function outputPlanned(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $proposal->load(['luaranProposal']);
        return view('proposal.output_planned', compact('proposal'));
    }

    /**
     * Submit proposal
     */
    public function submit(Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        // Validate proposal completeness
        $errors = [];
        
        // Check if all required fields are filled based on skema
        if (empty($proposal->judul) || empty($proposal->ringkasan)) {
            $errors[] = 'Judul dan ringkasan harus diisi.';
        }
        
        // Check if minimum members are met
        $skema = $proposal->skemaHibah;
        if ($proposal->anggota->count() < $skema->min_anggota) {
            $errors[] = 'Jumlah anggota belum memenuhi minimum skema (' . $skema->min_anggota . ').';
        }
        
        // Check if mitra required
        if ($skema->mitra_required && $proposal->mitra->count() === 0) {
            $errors[] = 'Skema mewajibkan mitra, namun belum diisi.';
        }
        
        // Check if plafon exceeded
        if ($skema->plafon_maks > 0 && $proposal->total_usulan > $skema->plafon_maks) {
            $errors[] = 'Total usulan melebihi plafon skema (' . number_format($skema->plafon_maks, 0, ',', '.') . ').';
        }
        
        // Check if planned outputs are filled
        if ($proposal->luaranProposal->count() === 0) {
            $errors[] = 'Output rencana belum diisi.';
        }
        
        if (!empty($errors)) {
            return redirect()->back()->with('error', implode(' ', $errors));
        }
        
        // Update status to submitted
        $proposal->update(['status' => 'submitted']);
        
        // Create status log
        ProposalStatusLog::create([
            'proposal_id' => $proposal->id,
            'status' => 'submitted',
            'noted_by' => auth()->id(),
            'reason' => 'Submit proposal',
        ]);
        
        return redirect()->route('proposal.index')->with('success', 'Proposal berhasil diajukan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $proposal->load([
            'dosenKetua',
            'skemaHibah.kegiatan',
            'prodi.jurusan',
            'anggota.user',
            'mitra.mitra',
            'rabItems.komponenRab',
            'statusLog.notedBy',
            'luaranProposal',
            'luaran'
        ]);
        
        return view('proposal.show', compact('proposal'));
    }

    /**
     * Generate unique proposal code
     */
    private function generateProposalCode(): string
    {
        $year = date('Y');
        $month = date('m');
        $count = Proposal::whereYear('created_at', $year)->count() + 1;
        return sprintf('PEN-%s-%03d', $year, $count);
    }

    /**
     * Authorize access to proposal based on user role and ownership
     */
    private function authorizeProposalAccess(Proposal $proposal): void
    {
        $user = auth()->user();
        
        if (!$user->hasAnyRole('admin', 'manajer_skema', 'verifikator', 'reviewer', 'keuangan', 'pimpinan') && 
            $proposal->dosen_ketua_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke proposal ini.');
        }
    }
}
  
"} // End of class" 
