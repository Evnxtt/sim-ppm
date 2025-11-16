@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-lg">
            <div class="card-body d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="ti-filter text-primary me-2"></i>Filter Data</h5>
                <div class="d-flex align-items-center">
                    <label class="me-2 mb-0">Tahun:</label>
                    <select id="yearFilter" class="form-control w-auto">
                        <option value="all">Semua Tahun</option>
                        <option value="2020">2020</option>
                        <option value="2021">2021</option>
                        <option value="2022">2022</option>
                        <option value="2023">2023</option>
                        <option value="2024">2024</option>
                        <option value="2025" selected>2025</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ROW 1: 4 equal small cards horizontally -->
<div class="row">
    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-body">
                <div class="icon-left text-secondary">
                    <i class="ti-files"></i>
                </div>
                <div class="number-right text-right">
                    <h6 class="bold text-secondary">Total Proposal</h6>
                    <h3 class="card-title text-warning bold">{{ number_format($stats['proposal_total'] ?? 0) }}</h3>
                </div>
                <div class="progress progress-bar-sm">
                    <div aria-valuemax="100" aria-valuemin="0" aria-valuenow="100" class="progress-bar bg-warning" role="progressbar" style="width: 100%"></div>
                </div>
                <div class="progress-text text-secondary">
                    <span class="float-left">
                        <small>Total Keseluruhan</small>
                    </span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-body">
                <div class="icon-left text-secondary">
                    <i class="ti-check-box"></i>
                </div>
                <div class="number-right text-right">
                    <h6 class="bold text-secondary">Diterima</h6>
                    <h3 class="card-title text-primary bold">{{ number_format($stats['proposal_diterima'] ?? 0) }}</h3>
                </div>
                <div class="progress progress-bar-sm">
                    <div aria-valuemax="100" aria-valuemin="0" aria-valuenow="72" class="progress-bar bg-primary" role="progressbar" style="width: {{ $stats['proposal_total'] > 0 ? ($stats['proposal_diterima'] / $stats['proposal_total']) * 100 : 0 }}%"></div>
                </div>
                <div class="progress-text text-secondary">
                    <span class="float-left">
                        <small>Telah Disetujui</small>
                    </span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-body">
                <div class="icon-left text-secondary">
                    <i class="ti-stats-up"></i>
                </div>
                <div class="number-right text-right">
                    <h6 class="bold text-secondary">Total Berjalan</h6>
                    <h3 class="card-title text-bubblegum bold">{{ number_format($stats['luaran_total'] ?? 0) }}</h3>
                </div>
                <div class="progress progress-bar-sm">
                    <div aria-valuemax="100" aria-valuemin="0" aria-valuenow="20" class="progress-bar bg-bubblegum" role="progressbar" style="width: 20%"></div>
                </div>
                <div class="progress-text text-secondary">
                    <span class="float-left">
                        <small>Berjalan</small>
                    </span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card mb-3">
            <div class="card-body">
                <div class="icon-left text-secondary">
                    <i class="ti-close"></i>
                </div>
                <div class="number-right text-right">
                    <h6 class="bold text-secondary">Total Ditolak</h6>
                    <h3 class="card-title text-danger bold">{{ number_format($stats['luaran_total'] ?? 0) }}</h3>
                </div>
                <div class="progress progress-bar-sm">
                    <div aria-valuemax="100" aria-valuemin="0" aria-valuenow="9" class="progress-bar bg-danger" role="progressbar" style="width: 9%"></div>
                </div>
                <div class="progress-text text-secondary">
                    <span class="float-left">
                        <small>Ditolak</small>
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ROW 2: Left (wide card): Proposal Terbaru, Right (medium card): Statistik Pengguna -->
<div class="row">
    <div class="col-lg-8">
        <div class="card mb-3 shadow-lg">
            <div class="card-header d-flex align-items-center">
                <div class="caption fs-5">Proposal Terbaru</div>
                <div class="pl-2 ms-auto">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('proposal.index') }}">Lihat semua</a>
                </div>
            </div>
            <div class="card-body">
                @if($recentProposals && $recentProposals->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Kode</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Skema</th>
                                <th scope="col">Ketua</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentProposals as $index => $proposal)
                            <tr>
                                <th scope="row">{{ $index + 1 }}</th>
                                <td>{{ $proposal->kode }}</td>
                                <td style="max-width: 200px">{{ Str::limit($proposal->judul, 30) }}</td>
                                <td>{{ $proposal->skemaHibah->nama_skema }}</td>
                                <td>{{ $proposal->dosenKetua->name }}</td>
                                <td>
                                    <span class="badge
                                        @if(in_array($proposal->status, ['draft', 'revisi'])) badge-secondary bg-secondary
                                        @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) badge-info bg-info
                                        @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) badge-success bg-success
                                        @elseif(in_array($proposal->status, ['monev', 'selesai'])) badge-primary bg-primary
                                        @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) badge-danger bg-danger
                                        @else badge-secondary bg-secondary
                                        @endif
                                    ">
                                        {{ $proposal->status }}
                                    </span>
                                </td>
                                <td class="action-buttons">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('proposal.show', $proposal) }}"><i class="ti-info"></i> Detail</a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="text-center py-5">
                    <i class="ti-file text-muted" style="font-size: 3rem;"></i>
                    <p class="mt-3">Belum ada data proposal.</p>
                </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3 shadow-lg">
            <div class="card-header d-flex align-items-center">
                <div class="caption fs-5">Statistik Pengguna</div>
            </div>
            <div class="card-body">
                <div class="text-center">
                    <i class="ti-user" style="font-size: 3rem; color: #94a3b8;"></i>
                    <p class="mt-3 mb-1">Selamat datang di SIM-PPM</p>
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

<!-- ROW 3: Charts -->
<div class="row">
    <div class="col-lg-8">
        <div class="card mb-3 shadow-lg">
            <div class="card-header d-flex align-items-center">
                <div class="caption fs-5"><i class="ti-stats-up me-2"></i>Trek Keuangan (Kontrak vs SPJ)</div>
            </div>
            <div class="card-body">
                <div id="lineChart" style="min-height: 280px;"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3 shadow-lg">
            <div class="card-header d-flex align-items-center">
                <div class="caption fs-5"><i class="ti-pie-chart me-2"></i>Distribusi Status</div>
            </div>
            <div class="card-body">
                <div id="donutChart" style="min-height: 280px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- ROW 4: Additional Charts -->
<div class="row">
    <div class="col-lg-6">
        <div class="card mb-3 shadow-lg">
            <div class="card-header d-flex align-items-center">
                <div class="caption fs-5"><i class="ti-bar-chart me-2"></i>Luaran per Jenis</div>
            </div>
            <div class="card-body">
                <div id="barChart" style="min-height: 280px;"></div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card mb-3 shadow-lg">
            <div class="card-header d-flex align-items-center">
                <div class="caption fs-5"><i class="ti-user me-2"></i>Top 10 Dosen</div>
            </div>
            <div class="card-body">
                <div id="hBarChart" style="min-height: 280px;"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<!-- Dashboard specific styles -->
@endpush

@push('scripts')
<script src="{{ asset('vendors/apexcharts/apexcharts.min.js') }}"></script>
<script src="{{ asset('js/pages/dashboard1.js') }}"></script>
<script>
    // Function to handle year filter change
    document.addEventListener('DOMContentLoaded', function() {
        const yearFilter = document.getElementById('yearFilter');
        if (yearFilter) {
            yearFilter.addEventListener('change', function() {
                const selectedYear = this.value;
                console.log('Filtering data for year:', selectedYear);
                // Reload charts with filtered data (would need backend support)
            });
        }
    });
</script>
@endpush
