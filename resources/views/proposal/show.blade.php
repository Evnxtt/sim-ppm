@extends('layouts.app')

@section('title', 'Detail Proposal')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Proposal</a></li>
    <li class="breadcrumb-item active">Detail</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Progress Bar - Tampilkan hanya jika status bukan draft -->
        @if($proposal->status !== 'draft')
        <div class="card mb-3">
            <div class="card-body p-4">
                <div class="step-container">
                    <div class="step-item">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Pembuatan Proposal</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Penambahan Anggota</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Penambahan Mitra</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Pembuatan RAB</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Pembuatan Output Rencana</div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-info me-1"></i> Detail Proposal
                </div>
                <span class="badge bg-primary" style="color: white;">{{ $proposal->kode }}</span>
            </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5 class="fw-bold">{{ $proposal->judul }}</h5>
                            <p class="text-muted mb-2">
                                <strong class="fs-6">Skema:</strong> <span class="fs-6">{{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}</span><br>
                                <strong class="fs-6">Ketua:</strong> <span class="fs-6">{{ $proposal->dosenKetua->name ?? 'N/A' }}</span><br>
                                <strong class="fs-6">Program Studi:</strong> <span class="fs-6">{{ $proposal->prodi->nama ?? 'N/A' }}</span><br>
                                <strong class="fs-6">Jurusan:</strong> <span class="fs-6">{{ $proposal->prodi->jurusan->nama ?? 'N/A' }}</span><br>
                                <strong class="fs-6">Status:</strong>
                                <span class="badge
                                    @if(in_array($proposal->status, ['draft', 'revisi'])) bg-secondary
                                    @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) bg-info
                                    @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) bg-success
                                    @elseif(in_array($proposal->status, ['monev', 'selesai'])) bg-primary
                                    @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) bg-danger
                                    @else bg-secondary
                                    @endif
                                " style="color: white;">{{ $proposal->status }}</span>
                            </p>
                            <div class="mb-3">
                                <strong class="fs-6">Ringkasan:</strong>
                                <p class="fs-6">{{ $proposal->ringkasan }}</p>
                            </div>
                            @if($proposal->bidang)
                            <p class="mb-1"><strong class="fs-6">Bidang:</strong> <span class="fs-6">{{ $proposal->bidang }}</span></p>
                            @endif
                            @if($proposal->kata_kunci)
                            <p class="mb-1"><strong class="fs-6">Kata Kunci:</strong> <span class="fs-6">{{ $proposal->kata_kunci }}</span></p>
                            @endif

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
                                <strong class="fs-6">Alasan Revisi:</strong><br>
                                <span class="fs-6">{{ $latestRevisi->reason ?? 'Tidak ada alasan' }}</span>
                            </div>
                            @endif

                            @if($latestTolak)
                            <div class="alert alert-danger">
                                <strong class="fs-6">Alasan Penolakan:</strong><br>
                                <span class="fs-6">{{ $latestTolak->reason ?? 'Tidak ada alasan' }}</span>
                            </div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <i class="ti-stats-up me-1"></i> Detail Finansial
                                </div>
                                <div class="card-body">
                                    <p class="mb-1"><strong class="fs-6">Total Usulan:</strong> <span class="fs-6">Rp {{ number_format($proposal->total_usulan ?? 0, 0, ',', '.') }}</span></p>
                                    <p class="mb-1"><strong class="fs-6">Plafon Maksimal:</strong> <span class="fs-6">Rp {{ number_format($proposal->skemaHibah->plafon_maks ?? 0, 0, ',', '.') }}</span></p>
                                </div>
                            </div>
                        </div>
                    </div>

                            <!-- Mitra Section -->
                    @if($proposal->mitra->isNotEmpty())
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-direction-alt me-1"></i> Daftar Mitra
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th scope="col" class="text-center" style="width: 5%;">#</th>
                                                    <th scope="col" style="width: 35%;">Nama Mitra</th>
                                                    <th scope="col" style="width: 25%;">Jenis</th>
                                                    <th scope="col" style="width: 35%;">Kerjasama</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($proposal->mitra as $index => $mitraRelasi)
                                                <tr>
                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                    <td>{{ $mitraRelasi->mitra->nama ?? 'N/A' }}</td>
                                                    <td>{{ $mitraRelasi->mitra->jenis ?? 'N/A' }}</td>
                                                    <td>{{ $mitraRelasi->bentuk_kerjasama ?? '-' }}</td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted py-4">Belum ada mitra ditambahkan.</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Anggota Section -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-user me-1"></i> Daftar Anggota
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th scope="col" class="text-center" style="width: 5%;">#</th>
                                                    <th scope="col" style="width: 40%;">Nama</th>
                                                    <th scope="col" style="width: 35%;">Role</th>
                                                    <th scope="col" class="text-center" style="width: 20%;">Kontribusi (%)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($proposal->anggota as $index => $anggota)
                                                <tr>
                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                    <td>{{ $anggota->user->name ?? 'N/A' }}</td>
                                                    <td>{{ ucfirst(str_replace('_', ' ', $anggota->peran)) }}</td>
                                                    <td class="text-center">{{ $anggota->kontribusi_persen ?? 0 }}%</td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="4" class="text-center text-muted py-4">Belum ada anggota ditambahkan.</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                            <tfoot class="table-dark fw-bold">
                                                <tr>
                                                    <td colspan="3" class="text-end">Total Kontribusi:</td>
                                                    <td class="text-center">{{ $proposal->anggota->sum('kontribusi_persen') }}%</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Output Rencana Section -->
                    @if($proposal->luaranProposal->isNotEmpty())
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-package me-1"></i> Output Rencana
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th scope="col" class="text-center" style="width: 5%;">#</th>
                                                    <th scope="col" style="width: 25%;">Kanal</th>
                                                    <th scope="col" style="width: 30%;">Judul</th>
                                                    <th scope="col" class="text-center" style="width: 20%;">Level Mutu</th>
                                                    <th scope="col" class="text-center" style="width: 20%;">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($proposal->luaranProposal as $index => $luaran)
                                                <tr>
                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                    <td>{{ $luaran->kanal ? ucfirst(str_replace('_', ' ', $luaran->kanal)) : '-' }}</td>
                                                    <td>{{ $luaran->judul ?? '-' }}</td>
                                                    <td class="text-center">{{ $luaran->level_mutu ?? '-' }}</td>
                                                    <td class="text-center">{{ $luaran->status_verifikasi ?? 'draft' }}</td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="5" class="text-center text-muted py-4">Belum ada output rencana.</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- RAB Section -->
                    @if($proposal->rabItems->isNotEmpty())
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-money me-1"></i> Rencana Anggaran Biaya (RAB)
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th scope="col" class="text-center" style="width: 5%;">#</th>
                                                    <th scope="col" style="width: 30%;">Komponen</th>
                                                    <th scope="col" style="width: 35%;">Uraian</th>
                                                    <th scope="col" class="text-center" style="width: 8%;">Qty</th>
                                                    <th scope="col" class="text-end" style="width: 12%;">Harga Satuan</th>
                                                    <th scope="col" class="text-end" style="width: 15%;">Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($proposal->rabItems as $index => $rabItem)
                                                <tr>
                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                    <td>{{ $rabItem->komponenRab->nama ?? 'N/A' }}</td>
                                                    <td>{{ $rabItem->uraian ?? '-' }}</td>
                                                    <td class="text-center">{{ $rabItem->qty ?? 0 }}</td>
                                                    <td class="text-end">Rp {{ number_format($rabItem->harga_satuan ?? 0, 0, ',', '.') }}</td>
                                                    <td class="text-end">Rp {{ number_format(($rabItem->qty ?? 0) * ($rabItem->harga_satuan ?? 0), 0, ',', '.') }}</td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="6" class="text-center text-muted py-4">Belum ada RAB.</td>
                                                </tr>
                                                @endforelse
                                            </tbody>
                                            <tfoot class="table-dark fw-bold">
                                                <tr>
                                                    <td colspan="5" class="text-end">Total:</td>
                                                    <td class="text-end">Rp {{ number_format($proposal->rabItems->sum(function($item) {
                                                        return ($item->qty ?? 0) * ($item->harga_satuan ?? 0);
                                                    }), 0, ',', '.') }}</td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Nilai dan Catatan Penilaian Section -->
                    @if($proposal->penugasanReviewer->isNotEmpty())
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-bar-chart me-1"></i> Hasil Penilaian
                                    </div>
                                </div>
                                <div class="card-body">
                                    @forelse($proposal->penugasanReviewer as $penugasan)
                                        @forelse($penugasan->penilaian as $penilaian)
                                        <div class="mb-3">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <p class="mb-1"><strong>Reviewer:</strong> {{ $penugasan->reviewer->name ?? 'N/A' }}</p>
                                                    <p class="mb-1"><strong>Nilai:</strong> {{ $penilaian->total_skor ?? '-' }}</p>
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
                                        @empty
                                        <div class="text-center text-muted py-4">Belum ada penilaian dari reviewer.</div>
                                        @endforelse
                                    @empty
                                    <div class="text-center text-muted py-4">Belum ada penugasan reviewer.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Tombol Aksi -->
                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary" href="{{ route('proposal.index') }}">
                            <i class="ti-arrow-left me-1"></i> Kembali ke Daftar
                        </a>
                        <div class="btn-group" role="group">
                            @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                <a class="ml-2 btn btn-primary" href="{{ route('proposal.edit', $proposal) }}">
                                    <i class="ti-pencil me-1"></i> Edit Proposal
                                </a>
                                <a class="ml-2 btn btn-info" href="{{ route('proposal.members', $proposal) }}">
                                    <i class="ti-user me-1"></i> Edit Anggota
                                </a>
                                <a class="ml-2 btn btn-warning" href="{{ route('proposal.mitra', $proposal) }}">
                                    <i class="ti-handshake me-1"></i> Edit Mitra
                                </a>
                                <a class="ml-2 btn btn-success" href="{{ route('proposal.rab', $proposal) }}">
                                    <i class="ti-money me-1"></i> Edit RAB
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.step-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
    position: relative;
}

.step-circle {
    width: 40px;
    height: 40px;
    border: 2px solid #dee2e6; /* Warna outline abu-abu terang */
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #fff;
    color: #6c757d;
    font-weight: bold;
    z-index: 2;
    position: relative;
}

.step-circle.filled {
    background-color: #ffc107; /* Warna kuning bootstrap warning */
    border-color: #ffc107; /* Warna kuning bootstrap warning */
    color: #212529; /* Warna teks tetap gelap agar kontras */
}

.step-label {
    font-size: 0.85rem;
    text-align: center;
    color: #495057;
    margin-top: 8px;
}

.step-item.active .step-label {
    font-weight: bold;
    color: #ffc107; /* Warna kuning bootstrap warning */
}

.step-item.active .step-circle {
    background-color: #ffc107; /* Latar belakang lingkaran menjadi kuning saat aktif */
    border-color: #ffc107; /* Border lingkaran menjadi kuning saat aktif */
    color: #212529; /* Teks dalam lingkaran menjadi hitam agar kontras dengan kuning */
}

.step-connector {
    flex: 1;
    height: 2px;
    background-color: #dee2e6;
    position: relative;
    top: 21px; /* Sesuaikan dengan posisi tengah lingkaran */
    z-index: 0;
}

.step-container {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    width: 100%;
    position: relative;
}

/* Garis yang menunjukkan progress selesai */
.step-connector.completed {
    background-color: #ffc107; /* Warna kuning bootstrap warning */
}

/* Spesifik yang lebih tinggi untuk filled-green agar tidak ditimpa oleh active */
.step-item:not(.active) .step-circle.filled-green,
.step-circle.filled-green {
    background-color: #28a745 !important; /* Warna hijau sukses */
    border-color: #28a745 !important; /* Warna hijau sukses */
    color: white !important; /* Teks putih untuk kontras dengan hijau */
}

/* Menjadikan label untuk langkah hijau juga berwarna hijau */
.step-item:not(.active) .step-label.step-label-green,
.step-label.step-label-green {
    color: #28a745 !important;
    font-weight: bold !important;
}

/* Spesifik yang lebih tinggi untuk filled-warning agar tidak ditimpa oleh active */
.step-item:not(.active) .step-circle.filled-warning,
.step-circle.filled-warning {
    background-color: #ffc107 !important; /* Warna kuning warning */
    border-color: #ffc107 !important; /* Warna kuning warning */
    color: #212529 !important; /* Teks hitam untuk kontras dengan kuning */
}

/* Menjadikan label untuk langkah warning juga berwarna kuning */
.step-item:not(.active) .step-label.step-label-warning,
.step-label.step-label-warning {
    color: #ffc107 !important;
    font-weight: bold !important;
}

.step-connector.completed-green {
    background-color: #28a745; /* Warna hijau untuk garis yang selesai */
}

.step-connector.completed-warning {
    background-color: #ffc107; /* Warna kuning untuk garis warning */
}
</style>
@endpush
@endsection