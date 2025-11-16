@extends('layouts.app')

@section('title', 'Buat Proposal Baru')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">PPM</a></li>
    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Proposal</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-10 mx-auto">
        <!-- Progress Bar -->
        <div class="card mb-3">
            <div class="card-body p-4">
                <div class="step-container">
                    <div class="step-item active">
                        <div class="step-circle filled">
                            <span>!</span>
                        </div>
                        <div class="step-label">Pembuatan Proposal</div>
                    </div>
                    <div class="step-connector"></div>
                    <div class="step-item">
                        <div class="step-circle">
                            <span>2</span>
                        </div>
                        <div class="step-label">Penambahan Anggota</div>
                    </div>
                    <div class="step-connector"></div>
                    <div class="step-item">
                        <div class="step-circle">
                            <span>3</span>
                        </div>
                        <div class="step-label">Penambahan Mitra</div>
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
                    <i class="ti-plus me-1"></i> Buat Proposal Baru
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('proposal.store') }}" method="POST">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="skema_hibah_id" class="form-label">Skema *</label>
                                <select name="skema_hibah_id" id="skema_hibah_id" class="form-select form-control form-control-lg @error('skema_hibah_id') is-invalid @enderror" required>
                                    <option value="">Pilih Skema</option>
                                    @foreach($skemas as $skema)
                                        <option value="{{ $skema->id }}" {{ old('skema_hibah_id') == $skema->id ? 'selected' : '' }}>
                                            {{ $skema->nama_skema }} - {{ $skema->jenis }} ({{ $skema->kegiatan->tahun_anggaran ?? $skema->tahun_anggaran }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('skema_hibah_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="prodi_id" class="form-label">Program Studi</label>
                                <select name="prodi_id" id="prodi_id" class="form-select form-control form-control-lg @error('prodi_id') is-invalid @enderror">
                                    <option value="">Pilih Program Studi</option>
                                    @foreach($prodies as $prodi)
                                        <option value="{{ $prodi->id }}" {{ old('prodi_id') == $prodi->id ? 'selected' : '' }}>
                                            {{ $prodi->nama }} - {{ $prodi->jurusan->nama ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('prodi_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="mitra_required" class="form-label">Wajib Mitra</label>
                                <select name="mitra_required" id="mitra_required" class="form-select form-control form-control-lg @error('mitra_required') is-invalid @enderror">
                                    <option value="0" {{ old('mitra_required', 0) == '0' ? 'selected' : '' }}>Tidak</option>
                                    <option value="1" {{ old('mitra_required', 0) == '1' ? 'selected' : '' }}>Ya</option>
                                </select>
                                @error('mitra_required')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="judul" class="form-label">Judul *</label>
                        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror"
                               value="{{ old('judul') }}" required>
                        @error('judul')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="ringkasan" class="form-label">Ringkasan *</label>
                        <textarea name="ringkasan" id="ringkasan" class="form-control @error('ringkasan') is-invalid @enderror" rows="4" required>{{ old('ringkasan') }}</textarea>
                        @error('ringkasan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bidang" class="form-label">Bidang Fokus</label>
                                <input type="text" name="bidang" id="bidang" class="form-control @error('bidang') is-invalid @enderror"
                                       value="{{ old('bidang') }}">
                                @error('bidang')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kata_kunci" class="form-label">Kata Kunci</label>
                                <input type="text" name="kata_kunci" id="kata_kunci" class="form-control @error('kata_kunci') is-invalid @enderror"
                                       value="{{ old('kata_kunci') }}" placeholder="pisahkan dengan koma">
                                @error('kata_kunci')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary" href="{{ route('proposal.index') }}">
                            <i class="ti-arrow-left me-1"></i> Batal
                        </a>
                        @can('create_proposals')
                            <button type="submit" class="btn btn-primary">
                                <i class="ti-check me-1"></i> Simpan & Lanjut ke Langkah Selanjutnya
                            </button>
                        @endcan
                    </div>
                </form>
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
</style>
@endpush
@endsection