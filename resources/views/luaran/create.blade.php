@extends('layouts.app')

@section('title', 'Tambah Luaran')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Monitoring</a></li>
    <li class="breadcrumb-item"><a href="{{ route('luaran.index') }}">Luaran</a></li>
    <li class="breadcrumb-item active">Tambah</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Tambah Luaran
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

                <form method="post" action="{{ route('luaran.store') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Proposal <span class="text-danger">*</span></label>
                                <select name="proposal_id" class="form-select form-control" required>
                                    <option value="">-- pilih --</option>
                                    @foreach($proposals as $p)
                                        <option value="{{ $p->id }}"
                                            @if($proposal && $p->id == $proposal->id) selected @endif>
                                            {{ $p->kode }} - {{ $p->judul }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Pilih proposal terkait luaran ini</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Jenis <span class="text-danger">*</span></label>
                                <select name="jenis" class="form-select form-control" required>
                                    <option value="">-- pilih jenis --</option>
                                    @foreach(['artikel_jurnal', 'prosiding', 'hki', 'paten', 'produk', 'prototipe', 'buku', 'modul', 'hak_cipta', 'model', 'teknologi_tepat_guna', 'lainnya'] as $jenis)
                                        <option value="{{ $jenis }}">{{ str_replace('_', ' ', ucfirst($jenis)) }}</option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Pilih jenis luaran yang dicapai</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Tahun <span class="text-danger">*</span></label>
                                <input name="tahun" type="number" min="2000" max="2100" class="form-control" value="{{ date('Y') }}" required>
                                <small class="form-text text-muted">Tahun pencapaian luaran</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="mb-3">
                                <label class="form-label">Judul <span class="text-danger">*</span></label>
                                <input name="judul" class="form-control" required>
                                <small class="form-text text-muted">Judul lengkap dari luaran yang dicapai</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">URL</label>
                                <input name="url" class="form-control" placeholder="tautan publik/jurnal/dll">
                                <small class="form-text text-muted">Link ke luaran (jika ada)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">No. Dokumen</label>
                                <input name="no_dokumen" class="form-control" placeholder="DOI/No. pencatatan/ISBN/dll">
                                <small class="form-text text-muted">Nomor dokumen resmi (jika ada)</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="mb-3">
                                <label class="form-label">Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="3"></textarea>
                                <small class="form-text text-muted">Deskripsi tambahan tentang luaran</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary" href="{{ route('luaran.index') }}">
                            <i class="ti-arrow-left me-1"></i> Kembali
                        </a>
                        <button class="btn btn-primary" type="submit">
                            <i class="ti-check me-1"></i> Simpan Luaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection