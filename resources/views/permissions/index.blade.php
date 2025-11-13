@extends('layouts.app')

@section('title', 'Manajemen Permission')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Manajemen Permission</h6>
                    <a class="btn btn-sm btn-primary" href="{{ route('permissions.create') }}">+ Tambah Permission</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama Permission</th>
                                    <th>Nama Tampilan</th>
                                    <th>Deskripsi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($permissions as $index => $permission)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $permission->name }}</td>
                                    <td>{{ $permission->display_name ?? '-' }}</td>
                                    <td>{{ $permission->description ?? '-' }}</td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('permissions.edit', $permission) }}">Edit</a>
                                        @can('delete_permissions')
                                        <form action="{{ route('permissions.destroy', $permission) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Yakin ingin menghapus permission ini?')">Hapus</button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-muted">Belum ada data permission.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $permissions->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection