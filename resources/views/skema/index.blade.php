@extends('layouts.app')

@section('title', 'Data Skema Hibah')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Master Data</a></li>
    <li class="breadcrumb-item"><a href="{{ route('skema.index') }}">Skema Hibah</a></li>
    <li class="breadcrumb-item active">Index</li>
@endsection

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Data Skema Hibah</h6>
                    <a class="btn btn-sm btn-primary" href="{{ route('skema.create') }}"><i class="ti-plus me-1"></i>Tambah Skema</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama Skema</th>
                                    <th>Jenis</th>
                                    <th>Kegiatan</th>
                                    <th>Max Anggota</th>
                                    <th>Plafon Max</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($skemas as $skema)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $skema->nama_skema }}</td>
                                    <td>{{ ucfirst($skema->jenis) }}</td>
                                    <td>{{ $skema->kegiatan->nama ?? '-' }}</td>
                                    <td>{{ $skema->max_anggota }} orang</td>
                                    <td>Rp {{ number_format($skema->plafon_maks, 0, ',', '.') }}</td>
                                    <td>
                                        <span class="badge 
                                            @if($skema->status === 'aktif') bg-success
                                            @else bg-danger
                                            @endif
                                        ">{{ $skema->status }}</span>
                                    </td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('skema.edit', $skema) }}">Edit</a>
                                        <form action="{{ route('skema.destroy', $skema) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                    onclick="return confirm('Yakin ingin menghapus skema ini?')">Hapus</button>
                                        </form>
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
                    
                    <div class="d-flex justify-content-center">
                        {{ $skemas->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection