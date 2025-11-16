@extends('layouts.app')

@section('title', 'Keputusan Pleno')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Seleksi</a></li>
    <li class="breadcrumb-item active">Keputusan Pleno</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-clipboard"></i> Keputusan Pleno
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Judul Proposal</th>
                                <th scope="col">Nama Ketua</th>
                                <th scope="col">Skema</th>
                                <th scope="col">Rata-rata Nilai</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($proposals as $index => $proposal)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td style="max-width: 200px;">
                                    <div class="text-truncate" title="{{ $proposal->judul }}">{{ $proposal->judul }}</div>
                                </td>
                                <td>{{ $proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                <td>{{ $proposal->skemaHibah->nama_skema ?? '-' }}</td>
                                <td>
                                    {{ number_format($proposal->penugasanReviewer->pluck('penilaian')->flatten()->avg('total_skor') ?? 0, 2) }}
                                </td>
                                <td>
                                    <span class="badge bg-{{ $proposal->status_badge_class }}">{{ $proposal->status_label }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a class="btn btn-sm btn-outline-info" href="{{ route('proposal.show', $proposal) }}" title="Lihat"><i class="ti-info"></i></a>

                                        @can('pleno_decisions')
                                        <!-- Button trigger modal for pleno decision -->
                                        <button type="button" class="ml-2 btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#plenoDecisionModal-{{ $proposal->id }}" title="Keputusan Pleno">
                                            <i class="ti-check-box"></i>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada proposal yang menunggu keputusan pleno.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $proposals->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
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
                            <select name="rekomendasi" id="rekomendasi_{{ $proposal->id }}" class="form-select form-control" required>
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
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="ti-arrow-left me-1"></i>Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="ti-check me-1"></i>Simpan Keputusan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection