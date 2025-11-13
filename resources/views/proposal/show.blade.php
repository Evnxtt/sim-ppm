@extends('layouts.app')

@section('title', 'Detail Proposal')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Detail Proposal</h6>
                    <span class="badge bg-primary">{{ $proposal->kode }}</span>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>{{ $proposal->judul }}</h6>
                            <p class="text-muted small mb-1">
                                <strong>Skema:</strong> {{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}<br>
                                <strong>Ketua:</strong> {{ $proposal->dosenKetua->name ?? 'N/A' }}<br>
                                <strong>Program Studi:</strong> {{ $proposal->prodi->nama ?? 'N/A' }}<br>
                                <strong>Jurusan:</strong> {{ $proposal->prodi->jurusan->nama ?? 'N/A' }}<br>
                                <strong>Status:</strong>
                                <span class="badge
                                    @if(in_array($proposal->status, ['draft', 'revisi'])) bg-secondary
                                    @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) bg-info
                                    @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) bg-success
                                    @elseif(in_array($proposal->status, ['monev', 'selesai'])) bg-primary
                                    @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) bg-danger
                                    @else bg-secondary
                                    @endif
                                ">{{ $proposal->status }}</span>
                            </p>
                            <p><strong>Ringkasan:</strong><br>{{ $proposal->ringkasan }}</p>
                            @if($proposal->bidang)
                            <p><strong>Bidang:</strong> {{ $proposal->bidang }}</p>
                            @endif
                            @if($proposal->kata_kunci)
                            <p><strong>Kata Kunci:</strong> {{ $proposal->kata_kunci }}</p>
                            @endif
                            <p><strong>Mitra:</strong> 
                                @if($proposal->mitra->count() > 0)
                                    {{ $proposal->mitra->pluck('nama')->join(', ') }}
                                @else
                                    -
                                @endif
                            </p>
                            
                            <!-- Administrative verification reasons -->
                            @php
                                $latestRevisi = $proposal->statusLog
                                    ->where('status', 'revisi')
                                    ->sortByDesc('created_at')
                                    ->first();
                                
                                $latestTolak = $proposal->statusLog
                                    ->where('status', 'ditolak')
                                    ->sortByDesc('created_at')
                                    ->first();
                            @endphp
                            
                            @if($latestRevisi)
                            <div class="alert alert-warning">
                                <strong>Alasan Revisi:</strong><br>
                                {{ $latestRevisi->reason ?? 'Tidak ada alasan' }}
                            </div>
                            @endif
                            
                            @if($latestTolak)
                            <div class="alert alert-danger">
                                <strong>Alasan Penolakan:</strong><br>
                                {{ $latestTolak->reason ?? 'Tidak ada alasan' }}
                            </div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <strong>Detail Finansial:</strong><br>
                                <strong>Total Usulan:</strong> Rp {{ number_format($proposal->total_usulan ?? 0, 0, ',', '.') }}<br>
                                <strong>Plafon Maksimal:</strong> Rp {{ number_format($proposal->skemaHibah->plafon_maks ?? 0, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    <!-- Anggota Section -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6>Daftar Anggota</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nama</th>
                                            <th>Role</th>
                                            <th>Kontribusi (%)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($proposal->anggota as $index => $anggota)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $anggota->user->name ?? 'N/A' }}</td>
                                            <td>{{ ucfirst(str_replace('_', ' ', $anggota->peran)) }}</td>
                                            <td>{{ $anggota->kontribusi_persen ?? 0 }}%</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="4" class="text-muted">Belum ada anggota ditambahkan.</td>
                                        </tr>
                                        @endforelse
                                        <tr>
                                            <td colspan="3" class="text-end"><strong>Total Kontribusi:</strong></td>
                                            <td><strong>{{ $proposal->anggota->sum('kontribusi_persen') }}%</strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Penilaian Section -->
                    @if($proposal->penugasanReviewer->isNotEmpty())
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6>Penilaian Reviewer</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Reviewer</th>
                                            <th>Nilai</th>
                                            <th>Rekomendasi</th>
                                            <th>Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($proposal->penugasanReviewer as $index => $penugasan)
                                            @forelse($penugasan->penilaian as $penilaian)
                                            <tr>
                                                <td>{{ $index + 1 }}</td>
                                                <td>{{ $penugasan->reviewer->name ?? 'N/A' }}</td>
                                                <td>{{ $penilaian->total_skor ?? '-' }}</td>
                                                <td>
                                                    <span class="badge 
                                                        @if($penilaian->rekomendasi === 'diterima') bg-success
                                                        @elseif($penilaian->rekomendasi === 'ditolak') bg-danger
                                                        @else bg-warning
                                                        @endif
                                                    ">{{ ucfirst($penilaian->rekomendasi) }}</span>
                                                </td>
                                                <td>{{ $penilaian->catatan ?? '-' }}</td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="5" class="text-muted">Belum ada penilaian dari reviewer.</td>
                                            </tr>
                                            @endforelse
                                        @empty
                                        <tr>
                                            <td colspan="5" class="text-muted">Belum ada penugasan reviewer.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Rencana Luaran Section -->
                    @if($proposal->luaranProposal->isNotEmpty())
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6>Rencana Luaran</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Jenis Luaran</th>
                                            <th>Nama Luaran</th>
                                            <th>Target</th>
                                            <th>Capaian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($proposal->luaranProposal as $index => $luaran)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $luaran->jenis_luaran ?? '-' }}</td>
                                            <td>{{ $luaran->nama_luaran ?? '-' }}</td>
                                            <td>{{ $luaran->target ?? '-' }}</td>
                                            <td>{{ $luaran->capaian ?? '-' }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="5" class="text-muted">Belum ada rencana luaran.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- RAB Section -->
                    @if($proposal->rabItems->isNotEmpty())
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6>Rencana Anggaran Biaya (RAB)</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Komponen</th>
                                            <th>Jumlah</th>
                                            <th>Satuan</th>
                                            <th>Harga Satuan</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($proposal->rabItems as $index => $rabItem)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $rabItem->komponenRab->nama ?? $rabItem->uraian ?? '-' }}</td>
                                            <td>{{ $rabItem->jumlah ?? 0 }}</td>
                                            <td>{{ $rabItem->satuan ?? '-' }}</td>
                                            <td>Rp {{ number_format($rabItem->harga_satuan ?? 0, 0, ',', '.') }}</td>
                                            <td>Rp {{ number_format(($rabItem->jumlah ?? 0) * ($rabItem->harga_satuan ?? 0), 0, ',', '.') }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="6" class="text-muted">Belum ada RAB.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="5" class="text-end"><strong>Total:</strong></td>
                                            <td><strong>Rp {{ number_format($proposal->rabItems->sum(function($item) {
                                                return ($item->jumlah ?? 0) * ($item->harga_satuan ?? 0);
                                            }), 0, ',', '.') }}</strong></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Tombol Aksi -->
                    <div class="mt-3">
                        <a class="btn btn-secondary" href="{{ route('proposal.index') }}">Kembali ke Daftar</a>
                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                            <a class="btn btn-primary" href="{{ route('proposal.edit', $proposal) }}">Edit Proposal</a>
                            <a class="btn btn-info" href="{{ route('proposal.members', $proposal) }}">Edit Anggota</a>
                            <a class="btn btn-warning" href="{{ route('proposal.mitra', $proposal) }}">Edit Mitra</a>
                            <a class="btn btn-success" href="{{ route('proposal.rab', $proposal) }}">Edit RAB</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection