@extends('layouts.app')

@section('title', 'Rekonsiliasi Laporan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('report.index') }}">Laporan</a></li>
    <li class="breadcrumb-item active">Rekonsiliasi</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-book"></i> Rekonsiliasi Laporan
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('report.rekonsiliasi.pdf') }}" class="btn btn-danger">
                        <i class="ti-file-pdf"></i> Export PDF
                    </a>
                    <a href="{{ route('report.rekonsiliasi.excel') }}" class="ml-2 btn btn-success">
                        <i class="ti-file-excel"></i> Export Excel
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Section: Proposals -->
                <div class="mb-4">
                    <h5 class="mb-3">Laporan Proposal</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="thead-dark">
                                <tr>
                                    <th scope="col">Kode</th>
                                    <th scope="col">Judul</th>
                                    <th scope="col">Ketua</th>
                                    <th scope="col">Skema</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Tgl Usul</th>
                                    <th scope="col">Total Usulan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proposals as $proposal)
                                <tr>
                                    <td>{{ $proposal->kode }}</td>
                                    <td>{{ $proposal->judul }}</td>
                                    <td>{{ $proposal->dosenKetua->name ?? 'N/A' }}</td>
                                    <td>{{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}</td>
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
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Tidak ada data proposal.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section: Financial Reports -->
                <div class="mb-4">
                    <h5 class="mb-3">Laporan Keuangan</h5>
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
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Tidak ada data SPJ.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section: Outcome Reports -->
                <div class="mb-4">
                    <h5 class="mb-3">Laporan Luaran</h5>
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
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Tidak ada data luaran.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Section: Progress Reports -->
                <div class="mb-4">
                    <h5 class="mb-3">Laporan Progres</h5>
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
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted">Tidak ada data logbook.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection