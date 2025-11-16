@extends('layouts.app')

@section('title', 'Lihat Penilaian')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Seleksi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('seleksi.rev_daftar') }}">Daftar Review</a></li>
    <li class="breadcrumb-item active">Lihat Nilai</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-clipboard me-1"></i> Detail Penilaian Proposal
                </div>
                <span class="badge bg-primary" style="color: white;">{{ $penugasan->proposal->kode }}</span>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="caption">
                                    <i class="ti-star me-1"></i> Detail Penilaian
                                </div>
                            </div>
                            <div class="card-body">
                                @if($penugasan->penilaian->isNotEmpty())
                                    @foreach($penugasan->penilaian as $penilaian)
                                    <div class="mb-4">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>Reviewer:</strong> {{ $penugasan->reviewer->name ?? 'N/A' }}</p>
                                                <p class="mb-1"><strong>Total Skor:</strong> {{ $penilaian->total_skor ?? '-' }}</p>
                                                <p class="mb-1"><strong>Rekomendasi:</strong>
                                                    <span class="badge
                                                        @if($penilaian->rekomendasi === 'diterima') bg-success
                                                        @elseif($penilaian->rekomendasi === 'ditolak') bg-danger
                                                        @else bg-warning
                                                        @endif
                                                        text-white
                                                    ">{{ ucfirst($penilaian->rekomendasi) }}</span>
                                                </p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-0"><strong>Catatan Penilaian:</strong><br>
                                                <span class="fs-6">{{ $penilaian->catatan ?? '-' }}</span></p>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                @else
                                    <div class="alert alert-warning text-center">
                                        Belum ada penilaian untuk proposal ini.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="caption">
                                    <i class="ti-info me-1"></i> Detail Proposal
                                </div>
                            </div>
                            <div class="card-body">
                                <h5 class="fw-bold">{{ $penugasan->proposal->judul }}</h5>
                                <p class="text-muted mb-2">
                                    <strong class="fs-6">Ringkasan:</strong><br>
                                    <span class="fs-6">{{ $penugasan->proposal->ringkasan }}</span>
                                </p>

                                <div class="table-responsive">
                                    <table class="table table-borderless small">
                                        <tr>
                                            <td width="40%"><strong>Nama Ketua</strong></td>
                                            <td class="fs-6">{{ $penugasan->proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Skema</strong></td>
                                            <td class="fs-6">{{ $penugasan->proposal->skemaHibah->nama_skema ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Tanggal Pengajuan</strong></td>
                                            <td class="fs-6">{{ $penugasan->proposal->created_at ? $penugasan->proposal->created_at->format('d/m/Y') : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Status</strong></td>
                                            <td>
                                                <span class="badge bg-{{ $penugasan->proposal->status_badge_class }} text-white">{{ $penugasan->proposal->status_label }}</span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>

                                <h6 class="mt-4 mb-2">Anggota Tim</h6>
                                <ul class="list-group list-group-flush">
                                    @forelse($penugasan->proposal->anggota as $anggota)
                                    <li class="list-group-item p-2">
                                        <div class="d-flex justify-content-between">
                                            <span>{{ $anggota->user->nama_lengkap ?? '-' }}</span>
                                            <span class="badge bg-secondary text-white">{{ ucfirst(str_replace('_', ' ', $anggota->peran)) }}</span>
                                        </div>
                                    </li>
                                    @empty
                                    <li class="list-group-item p-2 text-muted">Tidak ada anggota</li>
                                    @endforelse
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between">
                    <a class="btn btn-secondary" href="{{ route('seleksi.rev_daftar') }}">
                        <i class="ti-arrow-left me-1"></i> Kembali ke Daftar
                    </a>
                    @if($penugasan->penilaian->isEmpty() && auth()->user()->hasRole('reviewer'))
                    <a class="btn btn-primary" href="{{ route('seleksi.rev_nilai', $penugasan) }}">
                        <i class="ti-pencil me-1"></i> Beri Penilaian
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection