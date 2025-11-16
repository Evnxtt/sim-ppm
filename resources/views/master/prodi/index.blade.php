@extends('layouts.app')

@section('title', 'Data Program Studi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Master Data</a></li>
    <li class="breadcrumb-item"><a href="{{ route('prodi.index') }}">Prodi</a></li>
    <li class="breadcrumb-item active">Index</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-agenda"></i> Master Program Studi
                </div>
                <div class="d-flex">
                    <div class="input-group input-group-sm me-2">
                        <input type="text" class="form-control" placeholder="Search...">
                        <div class="input-group-append">
                            <span class="input-group-text bg-primary text-white">
                                <i class="ti-search"></i>
                            </span>
                        </div>
                    </div>
                    @can('create_prodi')
                    <a href="{{ route('prodi.create') }}" class="ml-2 btn btn-primary btn-sm d-flex align-items-center">
                        <i class="ti-plus me-1"></i> Tambah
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
                                <th scope="col">Kode</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Created</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($prodis as $prodi)
                            <tr>
                                <th scope="row">{{ $loop->iteration }}</th>
                                <td>{{ $prodi->kode }}</td>
                                <td>{{ $prodi->nama }}</td>
                                <td>{{ $prodi->created_at ? $prodi->created_at->format('d/m/Y') : '-' }}</td>
                                <td>
                                    @can('edit_prodi')
                                    <a href="{{ route('prodi.edit', $prodi) }}" class="btn btn-sm btn-outline-primary me-1">
                                        <i class="ti-pencil"></i>
                                    </a>
                                    @endcan
                                    @can('delete_prodi')
                                    <form action="{{ route('prodi.destroy', $prodi) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus program studi ini?')">
                                            <i class="ti-trash"></i>
                                        </button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Belum ada data program studi.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $prodis->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection