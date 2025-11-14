@extends('layouts.app')

@section('title', 'Kontrak PPM')

@section('content')
<div class="container">
    <!-- Search form -->
    <nav>
        <ul class="pagination pagination-sm">
            {{ $kontraks->links() }}
        </ul>
    </nav>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0">Kontrak & Termin</h6>
        <form class="d-inline-flex" method="get" action="{{ route('kontrak.index') }}">
            <input class="form-control form-control-sm me-2" name="q" placeholder="Cari kontrak/proposal..." value="{{ request('q', '') }}">
            <button class="btn btn-sm btn-outline-secondary">Cari</button>
        </form>
    </div>

    <!-- Main Kontrak Section -->
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between">
            <span>Daftar Kontrak</span>
            @can('view_kontrak')
                <a class="btn btn-sm btn-primary" href="{{ route('kontrak.create') }}">+ Buat Kontrak</a>
            @endcan
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nomor</th>
                            <th>Tanggal</th>
                            <th>Nilai (Rp)</th>
                            <th>Proposal</th>
                            <th>Termin</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kontraks as $index => $kontrak)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $kontrak->nomor ?? '-' }}</td>
                                <td>{{ $kontrak->tanggal ? \Carbon\Carbon::parse($kontrak->tanggal)->format('d/m/Y') : '-' }}</td>
                                <td>{{ number_format($kontrak->nilai_disetujui ?? 0, 0, ',', '.') }}</td>
                                <td>{{ $kontrak->proposal->kode ?? 'N/A' }} — <span class="text-truncate d-inline-block" style="max-width:360px">{{ $kontrak->proposal->judul ?? 'N/A' }}</span></td>
                                <td>{{ $kontrak->termin->count() }}</td>
                                <td>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('kontrak.show', $kontrak) }}">Detail</a>
                                    @if($kontrak->status !== 'selesai')
                                        <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#finishModalFirst{{ $kontrak->id }}">Selesai</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-muted">Belum ada kontrak</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Kandidat Kontrak Baru Section (only for authorized users) -->
    @can('view_kontrak')
    <div class="card shadow-sm">
        <div class="card-header bg-white">Kandidat Kontrak Baru (status: diterima)</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Judul</th>
                            <th>Total Usulan</th>
                            <th>Plafon Skema</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($candidateProposals as $proposal)
                            <tr>
                                <td>{{ $proposal->kode }}</td>
                                <td class="text-truncate" style="max-width:520px;">{{ $proposal->judul }}</td>
                                <td>{{ number_format($proposal->total_usulan ?? 0, 0, ',', '.') }}</td>
                                <td>{{ number_format($proposal->skemaHibah->plafon_maks ?? 0, 0, ',', '.') }}</td>
                                <td>
                                    @can('create_kontrak')
                                        <a class="btn btn-sm btn-primary" href="{{ route('kontrak.create') }}?proposal_id={{ $proposal->id }}">Buat</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-muted">Tidak ada</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endcan
    
    <!-- Modals for finishing contracts -->
    @foreach($kontraks as $kontrak)
        <!-- First Confirmation Modal -->
        <div class="modal fade" id="finishModalFirst{{ $kontrak->id }}" tabindex="-1" aria-labelledby="finishModalFirstLabel{{ $kontrak->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="finishModalFirstLabel{{ $kontrak->id }}">Konfirmasi Penyelesaian Kontrak</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Apakah Anda yakin ingin menyelesaikan kontrak berikut?</p>
                        <p><strong>Nomor:</strong> {{ $kontrak->nomor }}</p>
                        <p><strong>Proposal:</strong> {{ $kontrak->proposal->judul }}</p>
                        <p class="text-warning"><strong>Peringatan:</strong> Tindakan ini akan mengubah status proposal menjadi 'selesai'.</p>
                        <p>Harap konfirmasi bahwa semua SPJ dan laporan telah diselesaikan.</p>
                        <p class="text-info"><strong>Catatan:</strong> Pastikan semua termin telah dicairkan sebelum menyelesaikan kontrak.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#finishModalSecond{{ $kontrak->id }}" data-bs-dismiss="modal">Lanjutkan</button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Second Confirmation Modal -->
        <div class="modal fade" id="finishModalSecond{{ $kontrak->id }}" tabindex="-1" aria-labelledby="finishModalSecondLabel{{ $kontrak->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border border-danger">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="finishModalSecondLabel{{ $kontrak->id }}">KONFIRMASI AKHIR</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center">
                        <i class="bi bi-exclamation-triangle text-danger" style="font-size: 3rem;"></i>
                        <p class="mt-3 fs-5">LANGKAH INI TIDAK DAPAT DIURUNGKAN!</p>
                        <p class="fw-bold">Anda akan menyelesaikan kontrak:</p>
                        <p class="fs-6"><strong>{{ $kontrak->nomor }}</strong></p>
                        <p class="fw-bold">Untuk proposal:</p>
                        <p class="fs-6">{{ $kontrak->proposal->judul }}</p>
                        <p class="text-danger">Status proposal akan berubah menjadi <strong>selesai</strong>.</p>
                        <p class="text-warning">Pastikan semua termin telah dicairkan sebelum menyelesaikan kontrak.</p>
                    </div>
                    <div class="modal-footer d-flex justify-content-center">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kembali</button>
                        <form action="{{ route('kontrak.finish', $kontrak) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="btn btn-danger btn-lg">SETUJU KONTRAK SELESAI</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection