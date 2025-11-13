@extends('layouts.app')

@section('title', 'Edit Skema Hibah')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Edit Skema Hibah</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('skema.update', $skema) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Kegiatan *</label>
                                    <select name="kegiatan_id" class="form-select @error('kegiatan_id') is-invalid @enderror" required>
                                        <option value="">Pilih Kegiatan</option>
                                        @foreach($kegiatans as $kegiatan)
                                            <option value="{{ $kegiatan->id }}" {{ old('kegiatan_id', $skema->kegiatan_id) == $kegiatan->id ? 'selected' : '' }}>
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
                                    <label class="form-label">Nama Skema *</label>
                                    <input type="text" name="nama_skema" class="form-control @error('nama_skema') is-invalid @enderror" 
                                           value="{{ old('nama_skema', $skema->nama_skema) }}" required>
                                    @error('nama_skema')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Jenis *</label>
                                    <select name="jenis" class="form-select @error('jenis') is-invalid @enderror" required>
                                        <option value="">Pilih Jenis</option>
                                        <option value="penelitian" {{ old('jenis', $skema->jenis) == 'penelitian' ? 'selected' : '' }}>Penelitian</option>
                                        <option value="pengabdian" {{ old('jenis', $skema->jenis) == 'pengabdian' ? 'selected' : '' }}>Pengabdian</option>
                                    </select>
                                    @error('jenis')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Status *</label>
                                    <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                        <option value="">Pilih Status</option>
                                        <option value="aktif" {{ old('status', $skema->status) == 'aktif' ? 'selected' : '' }}>Aktif</option>
                                        <option value="nonaktif" {{ old('status', $skema->status) == 'nonaktif' ? 'selected' : '' }}>Non-Aktif</option>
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
                                    <label class="form-label">Pagu Total (Rp) *</label>
                                    <input type="number" name="pagu_total" class="form-control @error('pagu_total') is-invalid @enderror" 
                                           value="{{ old('pagu_total', $skema->pagu_total ?? 0) }}" min="0" required>
                                    @error('pagu_total')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Plafon Maksimal Proposal (Rp) *</label>
                                    <input type="number" name="plafon_maks" class="form-control @error('plafon_maks') is-invalid @enderror" 
                                           value="{{ old('plafon_maks', $skema->plafon_maks ?? 0) }}" min="0" required>
                                    @error('plafon_maks')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Minimum Anggota *</label>
                                    <input type="number" name="min_anggota" class="form-control @error('min_anggota') is-invalid @enderror" 
                                           value="{{ old('min_anggota', $skema->min_anggota ?? 1) }}" min="1" max="10" required>
                                    @error('min_anggota')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Maximum Anggota *</label>
                                    <input type="number" name="max_anggota" class="form-control @error('max_anggota') is-invalid @enderror" 
                                           value="{{ old('max_anggota', $skema->max_anggota ?? 5) }}" min="1" max="10" required>
                                    @error('max_anggota')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                        
                        <fieldset class="border p-3 mb-4">
                            <legend class="float-none w-auto fs-6 fw-bold">Aturan RAB</legend>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Cap Total</label>
                                        <input type="number" name="cap_total" class="form-control @error('cap_total') is-invalid @enderror" 
                                               value="{{ old('cap_total', $skema->skemaRabRule ? $skema->skemaRabRule->cap_total : null) }}" min="0">
                                        @error('cap_total')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Cap Honor</label>
                                        <input type="number" name="cap_honor" class="form-control @error('cap_honor') is-invalid @enderror" 
                                               value="{{ old('cap_honor', $skema->skemaRabRule ? $skema->skemaRabRule->cap_honor : null) }}" min="0">
                                        @error('cap_honor')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Cap Bahan</label>
                                        <input type="number" name="cap_bahan" class="form-control @error('cap_bahan') is-invalid @enderror" 
                                               value="{{ old('cap_bahan', $skema->skemaRabRule ? $skema->skemaRabRule->cap_bahan : null) }}" min="0">
                                        @error('cap_bahan')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Cap Perjalanan</label>
                                        <input type="number" name="cap_perjalanan" class="form-control @error('cap_perjalanan') is-invalid @enderror" 
                                               value="{{ old('cap_perjalanan', $skema->skemaRabRule ? $skema->skemaRabRule->cap_perjalanan : null) }}" min="0">
                                        @error('cap_perjalanan')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Cap Jasa</label>
                                        <input type="number" name="cap_jasa" class="form-control @error('cap_jasa') is-invalid @enderror" 
                                               value="{{ old('cap_jasa', $skema->skemaRabRule ? $skema->skemaRabRule->cap_jasa : null) }}" min="0">
                                        @error('cap_jasa')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Maks Persentase Honor (%)</label>
                                        <input type="number" name="pct_honor_max" class="form-control @error('pct_honor_max') is-invalid @enderror" 
                                               value="{{ old('pct_honor_max', $skema->skemaRabRule ? $skema->skemaRabRule->pct_honor_max : null) }}" min="0" max="100">
                                        @error('pct_honor_max')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Maks Persentase Perjalanan (%)</label>
                                <input type="number" name="pct_perjalanan_max" class="form-control @error('pct_perjalanan_max') is-invalid @enderror" 
                                       value="{{ old('pct_perjalanan_max', $skema->skemaRabRule ? $skema->skemaRabRule->pct_perjalanan_max : null) }}" min="0" max="100">
                                @error('pct_perjalanan_max')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </fieldset>
                        
                        <div class="d-flex justify-content-between">
                            <a class="btn btn-secondary" href="{{ route('skema.index') }}">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection