@extends('layouts.app')

@section('title', 'RAB Proposal')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Proposal</a></li>
    <li class="breadcrumb-item active">RAB</li>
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
                        <div class="step-circle filled-warning">
                            <span>!</span>
                        </div>
                        <div class="step-label step-label-warning">Pembuatan RAB</div>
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
                    <i class="ti-money me-1"></i> Rencana Anggaran Biaya (RAB)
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
                            <div class="row">
                                <div class="col-6">
                                    <div class="card bg-light">
                                        <div class="card-body text-center p-2">
                                            <small class="text-muted">Total Usulan</small><br>
                                            <strong>Rp {{ number_format($proposal->rabItems->sum('subtotal'), 0, ',', '.') }}</strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="card bg-info text-white">
                                        <div class="card-body text-center p-2">
                                            <small>Maksimum</small><br>
                                            <strong>Rp {{ number_format($proposal->skemaHibah->plafon_maks ?? 0, 0, ',', '.') }}</strong>
                                        </div>
                                    </div>
                                </div>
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
                            <div class="card mb-3">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-files me-1"></i> Daftar Item RAB
                                    </div>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="thead-dark">
                                                <tr>
                                                    <th scope="col" class="text-center" style="width: 5%;">#</th>
                                                    <th scope="col" style="width: 15%;">Komponen</th>
                                                    <th scope="col" style="width: 25%;">Uraian</th>
                                                    <th scope="col" class="text-center" style="width: 8%;">Qty</th>
                                                    <th scope="col" class="text-end" style="width: 15%;">Harga Satuan</th>
                                                    <th scope="col" class="text-end" style="width: 15%;">Subtotal</th>
                                                    <th scope="col" class="text-center" style="width: 7%;">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($proposal->rabItems as $index => $item)
                                                <tr>
                                                    <td class="text-center">{{ $index + 1 }}</td>
                                                    <td>{{ $item->komponenRab->nama ?? 'N/A' }}</td>
                                                    <td>
                                                        <div class="text-truncate" title="{{ $item->uraian }}">{{ $item->uraian }}</div>
                                                    </td>
                                                    <td class="text-center">{{ $item->qty }}</td>
                                                    <td class="text-end">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                                    <td class="text-end">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                                    <td class="text-center">
                                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                                        <form action="{{ route('proposal.rab.remove', [$proposal, $item]) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Item RAB"
                                                                    onclick="return confirm('Yakin ingin menghapus item RAB ini?')">
                                                                <i class="ti-trash"></i>
                                                            </button>
                                                        </form>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr>
                                                    <td colspan="7" class="text-center text-muted py-4">Belum ada item RAB ditambahkan.</td>
                                                </tr>
                                                @endforelse
                                                @if($proposal->rabItems->isNotEmpty())
                                                <tr class="table-active fw-bold">
                                                    <td colspan="5" class="text-end">TOTAL:</td>
                                                    <td class="text-end">Rp {{ number_format($proposal->rabItems->sum('subtotal'), 0, ',', '.') }}</td>
                                                    <td></td>
                                                </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card mb-3">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-plus me-1"></i> Tambah Item RAB
                                    </div>
                                </div>
                                <div class="card-body">
                                    <form action="{{ route('proposal.rab.add', $proposal) }}" method="POST">
                                        @csrf
                                        <div class="mb-3">
                                            <label for="komponen_rab_id" class="form-label">Komponen RAB</label>
                                            <select name="komponen_rab_id" id="komponen_rab_id" class="form-select form-control form-control-lg @error('komponen_rab_id') is-invalid @enderror" required>
                                                <option value="">Pilih Komponen</option>
                                                @foreach($komponenRabs as $komponen)
                                                <option value="{{ $komponen->id }}" {{ old('komponen_rab_id') == $komponen->id ? 'selected' : '' }}>
                                                    {{ $komponen->nama }} ({{ ucfirst($komponen->kategori) }})
                                                </option>
                                                @endforeach
                                            </select>
                                            @error('komponen_rab_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="uraian" class="form-label">Uraian</label>
                                            <input type="text" name="uraian" id="uraian" class="form-control @error('uraian') is-invalid @enderror"
                                                   value="{{ old('uraian') }}" required placeholder="Contoh: Honor Narasumber">
                                            @error('uraian')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="qty" class="form-label">Jumlah</label>
                                                    <input type="number" name="qty" id="qty" class="form-control @error('qty') is-invalid @enderror"
                                                           value="{{ old('qty', 1) }}" min="1" required>
                                                    @error('qty')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="harga_satuan" class="form-label">Harga Satuan</label>
                                                    <input type="number" name="harga_satuan" id="harga_satuan" class="form-control @error('harga_satuan') is-invalid @enderror"
                                                           value="{{ old('harga_satuan', 0) }}" min="0" required>
                                                    @error('harga_satuan')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>

                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="ti-plus me-1"></i> Tambah Item RAB
                                        </button>
                                        @endif
                                    </form>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="caption">
                                        <i class="ti-info-alt me-1"></i> Aturan RAB Skema
                                    </div>
                                </div>
                                <div class="card-body">
                                    @if($proposal->skemaHibah && $proposal->skemaHibah->skemaRabRule)
                                    <ul class="list-unstyled">
                                        @if($proposal->skemaHibah->skemaRabRule->cap_total)
                                        <li class="fs-6 mb-2"><strong>Total:</strong> Maks Rp {{ number_format($proposal->skemaHibah->skemaRabRule->cap_total, 0, ',', '.') }}</li>
                                        @endif
                                        @if($proposal->skemaHibah->skemaRabRule->cap_honor)
                                        <li class="fs-6 mb-2"><strong>Honor:</strong> Maks Rp {{ number_format($proposal->skemaHibah->skemaRabRule->cap_honor, 0, ',', '.') }}</li>
                                        @endif
                                        @if($proposal->skemaHibah->skemaRabRule->cap_bahan)
                                        <li class="fs-6 mb-2"><strong>Bahan:</strong> Maks Rp {{ number_format($proposal->skemaHibah->skemaRabRule->cap_bahan, 0, ',', '.') }}</li>
                                        @endif
                                        @if($proposal->skemaHibah->skemaRabRule->cap_perjalanan)
                                        <li class="fs-6 mb-2"><strong>Perjalanan:</strong> Maks Rp {{ number_format($proposal->skemaHibah->skemaRabRule->cap_perjalanan, 0, ',', '.') }}</li>
                                        @endif
                                        @if($proposal->skemaHibah->skemaRabRule->pct_honor_max)
                                        <li class="fs-6 mb-2"><strong>Maks Honor:</strong> {{ $proposal->skemaHibah->skemaRabRule->pct_honor_max }}% dari total</li>
                                        @endif
                                        @if($proposal->skemaHibah->skemaRabRule->pct_perjalanan_max)
                                        <li class="fs-6 mb-2"><strong>Maks Perjalanan:</strong> {{ $proposal->skemaHibah->skemaRabRule->pct_perjalanan_max }}% dari total</li>
                                        @endif
                                    </ul>
                                    @else
                                    <p class="text-muted fs-6">Tidak ada aturan spesifik untuk skema ini.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary" href="{{ route('proposal.mitra', $proposal) }}">
                            <i class="ti-arrow-left me-1"></i> Kembali ke Mitra
                        </a>
                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                        <a class="btn btn-primary" href="{{ route('proposal.output_planned', $proposal) }}">
                            Lanjut ke Output Rencana <i class="ti-arrow-right ms-1"></i>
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