@extends('layouts.app')

@section('title', 'Verifikasi Administrasi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Seleksi</a></li>
    <li class="breadcrumb-item active">Verifikasi Administrasi</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-clipboard"></i> Verifikasi Administrasi
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Kode</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Skema</th>
                                <th scope="col">Ketua</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($proposals as $proposal)
                            <tr>
                                <th scope="row">{{ $loop->iteration }}</th>
                                <td>{{ $proposal->kode }}</td>
                                <td style="max-width: 200px;">
                                    <div class="text-truncate" title="{{ $proposal->judul }}">{{ $proposal->judul }}</div>
                                </td>
                                <td>{{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}</td>
                                <td>{{ $proposal->dosenKetua->name ?? 'N/A' }}</td>
                                <td>
                                    <span class="badge
                                        @if(in_array($proposal->status, ['draft', 'revisi'])) bg-secondary
                                        @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) bg-info
                                        @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) bg-success
                                        @elseif(in_array($proposal->status, ['monev', 'selesai'])) bg-primary
                                        @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) bg-danger
                                        @else bg-secondary
                                        @endif
                                        text-white
                                    ">{{ $proposal->status_label }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a class="ml-2 btn btn-sm btn-outline-info" href="{{ route('proposal.show', $proposal) }}" title="Detail"><i class="ti-info"></i></a>

                                        @can('administrative_verification')
                                        <!-- Lolos ADM Modal Trigger -->
                                        <button type="button" class="ml-2 btn btn-sm btn-outline-success" data-toggle="modal" data-target="#lolosModal{{ $proposal->id }}" title="Lolos ADM">
                                            <i class="ti-check-box"></i>
                                        </button>

                                        <!-- Revisi Modal Trigger -->
                                        <button type="button" class="ml-2 btn btn-sm btn-outline-warning" data-toggle="modal" data-target="#revisiModal{{ $proposal->id }}" title="Revisi">
                                            <i class="ti-pencil"></i>
                                        </button>

                                        <!-- Tolak Modal Trigger -->
                                        <button type="button" class="ml-2 btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#tolakModal{{ $proposal->id }}" title="Tolak">
                                            <i class="ti-close"></i>
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada proposal yang menunggu verifikasi administrasi.</td>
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

    <!-- Revisi Modal for each proposal -->
    @foreach($proposals as $proposal)
    <div class="modal fade" id="revisiModal{{ $proposal->id }}" tabindex="-1" aria-labelledby="revisiModalLabel{{ $proposal->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="revisiModalLabel{{ $proposal->id }}">Revisi Proposal - {{ Str::limit($proposal->judul, 30) }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form action="{{ route('seleksi.adm_do', $proposal) }}" method="POST">
                    @csrf
                    @method('POST')
                    <input type="hidden" name="status" value="revisi">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="catatan_revisi_{{ $proposal->id }}" class="form-label">Alasan Revisi</label>
                            <textarea class="form-control" id="catatan_revisi_{{ $proposal->id }}" name="catatan" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="ti-arrow-left me-1"></i>Batal</button>
                        <button type="submit" class="btn btn-warning"><i class="ti-pencil me-1"></i>Revisi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tolak Modal for each proposal -->
    <div class="modal fade" id="tolakModal{{ $proposal->id }}" tabindex="-1" aria-labelledby="tolakModalLabel{{ $proposal->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tolakModalLabel{{ $proposal->id }}">Tolak Proposal - {{ Str::limit($proposal->judul, 30) }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form action="{{ route('seleksi.adm_do', $proposal) }}" method="POST">
                    @csrf
                    @method('POST')
                    <input type="hidden" name="status" value="ditolak">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="catatan_tolak_{{ $proposal->id }}" class="form-label">Alasan Penolakan</label>
                            <textarea class="form-control" id="catatan_tolak_{{ $proposal->id }}" name="catatan" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="ti-arrow-left me-1"></i>Batal</button>
                        <button type="submit" class="btn btn-danger"><i class="ti-trash me-1"></i>Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach

    <!-- Lolos ADM Modal for each proposal -->
    @foreach($proposals as $proposal)
    <div class="modal fade" id="lolosModal{{ $proposal->id }}" tabindex="-1" aria-labelledby="lolosModalLabel{{ $proposal->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="lolosModalLabel{{ $proposal->id }}">Konfirmasi Lolos ADM - {{ Str::limit($proposal->judul, 30) }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form action="{{ route('seleksi.adm_do', $proposal) }}" method="POST">
                    @csrf
                    @method('POST')
                    <input type="hidden" name="status" value="lolos_adm">
                    <div class="modal-body">
                        <p>Yakin proposal ini lolos verifikasi administrasi?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="ti-arrow-left me-1"></i>Batal</button>
                        <button type="submit" class="btn btn-success"><i class="ti-check-box me-1"></i>Loloskan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
@endsection