@extends('layouts.app')

@section('title', 'Detail Kontrak')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Detail Kontrak</h6>
                    <div>
                        <a href="{{ route('kontrak.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
                        <a href="{{ route('kontrak.edit', $kontrak->id) }}" class="btn btn-primary btn-sm">Edit</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>{{ $kontrak->proposal->judul ?? 'N/A' }}</h6>
                            <p class="text-muted small mb-1">
                                <strong>Nomor:</strong> {{ $kontrak->nomor ?? 'N/A' }}<br>
                                <strong>Proposal:</strong> {{ $kontrak->proposal->judul ?? 'N/A' }}<br>
                                <strong>Nama Ketua:</strong> {{ $kontrak->proposal->dosenKetua->name ?? 'N/A' }}<br>
                                <strong>Tanggal Kontrak:</strong> {{ $kontrak->tanggal ? \Carbon\Carbon::parse($kontrak->tanggal)->format('d/m/Y') : 'N/A' }}<br>
                                <strong>Status:</strong>
                                <span class="badge 
                                    @if($kontrak->status === 'aktif') bg-success
                                    @elseif($kontrak->status === 'dihentikan') bg-danger
                                    @elseif($kontrak->status === 'selesai') bg-info
                                    @else bg-secondary
                                    @endif
                                ">{{ $kontrak->status_label ?? $kontrak->status }}</span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <strong>Detail Finansial:</strong><br>
                                <strong>Nilai Disetujui:</strong> Rp {{ number_format($kontrak->nilai_disetujui ?? 0, 0, ',', '.') }}<br>
                                <strong>Total SPJ:</strong> Rp {{ number_format($kontrak->spj->sum('total_spj') ?? 0, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    
                    <!-- Kontrak Termin Section -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <h6>Daftar Termin</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nama Termin</th>
                                            <th>Persentase (%)</th>
                                            <th>Jumlah (Rp)</th>
                                            <th>Tanggal Cair</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($kontrak->termin as $index => $termin)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>Termin {{ $termin->termin_no }}</td>
                                            <td>{{ number_format($termin->persentase, 2) }}%</td>
                                            <td>Rp {{ number_format($termin->nilai, 0, ',', '.') }}</td>
                                            <td>{{ $termin->target_tanggal ?? '-' }}</td>
                                            <td>
                                                <span class="badge
                                                    @if($termin->status === 'siap_cair') bg-warning
                                                    @elseif($termin->status === 'dicairkan') bg-success
                                                    @else bg-secondary
                                                    @endif
                                                ">{{ $termin->status }}</span>
                                            </td>
                                            <td>
                                                @if($termin->status === 'rencana' && auth()->user()->hasAnyRole('admin', 'keuangan'))
                                                    <!-- Button to trigger modal -->
                                                    <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#changeStatusModal-{{ $termin->id }}">
                                                        Siap Dicairkan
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
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                        <button type="submit" class="btn btn-primary">Ubah Status</button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @elseif($termin->status === 'siap_cair' && auth()->user()->hasAnyRole('admin', 'keuangan'))
                                                    <!-- Button to trigger cairement modal -->
                                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#cairkanModal-{{ $termin->id }}">
                                                        Cairkan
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
                                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                                        <button type="submit" class="btn btn-success">Ya, Cairkan</button>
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
                                            <td colspan="7" class="text-muted">Belum ada data termin.</td>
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
</div>
@endsection