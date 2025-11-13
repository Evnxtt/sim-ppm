@extends('layouts.app')

@section('title', 'Detail Luaran')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Detail Luaran</h6>
                    <div>
                        <a href="{{ route('luaran.index') }}" class="btn btn-sm btn-secondary">Kembali</a>
                        @if($luaran->status_verifikasi === 'draft' || $luaran->status_verifikasi === 'invalid')
                            <a href="{{ route('luaran.edit', $luaran) }}" class="btn btn-sm btn-primary">Edit</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%">Proposal</td>
                                    <td width="2%">:</td>
                                    <td>{{ $luaran->proposal->kode ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td>Jenis</td>
                                    <td>:</td>
                                    <td>{{ str_replace('_', ' ', ucfirst($luaran->jenis)) ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td>Judul</td>
                                    <td>:</td>
                                    <td>{{ $luaran->judul ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td>Tahun</td>
                                    <td>:</td>
                                    <td>{{ $luaran->tahun ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="30%">URL</td>
                                    <td width="2%">:</td>
                                    <td>
                                        @if($luaran->url)
                                            <a href="{{ $luaran->url }}" target="_blank">Lihat Tautan</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td>No. Dokumen</td>
                                    <td>:</td>
                                    <td>{{ $luaran->no_dokumen ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td>Status Verifikasi</td>
                                    <td>:</td>
                                    <td>
                                        <span class="badge 
                                            @if($luaran->status_verifikasi === 'valid') bg-success
                                            @elseif($luaran->status_verifikasi === 'diajukan') bg-warning
                                            @elseif($luaran->status_verifikasi === 'invalid') bg-danger
                                            @else bg-secondary
                                            @endif
                                        ">{{ $luaran->status_verifikasi }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td>Dibuat Oleh</td>
                                    <td>:</td>
                                    <td>{{ $luaran->createdBy->name ?? 'N/A' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <strong>Keterangan:</strong>
                        <p class="text-muted">{{ $luaran->keterangan ?? '-' }}</p>
                    </div>
                    
                    @if($luaran->status_verifikasi === 'draft' || $luaran->status_verifikasi === 'invalid')
                        <div class="mt-3">
                            <form action="{{ route('luaran.submit', $luaran) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success" onclick="return confirm('Yakin ingin mengajukan luaran ini untuk diverifikasi?')">Ajukan untuk Verifikasi</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection