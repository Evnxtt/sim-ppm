@extends('layouts.app')

@section('title', 'Laporan - ' . $proposal->judul)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Monitoring</a></li>
    <li class="breadcrumb-item"><a href="{{ route('monev.index') }}">Evaluasi</a></li>
    <li class="breadcrumb-item active">Laporan</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Laporan untuk: {{ $proposal->judul }}
                </div>
                <a href="{{ route('monev.index') }}" class="btn btn-secondary">
                    <i class="ti-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <!-- Form Tambah Laporan -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="caption">
                            <i class="ti-plus me-1"></i> Tambah Laporan
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('monev.laporan.add', $proposal) }}" method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Periode <span class="text-danger">*</span></label>
                                        <select name="periode" class="form-select form-control" required>
                                            <option value="">Pilih periode...</option>
                                            <option value="kemajuan">Laporan Kemajuan</option>
                                            <option value="akhir">Laporan Akhir</option>
                                        </select>
                                        <small class="form-text text-muted">Pilih jenis laporan yang akan dibuat</small>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal Lapor <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal_lapor" class="form-control" value="{{ date('Y-m-d') }}" required>
                                        <small class="form-text text-muted">Tanggal laporan diserahkan</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">&nbsp;</label>
                                        <button class="btn btn-primary w-100">
                                            <i class="ti-plus me-1"></i> Tambah Laporan
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label class="form-label">Catatan (opsional)</label>
                                        <textarea name="catatan" class="form-control" rows="2" placeholder="Catatan tambahan"></textarea>
                                        <small class="form-text text-muted">Tambahkan catatan atau informasi tambahan tentang laporan</small>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label class="form-label">File URL (Link Drive/Repo)</label>
                                        <input type="url" name="file_url" class="form-control" placeholder="https://drive.google.com/...">
                                        <small class="form-text text-muted">Link ke file laporan (Google Drive, GitHub, dll)</small>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Daftar Laporan -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="caption">
                            <i class="ti-files me-1"></i> Daftar Laporan
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="thead-dark">
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Periode</th>
                                        <th scope="col">Tanggal Lapor</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">File</th>
                                        <th scope="col">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($laporanMonev as $index => $laporan)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <span class="badge bg-{{ $laporan->periode === 'kemajuan' ? 'info' : 'success' }} text-white">
                                                {{ $laporan->periode === 'kemajuan' ? 'Kemajuan' : 'Akhir' }}
                                            </span>
                                        </td>
                                        <td>{{ \Carbon\Carbon::parse($laporan->tanggal_lapor)->format('d/m/Y') ?? 'N/A' }}</td>
                                        <td>
                                            <span class="badge bg-{{ $laporan->status === 'submitted' ? 'warning' : ($laporan->status === 'disetujui' ? 'success' : 'secondary') }} text-white">
                                                {{ ucfirst($laporan->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($laporan->file_url)
                                                <a href="{{ $laporan->file_url }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="ti-new-window me-1"></i> Lihat File
                                                </a>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $laporan->catatan ?? '-' }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">Belum ada laporan.</td>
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
@endsection