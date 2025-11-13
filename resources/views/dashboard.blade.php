@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="container">
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted small mb-1">Total Proposal</h6>
                            <h4 class="mb-0">{{ number_format($stats['proposal_total'] ?? 0) }}</h4>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary p-2 rounded">
                            <i class="fas fa-file-alt fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted small mb-1">Proposal Diterima</h6>
                            <h4 class="mb-0">{{ number_format($stats['proposal_diterima'] ?? 0) }}</h4>
                        </div>
                        <div class="bg-success bg-opacity-10 text-success p-2 rounded">
                            <i class="fas fa-check-circle fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted small mb-1">Serapan Anggaran (Rp)</h6>
                            <h4 class="mb-0">{{ number_format($stats['serapan_total'] ?? 0, 0, ',', '.') }}</h4>
                        </div>
                        <div class="bg-info bg-opacity-10 text-info p-2 rounded">
                            <i class="fas fa-money-bill-wave fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted small mb-1">Total Luaran</h6>
                            <h4 class="mb-0">{{ number_format($stats['luaran_total'] ?? 0) }}</h4>
                        </div>
                        <div class="bg-warning bg-opacity-10 text-warning p-2 rounded">
                            <i class="fas fa-trophy fa-lg"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Proposal Terbaru</h6>
                    <a class="small" href="{{ route('proposal.index') }}">Lihat semua</a>
                </div>
                <div class="card-body">
                    @if($recentProposals && $recentProposals->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kode</th>
                                    <th>Judul</th>
                                    <th>Skema</th>
                                    <th>Ketua</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentProposals as $index => $proposal)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $proposal->kode }}</td>
                                    <td style="max-width: 200px">{{ Str::limit($proposal->judul, 30) }}</td>
                                    <td>{{ $proposal->skemaHibah->nama_skema }}</td>
                                    <td>{{ $proposal->dosenKetua->name }}</td>
                                    <td>
                                        <span class="badge 
                                            @if(in_array($proposal->status, ['draft', 'revisi'])) bg-secondary
                                            @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) bg-info
                                            @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) bg-success
                                            @elseif(in_array($proposal->status, ['monev', 'selesai'])) bg-primary
                                            @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) bg-danger
                                            @else bg-secondary
                                            @endif
                                        ">
                                            {{ $proposal->status }}
                                        </span>
                                    </td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('proposal.show', $proposal) }}">Detail</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <p class="text-muted">Belum ada data proposal.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Statistik Pengguna</h6>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <i class="fas fa-user fa-3x text-muted mb-3"></i>
                        <p class="mb-1">Selamat datang di SIM-PPM</p>
                        <p class="text-muted small">Sistem Informasi Manajemen Program PPM</p>
                    </div>
                    
                    <div class="mt-4">
                        <h6>Role Anda:</h6>
                        <ul class="list-group list-group-flush">
                            @foreach(auth()->user()->roles as $role)
                                <li class="list-group-item px-0 py-1">
                                    <span class="badge bg-primary">{{ $role->name }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
