@extends('layouts.app')

@section('title', 'Daftar Reviewer')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Daftar Penugasan Reviewer</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Proposal</th>
                                    <th>Nama Ketua</th>
                                    <th>Skema</th>
                                    <th>Tanggal Ditugaskan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($penugasan as $index => $tugas)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $tugas->proposal->judul }}</td>
                                    <td>{{ $tugas->proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                    <td>{{ $tugas->proposal->skemaHibah->nama_skema ?? '-' }}</td>
                                    <td>{{ $tugas->created_at->format('d/m/Y') }}</td>
                                    <td>
                                        @if($tugas->penilaian->isNotEmpty())
                                            <span class="badge bg-success">Sudah Dinilai</span>
                                        @else
                                            <span class="badge bg-warning">Belum Dinilai</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('proposal.show', $tugas->proposal) }}" class="btn btn-sm btn-outline-primary">Lihat Proposal</a>
                                        
                                        @if($tugas->penilaian->isEmpty())
                                        <a href="{{ route('seleksi.rev_nilai', $tugas) }}" class="btn btn-sm btn-outline-success">Nilai</a>
                                        @else
                                        <a href="{{ route('seleksi.rev_nilai', $tugas) }}" class="btn btn-sm btn-outline-info">Lihat Nilai</a>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-muted">Belum ada penugasan reviewer untuk Anda.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $penugasan->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection