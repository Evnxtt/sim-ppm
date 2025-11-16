@extends('layouts.app')

@section('title', 'Tambah Program Studi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Master Data</a></li>
    <li class="breadcrumb-item"><a href="{{ route('prodi.index') }}">Prodi</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto"> {{-- Using mx-auto for centering --}}
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-plus me-1"></i> Tambah Program Studi Baru
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('prodi.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="jurusan_id" class="form-label">Jurusan</label>
                        <div class="input-group @error('jurusan_id') is-invalid @enderror">
                            <select name="jurusan_id" id="jurusan_id" class="form-select form-control form-control-lg @error('jurusan_id') is-invalid @enderror" required>
                                <option value="">Pilih Jurusan</option>
                                @foreach($jurusans as $jurusan)
                                    <option value="{{ $jurusan->id }}"
                                        {{ old('jurusan_id') == $jurusan->id ? 'selected' : '' }}>
                                        {{ $jurusan->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('jurusan_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="kode" class="form-label">Kode Program Studi</label>
                        <input type="text" name="kode" id="kode" class="form-control @error('kode') is-invalid @enderror" 
                               value="{{ old('kode') }}" required>
                        @error('kode')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Program Studi</label>
                        <input type="text" name="nama" id="nama" class="form-control @error('nama') is-invalid @enderror" 
                               value="{{ old('nama') }}" required>
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="jenjang" class="form-label">Jenjang</label>
                        <div class="input-group @error('jenjang') is-invalid @enderror">
                            <select name="jenjang" id="jenjang" class="form-select form-control form-control-lg @error('jenjang') is-invalid @enderror" required>
                                <option value="">Pilih Jenjang</option>
                                <option value="D3" {{ old('jenjang') == 'D3' ? 'selected' : '' }}>D3</option>
                                <option value="D4" {{ old('jenjang') == 'D4' ? 'selected' : '' }}>D4</option>
                                <option value="S2" {{ old('jenjang') == 'S2' ? 'selected' : '' }}>S2</option>
                                <option value="S3" {{ old('jenjang') == 'S3' ? 'selected' : '' }}>S3</option>
                            </select>
                        </div>
                        @error('jenjang')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary" href="{{ route('prodi.index') }}"><i class="ti-arrow-left me-1"></i>Batal</a>
                        <button type="submit" class="btn btn-primary"><i class="ti-check me-1"></i>Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection