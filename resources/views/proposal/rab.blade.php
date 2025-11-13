@extends('layouts.app')

@section('title', 'RAB Proposal')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Rencana Anggaran Biaya (RAB)</h6>
                    <span class="badge bg-primary">{{ $proposal->kode }}</span>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>{{ $proposal->judul }}</h6>
                            <p class="text-muted small mb-1">
                                <strong>Skema:</strong> {{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}<br>
                                <strong>Ketua:</strong> {{ $proposal->dosenKetua->name ?? 'N/A' }}<br>
                                <strong>Status:</strong> 
                                <span class="badge 
                                    @if(in_array($proposal->status, ['draft', 'revisi'])) bg-secondary
                                    @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) bg-info
                                    @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) bg-success
                                    @elseif(in_array($proposal->status, ['monev', 'selesai'])) bg-primary
                                    @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) bg-danger
                                    @else bg-secondary
                                    @endif
                                ">{{ $proposal->status }}</span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <div class="row">
                                <div class="col-6">
                                    <div class="card bg-light">
                                        <div class="card-body text-center p-2">
                                            <small class="text-muted">Total Usulan</small><br>
                                            <strong>Rp {{ number_format($proposal->rabItems->sum('subtotal'), 0, ',', '.') }}</strong>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="card bg-info text-white">
                                        <div class="card-body text-center p-2">
                                            <small>Maksimum</small><br>
                                            <strong>Rp {{ number_format($proposal->skemaHibah->plafon_maks ?? 0, 0, ',', '.') }}</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <h6>Daftar Item RAB</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Komponen</th>
                                            <th>Uraian</th>
                                            <th>Qty</th>
                                            <th>Harga Satuan</th>
                                            <th>Subtotal</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($proposal->rabItems as $index => $item)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $item->komponenRab->nama ?? 'N/A' }}</td>
                                            <td>{{ $item->uraian }}</td>
                                            <td>{{ $item->qty }}</td>
                                            <td>Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                            <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                            <td>
                                                @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                                <form action="{{ route('proposal.rab.remove', [$proposal, $item]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                                            onclick="return confirm('Yakin ingin menghapus item RAB ini?')">Hapus</button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="7" class="text-muted">Belum ada item RAB ditambahkan.</td>
                                        </tr>
                                        @endforelse
                                        @if($proposal->rabItems->isNotEmpty())
                                        <tr class="table-active fw-bold">
                                            <td colspan="5" class="text-end">TOTAL:</td>
                                            <td>Rp {{ number_format($proposal->rabItems->sum('subtotal'), 0, ',', '.') }}</td>
                                            <td></td>
                                        </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <h6>Tambah Item RAB</h6>
                            <form action="{{ route('proposal.rab.add', $proposal) }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Komponen RAB</label>
                                    <select name="komponen_rab_id" class="form-select @error('komponen_rab_id') is-invalid @enderror" required>
                                        <option value="">Pilih Komponen</option>
                                        @foreach($komponenRabs as $komponen)
                                        <option value="{{ $komponen->id }}" {{ old('komponen_rab_id') == $komponen->id ? 'selected' : '' }}>
                                            {{ $komponen->nama }} ({{ ucfirst($komponen->kategori) }})
                                        </option>
                                        @endforeach
                                    </select>
                                    @error('komponen_rab_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Uraian</label>
                                    <input type="text" name="uraian" class="form-control @error('uraian') is-invalid @enderror" 
                                           value="{{ old('uraian') }}" required placeholder="Contoh: Honor Narasumber">
                                    @error('uraian')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Jumlah</label>
                                            <input type="number" name="qty" class="form-control @error('qty') is-invalid @enderror" 
                                                   value="{{ old('qty', 1) }}" min="1" required>
                                            @error('qty')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Harga Satuan</label>
                                            <input type="number" name="harga_satuan" class="form-control @error('harga_satuan') is-invalid @enderror" 
                                                   value="{{ old('harga_satuan', 0) }}" min="0" required>
                                            @error('harga_satuan')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                
                                @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                <button type="submit" class="btn btn-primary">Tambah Item RAB</button>
                                @endif
                            </form>
                            
                            <hr>
                            
                            <h6>Aturan RAB Skema</h6>
                            @if($proposal->skemaHibah && $proposal->skemaHibah->skemaRabRule)
                            <ul class="list-unstyled small">
                                @if($proposal->skemaHibah->skemaRabRule->cap_total)
                                <li><strong>Total:</strong> Maks Rp {{ number_format($proposal->skemaHibah->skemaRabRule->cap_total, 0, ',', '.') }}</li>
                                @endif
                                @if($proposal->skemaHibah->skemaRabRule->cap_honor)
                                <li><strong>Honor:</strong> Maks Rp {{ number_format($proposal->skemaHibah->skemaRabRule->cap_honor, 0, ',', '.') }}</li>
                                @endif
                                @if($proposal->skemaHibah->skemaRabRule->cap_bahan)
                                <li><strong>Bahan:</strong> Maks Rp {{ number_format($proposal->skemaHibah->skemaRabRule->cap_bahan, 0, ',', '.') }}</li>
                                @endif
                                @if($proposal->skemaHibah->skemaRabRule->cap_perjalanan)
                                <li><strong>Perjalanan:</strong> Maks Rp {{ number_format($proposal->skemaHibah->skemaRabRule->cap_perjalanan, 0, ',', '.') }}</li>
                                @endif
                                @if($proposal->skemaHibah->skemaRabRule->pct_honor_max)
                                <li><strong>Maks Honor:</strong> {{ $proposal->skemaHibah->skemaRabRule->pct_honor_max }}% dari total</li>
                                @endif
                                @if($proposal->skemaHibah->skemaRabRule->pct_perjalanan_max)
                                <li><strong>Maks Perjalanan:</strong> {{ $proposal->skemaHibah->skemaRabRule->pct_perjalanan_max }}% dari total</li>
                                @endif
                            </ul>
                            @else
                            <p class="text-muted small">Tidak ada aturan spesifik untuk skema ini.</p>
                            @endif
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <a class="btn btn-secondary" href="{{ route('proposal.mitra', $proposal) }}">Kembali ke Mitra</a>
                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                        <a class="btn btn-primary" href="{{ route('proposal.output_planned', $proposal) }}">Lanjut ke Output Rencana</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection