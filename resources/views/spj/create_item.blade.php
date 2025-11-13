@extends('layouts.app')

@section('title', 'Tambah Item SPJ')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Tambah Item untuk SPJ: {{ $spj->kode ?? $spj->id }}</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('spj.items.store', $spj) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="nama_item" class="form-label">Nama Item</label>
                            <input type="text" class="form-control" id="nama_item" name="nama_item" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="jumlah" class="form-label">Jumlah</label>
                            <input type="number" class="form-control" id="jumlah" name="jumlah" min="1" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="satuan" class="form-label">Satuan</label>
                            <select class="form-select" id="satuan" name="satuan" required>
                                <option value="">Pilih satuan...</option>
                                <option value="buah">Buah</option>
                                <option value="liter">Liter</option>
                                <option value="kg">KG</option>
                                <option value="meter">Meter</option>
                                <option value="jam">Jam</option>
                                <option value="hari">Hari</option>
                                <option value="bulan">Bulan</option>
                                <option value="tahun">Tahun</option>
                                <option value="unit">Unit</option>
                                <option value="set">Set</option>
                                <option value="pasang">Pasang</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="harga_satuan" class="form-label">Harga Satuan (Rp)</label>
                            <input type="number" class="form-control" id="harga_satuan" name="harga_satuan" min="0" step="1000" required>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="{{ route('spj.show', $spj) }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Item</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection