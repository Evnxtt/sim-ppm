@extends('layouts.app')

@section('title', 'Tambah Luaran')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Tambah Luaran</h6>
                </div>
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    
                    <form method="post" action="{{ route('luaran.store') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Proposal</label>
                                <select name="proposal_id" class="form-select" required>
                                    <option value="">-- pilih --</option>
                                    @foreach($proposals as $p)
                                        <option value="{{ $p->id }}" 
                                            @if($proposal && $p->id == $proposal->id) selected @endif>
                                            {{ $p->kode }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Jenis</label>
                                <select name="jenis" class="form-select">
                                    @foreach(['artikel_jurnal', 'prosiding', 'hki', 'paten', 'produk', 'prototipe', 'buku', 'modul', 'hak_cipta', 'model', 'teknologi_tepat_guna', 'lainnya'] as $jenis)
                                        <option value="{{ $jenis }}">{{ str_replace('_', ' ', ucfirst($jenis)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tahun</label>
                                <input name="tahun" type="number" min="2000" max="2100" class="form-control" value="{{ date('Y') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Judul</label>
                                <input name="judul" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">URL</label>
                                <input name="url" class="form-control" placeholder="tautan publik/jurnal/dll">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">No. Dokumen</label>
                                <input name="no_dokumen" class="form-control" placeholder="DOI/No. pencatatan/ISBN/dll">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button class="btn btn-primary">Simpan</button>
                            <a class="btn btn-secondary" href="{{ route('luaran.index') }}">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection