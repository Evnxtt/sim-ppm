@extends('layouts.app')

@section('title', 'Buat Kontrak')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Pelaksanaan</a></li>
    <li class="breadcrumb-item"><a href="{{ route('kontrak.index') }}">Kontrak</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Buat Kontrak
                </div>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-4">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="post" action="{{ route('kontrak.store') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Proposal <span class="text-danger">*</span></label>
                                <select name="proposal_id" class="form-select" required>
                                    <option value="">Pilih proposal...</option>
                                    @foreach($proposals as $proposal)
                                        <option value="{{ $proposal->id }}" {{ request('proposal_id') == $proposal->id ? 'selected' : '' }}>
                                            [{{ $proposal->kode }}] {{ $proposal->judul }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Pilih proposal yang akan dibuatkan kontraknya</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Nomor Kontrak <span class="text-danger">*</span></label>
                                <input name="nomor" class="form-control" required value="{{ old('nomor') }}">
                                <small class="form-text text-muted">Nomor kontrak resmi</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Tanggal Kontrak <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control" required value="{{ old('tanggal', date('Y-m-d')) }}">
                                <small class="form-text text-muted">Tanggal kontrak ditandatangani</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Nilai Kontrak (Rp)</label>
                                <input name="nilai_disetujui" type="number" min="0" step="1000" class="form-control" value="{{ old('nilai_disetujui') }}">
                                <small class="form-text text-muted">Nilai total kontrak dalam Rupiah</small>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="mb-3">
                                <label class="form-label">Jumlah Termin</label>
                                <select name="termin_count" class="form-select">
                                    <option value="1" {{ old('termin_count', 2) == 1 ? 'selected' : '' }}>1 Termin</option>
                                    <option value="2" {{ old('termin_count', 2) == 2 ? 'selected' : '' }}>2 Termin</option>
                                    <option value="3" {{ old('termin_count', 2) == 3 ? 'selected' : '' }}>3 Termin</option>
                                </select>
                                <small class="form-text text-muted">Jumlah pembayaran bertahap</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="border-top my-4"></div>
                            <h5 class="mb-3">Detail Termin Pembayaran</h5>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-3">
                                <label class="form-label">Termin 1 (%)</label>
                                <input name="persen1" type="number" min="0" max="100" step="0.01" class="form-control" value="{{ old('persen1', 70) }}">
                                <small class="form-text text-muted">Persentase pembayaran pertama</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Target Tgl 1</label>
                                <input type="date" name="tgl1" class="form-control" value="{{ old('tgl1', date('Y-m-d')) }}">
                                <small class="form-text text-muted">Target tanggal pencairan termin 1</small>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-3">
                                <label class="form-label">Termin 2 (%)</label>
                                <input name="persen2" type="number" min="0" max="100" step="0.01" class="form-control" value="{{ old('persen2', 30) }}">
                                <small class="form-text text-muted">Persentase pembayaran kedua</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Target Tgl 2</label>
                                <input type="date" name="tgl2" class="form-control" value="{{ old('tgl2', date('Y-m-d')) }}">
                                <small class="form-text text-muted">Target tanggal pencairan termin 2</small>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <div class="mb-3">
                                <label class="form-label">Termin 3 (%)</label>
                                <input name="persen3" type="number" min="0" max="100" step="0.01" class="form-control" value="{{ old('persen3', 0) }}">
                                <small class="form-text text-muted">Persentase pembayaran ketiga</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Target Tgl 3</label>
                                <input type="date" name="tgl3" class="form-control" value="{{ old('tgl3', date('Y-m-d')) }}">
                                <small class="form-text text-muted">Target tanggal pencairan termin 3</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary" href="{{ route('kontrak.index') }}">
                            <i class="ti-arrow-left me-1"></i> Kembali
                        </a>
                        <button class="btn btn-primary" type="submit">
                            <i class="ti-check me-1"></i> Simpan Kontrak
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection