@extends('layouts.app')

@section('title', 'Laporan')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Laporan</a></li>
    <li class="breadcrumb-item active">Index</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-bar-chart"></i> Laporan dan Analisis
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-4">
                        <div class="card text-center h-100" style="border: 2px solid #007bff; border-radius: 8px;">
                            <div class="card-body d-flex flex-column">
                                <div class="mb-3">
                                    <i class="ti-clipboard" style="font-size: 60px; color: #007bff;"></i>
                                </div>
                                <h5 class="card-title" style="font-weight: 600;">Laporan Proposal</h5>
                                <p class="card-text text-muted mb-3" style="font-size: 14px;">Ringkasan metrik utama</p>
                                <div class="mt-auto">
                                    <a href="{{ route('report.proposal') }}" class="btn btn-primary" style="border-radius: 5px;">Lihat Laporan</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card text-center h-100" style="border: 2px solid #28a745; border-radius: 8px;">
                            <div class="card-body d-flex flex-column">
                                <div class="mb-3">
                                    <i class="ti-money" style="font-size: 60px; color: #28a745;"></i>
                                </div>
                                <h5 class="card-title" style="font-weight: 600;">Laporan Keuangan</h5>
                                <p class="card-text text-muted mb-3" style="font-size: 14px;">Analisis penggunaan anggaran</p>
                                <div class="mt-auto">
                                    <a href="{{ route('report.keuangan') }}" class="btn btn-success" style="border-radius: 5px;">Lihat Laporan</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card text-center h-100" style="border: 2px solid #17a2b8; border-radius: 8px;">
                            <div class="card-body d-flex flex-column">
                                <div class="mb-3">
                                    <i class="ti-check-box" style="font-size: 60px; color: #17a2b8;"></i>
                                </div>
                                <h5 class="card-title" style="font-weight: 600;">Laporan Progres</h5>
                                <p class="card-text text-muted mb-3" style="font-size: 14px;">Status dan progres proyek</p>
                                <div class="mt-auto">
                                    <a href="{{ route('report.progres') }}" class="btn btn-info" style="border-radius: 5px;">Lihat Laporan</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card text-center h-100" style="border: 2px solid #ffc107; border-radius: 8px;">
                            <div class="card-body d-flex flex-column">
                                <div class="mb-3">
                                    <i class="ti-cup" style="font-size: 60px; color: #ffc107;"></i>
                                </div>
                                <h5 class="card-title" style="font-weight: 600;">Laporan Luaran</h5>
                                <p class="card-text text-muted mb-3" style="font-size: 14px;">Pencapaian dan verifikasi hasil</p>
                                <div class="mt-auto">
                                    <a href="{{ route('report.luaran') }}" class="btn btn-warning" style="border-radius: 5px;">Lihat Laporan</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-4">
                        <div class="card text-center h-100" style="border: 2px solid #6c757d; border-radius: 8px;">
                            <div class="card-body d-flex flex-column">
                                <div class="mb-3">
                                    <i class="ti-book" style="font-size: 60px; color: #6c757d;"></i>
                                </div>
                                <h5 class="card-title" style="font-weight: 600;">Rekonsiliasi Laporan</h5>
                                <p class="card-text text-muted mb-3" style="font-size: 14px;">Verifikasi pengeluaran dan anggaran</p>
                                <div class="mt-auto">
                                    <a href="{{ route('report.rekonsiliasi') }}" class="btn btn-secondary" style="border-radius: 5px;">Lihat Laporan</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection