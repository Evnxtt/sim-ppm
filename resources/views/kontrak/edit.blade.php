@extends('layouts.app')

@section('title', 'Edit Kontrak')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between">
            <h6 class="mb-0">Edit Kontrak — {{ $kontrak->nomor ?? '-' }}</h6>
            <div>
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('kontrak.show', $kontrak) }}">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form method="post" action="{{ route('kontrak.update', $kontrak) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Proposal</label>
                        <input type="text" class="form-control" value="{{ $kontrak->proposal->kode ?? 'N/A' }} — {{ $kontrak->proposal->judul ?? 'N/A' }}" disabled>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nomor Kontrak *</label>
                        <input name="nomor" class="form-control" required value="{{ old('nomor', $kontrak->nomor) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tanggal *</label>
                        <input type="date" name="tanggal" class="form-control" required value="{{ old('tanggal', $kontrak->tanggal) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nilai Kontrak (Rp) *</label>
                        <input name="nilai_disetujui" type="number" min="0" step="1000" class="form-control" required value="{{ old('nilai_disetujui', $kontrak->nilai_disetujui) }}">
                    </div>
                </div>

                <div class="d-flex gap-2 mt-3">
                    <button class="btn btn-primary">Simpan Perubahan</button>
                    <a class="btn btn-secondary" href="{{ route('kontrak.show', $kontrak) }}">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Termin Section -->
    <div class="card shadow-sm mt-3">
        <div class="card-header bg-white">
            <h6 class="mb-0">Termin Pembayaran</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>%</th>
                            <th>Nilai</th>
                            <th>Target Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kontrak->termin as $index => $termin)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ number_format($termin->persentase, 2) }}%</td>
                                <td>Rp {{ number_format($termin->nilai, 0, ',', '.') }}</td>
                                <td>{{ $termin->target_tanggal }}</td>
                                <td>
                                    <span class="badge
                                        @if($termin->status === 'siap_cair') bg-warning
                                        @elseif($termin->status === 'dicairkan') bg-success
                                        @else bg-secondary
                                        @endif
                                    ">{{ $termin->status }}</span>
                                </td>
                                <td>
                                    @if($termin->status !== 'dicairkan')
                                        <!-- Edit termin button -->
                                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editTerminModal-{{ $termin->id }}">
                                            Edit
                                        </button>
                                        
                                        <!-- Edit Termin Modal -->
                                        <div class="modal fade" id="editTerminModal-{{ $termin->id }}" tabindex="-1" aria-labelledby="editTerminModalLabel-{{ $termin->id }}" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="editTerminModalLabel-{{ $termin->id }}">Edit Termin {{ $termin->termin_no }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form action="{{ route('kontrak.termin.update', [$kontrak, $termin]) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label">Persentase (%)</label>
                                                                <input type="number" name="persentase" class="form-control" value="{{ $termin->persentase }}" step="0.01" min="0" max="100" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Target Tanggal</label>
                                                                <input type="date" name="target_tanggal" class="form-control" value="{{ $termin->target_tanggal }}" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Status</label>
                                                                <select name="status" class="form-select" required>
                                                                    <option value="rencana" {{ $termin->status == 'rencana' ? 'selected' : '' }}>Rencana</option>
                                                                    <option value="siap_cair" {{ $termin->status == 'siap_cair' ? 'selected' : '' }}>Siap Cair</option>
                                                                    <option value="dicairkan" {{ $termin->status == 'dicairkan' ? 'selected' : '' }}>Dicairkan</option>
                                                                </select>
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
                                    @else
                                        <span class="text-success">Sudah dicairkan</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-muted">Belum ada termin</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection