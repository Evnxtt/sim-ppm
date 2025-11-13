@extends('layouts.app')

@section('title', 'Verifikasi Administrasi')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Verifikasi Administrasi</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Judul</th>
                                    <th>Skema (TA)</th>
                                    <th>Ketua</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proposals as $index => $proposal)
                                <tr>
                                    <td>{{ $proposal->kode }}</td>
                                    <td>{{ $proposal->judul }}</td>
                                    <td>{{ $proposal->skemaHibah->nama_skema ?? '-' }} ({{ $proposal->skemaHibah->tahun_anggaran ?? '-' }})</td>
                                    <td>{{ $proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-{{ $proposal->status_badge_class }}">{{ $proposal->status_label }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ route('proposal.show', $proposal) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                        
                                        @can('administrative_verification')
                                        <form action="{{ route('seleksi.adm_do', $proposal) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('POST')
                                            <input type="hidden" name="status" value="lolos_adm">
                                            <button type="submit" class="btn btn-sm btn-outline-success" onclick="return confirm('Yakin proposal ini lolos verifikasi administrasi?')">Lolos ADM</button>
                                        </form>

                                        <!-- Revisi Modal Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#revisiModal-{{ $proposal->id }}">
                                            Revisi
                                        </button>
                                        
                                        <!-- Tolak Modal Trigger -->
                                        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#tolakModal-{{ $proposal->id }}">
                                            Tolak
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-muted">Belum ada proposal yang menunggu verifikasi administrasi.</td>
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
    
    <!-- Revisi Modal for each proposal -->
    @foreach($proposals as $proposal)
    <div class="modal fade" id="revisiModal-{{ $proposal->id }}" tabindex="-1" aria-labelledby="revisiModalLabel-{{ $proposal->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="revisiModalLabel-{{ $proposal->id }}">Revisi Proposal - {{ Str::limit($proposal->judul, 30) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Revisi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Tolak Modal for each proposal -->
    <div class="modal fade" id="tolakModal-{{ $proposal->id }}" tabindex="-1" aria-labelledby="tolakModalLabel-{{ $proposal->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tolakModalLabel-{{ $proposal->id }}">Tolak Proposal - {{ Str::limit($proposal->judul, 30) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection