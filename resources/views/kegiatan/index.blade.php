@extends('layouts.app')

@section('title', 'Data Kegiatan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">PPM</a></li>
    <li class="breadcrumb-item"><a href="{{ route('kegiatan.index') }}">Kegiatan & Skema</a></li>
    <li class="breadcrumb-item active">Index</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        {{-- Card for Kegiatan --}}
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-pulse"></i> Master Kegiatan
                </div>
                <div class="d-flex">
                    @can('create_kegiatan')
                    <a href="{{ route('kegiatan.create') }}" class="btn btn-primary btn-sm d-flex align-items-center">
                        <i class="ti-plus me-1"></i> Tambah Kegiatan
                    </a>
                    @endcan
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Tahun Anggaran</th>
                                <th scope="col">Tgl Mulai</th>
                                <th scope="col">Tgl Selesai</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($kegiatans as $kegiatan)
                            <tr>
                                <th scope="row">{{ $loop->iteration }}</th>
                                <td>{{ $kegiatan->nama }}</td>
                                <td>{{ $kegiatan->tahun_anggaran }}</td>
                                <td>{{ $kegiatan->tanggal_mulai ? $kegiatan->tanggal_mulai->format('d/m/Y') : '-' }}</td>
                                <td>{{ $kegiatan->tanggal_selesai ? $kegiatan->tanggal_selesai->format('d/m/Y') : '-' }}</td>
                                <td>
                                    <span class="badge
                                        @if($kegiatan->status === 'draft') bg-secondary
                                        @elseif($kegiatan->status === 'dibuka') bg-success
                                        @elseif($kegiatan->status === 'ditutup') bg-warning
                                        @elseif($kegiatan->status === 'arsip') bg-info
                                        @else bg-secondary
                                        @endif
                                    ">{{ $kegiatan->status }}</span>
                                </td>
                                <td>
                                    @can('edit_kegiatan')
                                    <a href="{{ route('kegiatan.edit', $kegiatan) }}" class="btn btn-sm btn-outline-primary me-1"><i class="ti-pencil"></i></a>
                                    @endcan
                                    @can('delete_kegiatan')
                                    <form action="{{ route('kegiatan.destroy', $kegiatan) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus kegiatan ini?')"><i class="ti-trash"></i></button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada data kegiatan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $kegiatans->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>

        {{-- Card for Skema Hibah --}}
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-layers-alt"></i> Master Skema Hibah
                </div>
                <div class="d-flex">
                    @can('create_skema')
                    <a href="{{ route('skema.create') }}" class="btn btn-primary btn-sm d-flex align-items-center">
                        <i class="ti-plus me-1"></i> Tambah Skema
                    </a>
                    @endcan
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Nama Skema</th>
                                <th scope="col">Kegiatan</th>
                                <th scope="col">Min Anggota</th>
                                <th scope="col">Max Anggota</th>
                                <th scope="col">Plafon Maks (Rp)</th>
                                <th scope="col">Mitra</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($skemas as $index => $skema)
                            <tr>
                                <th scope="row">{{ $index + 1 }}</th>
                                <td>{{ $skema->nama_skema }}</td>
                                <td>{{ $skema->kegiatan->nama ?? 'N/A' }}</td>
                                <td>{{ $skema->min_anggota }}</td>
                                <td>{{ $skema->max_anggota }}</td>
                                <td>{{ number_format($skema->plafon_maks, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge bg-{{ $skema->mitra_required ? 'success' : 'secondary' }}">
                                        {{ $skema->mitra_required ? 'Ya' : 'Tidak' }}
                                    </span>
                                </td>
                                <td>
                                    @can('edit_skema')
                                    <a href="{{ route('skema.edit', $skema) }}" class="btn btn-sm btn-outline-primary me-1"><i class="ti-pencil"></i></a>
                                    @endcan
                                    @can('delete_skema')
                                    <form action="{{ route('skema.destroy', $skema) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus skema ini?')"><i class="ti-trash"></i></button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada data skema hibah.</td>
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