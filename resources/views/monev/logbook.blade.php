@extends('layouts.app')

@section('title', 'Logbook - ' . $proposal->judul)

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Logbook untuk: {{ $proposal->judul }}</h6>
                    <a href="{{ route('monev.index') }}" class="btn btn-sm btn-secondary">Kembali</a>
                </div>
                <div class="card-body">
                    <!-- Form Tambah Logbook -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h6>Tambah Catatan Logbook</h6>
                            <form action="{{ route('monev.logbook.add', $proposal) }}" method="POST">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Tanggal</label>
                                        <input type="date" name="tanggal" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label">Aktivitas</label>
                                        <input name="aktivitas" class="form-control" placeholder="Deskripsi aktivitas" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Progres (%)</label>
                                        <input name="progres_persen" type="number" min="0" max="{{ min(100, max(0, 100 - $logbooks->sum('progres_persen'))) }}" class="form-control" value="0" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">&nbsp;</label>
                                        <button class="btn btn-primary form-control">Tambah</button>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <label class="form-label">Kendala (opsional)</label>
                                    <textarea name="kendala" class="form-control" rows="2" placeholder="Jika ada kendala"></textarea>
                                </div>
                                
                                <!-- Progress info -->
                                <div class="mt-2">
                                    <small class="text-muted">
                                        Total progres saat ini: <strong>{{ $logbooks->sum('progres_persen') ?? 0 }}%</strong>, 
                                        Sisa yang tersedia: <strong>{{ max(0, 100 - $logbooks->sum('progres_persen')) }}%</strong>
                                        @if($logbooks->sum('progres_persen') >= 100)
                                            <span class="text-danger">(*) Progres sudah mencapai 100%</span>
                                        @endif
                                    </small>
                                </div>
                                
                                <!-- Error message display -->
                                @if($errors->has('progres_persen'))
                                    <div class="alert alert-danger mt-2">
                                        <ul class="mb-0">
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
                    <div class="row">
                        <div class="col-md-12">
                            <h6>Daftar Logbook</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Tanggal</th>
                                            <th>Aktivitas</th>
                                            <th>Progres</th>
                                            <th>Kendala</th>
                                            <th>Aksi</th>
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
                                                <div class="d-flex gap-1">
                                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal{{ $logbook->id }}">Edit</button>
                                                    <form action="{{ route('monev.logbook.delete', $logbook) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus logbook ini?')">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="6" class="text-muted text-center">Belum ada logbook.</td>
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
                            
                            <!-- Edit Modals -->
                            @foreach($logbooks as $logbook)
                            <div class="modal fade" id="editModal{{ $logbook->id }}" tabindex="-1" aria-labelledby="editModalLabel{{ $logbook->id }}" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="editModalLabel{{ $logbook->id }}">Edit Logbook</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form action="{{ route('monev.logbook.update', $logbook) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Tanggal</label>
                                                    <input type="date" name="tanggal" class="form-control" value="{{ $logbook->tanggal }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Aktivitas</label>
                                                    <input name="aktivitas" class="form-control" value="{{ $logbook->aktivitas }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Progres (%)</label>
                                                    <input name="progres_persen" type="number" min="0" max="100" class="form-control" value="{{ $logbook->progres_persen }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Kendala (opsional)</label>
                                                    <textarea name="kendala" class="form-control" rows="2">{{ $logbook->kendala }}</textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-primary">Simpan</button>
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
        </div>
    </div>
</div>
@endsection