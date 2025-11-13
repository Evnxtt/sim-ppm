<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\Kontrak;
use App\Models\KontrakTermin;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KontrakController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $q = request()->get('q');
        
        $query = Kontrak::with(['proposal.dosenKetua', 'proposal.skemaHibah', 'termin']);
        
        if ($q) {
            $query->whereHas('proposal', function($subQuery) use ($q) {
                $subQuery->where('kode', 'LIKE', "%{$q}%")
                         ->orWhere('judul', 'LIKE', "%{$q}%");
            })->orWhere('nomor', 'LIKE', "%{$q}%");
        }
        
        $kontraks = $query->orderBy('created_at', 'desc')->paginate(25);
        
        // Get proposals that are eligible for contract (status = diterima and no existing kontrak)
        $candidateProposals = Proposal::where('status', 'diterima')
            ->whereDoesntHave('kontrak')
            ->with(['dosenKetua', 'skemaHibah', 'skemaHibah.kegiatan'])
            ->orderBy('created_at', 'desc')
            ->get();
        
        return view('kontrak.index', compact('kontraks', 'candidateProposals'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $proposals = Proposal::where('status', 'diterima')
            ->whereDoesntHave('kontrak') // Only proposals without existing contracts
            ->with(['dosenKetua', 'skemaHibah'])
            ->get();
        
        $preselectedProposal = null;
        $preselectedNilai = 0;
        
        if(request('proposal_id')) {
            $proposalId = (int) request('proposal_id');
            $preselectedProposal = $proposals->firstWhere('id', $proposalId);
            if($preselectedProposal) {
                $preselectedNilai = min((float)$preselectedProposal->total_usulan, (float)$preselectedProposal->skemaHibah->plafon_maks);
            }
        }
        
        return view('kontrak.create', compact('proposals', 'preselectedProposal', 'preselectedNilai'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'proposal_id' => 'required|exists:proposal,id',
            'nomor' => 'required|string|max:100|unique:kontrak,nomor',
            'tanggal' => 'required|date',
            'nilai_disetujui' => 'required|numeric|min:0',
            'termin_count' => 'required|integer|min:1|max:3',
            'persen1' => 'required|numeric|min:0|max:100',
            'persen2' => 'required_if:termin_count,>=2|numeric|min:0|max:100',
            'persen3' => 'required_if:termin_count,>=3|numeric|min:0|max:100',
            'tgl1' => 'required|date',
            'tgl2' => 'required_if:termin_count,>=2|date',
            'tgl3' => 'required_if:termin_count,>=3|date',
        ]);

        $proposal = Proposal::find($request->proposal_id);
        if ($proposal->status !== 'diterima') {
            return redirect()->back()->with('error', 'Proposal belum diterima atau tidak valid untuk pembuatan kontrak.');
        }

        // Calculate total percentage to ensure it equals 100%
        $totalPersen = $request->persen1;
        if ($request->termin_count >= 2) $totalPersen += $request->persen2;
        if ($request->termin_count >= 3) $totalPersen += $request->persen3;
        
        if (abs($totalPersen - 100) > 0.001) {
            return redirect()->back()->withInput()->with('error', 'Total persentase termin harus 100%.');
        }

        // Create the contract
        $kontrak = Kontrak::create([
            'proposal_id' => $request->proposal_id,
            'nomor' => $request->nomor,
            'tanggal' => $request->tanggal,
            'nilai_disetujui' => $request->nilai_disetujui,
        ]);

        // Create termin based on the percentages
        $terminData = [];
        $terminData[] = ['persen' => $request->persen1, 'tanggal' => $request->tgl1];
        if ($request->termin_count >= 2) {
            $terminData[] = ['persen' => $request->persen2, 'tanggal' => $request->tgl2];
        }
        if ($request->termin_count == 3) {
            $terminData[] = ['persen' => $request->persen3, 'tanggal' => $request->tgl3];
        }

        // Create each termin
        $no = 1;
        foreach ($terminData as $index => $termin) {
            $nilaiTermin = round($request->nilai_disetujui * $termin['persen'] / 100, 2);
            $status = ($no == 1) ? 'siap_cair' : 'rencana'; // First termin is ready for disbursement
            
            $kontrak->termin()->create([
                'termin_no' => $no,
                'persentase' => $termin['persen'],
                'nilai' => $nilaiTermin,
                'target_tanggal' => $termin['tanggal'] ?: null,
                'status' => $status,
            ]);
            
            $no++;
        }

        // Update proposal status to 'dikontrak'
        $proposal->update([
            'status' => 'dikontrak',
            'updated_by' => auth()->id(),
        ]);

        // Create status log for the change
        try {
            $proposal->statusLog()->create([
                'status' => 'dikontrak',
                'noted_by' => auth()->id(),
                'reason' => 'Kontrak dibuat',
            ]);
        } catch (\Exception $e) {
            // Table might not exist, continue without logging
        }

        return redirect()->route('kontrak.show', $kontrak)->with('success', 'Kontrak dibuat beserta termin');
    }

    /**
     * Display the specified resource.
     */
    public function show(Kontrak $kontrak): View
    {
        $kontrak->load(['proposal.dosenKetua', 'proposal.skemaHibah', 'termin']);
        return view('kontrak.show', compact('kontrak'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Kontrak $kontrak): View
    {
        $kontrak->load('proposal', 'termin');
        return view('kontrak.edit', compact('kontrak'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Kontrak $kontrak): RedirectResponse
    {
        $request->validate([
            'nomor' => 'required|string|max:100|unique:kontrak,nomor,' . $kontrak->id,
            'tanggal' => 'required|date',
            'nilai_disetujui' => 'required|numeric|min:0',
        ]);

        $kontrak->update($request->only(['nomor', 'tanggal', 'nilai_disetujui']));

        return redirect()->route('kontrak.show', $kontrak)->with('success', 'Kontrak berhasil diperbarui.');
    }

    /**
     * Update a specific termin for the contract.
     */
    public function updateTermin(Request $request, Kontrak $kontrak, KontrakTermin $termin): RedirectResponse
    {
        // Only allow editing if the termin has not been disbursed yet
        if ($termin->status === 'dicairkan') {
            return redirect()->back()->with('error', 'Termin sudah dicairkan dan tidak dapat diedit.');
        }

        $request->validate([
            'persentase' => 'required|numeric|min:0|max:100',
            'target_tanggal' => 'required|date',
            'status' => 'required|in:rencana,siap_cair,dicairkan',
        ]);

        $termin->update([
            'persentase' => $request->persentase,
            'target_tanggal' => $request->target_tanggal,
            'status' => $request->status,
        ]);

        // Recalculate the nilai based on the new percentage
        $nilai = ($kontrak->nilai_disetujui * $request->persentase) / 100;
        $termin->update(['nilai' => $nilai]);

        return redirect()->back()->with('success', 'Termin berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Kontrak $kontrak): RedirectResponse
    {
        // Check if kontrak has associated termin that are already processed
        if ($kontrak->termin->where('status', '!=', 'rencana')->count() > 0) {
            return redirect()->route('kontrak.index')->with('error', 'Kontrak tidak dapat dihapus karena sudah diproses.');
        }

        $kontrak->delete();

        return redirect()->route('kontrak.index')->with('success', 'Kontrak berhasil dihapus.');
    }

    /**
     * Process termin disbursement
     */
    public function terminCair(Request $request, Kontrak $kontrak, KontrakTermin $termin): RedirectResponse
    {
        $user = auth()->user();
        if (!$user->hasAnyRole('admin', 'keuangan')) {
            abort(403);
        }

        if ($termin->kontrak_id !== $kontrak->id) {
            abort(403);
        }

        // Check if this is not the first termin, the previous one must be 'dicairkan'
        if ($termin->termin_no > 1) {
            $previousTermin = $kontrak->termin()->where('termin_no', $termin->termin_no - 1)->first();
            if ($previousTermin && $previousTermin->status !== 'dicairkan') {
                return redirect()->back()->with('error', 'Termin sebelumnya belum dicairkan.');
            }
        }

        // Update termin status
        $termin->update([
            'status' => 'dicairkan',
            'dicairkan_pada' => now(),
            'dicairkan_oleh' => auth()->id(),
        ]);

        return redirect()->back()->with('success', "Termin {$termin->termin_no} berhasil dicairkan.");
    }
    
    /**
     * Finish the contract and update proposal status to 'selesai'
     */
    public function finish(Request $request, Kontrak $kontrak): RedirectResponse
    {
        $user = auth()->user();
        if (!$user->hasAnyRole('admin', 'manajer_skema')) {
            abort(403);
        }
        
        // Check if all termins are disbursed before allowing contract completion
        $unprocessedTermins = $kontrak->termin->where('status', '!=', 'dicairkan');
        if ($unprocessedTermins->count() > 0) {
            return redirect()->back()->with('error', "Kontrak {$kontrak->nomor} tidak dapat diselesaikan karena masih ada termin yang belum dicairkan.");
        }
        
        // Update kontrak status to 'selesai'
        $kontrak->update([
            'status' => 'selesai',
        ]);
        
        // Update proposal status to 'selesai'
        $kontrak->proposal->update([
            'status' => 'selesai',
        ]);
        
        // Create status log for the change
        try {
            $kontrak->proposal->statusLog()->create([
                'status' => 'selesai',
                'noted_by' => auth()->id(),
                'reason' => 'Kontrak diselesaikan',
            ]);
        } catch (\Exception $e) {
            // Table might not exist, continue without logging
        }
        
        return redirect()->route('kontrak.index')->with('success', "Kontrak {$kontrak->nomor} berhasil diselesaikan dan status proposal diubah menjadi selesai.");
    }
}
