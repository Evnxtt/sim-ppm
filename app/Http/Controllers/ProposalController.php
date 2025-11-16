<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\User;
use App\Models\Jurusan;
use App\Models\Prodi;
use App\Models\Kegiatan;
use App\Models\SkemaHibah;
use App\Models\ProposalAnggota;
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
        $user = auth()->user();
        $search = request('search');

        // If user has global view permission, show all proposals
        if ($user->hasPermission('view_proposals')) {
            $query = Proposal::with(['dosenKetua', 'skemaHibah', 'prodi']);
        } else {
            // Otherwise, only show user's own proposals
            $query = Proposal::with(['dosenKetua', 'skemaHibah', 'prodi'])
                ->where('dosen_ketua_id', $user->id);
        }

        // Apply search filter if provided
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('kode', 'LIKE', "%{$search}%")
                  ->orWhere('judul', 'LIKE', "%{$search}%")
                  ->orWhereHas('skemaHibah', function($q2) use ($search) {
                      $q2->where('nama_skema', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('dosenKetua', function($q2) use ($search) {
                      $q2->where('nama_lengkap', 'LIKE', "%{$search}%");
                  });
            });
        }

        $proposals = $query->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('proposal.index', compact('proposals'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        if (!auth()->user()->hasPermission('create_proposals')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        $kegiatans = Kegiatan::where('status', 'dibuka')->get();
        $skemas = SkemaHibah::with('kegiatan')->get();
        $prodies = Prodi::all();

        return view('proposal.create', compact('kegiatans', 'skemas', 'prodies'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (!auth()->user()->hasPermission('create_proposals')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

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
            'tgl_usul' => now(), // Set the proposal submission date to current date
            'status' => 'draft',
            'mitra_required' => $request->mitra_required ?? 0,
            'prodi_id' => $request->prodi_id,
        ]);

        return redirect()->route('proposal.members', $proposal)->with('success', 'Proposal berhasil dibuat. Silakan lengkapi data anggota.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        // Load relationships with error handling for potentially missing tables
        $proposal->load(['dosenKetua', 'skemaHibah', 'prodi.jurusan', 'anggota.user', 'mitra.mitra', 'rabItems.komponenRab', 'luaranProposal']);
        
        // Load statusLog separately with error handling
        try {
            $proposal->load(['statusLog.notedBy']);
        } catch (\Exception $e) {
            // Table might not exist, continue without it
        }
        
        return view('proposal.show', compact('proposal'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $proposal->load(['skemaHibah.kegiatan', 'prodi.jurusan']);

        $kegiatans = Kegiatan::where('status', 'dibuka')->get();
        
        // Get skemas based on the selected kegiatan from the proposal's skema_hibah
        $selectedKegiatanId = $proposal->skemaHibah->kegiatan_id ?? null;
        $skemas = $selectedKegiatanId ? SkemaHibah::where('kegiatan_id', $selectedKegiatanId)->get() : collect();
        
        $prodies = Prodi::all();

        return view('proposal.edit', compact('proposal', 'kegiatans', 'skemas', 'prodies'));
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

        $updateData = [
            'skema_hibah_id' => $request->skema_hibah_id,
            'judul' => $request->judul,
            'ringkasan' => $request->ringkasan,
            'bidang' => $request->bidang,
            'kata_kunci' => $request->kata_kunci,
            'mitra_required' => $request->mitra_required ?? 0,
            'prodi_id' => $request->prodi_id,
        ];

        // Only update tgl_usul if it's not already set and the proposal is being submitted for the first time
        if (!$proposal->tgl_usul) {
            $updateData['tgl_usul'] = now();
        }

        $proposal->update($updateData);

        return redirect()->route('proposal.members', $proposal)->with('success', 'Proposal berhasil diperbarui.');
    }

    /**
     * Show the members form for the proposal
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

        // Check if max members limit is reached based on skema
        $skema = $proposal->skemaHibah;
        if ($proposal->anggota()->count() >= $skema->max_anggota) {
            return redirect()->back()->with('error', 'Jumlah anggota sudah mencapai batas maksimum skema (' . $skema->max_anggota . ').');
        }

        // Calculate total contribution after adding this new member
        $validation = $this->validateTotalContribution($proposal, $request->kontribusi_persen);
        if (!$validation['valid']) {
            return redirect()->back()->with('error', 'Total kontribusi anggota melebihi 100% (saat ini: ' . $validation['total'] . '%), melebihi batas maksimum sebesar ' . $validation['excess'] . '%');
        }

        $proposal->anggota()->create([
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
     * Show mitra form for the proposal
     */
    public function mitra(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        try {
            $mitras = \App\Models\Mitra::orderBy('nama')->get();
        } catch (\Exception $e) {
            // Table might not exist, return empty collection
            $mitras = collect();
        }
        
        $proposal->load(['mitra.mitra']);
        
        return view('proposal.mitra', compact('proposal', 'mitras'));
    }

    /**
     * Add mitra to proposal
     */
    public function addMitra(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);

        $action = $request->input('action', 'add_existing');

        if ($action === 'create_new') {
            // Validation for creating new mitra
            $request->validate([
                'nama' => 'required|string|max:255',
                'jenis' => 'required|in:industri,masyarakat,pemerintah,asosiasi,lainnya',
                'kontak' => 'nullable|string|max:100',
                'alamat' => 'nullable|string|max:500',
                'bentuk_kerjasama' => 'nullable|string|max:200',
            ]);

            // Create new mitra
            try {
                $mitra = \App\Models\Mitra::create([
                    'nama' => $request->nama,
                    'jenis' => $request->jenis,
                    'kontak' => $request->kontak,
                    'alamat' => $request->alamat,
                ]);

                // Check if mitra is already added to the proposal
                $existing = $proposal->mitra()->where('mitra_id', $mitra->id)->first();
                if ($existing) {
                    return redirect()->back()->with('error', 'Mitra sudah ditambahkan ke proposal ini.');
                }

                // Add mitra to proposal
                $proposal->mitra()->create([
                    'mitra_id' => $mitra->id,
                    'bentuk_kerjasama' => $request->bentuk_kerjasama,
                ]);

                return redirect()->back()->with('success', 'Mitra baru dibuat & ditautkan.');
            } catch (\Exception $e) {
                return redirect()->back()->with('error', 'Gagal menambah mitra: ' . $e->getMessage());
            }
        } else {
            // Validation for adding existing mitra
            $request->validate([
                'mitra_id' => 'required|exists:mitra,id',
                'bentuk_kerjasama' => 'nullable|string|max:200',
            ]);

            // Check if mitra is already added to the proposal
            $existing = $proposal->mitra()->where('mitra_id', $request->mitra_id)->first();
            if ($existing) {
                return redirect()->back()->with('error', 'Mitra sudah ditambahkan ke proposal ini.');
            }

            $proposal->mitra()->create([
                'mitra_id' => $request->mitra_id,
                'bentuk_kerjasama' => $request->bentuk_kerjasama,
            ]);

            return redirect()->back()->with('success', 'Mitra berhasil ditambahkan.');
        }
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
     * Show RAB form for the proposal
     */
    public function rab(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $komponenRabs = \App\Models\KomponenRab::orderBy('nama')->get();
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

        $proposal->rabItems()->create([
            'komponen_rab_id' => $request->komponen_rab_id,
            'uraian' => $request->uraian,
            'qty' => $request->qty,
            'harga_satuan' => $request->harga_satuan,
        ]);

        // Update proposal total
        $proposal->update(['total_usulan' => $proposal->rabItems()->sum('subtotal')]);

        return redirect()->back()->with('success', 'Item RAB berhasil ditambahkan.');
    }

    /**
     * Remove RAB item from proposal
     */
    public function removeRabItem(Proposal $proposal, \App\Models\RabProposal $rabItem): RedirectResponse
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
     * Show planned output form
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
        
        // Update status to submitted and set submission date if not already set
        $updateData = ['status' => 'submitted'];
        if (!$proposal->tgl_usul) {
            $updateData['tgl_usul'] = now();
        }
        $proposal->update($updateData);
        
        // Create status log with error handling for missing table
        try {
            $proposal->statusLog()->create([
                'status' => 'submitted',
                'noted_by' => auth()->id(),
                'reason' => 'Submit proposal',
            ]);
        } catch (\Exception $e) {
            // Table might not exist, just continue without logging
        }
        
        return redirect()->route('proposal.index')->with('success', 'Proposal berhasil diajukan.');
    }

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
    
    /**
     * Calculate and validate total contribution percentage
     */
    private function validateTotalContribution(Proposal $proposal, $additionalContribution = 0): array
    {
        $totalKontribusi = $proposal->anggota()->sum('kontribusi_persen') + $additionalContribution;
        $excess = max(0, $totalKontribusi - 100);
        
        return [
            'total' => $totalKontribusi,
            'valid' => $totalKontribusi <= 100,
            'excess' => $excess
        ];
    }

    /**
     * Update member contribution in proposal
     */
    public function updateMember(Request $request, Proposal $proposal, ProposalAnggota $anggota): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);

        if ($anggota->proposal_id !== $proposal->id) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'kontribusi_persen' => 'required|numeric|min:0|max:100',
        ]);

        // Calculate total contribution without this member's current contribution, then add the new one
        $currentContribution = $anggota->kontribusi_persen;
        $newContribution = $request->kontribusi_persen;
        
        // Use helper function to validate total contribution
        $additionalContribution = $newContribution - $currentContribution;
        $validation = $this->validateTotalContribution($proposal, $additionalContribution);
        
        if (!$validation['valid']) {
            return redirect()->back()->with('error', 'Total kontribusi anggota melebihi 100% (saat ini: ' . $validation['total'] . '%), melebihi batas maksimum sebesar ' . $validation['excess'] . '%');
        }

        $anggota->update([
            'kontribusi_persen' => $request->kontribusi_persen,
        ]);

        return redirect()->back()->with('success', 'Kontribusi anggota berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        // Check if proposal can be deleted based on its status
        // Only allow deletion if status is 'draft' or 'revisi'
        if (!in_array($proposal->status, ['draft', 'revisi'])) {
            return redirect()->back()->with('error', 'Proposal tidak dapat dihapus karena sudah diproses lebih lanjut.');
        }

        // Delete related records first to maintain referential integrity
        $proposal->anggota()->delete();
        $proposal->mitra()->delete();
        $proposal->rabItems()->delete();
        
        // Try to delete status logs (handle case where table might not exist)
        try {
            $proposal->statusLog()->delete();
        } catch (\Exception $e) {
            // Ignore if table doesn't exist
        }
        
        $proposal->luaranProposal()->delete();
        
        // Handle other potentially missing tables
        try {
            $proposal->penugasanReviewer()->delete();
        } catch (\Exception $e) {
            // Ignore if table doesn't exist
        }
        
        try {
            $proposal->keputusan()->delete();
        } catch (\Exception $e) {
            // Ignore if table doesn't exist
        }
        
        try {
            $proposal->kontrak()->delete();
        } catch (\Exception $e) {
            // Ignore if table doesn't exist
        }
        
        try {
            $proposal->pencairan()->delete();
        } catch (\Exception $e) {
            // Ignore if table doesn't exist
        }
        
        try {
            $proposal->spj()->delete();
        } catch (\Exception $e) {
            // Ignore if table doesn't exist
        }
        
        try {
            $proposal->proposalFile()->delete();
        } catch (\Exception $e) {
            // Ignore if table doesn't exist
        }

        // Delete the proposal itself
        $proposal->delete();

        return redirect()->route('proposal.index')->with('success', 'Proposal berhasil dihapus.');
    }
}