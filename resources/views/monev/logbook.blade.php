@extends('layouts.app')

@section('title', 'Logbook - ' . $proposal->judul)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Monitoring</a></li>
    <li class="breadcrumb-item"><a href="{{ route('monev.index') }}">Evaluasi</a></li>
    <li class="breadcrumb-item active">Logbook</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Logbook untuk: {{ $proposal->judul }}
                </div>
                <a href="{{ route('monev.index') }}" class="btn btn-secondary">
                    <i class="ti-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                <!-- Form Tambah Logbook -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="caption">
                            <i class="ti-plus me-1"></i> Tambah Catatan Logbook
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('monev.logbook.add', $proposal) }}" method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="mb-3">
                                        <label class="form-label">Aktivitas <span class="text-danger">*</span></label>
                                        <input name="aktivitas" class="form-control" placeholder="Deskripsi aktivitas" required>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">Progres (%) <span class="text-danger">*</span></label>
                                        <input name="progres_persen" type="number" min="0" max="{{ min(100, max(0, 100 - $logbooks->sum('progres_persen'))) }}" class="form-control" value="0" required>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">&nbsp;</label>
                                        <button class="btn btn-primary form-control">
                                            <i class="ti-plus me-1"></i> Tambah
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label class="form-label">Kendala (opsional)</label>
                                        <textarea name="kendala" class="form-control" rows="2" placeholder="Jika ada kendala"></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Progress info -->
                            <div class="alert alert-info">
                                <small class="text-muted">
                                    <strong>Total progres saat ini:</strong> {{ $logbooks->sum('progres_persen') ?? 0 }}%,
                                    <strong>Sisa yang tersedia:</strong> {{ max(0, 100 - $logbooks->sum('progres_persen')) }}%
                                    @if($logbooks->sum('progres_persen') >= 100)
                                        <br><span class="text-danger">(*) Progres sudah mencapai 100%</span>
                                    @endif
                                </small>
                            </div>

                            <!-- Error message display -->
                            @if($errors->has('progres_persen'))
                                <div class="alert alert-danger mt-2">
                                    <ul class="mb-0 ps-4">
                                        @foreach($errors->get('progres_persen') as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </form>
                    </div>
                </div>

                <!-- Daftar Logbook -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="caption">
                            <i class="ti-files me-1"></i> Daftar Logbook
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="thead-dark">
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Tanggal</th>
                                        <th scope="col">Aktivitas</th>
                                        <th scope="col">Progres</th>
                                        <th scope="col">Kendala</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($logbooks as $index => $logbook)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ \Carbon\Carbon::parse($logbook->tanggal)->format('d/m/Y') ?? 'N/A' }}</td>
                                        <td>{{ $logbook->aktivitas ?? 'N/A' }}</td>
                                        <td>{{ $logbook->progres_persen ?? 0 }}%</td>
                                        <td>{{ $logbook->kendala ?? '-' }}</td>
                                        <td>
                                            <div class="d-flex gap-1 flex-wrap">
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal{{ $logbook->id }}">
                                                    <i class="ti-pencil me-1"></i> Edit
                                                </button>
                                                <form action="{{ route('monev.logbook.delete', $logbook) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="ml-2 btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus logbook ini?')">
                                                        <i class="ti-trash me-1"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">Belum ada logbook.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" class="text-end">Total Progres:</th>
                                        <th>{{ $logbooks->sum('progres_persen') ?? 0 }}%</th>
                                        <th colspan="2">
                                            @if($logbooks->sum('progres_persen') > 100)
                                                <span class="text-danger">(*) Melebihi 100%</span>
                                            @elseif($logbooks->sum('progres_persen') == 100)
                                                <span class="text-success">(*) Selesai</span>
                                            @endif
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Edit Modals -->
                @foreach($logbooks as $logbook)
                <div class="modal fade" id="editModal{{ $logbook->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $logbook->id }}" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title fs-5" id="editModalLabel{{ $logbook->id }}">Edit Logbook</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form action="{{ route('monev.logbook.update', $logbook) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal" class="form-control" value="{{ $logbook->tanggal }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Aktivitas <span class="text-danger">*</span></label>
                                        <input name="aktivitas" class="form-control" value="{{ $logbook->aktivitas }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Progres (%) <span class="text-danger">*</span></label>
                                        <input name="progres_persen" type="number" min="0" max="100" class="form-control" value="{{ $logbook->progres_persen }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Kendala (opsional)</label>
                                        <textarea name="kendala" class="form-control" rows="2">{{ $logbook->kendala }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="ti-arrow-left me-1"></i> Batal
                                    </button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="ti-check me-1"></i> Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection