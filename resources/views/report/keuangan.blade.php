@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('report.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active">Keuangan</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-money me-1"></i> Laporan Keuangan
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('report.keuangan.pdf') }}" class="btn btn-danger">
                        <i class="ti-file-pdf me-1"></i> Export PDF
                    </a>
                    <a href="{{ route('report.keuangan.excel') }}" class="ml-2 btn btn-success">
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
                                <th scope="col">ID SPJ</th>
                                <th scope="col">Proposal</th>
                                <th scope="col">Kontrak</th>
                                <th scope="col">Ketua</th>
                                <th scope="col">Total Realisasi</th>
                                <th scope="col">Status Verifikasi</th>
                                <th scope="col">Tgl Verifikasi</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($spj as $item)
                            <tr>
                                <td>{{ $item->id }}</td>
                                <td>{{ $item->proposal->judul ?? 'N/A' }}</td>
                                <td>{{ $item->kontrak->nomor ?? 'N/A' }}</td>
                                <td>{{ $item->proposal->dosenKetua->name ?? 'N/A' }}</td>
                                <td>Rp {{ number_format($item->total_realisasi ?? 0, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge
                                        @if($item->status_verifikasi === 'submitted') bg-warning
                                        @elseif($item->status_verifikasi === 'verified') bg-success
                                        @elseif($item->status_verifikasi === 'rejected') bg-danger
                                        @elseif($item->status_verifikasi === 'draft') bg-secondary
                                        @else bg-light
                                        @endif
                                    text-white">{{ $item->status_verifikasi }}</span>
                                </td>
                                <td>{{ $item->verified_at ? $item->verified_at->format('d/m/Y H:i') : '-' }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('report.keuangan.single.pdf', $item) }}" class="btn btn-sm btn-outline-danger" title="Download PDF">
                                            <i class="ti-file"></i> PDF
                                        </a>
                                        <a href="{{ route('report.keuangan.single.excel', $item) }}" class="ml-2 btn btn-sm btn-outline-success" title="Download Excel">
                                            <i class="ti-agenda"></i> Excel
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Tidak ada data SPJ.</td>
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