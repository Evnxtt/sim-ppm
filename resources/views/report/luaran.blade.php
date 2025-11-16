@extends('layouts.app')

@section('title', 'Laporan Luaran')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('report.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active">Luaran</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-cup me-1"></i> Laporan Luaran
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('report.luaran.pdf') }}" class="btn btn-danger">
                        <i class="ti-file-pdf me-1"></i> Export PDF
                    </a>
                    <a href="{{ route('report.luaran.excel') }}" class="ml-2 btn btn-success">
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
                                <th scope="col">Jenis</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Tahun</th>
                                <th scope="col">Status Verifikasi</th>
                                <th scope="col">Keterangan</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($luarans as $luaran)
                            <tr>
                                <td>{{ $luaran->id }}</td>
                                <td>{{ $luaran->proposal->judul ?? 'N/A' }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($luaran->jenis)) }}</td>
                                <td>{{ $luaran->judul }}</td>
                                <td>{{ $luaran->tahun }}</td>
                                <td>
                                    <span class="badge
                                        @if($luaran->status_verifikasi === 'valid') bg-success
                                        @elseif($luaran->status_verifikasi === 'diajukan') bg-warning
                                        @elseif($luaran->status_verifikasi === 'invalid') bg-danger
                                        @else bg-secondary
                                        @endif
                                    text-white">{{ $luaran->status_verifikasi }}</span>
                                </td>
                                <td>{{ $luaran->keterangan ?: '-' }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('report.luaran.single.pdf', $luaran) }}" class="btn btn-sm btn-outline-danger" title="Download PDF">
                                            <i class="ti-file"></i> PDF
                                        </a>
                                        <a href="{{ route('report.luaran.single.excel', $luaran) }}" class="ml-2 btn btn-sm btn-outline-success" title="Download Excel">
                                            <i class="ti-agenda"></i> Excel
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Tidak ada data luaran.</td>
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