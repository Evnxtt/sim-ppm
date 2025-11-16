@extends('layouts.app')

@section('title', 'Luaran')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Monitoring</a></li>
    <li class="breadcrumb-item active">Luaran</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-stats-up"></i> Luaran
                </div>
                <a class="btn btn-sm btn-primary" href="{{ route('luaran.create') }}">+ Tambah Luaran</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Proposal</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Tahun</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($luarans as $index => $luaran)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $luaran->proposal->kode ?? 'N/A' }}</td>
                                <td>{{ $luaran->jenis ?? 'N/A' }}</td>
                                <td style="max-width: 200px;">
                                    <div class="text-truncate" title="{{ $luaran->judul ?? 'N/A' }}">{{ $luaran->judul ?? 'N/A' }}</div>
                                </td>
                                <td>{{ $luaran->tahun ?? 'N/A' }}</td>
                                <td>
                                    <span class="badge
                                        @if($luaran->status_verifikasi === 'valid') bg-success
                                        @elseif($luaran->status_verifikasi === 'diajukan') bg-warning
                                        @elseif($luaran->status_verifikasi === 'invalid') bg-danger
                                        @else bg-secondary
                                        @endif
                                    ">{{ $luaran->status_verifikasi }}</span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a class="btn btn-sm btn-outline-info" href="{{ route('luaran.show', $luaran) }}" title="Lihat"><i class="ti-info"></i></a>
                                        @if(auth()->user()->hasAnyRole('admin', 'manajer_skema', 'verifikator'))
                                            @if($luaran->status_verifikasi === 'diajukan')
                                                <button class="ml-2 btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#verifyModal{{ $luaran->id }}" title="Verifikasi"><i class="ti-check"></i></button>
                                                <button class="ml-2 btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $luaran->id }}" title="Tolak"><i class="ti-close"></i></button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada data</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $luarans->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>

        <!-- Modals for verification -->
        @foreach($luarans as $luaran)
            @if($luaran->status_verifikasi === 'diajukan')
            <!-- Verify Modal -->
            <div class="modal fade" id="verifyModal{{ $luaran->id }}" tabindex="-1" aria-labelledby="verifyModalLabel{{ $luaran->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="verifyModalLabel{{ $luaran->id }}">Verifikasi Luaran</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="{{ route('luaran.verify', $luaran) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status_verifikasi" value="valid">
                            <div class="modal-body">
                                <p>Apakah Anda yakin ingin memverifikasi luaran berikut?</p>
                                <p><strong>Judul:</strong> {{ \Str::limit($luaran->judul, 50) }}</p>
                                <p><strong>Jenis:</strong> {{ str_replace('_', ' ', ucfirst($luaran->jenis)) }}</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-success">Verifikasi</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Reject Modal -->
            <div class="modal fade" id="rejectModal{{ $luaran->id }}" tabindex="-1" aria-labelledby="rejectModalLabel{{ $luaran->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="rejectModalLabel{{ $luaran->id }}">Tolak Luaran</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="{{ route('luaran.verify', $luaran) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status_verifikasi" value="invalid">
                            <div class="modal-body">
                                <p>Apakah Anda yakin ingin menolak luaran berikut?</p>
                                <p><strong>Judul:</strong> {{ \Str::limit($luaran->judul, 50) }}</p>
                                <p><strong>Jenis:</strong> {{ str_replace('_', ' ', ucfirst($luaran->jenis)) }}</p>
                                <div class="mb-3">
                                    <label for="keterangan_{{ $luaran->id }}" class="form-label">Keterangan Penolakan (opsional)</label>
                                    <textarea name="keterangan" class="form-control" id="keterangan_{{ $luaran->id }}" rows="3" placeholder="Berikan alasan penolakan..."></textarea>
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
            @endif
        @endforeach
    </div>
</div>
@endsection