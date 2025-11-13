@extends('layouts.app')

@section('title', 'Manajemen Permission Role')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Manajemen Permission untuk Role: {{ $role->display_name ?? $role->name }}</h6>
                    <a class="btn btn-sm btn-secondary" href="{{ route('users.index') }}">Kembali ke Daftar User</a>
                </div>
                <div class="card-body">
                    <form action="{{ route('permissions.role-permissions.update', $role) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="mb-3">
                            <div class="row">
                                @foreach($permissions as $permission)
                                <div class="col-md-4 mb-2">
                                    <div class="form-check">
                                        <input type="checkbox" name="permission_ids[]" value="{{ $permission->id }}"
                                               class="form-check-input" id="perm_{{ $permission->id }}"
                                               {{ in_array($permission->id, $rolePermissions) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="perm_{{ $permission->id }}">
                                            {{ $permission->display_name ?? $permission->name }}
                                            <small class="text-muted d-block">{{ $permission->description ?? '' }}</small>
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            
                            @if($permissions->isEmpty())
                            <div class="alert alert-info">
                                Belum ada permission yang dibuat. Silakan <a href="{{ route('permissions.create') }}">buat permission baru</a> terlebih dahulu.
                            </div>
                            @endif
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Simpan Permission</button>
                            <a href="{{ route('users.index') }}" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection