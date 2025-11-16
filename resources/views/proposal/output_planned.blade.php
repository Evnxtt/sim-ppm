@extends('layouts.app')

@section('title', 'Output Rencana')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Proposal</a></li>
    <li class="breadcrumb-item active">Luaran</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Progress Bar -->
        <div class="card mb-3">
            <div class="card-body p-4">
                <div class="step-container">
                    <div class="step-item active">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Pembuatan Proposal</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item active">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Penambahan Anggota</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item active">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Penambahan Mitra</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item active">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Pembuatan RAB</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item active">
                        <div class="step-circle filled-warning">
                            <span>!</span>
                        </div>
                        <div class="step-label step-label-warning">Pembuatan Output Rencana</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-package me-1"></i> Output Rencana (Luaran)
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
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <strong class="fs-6">Informasi:</strong> Output rencana wajib diisi sesuai dengan skema hibah yang dipilih.
                            </div>
                        </div>
                    </div>

                    <!-- Display success or error messages -->
                    @if(session('success'))
                        <div class="alert alert-success" role="alert">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th scope="col">#</th>
                                            <th scope="col">Kanal</th>
                                            <th scope="col">Judul</th>
                                            <th scope="col">Level Mutu</th>
                                            <th scope="col">Tanggal</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($proposal->luaranProposal as $index => $output)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ ucfirst(str_replace('_', ' ', $output->kanal)) }}</td>
                                            <td style="max-width: 200px;">
                                                <div class="text-truncate" title="{{ $output->judul }}">{{ $output->judul }}</div>
                                            </td>
                                            <td>{{ $output->level_mutu ?? '-' }}</td>
                                            <td>{{ $output->tanggal ? $output->tanggal->format('d/m/Y') : '-' }}</td>
                                            <td>
                                                <span class="badge bg-primary">{{ $output->status_verifikasi ?? 'draft' }}</span>
                                            </td>
                                            <td>
                                                @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                                <form action="{{ route('luaran.planned.remove', [$proposal, $output]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Output"
                                                            onclick="return confirm('Yakin ingin menghapus output rencana ini?')">
                                                        <i class="ti-trash"></i>
                                                    </button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">Belum ada output rencana ditambahkan.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card mb-3">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-plus me-1"></i> Tambah Output Rencana
                                    </div>
                                </div>
                                <div class="card-body">
                                    <form action="{{ route('luaran.planned.add', $proposal->id) }}" method="POST">
                                        @csrf
                                        <div class="mb-3">
                                            <label for="kanal" class="form-label">Kanal Output</label>
                                            <select name="kanal" id="kanal" class="form-select form-control form-control-lg @error('kanal') is-invalid @enderror" required>
                                                <option value="">Pilih Kanal</option>
                                                <option value="jurnal" {{ old('kanal') == 'jurnal' ? 'selected' : '' }}>
                                                    Artikel Jurnal
                                                </option>
                                                <option value="prosiding" {{ old('kanal') == 'prosiding' ? 'selected' : '' }}>
                                                    Prosiding Seminar
                                                </option>
                                                <option value="paten" {{ old('kanal') == 'paten' ? 'selected' : '' }}>
                                                    Hak Kekayaan Intelektual (Patent/HKI)
                                                </option>
                                                <option value="buku" {{ old('kanal') == 'buku' ? 'selected' : '' }}>
                                                    Buku/Modul
                                                </option>
                                                <option value="produk" {{ old('kanal') == 'produk' ? 'selected' : '' }}>
                                                    Produk/Jasa
                                                </option>
                                                <option value="ttg" {{ old('kanal') == 'ttg' ? 'selected' : '' }}>
                                                    Teknologi Tepat Guna
                                                </option>
                                            </select>
                                            @error('kanal')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="judul" class="form-label">Judul Output</label>
                                            <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror"
                                                   value="{{ old('judul') }}" required placeholder="Judul output yang direncanakan">
                                            @error('judul')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="level_mutu" class="form-label">Level Mutu</label>
                                            <input type="text" name="level_mutu" id="level_mutu" class="form-control @error('level_mutu') is-invalid @enderror"
                                                   value="{{ old('level_mutu') }}" placeholder="Mis: Sinta 2, Q2, etc.">
                                            @error('level_mutu')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="url" class="form-label">URL/Tautan</label>
                                            <input type="url" name="url" id="url" class="form-control @error('url') is-invalid @enderror"
                                                   value="{{ old('url') }}" placeholder="https://contoh.com">
                                            @error('url')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="tanggal" class="form-label">Tanggal</label>
                                            <input type="date" name="tanggal" id="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                                                   value="{{ old('tanggal') }}">
                                            @error('tanggal')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="ti-plus me-1"></i> Tambah Output Rencana
                                        </button>
                                        @endif
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary" href="{{ route('proposal.rab', $proposal) }}">
                            <i class="ti-arrow-left me-1"></i> Kembali ke RAB
                        </a>
                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                        <form action="{{ route('proposal.submit', $proposal) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success"
                                    onclick="return confirm('Yakin ingin mengajukan proposal ini?')">
                                <i class="ti-upload me-1"></i> Submit Proposal
                            </button>
                        </form>
                        @endif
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