@extends('layouts.app')

@section('title', 'Keputusan Pleno')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Keputusan Pleno</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Proposal</th>
                                    <th>Nama Ketua</th>
                                    <th>Skema</th>
                                    <th>Rata-rata Nilai</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proposals as $index => $proposal)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $proposal->judul }}</td>
                                    <td>{{ $proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                    <td>{{ $proposal->skemaHibah->nama_skema ?? '-' }}</td>
                                    <td>
                                        {{ number_format($proposal->penugasanReviewer->pluck('penilaian')->flatten()->avg('total_skor') ?? 0, 2) }}
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ $proposal->status_badge_class }}">{{ $proposal->status_label }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('proposal.show', $proposal) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                                        
                                        @can('pleno_decisions')
                                        <!-- Button trigger modal for pleno decision -->
                                        <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#plenoDecisionModal-{{ $proposal->id }}">
                                            Keputusan Pleno
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-muted">Belum ada proposal yang menunggu keputusan pleno.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $proposals->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal for each proposal -->
    @foreach($proposals as $proposal)
    <div class="modal fade" id="plenoDecisionModal-{{ $proposal->id }}" tabindex="-1" aria-labelledby="plenoDecisionModalLabel-{{ $proposal->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="plenoDecisionModalLabel-{{ $proposal->id }}">Keputusan Pleno - {{ Str::limit($proposal->judul, 30) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('seleksi.pleno_final', $proposal) }}" method="POST">
                    @csrf
                    @method('POST')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="rekomendasi_{{ $proposal->id }}" class="form-label">Rekomendasi Pleno</label>
                            <select name="rekomendasi" id="rekomendasi_{{ $proposal->id }}" class="form-select" required>
                                <option value="">Pilih rekomendasi...</option>
                                <option value="diterima">Diterima</option>
                                <option value="ditolak">Ditolak</option>
                                <option value="revisi">Revisi</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="catatan_{{ $proposal->id }}" class="form-label">Catatan</label>
                            <textarea name="catatan" id="catatan_{{ $proposal->id }}" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Keputusan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection