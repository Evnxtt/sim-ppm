@extends('layouts.app')

@section('title', 'SPJ')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Daftar SPJ</h6>
                    @can('create_spj')
                        <a class="btn btn-sm btn-primary" href="{{ route('spj.create') }}">+ Tambah SPJ</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Kontrak</th>
                                    <th>Nama Kegiatan</th>
                                    <th>Nama Ketua</th>
                                    <th>Termin</th>
                                    <th>Total Realisasi (Rp)</th>
                                    <th>Status Verifikasi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($spjs as $spj)
                                <tr>
                                    <td>{{ $spj->id }}</td>
                                    <td>{{ $spj->kontrak->nomor ?? 'N/A' }}</td>
                                    <td>{{ $spj->proposal->judul ?? 'N/A' }}</td>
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
                                        ">{{ $spj->status_verifikasi }}</span>
                                        @if($spj->verified_by)
                                            <br>
                                            <small>{{ $spj->verifiedBy->name ?? 'N/A' }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('spj.show', $spj) }}" class="btn btn-sm btn-info">Lihat</a>
                                        @if($spj->status_verifikasi === 'draft')
                                            @can('edit_spj')
                                                <a href="{{ route('spj.edit', $spj) }}" class="btn btn-sm btn-primary">Edit</a>
                                            @endcan
                                        @elseif($spj->status_verifikasi === 'submitted' && auth()->user()->hasAnyRole('admin', 'keuangan'))
                                            @can('validate_spj')
                                                <!-- Verification action buttons can be added here if needed -->
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-muted text-center">Belum ada data SPJ.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $spjs->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection