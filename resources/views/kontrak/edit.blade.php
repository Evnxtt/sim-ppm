@extends('layouts.app')

@section('title', 'Edit Kontrak')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Pelaksanaan</a></li>
    <li class="breadcrumb-item"><a href="{{ route('kontrak.index') }}">Kontrak</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Edit Kontrak — {{ $kontrak->nomor ?? '-' }}
                </div>
                <a class="btn btn-sm btn-secondary" href="{{ route('kontrak.show', $kontrak) }}">
                    <i class="ti-arrow-left me-1"></i> Kembali
                </a>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-4">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="post" action="{{ route('kontrak.update', $kontrak) }}">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Proposal</label>
                                <input type="text" class="form-control" value="{{ $kontrak->proposal->kode ?? 'N/A' }} — {{ $kontrak->proposal->judul ?? 'N/A' }}" disabled>
                                <small class="form-text text-muted">Proposal terkait kontrak ini</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Nomor Kontrak <span class="text-danger">*</span></label>
                                <input name="nomor" class="form-control" required value="{{ old('nomor', $kontrak->nomor) }}">
                                <small class="form-text text-muted">Nomor kontrak resmi</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Tanggal Kontrak <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control" required value="{{ old('tanggal', $kontrak->tanggal) }}">
                                <small class="form-text text-muted">Tanggal kontrak ditandatangani</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Nilai Kontrak (Rp) <span class="text-danger">*</span></label>
                                <input name="nilai_disetujui" type="number" min="0" step="1000" class="form-control" required value="{{ old('nilai_disetujui', $kontrak->nilai_disetujui) }}">
                                <small class="form-text text-muted">Nilai total kontrak dalam Rupiah</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a class="btn btn-secondary" href="{{ route('kontrak.show', $kontrak) }}">
                            <i class="ti-arrow-left me-1"></i> Batal
                        </a>
                        <button class="btn btn-primary" type="submit">
                            <i class="ti-check me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Termin Section -->
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Termin Pembayaran
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Termin</th>
                                <th scope="col">Persentase</th>
                                <th scope="col">Nilai</th>
                                <th scope="col">Target Tanggal</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($kontrak->termin as $index => $termin)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $termin->termin_no }}</td>
                                    <td>{{ number_format($termin->persentase, 2) }}%</td>
                                    <td>Rp {{ number_format($termin->nilai, 0, ',', '.') }}</td>
                                    <td>{{ $termin->target_tanggal ? \Carbon\Carbon::parse($termin->target_tanggal)->format('d/m/Y') : '-' }}</td>
                                    <td>
                                        <span class="badge
                                            @if($termin->status === 'rencana') bg-secondary
                                            @elseif($termin->status === 'siap_cair') bg-warning
                                            @elseif($termin->status === 'dicairkan') bg-success
                                            @else bg-light
                                            @endif
                                            text-white
                                        ">{{ ucfirst(str_replace('_', ' ', $termin->status)) }}</span>
                                    </td>
                                    <td>
                                        @if($termin->status !== 'dicairkan')
                                            <!-- Edit termin button -->
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#editTerminModal-{{ $termin->id }}">
                                                <i class="ti-pencil me-1"></i> Edit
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
                                        @else
                                            <span class="text-success">Sudah dicairkan</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Belum ada termin pembayaran</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection