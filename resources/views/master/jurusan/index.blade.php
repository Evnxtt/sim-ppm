@extends('layouts.app')

@section('title', 'Data Jurusan')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Data Jurusan</h6>
                    @can('create_jurusan')
                        <a class="btn btn-sm btn-primary" href="{{ route('jurusan.create') }}">+ Tambah Jurusan</a>
                    @endcan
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
                                @forelse($jurusans as $jurusan)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $jurusan->kode }}</td>
                                    <td>{{ $jurusan->nama }}</td>
                                    <td>{{ $jurusan->created_at ? $jurusan->created_at->format('d/m/Y') : '-' }}</td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('jurusan.edit', $jurusan) }}">Edit</a>
                                        @can('delete_jurusan')
                                        <form action="{{ route('jurusan.destroy', $jurusan) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Yakin ingin menghapus jurusan ini?')">Hapus</button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-muted">Belum ada data jurusan.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $jurusans->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection