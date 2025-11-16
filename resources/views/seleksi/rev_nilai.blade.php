@extends('layouts.app')

@section('title', 'Nilai Proposal')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Seleksi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('seleksi.rev_daftar') }}">Daftar Review</a></li>
    <li class="breadcrumb-item active">Penilaian</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-clipboard me-1"></i> Penilaian Proposal
                </div>
                <span class="badge bg-primary" style="color: white;">{{ $penugasan->proposal->kode }}</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="caption">
                                    <i class="ti-star me-1"></i> Form Penilaian
                                </div>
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
                                        <select class="form-select form-control form-lg" id="rekomendasi" name="rekomendasi" required>
                                            <option value="">Pilih rekomendasi...</option>
                                            <option value="diterima">Diterima</option>
                                            <option value="ditolak">Ditolak</option>
                                            <option value="revisi">Revisi</option>
                                        </select>
                                    </div>

                                    <div class="mb-3">
                                        <label for="catatan" class="form-label">Catatan</label>
                                        <textarea class="form-control" id="catatan" name="catatan" rows="4" placeholder="Masukkan catatan penilaian..."></textarea>
                                    </div>

                                    <div class="d-flex justify-content-between mt-4">
                                        <a href="{{ route('seleksi.rev_daftar') }}" class="btn btn-secondary">
                                            <i class="ti-arrow-left me-1"></i> Kembali ke Daftar
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="ti-check me-1"></i> Simpan Penilaian
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="caption">
                                    <i class="ti-info me-1"></i> Detail Proposal
                                </div>
                            </div>
                            <div class="card-body">
                                <h5 class="fw-bold">{{ $penugasan->proposal->judul }}</h5>
                                <p class="text-muted mb-2">
                                    <strong class="fs-6">Ringkasan:</strong><br>
                                    <span class="fs-6">{{ $penugasan->proposal->ringkasan }}</span>
                                </p>

                                <div class="table-responsive">
                                    <table class="table table-borderless small">
                                        <tr>
                                            <td width="40%"><strong>Nama Ketua</strong></td>
                                            <td class="fs-6">{{ $penugasan->proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Skema</strong></td>
                                            <td class="fs-6">{{ $penugasan->proposal->skemaHibah->nama_skema ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Tanggal Pengajuan</strong></td>
                                            <td class="fs-6">{{ $penugasan->proposal->created_at->format('d/m/Y') }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Status</strong></td>
                                            <td>
                                                <span class="badge bg-{{ $penugasan->proposal->status_badge_class }} text-white">{{ $penugasan->proposal->status_label }}</span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>

                                <h6 class="mt-4 mb-2">Anggota Tim</h6>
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
        </div>
    </div>
</div>
@endsection