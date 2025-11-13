@extends('layouts.app')

@section('title', 'Edit Proposal')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Edit Proposal</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('proposal.update', $proposal) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kegiatan *</label>
                                    <select name="kegiatan_id" class="form-select @error('kegiatan_id') is-invalid @enderror" required>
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
                                    <label class="form-label">Skema *</label>
                                    <select name="skema_hibah_id" class="form-select @error('skema_hibah_id') is-invalid @enderror" required>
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
                                    <label class="form-label">Program Studi</label>
                                    <select name="prodi_id" class="form-select @error('prodi_id') is-invalid @enderror">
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
                                    <label class="form-label">Kode</label>
                                    <input type="text" class="form-control" value="{{ $proposal->kode }}" readonly>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Wajib Mitra</label>
                                <select name="mitra_required" class="form-select @error('mitra_required') is-invalid @enderror">
                                    <option value="0" {{ old('mitra_required', $proposal->mitra_required) == '0' ? 'selected' : '' }}>Tidak</option>
                                    <option value="1" {{ old('mitra_required', $proposal->mitra_required) == '1' ? 'selected' : '' }}>Ya</option>
                                </select>
                                @error('mitra_required')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Judul *</label>
                            <input type="text" name="judul" class="form-control @error('judul') is-invalid @enderror" 
                                   value="{{ old('judul', $proposal->judul) }}" required>
                            @error('judul')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Ringkasan *</label>
                            <textarea name="ringkasan" class="form-control @error('ringkasan') is-invalid @enderror" rows="4" required>{{ old('ringkasan', $proposal->ringkasan) }}</textarea>
                            @error('ringkasan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Bidang</label>
                                    <input type="text" name="bidang" class="form-control @error('bidang') is-invalid @enderror" 
                                           value="{{ old('bidang', $proposal->bidang) }}">
                                    @error('bidang')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kata Kunci</label>
                                    <input type="text" name="kata_kunci" class="form-control @error('kata_kunci') is-invalid @enderror" 
                                           value="{{ old('kata_kunci', $proposal->kata_kunci) }}" placeholder="pisahkan dengan koma">
                                    @error('kata_kunci')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a class="btn btn-secondary" href="{{ route('proposal.index') }}">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection