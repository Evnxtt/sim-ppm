@extends('layouts.app')

@section('title', 'Laporan Proposal')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('report.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active">Proposal</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-clipboard"></i> Laporan Proposal
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('report.proposal.pdf') }}" class="btn btn-danger">
                        <i class="ti-file-pdf"></i> Export PDF
                    </a>
                    <a href="{{ route('report.proposal.excel') }}" class="ml-2 btn btn-success">
                        <i class="ti-file-excel"></i> Export Excel
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">Kode</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Ketua</th>
                                <th scope="col">Skema</th>
                                <th scope="col">Jurusan</th>
                                <th scope="col">Status</th>
                                <th scope="col">Tgl Usul</th>
                                <th scope="col">Total Usulan</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($proposals as $proposal)
                            <tr>
                                <td>{{ $proposal->kode }}</td>
                                <td>{{ $proposal->judul }}</td>
                                <td>{{ $proposal->dosenKetua->name ?? 'N/A' }}</td>
                                <td>{{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}</td>
                                <td>{{ $proposal->prodi->jurusan->nama ?? 'N/A' }}</td>
                                <td>
                                    <span class="badge
                                        @if($proposal->status === 'selesai' || $proposal->status === 'arsip') bg-success
                                        @elseif($proposal->status === 'draft') bg-secondary
                                        @elseif($proposal->status === 'submitted') bg-warning
                                        @elseif($proposal->status === 'lolos_adm') bg-info
                                        @elseif($proposal->status === 'dinilai') bg-primary
                                        @elseif($proposal->status === 'diterima') bg-success
                                        @elseif($proposal->status === 'ditolak') bg-danger
                                        @elseif($proposal->status === 'revisi') bg-warning
                                        @else bg-light
                                        @endif
                                    text-white">{{ $proposal->status_label ?? $proposal->status }}</span>
                                </td>
                                <td>{{ $proposal->tgl_usul ? $proposal->tgl_usul->format('d/m/Y') : '-' }}</td>
                                <td>Rp {{ number_format($proposal->total_usulan ?? 0, 0, ',', '.') }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="{{ route('report.proposal.detail.pdf', $proposal) }}" class="btn btn-sm btn-outline-danger" title="Download PDF">
                                            <i class="ti-file"></i> PDF
                                        </a>
                                        {{-- <a href="{{ route('report.proposal.detail.excel', $proposal) }}" class="btn btn-sm btn-outline-success" title="Download Excel">
                                            <i class="ti-file-excel"></i>
                                        </a> --}}
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Tidak ada data proposal.</td>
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