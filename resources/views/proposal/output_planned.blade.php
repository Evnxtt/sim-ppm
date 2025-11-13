@extends('layouts.app')

@section('title', 'Output Rencana')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Output Rencana</h6>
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
                            <div class="alert alert-info">
                                <strong>Informasi:</strong> Output rencana wajib diisi sesuai dengan skema hibah yang dipilih.
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <h6>Daftar Output Rencana</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Kanal</th>
                                            <th>Judul</th>
                                            <th>Level Mutu</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($proposal->luaranProposal as $index => $output)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ ucfirst(str_replace('_', ' ', $output->kanal)) }}</td>
                                            <td>{{ $output->judul }}</td>
                                            <td>{{ $output->level_mutu ?? '-' }}</td>
                                            <td>{{ $output->tanggal ? $output->tanggal->format('d/m/Y') : '-' }}</td>
                                            <td>
                                                <span class="badge bg-primary">{{ $output->status_verifikasi ?? 'draft' }}</span>
                                            </td>
                                            <td>
                                                @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                                <form action="{{ route('luaran.planned.remove', [$proposal, $output]) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                                            onclick="return confirm('Yakin ingin menghapus output rencana ini?')">Hapus</button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="7" class="text-muted">Belum ada output rencana ditambahkan.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <h6>Tambah Output Rencana</h6>
                            <form action="{{ route('luaran.planned.add', $proposal->id) }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Kanal Output</label>
                                    <select name="kanal" class="form-select @error('kanal') is-invalid @enderror" required>
                                        <option value="">Pilih Kanal</option>
                                        <option value="jurnal" {{ old('kanal') == 'jurnal' ? 'selected' : '' }}>
                                            Artikel Jurnal
                                        </option>
                                        <option value="prosiding" {{ old('kanal') == 'prosiding' ? 'selected' : '' }}>
                                            Prosiding Seminar
                                        </option>
                                        <option value="paten" {{ old('kanal') == 'paten' ? 'selected' : '' }}>
                                            Hak Kekayaan Intelektual (Patent/HKI)
                                        </option>
                                        <option value="buku" {{ old('kanal') == 'buku' ? 'selected' : '' }}>
                                            Buku/Modul
                                        </option>
                                        <option value="produk" {{ old('kanal') == 'produk' ? 'selected' : '' }}>
                                            Produk/Jasa
                                        </option>
                                        <option value="ttg" {{ old('kanal') == 'ttg' ? 'selected' : '' }}>
                                            Teknologi Tepat Guna
                                        </option>
                                    </select>
                                    @error('kanal')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Judul Output</label>
                                    <input type="text" name="judul" class="form-control @error('judul') is-invalid @enderror" 
                                           value="{{ old('judul') }}" required placeholder="Judul output yang direncanakan">
                                    @error('judul')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Level Mutu</label>
                                    <input type="text" name="level_mutu" class="form-control @error('level_mutu') is-invalid @enderror" 
                                           value="{{ old('level_mutu') }}" placeholder="Mis: Sinta 2, Q2, etc.">
                                    @error('level_mutu')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">URL/Tautan</label>
                                    <input type="url" name="url" class="form-control @error('url') is-invalid @enderror" 
                                           value="{{ old('url') }}" placeholder="https://contoh.com">
                                    @error('url')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Tanggal</label>
                                    <input type="date" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror" 
                                           value="{{ old('tanggal') }}">
                                    @error('tanggal')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                
                                @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                <button type="submit" class="btn btn-primary">Tambah Output Rencana</button>
                                @endif
                            </form>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <a class="btn btn-secondary" href="{{ route('proposal.rab', $proposal) }}">Kembali ke RAB</a>
                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                        <form action="{{ route('proposal.submit', $proposal) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success"
                                    onclick="return confirm('Yakin ingin mengajukan proposal ini?')">Submit Proposal</button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection