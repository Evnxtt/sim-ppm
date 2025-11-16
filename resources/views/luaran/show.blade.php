@extends('layouts.app')

@section('title', 'Detail Luaran')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Monitoring</a></li>
    <li class="breadcrumb-item"><a href="{{ route('luaran.index') }}">Luaran</a></li>
    <li class="breadcrumb-item active">Detail</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Detail Luaran
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('luaran.index') }}" class="btn btn-secondary">
                        <i class="ti-arrow-left me-1"></i> Kembali
                    </a>
                    @if($luaran->status_verifikasi === 'draft' || $luaran->status_verifikasi === 'invalid')
                        @can('edit_luaran')
                        <a href="{{ route('luaran.edit', $luaran) }}" class="ml-2 btn btn-primary">
                            <i class="ti-pencil me-1"></i> Edit
                        </a>
                        @endcan
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h4 class="mb-4">{{ $luaran->judul ?? 'N/A' }}</h4>
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%" class="fw-bold fs-6"><strong>Proposal</strong></td>
                                    <td class="fs-6">{{ $luaran->proposal->kode ?? 'N/A' }} - {{ $luaran->proposal->judul ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold fs-6"><strong>Jenis</strong></td>
                                    <td class="fs-6">{{ str_replace('_', ' ', ucfirst($luaran->jenis)) ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold fs-6"><strong>Tahun</strong></td>
                                    <td class="fs-6">{{ $luaran->tahun ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold fs-6"><strong>Dibuat Oleh</strong></td>
                                    <td class="fs-6">{{ $luaran->createdBy->name ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-primary text-white">
                            <div class="card-header">
                                <h6 class="mb-0">Status Informasi</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-borderless text-white small">
                                        <tr>
                                            <td width="40%"><strong>Status Verifikasi</strong></td>
                                            <td>
                                                <span class="badge
                                                    @if($luaran->status_verifikasi === 'valid') bg-success
                                                    @elseif($luaran->status_verifikasi === 'diajukan') bg-warning
                                                    @elseif($luaran->status_verifikasi === 'invalid') bg-danger
                                                    @else bg-secondary
                                                    @endif
                                                    text-white
                                                ">{{ $luaran->status_verifikasi }}</span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>URL</strong></td>
                                            <td>
                                                @if($luaran->url)
                                                    <a href="{{ $luaran->url }}" target="_blank" class="btn btn-sm btn-outline-light">
                                                        <i class="ti-new-window me-1"></i> Lihat Tautan
                                                    </a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>No. Dokumen</strong></td>
                                            <td>{{ $luaran->no_dokumen ?? '-' }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="caption">
                            <i class="ti-files me-1"></i> Keterangan
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-0">{{ $luaran->keterangan ?? '-' }}</p>
                    </div>
                </div>

                @if($luaran->status_verifikasi === 'draft' || $luaran->status_verifikasi === 'invalid')
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#ajukanModal">
                            <i class="ti-check-box me-1"></i> Ajukan untuk Verifikasi
                        </button>
                    </div>

                    <!-- Modal Ajukan -->
                    <div class="modal fade" id="ajukanModal" tabindex="-1" aria-labelledby="ajukanModalLabel" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title fs-4" id="ajukanModalLabel">Konfirmasi Pengajuan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="fs-4">Apakah Anda yakin ingin mengajukan luaran ini untuk diverifikasi?</p>
                                    <p class="text-muted fs-5">
                                        <strong>Judul:</strong> {{ $luaran->judul ?? 'N/A' }}<br>
                                        <strong>Jenis:</strong> {{ str_replace('_', ' ', ucfirst($luaran->jenis)) ?? 'N/A' }}<br>
                                        <strong>Tahun:</strong> {{ $luaran->tahun ?? 'N/A' }}
                                    </p>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                        <i class="ti-arrow-left me-1"></i> Batal
                                    </button>
                                    <form action="{{ route('luaran.submit', $luaran) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success">
                                            <i class="ti-check me-1"></i> Ya, Ajukan
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection