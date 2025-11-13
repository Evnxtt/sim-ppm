@extends('layouts.app')

@section('title', 'Luaran')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Luaran</h6>
                <a class="btn btn-sm btn-primary" href="{{ route('luaran.create') }}">+ Tambah Luaran</a>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Proposal</th>
                                    <th>Jenis</th>
                                    <th>Judul</th>
                                    <th>Tahun</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($luarans as $index => $luaran)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $luaran->proposal->kode ?? 'N/A' }}</td>
                                    <td>{{ $luaran->jenis ?? 'N/A' }}</td>
                                    <td class="text-truncate" style="max-width:520px">{{ $luaran->judul ?? 'N/A' }}</td>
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
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('luaran.show', $luaran) }}" class="btn btn-sm btn-outline-info">Lihat</a>
                                            @if(auth()->user()->hasAnyRole('admin', 'manajer_skema', 'verifikator'))
                                                @if($luaran->status_verifikasi === 'diajukan')
                                                    <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#verifyModal{{ $luaran->id }}">Verifikasi</button>
                                                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $luaran->id }}">Tolak</button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-muted">Belum ada data</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $luarans->links() }}
                    </div>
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
</div>
@endsection