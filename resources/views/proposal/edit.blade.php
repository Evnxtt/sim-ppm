@extends('layouts.app')

@section('title', 'Edit Proposal')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Proposal</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="ti-pencil me-2"></i> Edit Proposal
                </h5>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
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

                <form action="{{ route('proposal.update', $proposal) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kegiatan_id" class="form-label">Kegiatan *</label>
                                <select name="kegiatan_id" id="kegiatan_id" class="form-select form-control form-control-lg @error('kegiatan_id') is-invalid @enderror" required>
                                    <option value="">Pilih Kegiatan</option>
                                    @foreach($kegiatans as $kegiatan)
                                        <option value="{{ $kegiatan->id }}" {{ old('kegiatan_id', $proposal->skemaHibah->kegiatan_id ?? null) == $kegiatan->id ? 'selected' : '' }}>
                                            {{ $kegiatan->nama }} ({{ $kegiatan->tahun_anggaran }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('kegiatan_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="skema_hibah_id" class="form-label">Skema *</label>
                                <select name="skema_hibah_id" id="skema_hibah_id" class="form-select form-control form-control-lg @error('skema_hibah_id') is-invalid @enderror" required>
                                    <option value="">Pilih Skema</option>
                                    @foreach($skemas as $skema)
                                        <option value="{{ $skema->id }}" {{ old('skema_hibah_id', $proposal->skema_hibah_id) == $skema->id ? 'selected' : '' }}>
                                            {{ $skema->nama_skema }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('skema_hibah_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="prodi_id" class="form-label">Program Studi</label>
                                <select name="prodi_id" id="prodi_id" class="form-select form-control form-control-lg @error('prodi_id') is-invalid @enderror">
                                    <option value="">Pilih Program Studi</option>
                                    @foreach($prodies as $prodi)
                                        <option value="{{ $prodi->id }}" {{ old('prodi_id', $proposal->prodi_id) == $prodi->id ? 'selected' : '' }}>
                                            {{ $prodi->nama }} - {{ $prodi->jurusan->nama ?? '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('prodi_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kode" class="form-label">Kode</label>
                                <input type="text" id="kode" class="form-control" value="{{ $proposal->kode }}" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="mitra_required" class="form-label">Wajib Mitra</label>
                            <select name="mitra_required" id="mitra_required" class="form-select form-control form-control-lg @error('mitra_required') is-invalid @enderror">
                                <option value="0" {{ old('mitra_required', $proposal->mitra_required) == '0' ? 'selected' : '' }}>Tidak</option>
                                <option value="1" {{ old('mitra_required', $proposal->mitra_required) == '1' ? 'selected' : '' }}>Ya</option>
                            </select>
                            @error('mitra_required')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="judul" class="form-label">Judul *</label>
                        <input type="text" name="judul" id="judul" class="form-control @error('judul') is-invalid @enderror"
                               value="{{ old('judul', $proposal->judul) }}" required>
                        @error('judul')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="ringkasan" class="form-label">Ringkasan *</label>
                        <textarea name="ringkasan" id="ringkasan" class="form-control @error('ringkasan') is-invalid @enderror" rows="4" required>{{ old('ringkasan', $proposal->ringkasan) }}</textarea>
                        @error('ringkasan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="bidang" class="form-label">Bidang</label>
                                <input type="text" name="bidang" id="bidang" class="form-control @error('bidang') is-invalid @enderror"
                                       value="{{ old('bidang', $proposal->bidang) }}">
                                @error('bidang')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kata_kunci" class="form-label">Kata Kunci</label>
                                <input type="text" name="kata_kunci" id="kata_kunci" class="form-control @error('kata_kunci') is-invalid @enderror"
                                       value="{{ old('kata_kunci', $proposal->kata_kunci) }}" placeholder="pisahkan dengan koma">
                                @error('kata_kunci')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a class="btn btn-secondary" href="{{ route('proposal.index') }}">
                            <i class="ti-arrow-left me-1"></i> Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti-check me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection