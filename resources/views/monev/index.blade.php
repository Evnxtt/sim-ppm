@extends('layouts.app')

@section('title', 'Monitoring & Evaluasi')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Monitoring & Evaluasi Proposal</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Proposal</th>
                                    <th>Nama Ketua</th>
                                    <th>Skema Hibah</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proposals as $index => $proposal)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $proposal->judul ?? 'N/A' }}</td>
                                    <td>{{ $proposal->dosenKetua->name ?? 'N/A' }}</td>
                                    <td>{{ $proposal->skemaHibah->nama ?? 'N/A' }}</td>
                                    <td>
                                        <span class="badge 
                                            @if($proposal->status === 'dikontrak') bg-warning
                                            @elseif($proposal->status === 'berjalan') bg-success
                                            @elseif($proposal->status === 'monev') bg-info
                                            @else bg-secondary
                                            @endif
                                        ">{{ $proposal->status_label }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('monev.logbook', $proposal) }}" class="btn btn-outline-primary btn-sm">Logbook</a>
                                            <a href="{{ route('monev.laporan', $proposal) }}" class="btn btn-outline-info btn-sm">Laporan</a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-muted text-center">Tidak ada data evaluasi.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $proposals->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection