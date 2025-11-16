<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\PenugasanReviewer;
use App\Models\Penilaian;
use App\Models\ProposalKeputusan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SeleksiController extends Controller
{
    /**
     * Verifikasi administrasi index
     */
    public function admVerifikasi(): View
    {
        // Allow admin to access all features
        if (!auth()->user()->hasAnyRole('admin', 'verifikator')) {
            abort(403, 'Akses ditolak.');
        }

        $proposals = Proposal::whereIn('status', ['submitted'])
            ->with(['dosenKetua', 'skemaHibah'])
            ->paginate(10);
        return view('seleksi.adm_verifikasi', compact('proposals'));
    }

    /**
     * Perform administrative verification
     */
    public function admDo(Request $request, Proposal $proposal): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole('admin', 'verifikator')) {
            abort(403, 'Akses ditolak.');
        }
        
        $request->validate([
            'status' => 'required|in:lolos_adm,revisi,ditolak',
            'catatan' => 'nullable|string',
        ]);

        $proposal->update(['status' => $request->status]);
        
        // Create status log
        $proposal->statusLog()->create([
            'status' => $request->status,
            'noted_by' => auth()->id(),
            'reason' => $request->catatan ?? 'Verifikasi administrasi',
        ]);

        $statusLabels = [
            'lolos_adm' => 'lolos verifikasi administrasi',
            'revisi' => 'perlu revisi',
            'ditolak' => 'ditolak',
        ];

        return redirect()->route('seleksi.adm_verifikasi')
            ->with('success', 'Proposal berhasil ' . ($statusLabels[$request->status] ?? 'diproses') . '.');
    }

    /**
     * Penugasan reviewer index
     */
    public function revPenugasan(): View
    {
        if (!auth()->user()->hasAnyRole('admin', 'verifikator')) {
            abort(403, 'Akses ditolak.');
        }
        
        $proposals = Proposal::whereIn('status', ['lolos_adm'])
            ->with(['dosenKetua', 'skemaHibah'])
            ->paginate(10);
        return view('seleksi.rev_penugasan', compact('proposals'));
    }

    /**
     * Assign reviewer to proposal
     */
    public function revAssign(Request $request, Proposal $proposal): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole('admin', 'verifikator')) {
            abort(403, 'Akses ditolak.');
        }
        
        $request->validate([
            'reviewer_id' => 'required|exists:users,id',
        ]);

        // Check if reviewer is already assigned
        $existing = $proposal->penugasanReviewer()
            ->where('reviewer_id', $request->reviewer_id)
            ->first();
        
        if ($existing) {
            return redirect()->back()->with('error', 'Reviewer sudah ditugaskan ke proposal ini.');
        }

        PenugasanReviewer::create([
            'proposal_id' => $proposal->id,
            'reviewer_id' => $request->reviewer_id,
            'assigned_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'Reviewer berhasil ditugaskan.');
    }

    /**
     * Reviewer list for review
     */
    public function revDaftar(): View
    {
        if (!auth()->user()->hasAnyRole('admin', 'reviewer')) {
            abort(403, 'Akses ditolak.');
        }
        
        $penugasan = PenugasanReviewer::where('reviewer_id', auth()->id())
            ->with(['proposal.dosenKetua', 'proposal.skemaHibah'])
            ->paginate(10);
        return view('seleksi.rev_daftar', compact('penugasan'));
    }

    /**
     * Review proposal
     */
    public function revNilai(Request $request, PenugasanReviewer $penugasan): View|RedirectResponse
    {
        $user = auth()->user();
        // Allow admin to access all features
        if (!$user->hasRole('admin') && (!$user->hasRole('reviewer') || $penugasan->reviewer_id !== $user->id)) {
            abort(403);
        }

        if ($request->isMethod('post')) {
            $request->validate([
                'total_skor' => 'required|numeric|min:0|max:100',
                'rekomendasi' => 'required|in:diterima,ditolak,revisi',
                'catatan' => 'nullable|string',
            ]);

            $penugasan->penilaian()->create([
                'total_skor' => $request->total_skor,
                'rekomendasi' => $request->rekomendasi,
                'catatan' => $request->catatan,
            ]);

            // Check if all reviewers have submitted their evaluations for this proposal
            $proposal = $penugasan->proposal;
            $totalAssignedReviewers = $proposal->penugasanReviewer->count();
            $totalSubmittedEvaluations = $proposal->penugasanReviewer()
                ->whereHas('penilaian')
                ->count();

            // If all reviewers have submitted their evaluations, update proposal status to 'dinilai'
            if ($totalSubmittedEvaluations === $totalAssignedReviewers && $totalAssignedReviewers > 0) {
                $proposal->update(['status' => 'dinilai']);
                
                // Create status log for the change
                try {
                    $proposal->statusLog()->create([
                        'status' => 'dinilai',
                        'noted_by' => auth()->id(),
                        'reason' => 'Semua reviewer telah menilai proposal',
                    ]);
                } catch (\Exception $e) {
                    // Table might not exist, continue without logging
                }
            }

            return redirect()->route('seleksi.rev_daftar')->with('success', 'Penilaian berhasil disimpan.');
        }

        $penugasan->load(['proposal.dosenKetua', 'proposal.skemaHibah', 'proposal.anggota.user']);
        return view('seleksi.rev_nilai', compact('penugasan'));
    }

    /**
     * Pleno decision index
     */
    public function plenoIndex(): View
    {
        if (!auth()->user()->hasAnyRole('admin', 'manajer_skema')) {
            abort(403, 'Akses ditolak.');
        }
        
        $proposals = Proposal::whereIn('status', ['dinilai']) // proposals that have been reviewed
            ->with(['dosenKetua', 'skemaHibah', 'penugasanReviewer.penilaian'])
            ->paginate(10);
        return view('seleksi.pleno_index', compact('proposals'));
    }

    /**
     * Make pleno decision
     */
    public function plenoFinal(Request $request, Proposal $proposal): RedirectResponse
    {
        if (!auth()->user()->hasAnyRole('admin', 'manajer_skema')) {
            abort(403, 'Akses ditolak.');
        }

        $request->validate([
            'rekomendasi' => 'required|in:diterima,ditolak,revisi',
            'catatan' => 'nullable|string',
        ]);

        // Update proposal status
        $newStatus = match($request->rekomendasi) {
            'diterima' => 'diterima',
            'ditolak' => 'ditolak',
            'revisi' => 'revisi',
            default => 'revisi'
        };

        $proposal->update(['status' => $newStatus]);

        // Create status log
        $proposal->statusLog()->create([
            'status' => $newStatus,
            'noted_by' => auth()->id(),
            'reason' => $request->catatan ?? 'Keputusan pleno',
        ]);

        // Create/update decision record
        $proposal->keputusan()->updateOrCreate(
            ['proposal_id' => $proposal->id],
            [
                'final_score' => $proposal->penugasanReviewer
                    ->pluck('penilaian')
                    ->flatten()
                    ->avg('total_skor') ?? 0,
                'rekomendasi' => $request->rekomendasi,
                'decided_by' => auth()->id(),
                'catatan' => $request->catatan,
            ]
        );

        return redirect()->route('seleksi.pleno_index')->with('success', 'Keputusan berhasil disimpan.');
    }

    /**
     * View reviewer's evaluation
     */
    public function revLihat(PenugasanReviewer $penugasan): View
    {
        $user = auth()->user();
        // Allow admin to access all features
        if (!$user->hasRole('admin') && (!$user->hasRole('reviewer') || $penugasan->reviewer_id !== $user->id)) {
            abort(403);
        }

        $penugasan->load(['proposal.dosenKetua', 'proposal.skemaHibah', 'penilaian']);

        return view('seleksi.rev_lihat', compact('penugasan'));
    }
}
