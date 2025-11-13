@extends('layouts.app')

@section('title', 'Detail SPJ')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Detail SPJ</h6>
                    <div>
                        <a href="{{ route('spj.index') }}" class="btn btn-secondary btn-sm">Kembali</a>
                        @if($spj->status_verifikasi !== 'verified')
                            <a href="{{ route('spj.edit', $spj) }}" class="btn btn-primary btn-sm">Edit</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>{{ $spj->kontrak->proposal->judul ?? 'N/A' }}</h6>
                            <p class="text-muted small mb-1">
                                <strong>ID SPJ:</strong> {{ $spj->id ?? 'N/A' }}<br>
                                <strong>Kontrak:</strong> {{ $spj->kontrak->nomor ?? 'N/A' }}<br>
                                <strong>Nama Ketua:</strong> {{ $spj->kontrak->proposal->dosenKetua->name ?? 'N/A' }}<br>
                                <strong>Termin:</strong> 
                                @if($spj->termin)
                                    Termin {{ $spj->termin->termin_no }} (Rp {{ number_format($spj->termin->nilai, 0, ',', '.') }})
                                @else
                                    - (Tidak ada termin)
                                @endif
                                <br>
                                <strong>Status Verifikasi:</strong>
                                <span class="badge
                                    @if($spj->status_verifikasi === 'submitted') bg-warning
                                    @elseif($spj->status_verifikasi === 'verified') bg-success
                                    @elseif($spj->status_verifikasi === 'rejected') bg-danger
                                    @else bg-secondary
                                    @endif
                                ">{{ $spj->status_verifikasi }}</span>
                                @if($spj->verified_by)
                                    <br>
                                    <small class="text-muted">
                                        Diverifikasi oleh: {{ $spj->verifiedBy->name ?? 'N/A' }} 
                                        pada {{ $spj->verified_at ? \Carbon\Carbon::parse($spj->verified_at)->format('d/m/Y H:i') : 'N/A' }}
                                    </small>
                                    @if($spj->catatan)
                                        <br>
                                        <small class="text-muted">
                                            Catatan: {{ $spj->catatan }}
                                        </small>
                                    @endif
                                @endif
                            </p>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <strong>Detail Finansial:</strong><br>
                                <strong>Total Realisasi:</strong> Rp {{ number_format($spj->total_realisasi ?? 0, 0, ',', '.') }}<br>
                                <strong>Nilai Kontrak:</strong> Rp {{ number_format($spj->kontrak->nilai_disetujui ?? 0, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>

                    @if($spj->status_verifikasi === 'draft')
                    <!-- Form Add SPJ Item -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <h6>Tambah Item SPJ</h6>
                            <form action="{{ route('spj.items.add', $spj) }}" method="POST">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-2">
                                        <label class="form-label">Tanggal</label>
                                        <input type="date" name="tanggal" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Uraian</label>
                                        <input name="uraian" class="form-control" placeholder="Deskripsi pengeluaran" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Jumlah</label>
                                        <input name="qty" type="number" min="1" class="form-control" value="1" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Harga Satuan</label>
                                        <input name="harga_satuan" type="number" min="0" step="1000" class="form-control" value="0" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Bukti URL</label>
                                        <input name="bukti_uri" class="form-control" placeholder="link drive/dokumen">
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-primary">Tambah Item</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endif

                    <!-- SPJ Items Section -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <h6>Daftar Item SPJ</h6>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Tanggal</th>
                                            <th>Uraian</th>
                                            <th>Qty</th>
                                            <th>Harga Satuan</th>
                                            <th>Total</th>
                                            <th>Bukti</th>
                                            @if($spj->status_verifikasi === 'draft')
                                                <th>Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($spj->spjItem as $index => $spjItem)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ \Carbon\Carbon::parse($spjItem->created_at)->format('d/m/Y') ?? 'N/A' }}</td>
                                            <td>{{ $spjItem->uraian ?? 'N/A' }}</td>
                                            <td>{{ $spjItem->qty ?? 0 }}</td>
                                            <td>Rp {{ number_format($spjItem->harga_satuan ?? 0, 0, ',', '.') }}</td>
                                            <td>Rp {{ number_format($spjItem->total ?? 0, 0, ',', '.') }}</td>
                                            <td>
                                                @if($spjItem->bukti_uri)
                                                    <a target="_blank" href="{{ $spjItem->bukti_uri }}">Lihat</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            @if($spj->status_verifikasi === 'draft')
                                                <td>
                                                    <form action="{{ route('spj.items.delete', $spjItem) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus item ini?')">Hapus</button>
                                                    </form>
                                                </td>
                                            @endif
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="{{ $spj->status_verifikasi === 'draft' ? '8' : '7' }}" class="text-muted text-center">Belum ada item SPJ.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="5" class="text-end">Total</th>
                                            <th>Rp {{ number_format($spj->total_realisasi ?? 0, 0, ',', '.') }}</th>
                                            <th colspan="{{ $spj->status_verifikasi === 'draft' ? '2' : '1' }}"></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Submit for verification button if not already submitted -->
                    <div class="mt-3">
                        @if($spj->status_verifikasi === 'draft')
                            <form action="{{ route('spj.submit', $spj) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-success">Ajukan untuk Verifikasi</button>
                            </form>
                        @elseif($spj->status_verifikasi === 'submitted' && auth()->user()->hasAnyRole('admin', 'keuangan'))
                            <!-- Verification buttons for admin/finance -->
                            <div class="d-flex gap-2">
                                <form action="{{ route('spj.validasi', $spj) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="status_verifikasi" value="verified">
                                    <button type="submit" class="btn btn-success" onclick="return confirm('Yakin ingin memverifikasi SPJ ini?')">Verifikasi</button>
                                </form>
                                <form action="{{ route('spj.validasi', $spj) }}" method="POST" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="status_verifikasi" value="rejected">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Yakin ingin menolak SPJ ini?')">Tolak</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection