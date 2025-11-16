@extends('layouts.app')

@section('title', 'Mitra Proposal')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Proposal</a></li>
    <li class="breadcrumb-item active">Mitra</li>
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
                        <div class="step-circle filled-warning">
                            <span>!</span>
                        </div>
                        <div class="step-label step-label-warning">Penambahan Mitra</div>
                    </div>
                    <div class="step-connector"></div>
                    <div class="step-item">
                        <div class="step-circle">
                            <span>4</span>
                        </div>
                        <div class="step-label">Pembuatan RAB</div>
                    </div>
                    <div class="step-connector"></div>
                    <div class="step-item">
                        <div class="step-circle">
                            <span>5</span>
                        </div>
                        <div class="step-label">Pembuatan Output Rencana</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-handshake me-1"></i> Mitra Proposal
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
                            <strong class="fs-6">Perhatian:</strong> Mitra diperlukan: {{ $proposal->skemaHibah->mitra_required ? 'Ya' : 'Tidak' }}<br>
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
                                        <th scope="col">Nama Mitra</th>
                                        <th scope="col">Jenis</th>
                                        <th scope="col">Kerjasama</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($proposal->mitra as $index => $mitraRelasi)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td style="max-width: 200px;">
                                                <div class="text-truncate" title="{{ $mitraRelasi->mitra->nama ?? 'N/A' }}">{{ $mitraRelasi->mitra->nama ?? 'N/A' }}</div>
                                            </td>
                                            <td>{{ $mitraRelasi->mitra->jenis ?? 'N/A' }}</td>
                                            <td>{{ $mitraRelasi->bentuk_kerjasama ?? '-' }}</td>
                                            <td>
                                                @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus mitra ini?')"
                                                          action="{{ route('proposal.mitra.remove', [$proposal, $mitraRelasi]) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="btn btn-sm btn-outline-danger" title="Hapus Mitra">
                                                            <i class="ti-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">Belum ada mitra ditambahkan.</td>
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
                                    <i class="ti-plus me-1"></i> Tambah Mitra Terdaftar
                                </div>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('proposal.mitra.add', $proposal) }}">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="mitra_id" class="form-label">Mitra</label>
                                        <select name="mitra_id" id="mitra_id" class="form-select form-control form-control-lg @error('mitra_id') is-invalid @enderror" required>
                                            <option value="">Pilih Mitra</option>
                                            @foreach($mitras as $mitra)
                                                <option value="{{ $mitra->id }}">{{ $mitra->nama }} ({{ $mitra->jenis }})</option>
                                            @endforeach
                                        </select>
                                        @error('mitra_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="bentuk_kerjasama" class="form-label">Bentuk Kerjasama</label>
                                        <input name="bentuk_kerjasama" id="bentuk_kerjasama" class="form-control @error('bentuk_kerjasama') is-invalid @enderror" placeholder="Validasi, uji coba, dsb.">
                                        @error('bentuk_kerjasama')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                    <button class="btn btn-primary w-100">
                                        <i class="ti-plus me-1"></i> Tambah Mitra
                                    </button>
                                    @endif
                                </form>
                            </div>
                        </div>

                        <div class="card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="caption">
                                    <i class="ti-plus me-1"></i> Buat Mitra Baru
                                </div>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('proposal.mitra.add', $proposal) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="create_new">

                                    <div class="mb-3">
                                        <label for="nama" class="form-label">Nama Mitra</label>
                                        <input name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" required>
                                        @error('nama')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="jenis" class="form-label">Jenis</label>
                                        <select name="jenis" id="jenis" class="form-select form-control form-control-lg @error('jenis') is-invalid @enderror">
                                            @foreach(['industri', 'masyarakat', 'pemerintah', 'asosiasi', 'lainnya'] as $jenis)
                                                <option value="{{ $jenis }}">{{ ucfirst($jenis) }}</option>
                                            @endforeach
                                        </select>
                                        @error('jenis')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="kontak" class="form-label">Kontak</label>
                                        <input name="kontak" id="kontak" class="form-control @error('kontak') is-invalid @enderror">
                                        @error('kontak')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="alamat" class="form-label">Alamat</label>
                                        <input name="alamat" id="alamat" class="form-control @error('alamat') is-invalid @enderror">
                                        @error('alamat')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="bentuk_kerjasama_baru" class="form-label">Bentuk Kerjasama</label>
                                        <input name="bentuk_kerjasama" id="bentuk_kerjasama_baru" class="form-control @error('bentuk_kerjasama') is-invalid @enderror">
                                        @error('bentuk_kerjasama')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                    <button class="btn btn-success w-100">
                                        <i class="ti-check me-1"></i> Simpan Mitra Baru
                                    </button>
                                    @endif
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a class="btn btn-secondary" href="{{ route('proposal.members', $proposal) }}">
                        <i class="ti-arrow-left me-1"></i> Kembali ke Anggota
                    </a>
                    @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                    <a class="btn btn-primary" href="{{ route('proposal.rab', $proposal) }}">
                        Lanjut ke RAB <i class="ti-arrow-right ms-1"></i>
                    </a>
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