@extends('layouts.app')

@section('title', 'Manajemen Permission')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">User Management</a></li>
    <li class="breadcrumb-item"><a href="{{ route('permissions.index') }}">Permissions</a></li>
    <li class="breadcrumb-item active">Index</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-lock"></i> Manajemen Permission
                </div>
                <a class="btn btn-sm btn-primary" href="{{ route('permissions.create') }}">+ Tambah Permission</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Nama Permission</th>
                                <th scope="col">Nama Tampilan</th>
                                <th scope="col">Deskripsi</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($permissions as $index => $permission)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td style="max-width: 200px;">
                                    <div class="text-truncate" title="{{ $permission->name }}">{{ $permission->name }}</div>
                                </td>
                                <td>{{ $permission->display_name ?? '-' }}</td>
                                <td>{{ $permission->description ?? '-' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('permissions.edit', $permission) }}" title="Edit"><i class="ti-pencil"></i></a>
                                        @can('delete_permissions')
                                        <form action="{{ route('permissions.destroy', $permission) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ml-2 btn btn-sm btn-outline-danger"
                                                    title="Hapus" onclick="return confirm('Yakin ingin menghapus permission ini?')"><i class="ti-trash"></i></button>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Belum ada data permission.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $permissions->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection