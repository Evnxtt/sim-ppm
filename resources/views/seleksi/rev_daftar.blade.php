@extends('layouts.app')

@section('title', 'Daftar Reviewer')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Seleksi</a></li>
    <li class="breadcrumb-item active">Daftar Review</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-clipboard"></i> Daftar Penugasan Reviewer
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Judul Proposal</th>
                                <th scope="col">Nama Ketua</th>
                                <th scope="col">Skema</th>
                                <th scope="col">Tanggal Ditugaskan</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($penugasan as $index => $tugas)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td style="max-width: 200px;">
                                    <div class="text-truncate" title="{{ $tugas->proposal->judul }}">{{ $tugas->proposal->judul }}</div>
                                </td>
                                <td>{{ $tugas->proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                <td>{{ $tugas->proposal->skemaHibah->nama_skema ?? '-' }}</td>
                                <td>{{ $tugas->created_at ? $tugas->created_at->format('d/m/Y') : '-' }}</td>
                                <td>
                                    @if($tugas->penilaian->isNotEmpty())
                                        <span class="badge bg-success text-white">Sudah Dinilai</span>
                                    @else
                                        <span class="badge bg-warning text-white">Belum Dinilai</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <a class="btn btn-sm btn-outline-info" href="{{ route('proposal.show', $tugas->proposal) }}" title="Lihat Proposal"><i class="ti-info"></i></a>

                                        @if($tugas->penilaian->isEmpty())
                                        <a class="ml-2 btn btn-sm btn-outline-success" href="{{ route('seleksi.rev_nilai', $tugas) }}" title="Nilai"><i class="ti-pencil"></i></a>
                                        @else
                                        <a class="ml-2 btn btn-sm btn-outline-warning" href="{{ route('seleksi.rev_lihat', $tugas) }}" title="Lihat Nilai"><i class="ti-info"></i></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">Belum ada penugasan reviewer untuk Anda.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $penugasan->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>
@endsection