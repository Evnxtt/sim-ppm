@extends('layouts.app')

@section('title', 'Monitoring & Evaluasi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Monitoring</a></li>
    <li class="breadcrumb-item active">Evaluasi</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-stats-up"></i> Monitoring & Evaluasi Proposal
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Judul Proposal</th>
                                <th scope="col">Nama Ketua</th>
                                <th scope="col">Skema Hibah</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($proposals as $index => $proposal)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td style="max-width: 200px;">
                                    <div class="text-truncate" title="{{ $proposal->judul ?? 'N/A' }}">{{ $proposal->judul ?? 'N/A' }}</div>
                                </td>
                                <td>{{ $proposal->dosenKetua->name ?? 'N/A' }}</td>
                                <td>{{ $proposal->skemaHibah->nama ?? 'N/A' }}</td>
                                <td>
                                    <span class="badge
                                        @if($proposal->status === 'dikontrak') bg-warning 
                                        @elseif($proposal->status === 'berjalan') bg-success
                                        @elseif($proposal->status === 'monev') bg-info
                                        @else bg-secondary text-white
                                        @endif
                                    ">{{ $proposal->status_label }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('monev.logbook', $proposal) }}" title="Logbook"><i class="ti-book"></i></a>
                                        <a class="ml-2 btn btn-sm btn-outline-warning" href="{{ route('monev.laporan', $proposal) }}" title="Laporan"><i class="ti-files"></i></a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Tidak ada data evaluasi.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $proposals->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection