@extends('layouts.app')

@section('title', 'Laporan - ' . $proposal->judul)

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Laporan untuk: {{ $proposal->judul }}</h6>
                    <a href="{{ route('monev.index') }}" class="btn btn-sm btn-secondary">Kembali</a>
                </div>
                <div class="card-body">
                    <!-- Form Tambah Laporan -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6>Tambah Laporan</h6>
                            <form action="{{ route('monev.laporan.add', $proposal) }}" method="POST">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Periode</label>
                                        <select name="periode" class="form-select" required>
                                            <option value="">Pilih periode...</option>
                                            <option value="kemajuan">Laporan Kemajuan</option>
                                            <option value="akhir">Laporan Akhir</option>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label">Tanggal Lapor</label>
                                        <input type="date" name="tanggal_lapor" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">&nbsp;</label>
                                        <button class="btn btn-primary form-control">Tambah Laporan</button>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <label class="form-label">Catatan</label>
                                    <textarea name="catatan" class="form-control" rows="2" placeholder="Catatan tambahan"></textarea>
                                </div>
                                <div class="mt-2">
                                    <label class="form-label">File URL (Link Drive/Repo)</label>
                                    <input type="url" name="file_url" class="form-control" placeholder="https://drive.google.com/...">
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Daftar Laporan -->
                    <div class="row">
                        <div class="col-md-12">
                            <h6>Daftar Laporan</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Periode</th>
                                            <th>Tanggal Lapor</th>
                                            <th>Status</th>
                                            <th>File</th>
                                            <th>Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($laporanMonev as $index => $laporan)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>
                                                <span class="badge bg-{{ $laporan->periode === 'kemajuan' ? 'info' : 'success' }}">
                                                    {{ $laporan->periode === 'kemajuan' ? 'Kemajuan' : 'Akhir' }}
                                                </span>
                                            </td>
                                            <td>{{ \Carbon\Carbon::parse($laporan->tanggal_lapor)->format('d/m/Y') ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-{{ $laporan->status === 'submitted' ? 'warning' : ($laporan->status === 'disetujui' ? 'success' : 'secondary') }}">
                                                    {{ ucfirst($laporan->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($laporan->file_url)
                                                    <a href="{{ $laporan->file_url }}" target="_blank" class="btn btn-sm btn-outline-primary">Lihat File</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $laporan->catatan ?? '-' }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="6" class="text-muted text-center">Belum ada laporan.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection