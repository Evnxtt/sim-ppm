@extends('layouts.app')

@section('title', 'Data Program Studi')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Data Program Studi</h6>
                    <a class="btn btn-sm btn-primary" href="{{ route('prodi.create') }}">+ Tambah Prodi</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kode</th>
                                    <th>Nama</th>
                                    <th>Dibuat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($prodis as $prodi)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $prodi->kode }}</td>
                                    <td>{{ $prodi->nama }}</td>
                                    <td>{{ $prodi->created_at ? $prodi->created_at->format('d/m/Y') : '-' }}</td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('prodi.edit', $prodi) }}">Edit</a>
                                        @can('delete_prodi')
                                        <form action="{{ route('prodi.destroy', $prodi) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Yakin ingin menghapus program studi ini?')">Hapus</button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-muted">Belum ada data program studi.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $prodis->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection