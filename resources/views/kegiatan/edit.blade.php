@extends('layouts.app')

@section('title', 'Edit Kegiatan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">PPM</a></li>
    <li class="breadcrumb-item"><a href="{{ route('kegiatan.index') }}">Kegiatan</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto"> {{-- Using mx-auto for centering --}}
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-pencil me-1"></i> Edit Kegiatan
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('kegiatan.update', $kegiatan) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Kegiatan</label>
                        <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" 
                               value="{{ old('nama', $kegiatan->nama) }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tahun_anggaran" class="form-label">Tahun Anggaran</label>
                                <input type="number" name="tahun_anggaran" id="tahun_anggaran" class="form-control @error('tahun_anggaran') is-invalid @enderror" 
                                       value="{{ old('tahun_anggaran', $kegiatan->tahun_anggaran) }}" min="1900" max="2100" required>
                                @error('tahun_anggaran')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select name="status" id="status" class="form-select form-control form-control-lg @error('status') is-invalid @enderror" required>
                                    <option value="">Pilih Status</option>
                                    <option value="draft" {{ old('status', $kegiatan->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="dibuka" {{ old('status', $kegiatan->status) == 'dibuka' ? 'selected' : '' }}>Dibuka</option>
                                    <option value="ditutup" {{ old('status', $kegiatan->status) == 'ditutup' ? 'selected' : '' }}>Ditutup</option>
                                    <option value="arsip" {{ old('status', $kegiatan->status) == 'arsip' ? 'selected' : '' }}>Arsip</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" id="tanggal_mulai" class="form-control @error('tanggal_mulai') is-invalid @enderror" 
                                       value="{{ old('tanggal_mulai', $kegiatan->tanggal_mulai->format('Y-m-d')) }}" required>
                                @error('tanggal_mulai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" id="tanggal_selesai" class="form-control @error('tanggal_selesai') is-invalid @enderror" 
                                       value="{{ old('tanggal_selesai', $kegiatan->tanggal_selesai->format('Y-m-d')) }}" required>
                                @error('tanggal_selesai')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary d-flex align-items-center" href="{{ route('kegiatan.index') }}"><i class="ti-arrow-left me-1"></i> Batal</a>
                        <button type="submit" class="btn btn-primary d-flex align-items-center"><i class="ti-check me-1"></i> Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection