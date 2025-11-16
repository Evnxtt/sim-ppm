@extends('layouts.app')

@section('title', 'Manajemen Role')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">User Management</a></li>
    <li class="breadcrumb-item"><a href="{{ route('roles.index') }}">Roles</a></li>
    <li class="breadcrumb-item active">Index</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-key"></i> Manajemen Role
                </div>
                <div class="d-flex">
                    @can('create_roles')
                    <a href="{{ route('roles.create') }}" class="btn btn-primary btn-sm d-flex align-items-center">
                        <i class="ti-plus me-1"></i> Tambah Role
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
                                <th scope="col">Nama Role</th>
                                <th scope="col">Jumlah Permission</th>
                                <th scope="col">Jumlah Pengguna</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $index => $role)
                            <tr>
                                <th scope="row">{{ $index + 1 }}</th>
                                <td>{{ $role->name }}</td>
                                <td>{{ $role->permissions->count() }} permission</td>
                                <td>{{ $role->users->count() }} pengguna</td>
                                <td>
                                    @can('edit_roles')
                                    <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-outline-primary me-1"><i class="ti-pencil"></i></a>
                                    @endcan
                                    @can('delete_roles')
                                    <form action="{{ route('roles.destroy', $role) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus role ini?')"><i class="ti-trash"></i></button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">Belum ada data role.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $roles->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection