@extends('layouts.app')

@section('title', 'Buat Kontrak')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h6 class="mb-0">Buat Kontrak</h6>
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

            <form method="post" action="{{ route('kontrak.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Proposal</label>
                        <select name="proposal_id" class="form-select" required>
                            <option value="">Pilih proposal...</option>
                            @foreach($proposals as $proposal)
                                <option value="{{ $proposal->id }}" {{ request('proposal_id') == $proposal->id ? 'selected' : '' }}>
                                    {{ $proposal->kode }} — {{ $proposal->judul }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nomor Kontrak</label>
                        <input name="nomor" class="form-control" required value="{{ old('nomor') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required value="{{ old('tanggal', date('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Nilai Kontrak (Rp)</label>
                        <input name="nilai_disetujui" type="number" min="0" step="1000" class="form-control" value="{{ old('nilai_disetujui') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Jumlah Termin</label>
                        <select name="termin_count" class="form-select">
                            <option value="1" {{ old('termin_count', 2) == 1 ? 'selected' : '' }}>1</option>
                            <option value="2" {{ old('termin_count', 2) == 2 ? 'selected' : '' }}>2</option>
                            <option value="3" {{ old('termin_count', 2) == 3 ? 'selected' : '' }}>3</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <hr class="my-2"><strong>Termin</strong>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Termin 1 (%)</label>
                        <input name="persen1" type="number" min="0" max="100" step="0.01" class="form-control" value="{{ old('persen1', 70) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Target Tgl 1</label>
                        <input type="date" name="tgl1" class="form-control" value="{{ old('tgl1', date('Y-m-d')) }}">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Termin 2 (%)</label>
                        <input name="persen2" type="number" min="0" max="100" step="0.01" class="form-control" value="{{ old('persen2', 30) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Target Tgl 2</label>
                        <input type="date" name="tgl2" class="form-control" value="{{ old('tgl2', date('Y-m-d')) }}">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Termin 3 (%)</label>
                        <input name="persen3" type="number" min="0" max="100" step="0.01" class="form-control" value="{{ old('persen3', 0) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Target Tgl 3</label>
                        <input type="date" name="tgl3" class="form-control" value="{{ old('tgl3', date('Y-m-d')) }}">
                    </div>
                </div>

                <div class="d-flex gap-2 mt-3">
                    <button class="btn btn-primary">Simpan</button>
                    <a class="btn btn-secondary" href="{{ route('kontrak.index') }}">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection