@extends('layouts.app')

@section('title', 'Mitra Proposal')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Step 3 — Mitra (Skema: {{ $proposal->skemaHibah->nama_skema ?? 'N/A' }})</h6>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <h6 class="mt-0">Tambah dari Mitra Terdaftar</h6>
                    <form class="row g-3 align-items-end mb-3" method="POST" action="{{ route('proposal.mitra.add', $proposal) }}">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label">Mitra</label>
                            <select name="mitra_id" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                @foreach($mitras as $mitra)
                                    <option value="{{ $mitra->id }}">{{ $mitra->nama }} — {{ $mitra->jenis }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Bentuk Kerjasama</label>
                            <input name="bentuk_kerjasama" class="form-control" placeholder="Validasi, uji coba, dsb.">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100">Tambah</button>
                        </div>
                    </form>

                    <h6 class="mt-4">Atau Buat Mitra Baru</h6>
                    <form class="row g-3 align-items-end mb-3" method="POST" action="{{ route('proposal.mitra.add', $proposal) }}">
                        @csrf
                        <input type="hidden" name="action" value="create_new">
                        <div class="col-md-4">
                            <label class="form-label">Nama Mitra</label>
                            <input name="nama" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Jenis</label>
                            <select name="jenis" class="form-select">
                                @foreach(['industri', 'masyarakat', 'pemerintah', 'asosiasi', 'lainnya'] as $jenis)
                                    <option value="{{ $jenis }}">{{ ucfirst($jenis) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Kontak</label>
                            <input name="kontak" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Alamat</label>
                            <input name="alamat" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Bentuk Kerjasama</label>
                            <input name="bentuk_kerjasama" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-success w-100">Simpan</button>
                        </div>
                    </form>

                    <h6 class="mt-4">Daftar Mitra Proposal</h6>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama</th>
                                    <th>Jenis</th>
                                    <th>Kerjasama</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proposal->mitra as $index => $mitraRelasi)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>{{ $mitraRelasi->mitra->nama ?? 'N/A' }}</td>
                                        <td>{{ $mitraRelasi->mitra->jenis ?? 'N/A' }}</td>
                                        <td>{{ $mitraRelasi->bentuk_kerjasama ?? '-' }}</td>
                                        <td>
                                            <form method="POST" class="d-inline" onsubmit="return confirm('Hapus mitra ini?')"
                                                  action="{{ route('proposal.mitra.remove', [$proposal, $mitraRelasi]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-muted">Belum ada mitra</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <a class="btn btn-outline-secondary" href="{{ route('proposal.members', $proposal) }}">Kembali</a>
                        <a class="btn btn-outline-dark" href="{{ route('proposal.rab', $proposal) }}">Lanjut — Step 4 (RAB)</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection