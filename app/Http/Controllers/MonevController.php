<?php

namespace App\Http\Controllers;

use App\Models\MonevLogbook;
use App\Models\LaporanMonev;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MonevController extends Controller
{


    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $proposals = Proposal::whereIn('status', ['dikontrak', 'berjalan', 'monev'])
            ->with(['dosenKetua', 'skemaHibah'])
            ->paginate(10);
            
        // Filter based on user role
        if (!auth()->user()->hasAnyRole('admin', 'manajer_skema', 'pimpinan')) {
            $proposals = Proposal::where('dosen_ketua_id', auth()->id())
                ->whereIn('status', ['dikontrak', 'berjalan', 'monev'])
                ->with(['dosenKetua', 'skemaHibah'])
                ->paginate(10);
        }
        
        return view('monev.index', compact('proposals'));
    }

    /**
     * Show logbook for a specific proposal
     */
    public function logbook(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $logbooks = MonevLogbook::where('proposal_id', $proposal->id)
            ->orderBy('tanggal', 'desc')
            ->get(); // Get all records for total calculation
        return view('monev.logbook', compact('proposal', 'logbooks'));
    }

    /**
     * Add logbook entry
     */
    public function addLogbook(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        $request->validate([
            'tanggal' => 'required|date',
            'aktivitas' => 'required|string|max:255',
            'progres_persen' => 'required|numeric|min:0|max:100',
            'kendala' => 'nullable|string',
        ]);

        // Calculate total progress after adding the new logbook entry
        $currentTotal = $proposal->monevLogbook->sum('progres_persen');
        $newTotal = $currentTotal + $request->progres_persen;
        
        if ($newTotal > 100) {
            return redirect()->back()
                ->withErrors(['progres_persen' => 'Total progres tidak boleh melebihi 100%. Saat ini totalnya akan menjadi ' . $newTotal . '%'])
                ->withInput();
        }

        MonevLogbook::create([
            'proposal_id' => $proposal->id,
            'tanggal' => $request->tanggal,
            'aktivitas' => $request->aktivitas,
            'progres_persen' => $request->progres_persen,
            'kendala' => $request->kendala,
            'created_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'Logbook berhasil ditambahkan.');
    }

    /**
     * Update logbook entry
     */
    public function updateLogbook(Request $request, MonevLogbook $logbook): RedirectResponse
    {
        // Authorize access by checking the proposal that the logbook belongs to
        $this->authorizeProposalAccess($logbook->proposal);
        
        $request->validate([
            'tanggal' => 'required|date',
            'aktivitas' => 'required|string|max:255',
            'progres_persen' => 'required|numeric|min:0|max:100',
            'kendala' => 'nullable|string',
        ]);

        // Calculate total progress if this logbook is updated
        $proposal = $logbook->proposal;
        $currentTotal = $proposal->monevLogbook->sum('progres_persen');
        // Subtract the current logbook progress and add the new progress
        $newTotal = ($currentTotal - $logbook->progres_persen) + $request->progres_persen;
        
        if ($newTotal > 100) {
            return redirect()->back()
                ->withErrors(['progres_persen' => 'Total progres tidak boleh melebihi 100%. Saat ini totalnya akan menjadi ' . $newTotal . '%'])
                ->withInput();
        }

        $logbook->update([
            'tanggal' => $request->tanggal,
            'aktivitas' => $request->aktivitas,
            'progres_persen' => $request->progres_persen,
            'kendala' => $request->kendala,
        ]);

        return redirect()->back()->with('success', 'Logbook berhasil diperbarui.');
    }

    /**
     * Delete logbook entry
     */
    public function deleteLogbook(MonevLogbook $logbook): RedirectResponse
    {
        // Authorize access by checking the proposal that the logbook belongs to
        $this->authorizeProposalAccess($logbook->proposal);
        
        $logbook->delete();

        return redirect()->back()->with('success', 'Logbook berhasil dihapus.');
    }

    /**
     * Show reports for a specific proposal
     */
    public function laporan(Proposal $proposal): View
    {
        $this->authorizeProposalAccess($proposal);
        
        $laporanMonev = LaporanMonev::where('proposal_id', $proposal->id)
            ->orderBy('created_at', 'desc')
            ->get();
        return view('monev.laporan', compact('proposal', 'laporanMonev'));
    }

    /**
     * Add report
     */
    public function addLaporan(Request $request, Proposal $proposal): RedirectResponse
    {
        $this->authorizeProposalAccess($proposal);
        
        $request->validate([
            'periode' => 'required|in:kemajuan,akhir',
            'tanggal_lapor' => 'required|date',
            'catatan' => 'nullable|string',
            'file_url' => 'nullable|url',
        ]);

        LaporanMonev::create([
            'proposal_id' => $proposal->id,
            'periode' => $request->periode,
            'tanggal_lapor' => $request->tanggal_lapor,
            'status' => 'submitted',
            'catatan' => $request->catatan,
            'file_url' => $request->file_url,
            'created_by' => auth()->id(),
        ]);

        // Update proposal status if final report
        if ($request->periode === 'akhir') {
            $proposal->update(['status' => 'selesai']);
        }

        return redirect()->back()->with('success', 'Laporan ' . $request->periode . ' berhasil ditambahkan.');
    }

    /**
     * Authorize access to proposal based on user role and ownership
     */
    private function authorizeProposalAccess(Proposal $proposal): void
    {
        $user = auth()->user();
        
        if (!$user->hasAnyRole('admin', 'manajer_skema', 'pimpinan') && 
            $proposal->dosen_ketua_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke proposal ini.');
        }
    }
}
