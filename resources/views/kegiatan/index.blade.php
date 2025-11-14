@extends('layouts.app')

@section('title', 'Data Kegiatan')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Data Kegiatan</h6>
                    @can('create_kegiatan')
                        <a class="btn btn-sm btn-primary" href="{{ route('kegiatan.create') }}">+ Tambah Kegiatan</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama</th>
                                    <th>Tahun Anggaran</th>
                                    <th>Tanggal Mulai</th>
                                    <th>Tanggal Selesai</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($kegiatans as $kegiatan)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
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
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('kegiatan.edit', $kegiatan) }}">Edit</a>
                                        @endcan
                                        @can('delete_kegiatan')
                                        <form action="{{ route('kegiatan.destroy', $kegiatan) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Yakin ingin menghapus kegiatan ini?')">Hapus</button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-muted">Belum ada data kegiatan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $kegiatans->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>

            <!-- Tabel Skema Hibah -->
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Data Skema Hibah</h6>
                    @can('create_skema')
                        <a class="btn btn-sm btn-primary" href="{{ route('skema.create') }}">+ Tambah Skema</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama Skema</th>
                                    <th>Kegiatan</th>
                                    <th>Min Anggota</th>
                                    <th>Max Anggota</th>
                                    <th>Plafon Maks (Rp)</th>
                                    <th>Mitra Required</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($skemas as $index => $skema)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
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
                                            <a class="btn btn-sm btn-outline-primary" href="{{ route('skema.edit', $skema) }}">Edit</a>
                                        @endcan
                                        @can('delete_skema')
                                        <form action="{{ route('skema.destroy', $skema) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Yakin ingin menghapus skema ini?')">Hapus</button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-muted">Belum ada data skema hibah.</td>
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
@endsection