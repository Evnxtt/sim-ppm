<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\Kontrak;
use App\Models\Luaran;
use App\Models\Pencairan;
use Illuminate\View\View;

class DashboardController extends Controller
{


    /**
     * Display the dashboard.
     */
    public function index(): View
    {
        $user = auth()->user();
        
        // Initialize dashboard stats
        $stats = [
            'proposal_total' => 0,
            'proposal_diterima' => 0,
            'serapan_total' => 0,
            'luaran_total' => 0,
            'proposal_user' => 0,
        ];
        
        // Get all proposals based on user role
        if ($user->hasAnyRole('admin', 'manajer_skema', 'pimpinan', 'verifikator')) {
            $stats['proposal_total'] = Proposal::count();
            $stats['proposal_diterima'] = Proposal::whereIn('status', ['diterima', 'dikontrak', 'berjalan', 'monev', 'selesai'])->count();
            $stats['serapan_total'] = Pencairan::sum('nilai_disetujui');
            $stats['luaran_total'] = Luaran::count();
        } else {
            // For regular users, only show their proposals
            $stats['proposal_user'] = Proposal::where('dosen_ketua_id', $user->id)->count();
            $stats['proposal_diterima'] = Proposal::where('dosen_ketua_id', $user->id)
                ->whereIn('status', ['diterima', 'dikontrak', 'berjalan', 'monev', 'selesai'])->count();
            $stats['luaran_total'] = Luaran::whereHas('proposal', function($q) use ($user) {
                $q->where('dosen_ketua_id', $user->id);
            })->count();
        }

        // Get recent proposals based on user role
        if ($user->hasAnyRole('admin', 'manajer_skema', 'pimpinan', 'verifikator')) {
            $recentProposals = Proposal::with(['dosenKetua', 'skemaHibah'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();
        } else {
            $recentProposals = Proposal::with(['dosenKetua', 'skemaHibah'])
                ->where('dosen_ketua_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get();
        }

        return view('dashboard', compact('stats', 'recentProposals'));
    }

    /**
     * Get dashboard data for API or AJAX calls
     */
    public function apiData()
    {
        $user = auth()->user();
        
        $data = [
            'stats' => [
                'proposal_total' => $user->hasAnyRole('admin', 'manajer_skema', 'pimpinan', 'verifikator') 
                    ? Proposal::count() 
                    : Proposal::where('dosen_ketua_id', $user->id)->count(),
                'proposal_diterima' => $user->hasAnyRole('admin', 'manajer_skema', 'pimpinan', 'verifikator')
                    ? Proposal::whereIn('status', ['diterima', 'dikontrak', 'berjalan', 'monev', 'selesai'])->count()
                    : Proposal::where('dosen_ketua_id', $user->id)->whereIn('status', ['diterima', 'dikontrak', 'berjalan', 'monev', 'selesai'])->count(),
                'serapan_total' => $user->hasAnyRole('admin', 'manajer_skema', 'pimpinan', 'verifikator')
                    ? Pencairan::sum('nilai_disetujui')
                    : 0, // Regular users don't see financial data
                'luaran_total' => $user->hasAnyRole('admin', 'manajer_skema', 'pimpinan', 'verifikator')
                    ? Luaran::count()
                    : Luaran::whereHas('proposal', function($q) use ($user) {
                        $q->where('dosen_ketua_id', $user->id);
                    })->count(),
            ]
        ];
        
        return response()->json($data);
    }

    /**
     * Display the reports page.
     */
    public function reports(): View
    {
        // This method will be accessible through the permission middleware
        return view('report.index');
    }
}
