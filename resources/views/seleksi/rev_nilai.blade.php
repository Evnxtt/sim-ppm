@extends('layouts.app')

@section('title', 'Nilai Proposal')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Nilai Proposal: {{ $penugasan->proposal->judul }}</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('seleksi.rev_nilai', $penugasan) }}" method="POST">
                        @csrf
                        @method('POST')
                        
                        <div class="mb-3">
                            <label for="total_skor" class="form-label">Total Skor (0-100)</label>
                            <input type="number" class="form-control" id="total_skor" name="total_skor" min="0" max="100" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="rekomendasi" class="form-label">Rekomendasi</label>
                            <select class="form-select" id="rekomendasi" name="rekomendasi" required>
                                <option value="">Pilih rekomendasi...</option>
                                <option value="diterima">Diterima</option>
                                <option value="ditolak">Ditolak</option>
                                <option value="revisi">Revisi</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="catatan" class="form-label">Catatan</label>
                            <textarea class="form-control" id="catatan" name="catatan" rows="4"></textarea>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="{{ route('seleksi.rev_daftar') }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan Penilaian</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Detail Proposal</h6>
                </div>
                <div class="card-body">
                    <h6>{{ $penugasan->proposal->judul }}</h6>
                    <p class="text-muted small">{{ $penugasan->proposal->ringkasan }}</p>
                    
                    <table class="table table-sm">
                        <tr>
                            <td width="40%">Nama Ketua</td>
                            <td>{{ $penugasan->proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Skema</td>
                            <td>{{ $penugasan->proposal->skemaHibah->nama_skema ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Tanggal Pengajuan</td>
                            <td>{{ $penugasan->proposal->created_at->format('d/m/Y') }}</td>
                        </tr>
                        <tr>
                            <td>Status</td>
                            <td>
                                <span class="badge bg-{{ $penugasan->proposal->status_badge_class }}">{{ $penugasan->proposal->status_label }}</span>
                            </td>
                        </tr>
                    </table>
                    
                    <h6>Anggota Tim</h6>
                    <ul class="list-group list-group-flush">
                        @forelse($penugasan->proposal->anggota as $anggota)
                        <li class="list-group-item p-2">{{ $anggota->user->nama_lengkap ?? '-' }}</li>
                        @empty
                        <li class="list-group-item p-2 text-muted">Tidak ada anggota</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection