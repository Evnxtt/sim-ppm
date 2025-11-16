@extends('layouts.app')

@section('title', 'Detail Kontrak')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Pelaksanaan</a></li>
    <li class="breadcrumb-item"><a href="{{ route('kontrak.index') }}">Kontrak</a></li>
    <li class="breadcrumb-item active">Detail</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Detail Kontrak
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('kontrak.index') }}" class="btn btn-secondary">
                        <i class="ti-arrow-left me-1"></i> Kembali
                    </a>
                    @can('edit_kontrak')
                    <a href="{{ route('kontrak.edit', $kontrak->id) }}" class="ml-2 btn btn-primary">
                        <i class="ti-pencil me-1"></i> Edit
                    </a>
                    @endcan
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5 class="mb-3">{{ $kontrak->proposal->judul ?? 'N/A' }}</h5>
                        <div class="table-responsive">
                            <table class="table table-borderless small">
                                <tr>
                                    <td width="30%"><strong>Nomor Kontrak</strong></td>
                                    <td>{{ $kontrak->nomor ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Proposal</strong></td>
                                    <td>{{ $kontrak->proposal->judul ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Ketua</strong></td>
                                    <td>{{ $kontrak->proposal->dosenKetua->nama_lengkap ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Tanggal Kontrak</strong></td>
                                    <td>{{ $kontrak->tanggal ? \Carbon\Carbon::parse($kontrak->tanggal)->format('d/m/Y') : '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Status</strong></td>
                                    <td>
                                        <span class="badge
                                            @if($kontrak->status === 'aktif') bg-success
                                            @elseif($kontrak->status === 'dihentikan') bg-danger
                                            @elseif($kontrak->status === 'selesai') bg-info
                                            @else bg-secondary
                                            @endif
                                            text-white
                                        ">{{ $kontrak->status_label ?? $kontrak->status }}</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-primary text-white">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0">Detail Finansial</h6>
                            </div>
                            <div class="card-body bg-primary text-white">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>Nilai Disetujui:</strong></p>
                                        <h5 class="text-white">Rp {{ number_format($kontrak->nilai_disetujui ?? 0, 0, ',', '.') }}</h5>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>Total SPJ:</strong></p>
                                        <h5 class="text-white">Rp {{ number_format($kontrak->spj->sum('total_spj') ?? 0, 0, ',', '.') }}</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kontrak Termin Section -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="caption">
                            <i class="ti-files me-1"></i> Daftar Termin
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
                                        <th scope="col">Nilai (Rp)</th>
                                        <th scope="col">Target Tanggal</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($kontrak->termin as $index => $termin)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>Termin {{ $termin->termin_no }}</td>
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
                                            @if($termin->status === 'rencana' && auth()->user()->hasAnyRole('admin', 'keuangan'))
                                                <!-- Button to trigger modal -->
                                                <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#changeStatusModal-{{ $termin->id }}">
                                                    <i class="ti-check-box me-1"></i> Siap Dicairkan
                                                </button>

                                                <!-- Modal for changing termin status -->
                                                <div class="modal fade" id="changeStatusModal-{{ $termin->id }}" tabindex="-1" aria-labelledby="changeStatusModalLabel-{{ $termin->id }}" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title" id="changeStatusModalLabel-{{ $termin->id }}">Konfirmasi Perubahan Status</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form action="{{ route('kontrak.termin.update', [$kontrak, $termin]) }}" method="POST">
                                                                @csrf
                                                                @method('PUT')
                                                                <input type="hidden" name="persentase" value="{{ $termin->persentase }}">
                                                                <input type="hidden" name="target_tanggal" value="{{ $termin->target_tanggal }}">
                                                                <input type="hidden" name="status" value="siap_cair">
                                                                <div class="modal-body">
                                                                    <p>Apakah Anda yakin ingin mengubah status termin berikut?</p>
                                                                    <div class="mb-2">
                                                                        <strong>Termin {{ $termin->termin_no }}:</strong> {{ number_format($termin->persentase, 2) }}%
                                                                        (Rp {{ number_format($termin->nilai, 0, ',', '.') }})
                                                                    </div>
                                                                    <p>Status akan berubah dari <span class="badge bg-secondary">{{ $termin->status }}</span> menjadi <span class="badge bg-warning">siap_cair</span>.</p>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                                        <i class="ti-arrow-left me-1"></i> Batal
                                                                    </button>
                                                                    <button type="submit" class="btn btn-primary">
                                                                        <i class="ti-check me-1"></i> Ubah Status
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            @elseif($termin->status === 'siap_cair' && auth()->user()->hasAnyRole('admin', 'keuangan'))
                                                <!-- Button to trigger cairement modal -->
                                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#cairkanModal-{{ $termin->id }}">
                                                    <i class="ti-check me-1"></i> Cairkan
                                                </button>

                                                <!-- Modal for termin cairement -->
                                                <div class="modal fade" id="cairkanModal-{{ $termin->id }}" tabindex="-1" aria-labelledby="cairkanModalLabel-{{ $termin->id }}" aria-hidden="true">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5 class="modal-title" id="cairkanModalLabel-{{ $termin->id }}">Konfirmasi Pencairan Termin</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            <form action="{{ route('kontrak.termin_cair', [$kontrak, $termin]) }}" method="POST">
                                                                @csrf
                                                                <div class="modal-body">
                                                                    <p>Apakah Anda yakin ingin mencairkan termin berikut?</p>
                                                                    <div class="mb-2">
                                                                        <strong>Termin {{ $termin->termin_no }}:</strong> {{ number_format($termin->persentase, 2) }}%
                                                                        (Rp {{ number_format($termin->nilai, 0, ',', '.') }})
                                                                    </div>
                                                                    <p>Status akan berubah dari <span class="badge bg-warning">{{ $termin->status }}</span> menjadi <span class="badge bg-success">dicairkan</span>.</p>
                                                                    <div class="alert alert-warning">
                                                                        <strong>Perhatian!</strong> Setelah termin dicairkan, status tidak dapat diubah kembali.
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                                        <i class="ti-arrow-left me-1"></i> Batal
                                                                    </button>
                                                                    <button type="submit" class="btn btn-success">
                                                                        <i class="ti-check me-1"></i> Ya, Cairkan
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            @elseif($termin->status === 'dicairkan')
                                                <span class="text-success">Sudah dicairkan</span>
                                            @else
                                                <span class="text-muted">Belum siap</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">Belum ada data termin.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection