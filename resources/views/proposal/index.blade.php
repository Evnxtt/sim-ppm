@extends('layouts.app')

@section('title', 'Daftar Proposal')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Daftar Proposal</h6>
                    @can('create_proposals')
                        <a class="btn btn-sm btn-primary" href="{{ route('proposal.create') }}">+ Buat Proposal</a>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Kode</th>
                                    <th>Judul</th>
                                    <th>Skema</th>
                                    <th>Ketua</th>
                                    <th>Status</th>
                                    <th>Total (Rp)</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proposals as $proposal)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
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
                                    <td class="d-flex flex-wrap gap-1">
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('proposal.show', $proposal) }}">Detail</a>
                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                            @can('edit_proposals')
                                                <a class="btn btn-sm btn-outline-primary" href="{{ route('proposal.edit', $proposal) }}">Edit</a>
                                            @endcan
                                        @endif
                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                            @can('manage_proposal_members')
                                                <a class="btn btn-sm btn-outline-success" href="{{ route('proposal.members', $proposal) }}">Anggota</a>
                                            @endcan
                                            @can('manage_proposal_mitra')
                                                <a class="btn btn-sm btn-outline-warning" href="{{ route('proposal.mitra', $proposal) }}">Mitra</a>
                                            @endcan
                                            @can('manage_proposal_rab')
                                                <a class="btn btn-sm btn-outline-dark" href="{{ route('proposal.rab', $proposal) }}">RAB</a>
                                            @endcan
                                            @if($proposal->anggota->count() > 0 && $proposal->rabItems->count() > 0)
                                                @can('submit_proposals')
                                                    <form action="{{ route('proposal.submit', $proposal) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success"
                                                                onclick="return confirm('Yakin ingin mengajukan proposal ini?')">Submit</button>
                                                    </form>
                                                @endcan
                                            @endif
                                        @endif
                                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                            @can('delete_proposals')
                                                <form action="{{ route('proposal.destroy', $proposal) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                                            onclick="return confirm('Yakin ingin menghapus proposal ini?')">Hapus</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-muted">Belum ada data proposal.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex justify-content-center">
                        {{ $proposals->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection