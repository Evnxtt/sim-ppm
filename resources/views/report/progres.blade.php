@extends('layouts.app')

@section('title', 'Laporan Progres')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('report.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active">Progres</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-check-box me-1"></i> Laporan Progres
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('report.progres.pdf') }}" class="btn btn-danger">
                        <i class="ti-file-pdf me-1"></i> Export PDF
                    </a>
                    <a href="{{ route('report.progres.excel') }}" class="ml-2 btn btn-success">
                        <i class="ti-file-excel me-1"></i> Export Excel
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-4">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Proposal</th>
                                <th scope="col">Ketua</th>
                                <th scope="col">Aktivitas</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Progres (%)</th>
                                <th scope="col">Kendala</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logbooks as $logbook)
                            <tr>
                                <td>{{ $logbook->id }}</td>
                                <td>{{ $logbook->proposal->judul ?? 'N/A' }}</td>
                                <td>{{ $logbook->proposal->dosenKetua->name ?? 'N/A' }}</td>
                                <td>{{ $logbook->aktivitas }}</td>
                                <td>{{ $logbook->tanggal ? $logbook->tanggal->format('d/m/Y') : '-' }}</td>
                                <td>{{ $logbook->progres_persen }}%</td>
                                <td>{{ $logbook->kendala ?: '-' }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('report.progres.single.pdf', $logbook) }}" class="btn btn-sm btn-outline-danger" title="Download PDF">
                                            <i class="ti-file"></i> PDF
                                        </a>
                                        <a href="{{ route('report.progres.single.excel', $logbook) }}" class="ml-2 btn btn-sm btn-outline-success" title="Download Excel">
                                            <i class="ti-agenda"></i> Excel
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Tidak ada data logbook.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection