@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Laporan dan Analisis</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="card h-100 border-primary">
                                <div class="card-body text-center">
                                    <i class="fas fa-chart-bar fa-3x text-primary mb-3"></i>
                                    <h5 class="card-title">Dashboard Eksekutif</h5>
                                    <p class="card-text text-muted">Ringkasan metrik utama</p>
                                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Lihat</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-success">
                                <div class="card-body text-center">
                                    <i class="fas fa-file-invoice-dollar fa-3x text-success mb-3"></i>
                                    <h5 class="card-title">Laporan Keuangan</h5>
                                    <p class="card-text text-muted">Analisis penggunaan anggaran</p>
                                    <a href="#" class="btn btn-success disabled">Tersedia Soon</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-info">
                                <div class="card-body text-center">
                                    <i class="fas fa-tasks fa-3x text-info mb-3"></i>
                                    <h5 class="card-title">Laporan Progres</h5>
                                    <p class="card-text text-muted">Status dan progres proyek</p>
                                    <a href="#" class="btn btn-info disabled">Tersedia Soon</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-warning">
                                <div class="card-body text-center">
                                    <i class="fas fa-trophy fa-3x text-warning mb-3"></i>
                                    <h5 class="card-title">Laporan Luaran</h5>
                                    <p class="card-text text-muted">Pencapaian dan verifikasi hasil</p>
                                    <a href="#" class="btn btn-warning disabled">Tersedia Soon</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-secondary">
                                <div class="card-body text-center">
                                    <i class="fas fa-book fa-3x text-secondary mb-3"></i>
                                    <h5 class="card-title">Rekonsiliasi Laporan</h5>
                                    <p class="card-text text-muted">Verifikasi pengeluaran dan anggaran</p>
                                    <a href="#" class="btn btn-secondary disabled">Tersedia Soon</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100 border-dark">
                                <div class="card-body text-center">
                                    <i class="fas fa-download fa-3x text-dark mb-3"></i>
                                    <h5 class="card-title">Ekspor Data</h5>
                                    <p class="card-text text-muted">CSV/Excel untuk analisis lanjutan</p>
                                    <a href="#" class="btn btn-dark disabled">Tersedia Soon</a>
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