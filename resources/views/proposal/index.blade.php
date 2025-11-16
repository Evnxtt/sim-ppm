@extends('layouts.app')

@section('title', 'Daftar Proposal')

@section('breadcrumb')
    <li class="breadcrumb-item active">Proposal</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-package"></i> Daftar Proposal
                </div>
                @can('create_proposals')
                    <a href="{{ route('proposal.create') }}" class="btn btn-primary btn-sm">
                        <i class="ti-plus me-1"></i> Tambah Proposal
                    </a>
                @endcan
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <form method="GET" action="{{ route('proposal.index') }}">
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" placeholder="Cari Proposal..." name="search" value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <button class="input-group-text bg-primary text-white" type="submit">
                                        <i class="ti-search"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">Kode</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Skema</th>
                                <th scope="col">Ketua</th>
                                <th scope="col">Status</th>
                                <th scope="col">Total (Rp)</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($proposals as $proposal)
                            <tr>
                                <th scope="row">{{ $loop->iteration }}</th>
                                <td>{{ $proposal->kode }}</td>
                                <td style="max-width: 200px;">
                                    <div class="text-truncate" title="{{ $proposal->judul }}">{{ $proposal->judul }}</div>
                                </td>
                                <td>{{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}</td>
                                <td>{{ $proposal->dosenKetua->name ?? 'N/A' }}</td>
                                <td>
                                    <span class="badge 
                                        @if(in_array($proposal->status, ['draft', 'revisi'])) bg-secondary
                                        @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) bg-info
                                        @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) bg-success
                                        @elseif(in_array($proposal->status, ['monev', 'selesai'])) bg-primary
                                        @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) bg-danger
                                        @else bg-secondary
                                        @endif
                                    ">{{ $proposal->status }}</span>
                                </td>
                                <td>{{ number_format($proposal->total_usulan, 0, ',', '.') }}</td>
                                <td>
                                    <div class="d-flex flex-wrap">
                                        <a class="btn btn-sm btn-outline-info ml-2" href="{{ route('proposal.show', $proposal) }}" title="Detail">
                                            <i class="ti-info"></i>
                                        </a>
                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                            @can('edit_proposals')
                                                <a class="btn btn-sm btn-outline-pumpkin ml-2" href="{{ route('proposal.edit', $proposal) }}" title="Edit">
                                                    <i class="ti-pencil"></i>
                                                </a>
                                            @endcan
                                        @endif
                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                            @can('manage_proposal_members')
                                                <a class="btn btn-sm btn-outline-orchid ml-2" href="{{ route('proposal.members', $proposal) }}" title="Anggota">
                                                    <i class="ti-user"></i>
                                                </a>
                                            @endcan
                                            @can('manage_proposal_mitra')
                                                <a class="btn btn-sm btn-outline-warning ml-2" href="{{ route('proposal.mitra', $proposal) }}" title="Mitra">
                                                    <i class="ti-direction-alt"></i>
                                                </a>
                                            @endcan
                                            @can('manage_proposal_rab')
                                                <a class="btn btn-sm btn-outline-success ml-2" href="{{ route('proposal.rab', $proposal) }}" title="RAB">
                                                    <i class="ti-money"></i>
                                                </a>
                                            @endcan
                                            @if($proposal->anggota->count() > 0 && $proposal->rabItems->count() > 0)
                                                @can('submit_proposals')
                                                    <form action="{{ route('proposal.submit', $proposal) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success ml-2" title="Submit Proposal"
                                                                onclick="return confirm('Yakin ingin mengajukan proposal ini?')">
                                                            <i class="ti-check"></i>
                                                        </button>
                                                    </form>
                                                @endcan
                                            @endif
                                        @endif
                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                            @can('delete_proposals')
                                                <form action="{{ route('proposal.destroy', $proposal) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger ml-2" title="Hapus Proposal"
                                                            onclick="return confirm('Yakin ingin menghapus proposal ini?')">
                                                        <i class="ti-trash"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">Belum ada data proposal.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $proposals->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection