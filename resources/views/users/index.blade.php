@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">User Management</a></li>
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users</a></li>
    <li class="breadcrumb-item active">Index</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-user"></i> Manajemen Pengguna
                </div>
                <div class="d-flex">
                    @can('create_users')
                    <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm d-flex align-items-center">
                        <i class="ti-plus me-1"></i> Tambah Pengguna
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
                                <th scope="col">Email</th>
                                <th scope="col">Jurusan</th>
                                <th scope="col">Prodi</th>
                                <th scope="col">Role</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                            <tr>
                                <th scope="row">{{ $loop->iteration }}</th>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->jurusan->nama ?? '-' }}</td>
                                <td>{{ $user->prodi->nama ?? '-' }}</td>
                                <td>
                                    @if($user->roles->count() > 0)
                                        @foreach($user->roles as $role)
                                            <span class="badge bg-primary">{{ $role->name }}</span>
                                        @endforeach
                                    @else
                                        <span class="badge bg-secondary">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge
                                        @if($user->is_active) bg-success
                                        @else bg-danger
                                        @endif
                                    ">{{ $user->is_active ? 'Aktif' : 'Non-Aktif' }}</span>
                                </td>
                                <td>
                                    @can('edit_users')
                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary me-1"><i class="ti-pencil"></i></a>
                                    @endcan

                                    @if($user->id !== auth()->id())
                                        @can('edit_users')
                                        <form action="{{ route('users.toggle-status', $user) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-{{ $user->is_active ? 'warning' : 'success' }}" title="{{ $user->is_active ? 'Non-Aktifkan' : 'Aktifkan' }}">
                                                <i class="ti-{{ $user->is_active ? 'na' : 'check' }}"></i>
                                            </button>
                                        </form>
                                        @endcan
                                        @can('delete_users')
                                        <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus pengguna ini?')">
                                                <i class="ti-trash"></i>
                                            </button>
                                        </form>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Tidak ada data pengguna.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $users->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection