@extends('layouts.app')

@section('title', 'SPJ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Pelaksanaan</a></li>
    <li class="breadcrumb-item active">SPJ</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files"></i> Daftar SPJ
                </div>
                @can('create_spj')
                    <a class="btn btn-sm btn-primary" href="{{ route('spj.create') }}">+ Tambah SPJ</a>
                @endcan
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Kontrak</th>
                                <th scope="col">Nama Kegiatan</th>
                                <th scope="col">Nama Ketua</th>
                                <th scope="col">Termin</th>
                                <th scope="col">Total Realisasi (Rp)</th>
                                <th scope="col">Status Verifikasi</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($spjs as $spj)
                            <tr>
                                <td>{{ $spj->id }}</td>
                                <td>{{ $spj->kontrak->nomor ?? 'N/A' }}</td>
                                <td style="max-width: 200px;">
                                    <div class="text-truncate" title="{{ $spj->proposal->judul ?? 'N/A' }}">{{ $spj->proposal->judul ?? 'N/A' }}</div>
                                </td>
                                <td>{{ $spj->proposal->dosenKetua->name ?? 'N/A' }}</td>
                                <td>
                                    @if($spj->termin)
                                        Termin {{ $spj->termin->termin_no }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ number_format($spj->total_realisasi ?? 0, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge
                                        @if($spj->status_verifikasi === 'submitted') bg-warning
                                        @elseif($spj->status_verifikasi === 'verified') bg-success
                                        @elseif($spj->status_verifikasi === 'rejected') bg-danger
                                        @else bg-secondary
                                        @endif
                                    text-white">{{ $spj->status_verifikasi }}</span>
                                    @if($spj->verified_by)
                                        <br>
                                        <small>{{ $spj->verifiedBy->name ?? 'N/A' }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a class="btn btn-sm btn-outline-info" href="{{ route('spj.show', $spj) }}" title="Lihat"><i class="ti-info"></i></a>
                                        @if($spj->status_verifikasi === 'draft')
                                            @can('edit_spj')
                                                <a class="ml-2 btn btn-sm btn-outline-warning" href="{{ route('spj.edit', $spj) }}" title="Edit"><i class="ti-pencil"></i></a>
                                            @endcan
                                        @elseif($spj->status_verifikasi === 'submitted' && auth()->user()->hasAnyRole('admin', 'keuangan'))
                                            @can('validate_spj')
                                                <!-- Verification action buttons can be added here if needed -->
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada data SPJ.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $spjs->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection