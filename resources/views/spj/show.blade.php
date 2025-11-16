@extends('layouts.app')

@section('title', 'Detail SPJ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Pelaksanaan</a></li>
    <li class="breadcrumb-item"><a href="{{ route('spj.index') }}">SPJ</a></li>
    <li class="breadcrumb-item active">Detail</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Detail SPJ
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('spj.index') }}" class="btn btn-secondary">
                        <i class="ti-arrow-left me-1"></i> Kembali
                    </a>
                    @if($spj->status_verifikasi !== 'verified')
                        @can('edit_spj')
                        <a href="{{ route('spj.edit', $spj) }}" class="ml-2 btn btn-primary">
                            <i class="ti-pencil me-1"></i> Edit
                        </a>
                        @endcan
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h4 class="mb-4">{{ $spj->kontrak->proposal->judul ?? 'N/A' }}</h4>
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="35%" class="fw-bold fs-6">ID SPJ</td>
                                    <td class="fs-6">{{ $spj->id ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold fs-6"><strong>Kontrak</strong></td>
                                    <td class="fs-6">{{ $spj->kontrak->nomor ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold fs-6"><strong>Nama Ketua</strong></td>
                                    <td class="fs-6">{{ $spj->kontrak->proposal->dosenKetua->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold fs-6"><strong>Termin</strong></td>
                                    <td class="fs-6">
                                        @if($spj->termin)
                                            Termin {{ $spj->termin->termin_no }} (Rp {{ number_format($spj->termin->nilai, 0, ',', '.') }})
                                        @else
                                            - (Tidak ada termin)
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold fs-6"><strong>Status Verifikasi</strong></td>
                                    <td class="fs-6">
                                        <span class="badge
                                            @if($spj->status_verifikasi === 'submitted') bg-warning
                                            @elseif($spj->status_verifikasi === 'verified') bg-success
                                            @elseif($spj->status_verifikasi === 'rejected') bg-danger
                                            @else bg-secondary
                                            @endif
                                            text-white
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
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-primary text-white">
                            <div class="card-header">
                                <h6 class="mb-0">Detail Finansial</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>Total Realisasi:</strong></p>
                                        <h5 class="text-white">Rp {{ number_format($spj->total_realisasi ?? 0, 0, ',', '.') }}</h5>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-1"><strong>Nilai Kontrak:</strong></p>
                                        <h5 class="text-white">Rp {{ number_format($spj->kontrak->nilai_disetujui ?? 0, 0, ',', '.') }}</h5>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if($spj->status_verifikasi === 'draft')
                <!-- Form Add SPJ Item -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="caption">
                            <i class="ti-plus me-1"></i> Tambah Item SPJ
                        </div>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('spj.items.add', $spj) }}" method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal" class="form-control" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label">Uraian <span class="text-danger">*</span></label>
                                        <input name="uraian" class="form-control" placeholder="Deskripsi pengeluaran" required>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                                        <input name="qty" type="number" min="1" class="form-control" value="1" required>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">Harga Satuan <span class="text-danger">*</span></label>
                                        <input name="harga_satuan" type="number" min="0" step="1000" class="form-control" value="0" required>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">Bukti URL</label>
                                        <input name="bukti_uri" class="form-control" placeholder="link drive/dokumen">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button class="btn btn-primary">
                                        <i class="ti-plus me-1"></i> Tambah Item
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                @endif

                <!-- SPJ Items Section -->
                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div class="caption">
                            <i class="ti-files me-1"></i> Daftar Item SPJ
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="thead-dark">
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Tanggal</th>
                                        <th scope="col">Uraian</th>
                                        <th scope="col">Qty</th>
                                        <th scope="col">Harga Satuan</th>
                                        <th scope="col">Total</th>
                                        <th scope="col">Bukti</th>
                                        @if($spj->status_verifikasi === 'draft')
                                            <th scope="col">Aksi</th>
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
                                                <a target="_blank" href="{{ $spjItem->bukti_uri }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="ti-new-window me-1"></i> Lihat
                                                </a>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        @if($spj->status_verifikasi === 'draft')
                                            <td>
                                                <form action="{{ route('spj.items.delete', $spjItem) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus item ini?')">
                                                        <i class="ti-trash me-1"></i> Hapus
                                                    </button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="{{ $spj->status_verifikasi === 'draft' ? '8' : '7' }}" class="text-center text-muted">Belum ada item SPJ.</td>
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
                <div class="d-flex justify-content-end">
                    @if($spj->status_verifikasi === 'draft')
                        <form action="{{ route('spj.submit', $spj) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="ti-check-box me-1"></i> Ajukan untuk Verifikasi
                            </button>
                        </form>
                    @elseif($spj->status_verifikasi === 'submitted' && auth()->user()->hasAnyRole('admin', 'keuangan'))
                        <!-- Verification buttons for admin/finance -->
                        <div class="d-flex gap-2">
                            <!-- Verifikasi SPJ Button -->
                            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#verifikasiModal">
                                <i class="ti-check me-1"></i> Verifikasi
                            </button>

                            <!-- Tolak SPJ Button -->
                            <button type="button" class="ml-2 btn btn-danger" data-bs-toggle="modal" data-bs-target="#tolakModal">
                                <i class="ti-close me-1"></i> Tolak
                            </button>
                        </div>

                        <!-- Modal Verifikasi -->
                        <div class="modal fade" id="verifikasiModal" tabindex="-1" aria-labelledby="verifikasiModalLabel" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fs-5" id="verifikasiModalLabel">Konfirmasi Verifikasi</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form action="{{ route('spj.validasi', $spj) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status_verifikasi" value="verified">
                                        <div class="modal-body">
                                            <p class="fs-5">Apakah Anda yakin ingin memverifikasi SPJ ini?</p>
                                            <p class="text-muted fs-6">
                                                <strong>Proposal:</strong> {{ $spj->kontrak->proposal->judul ?? 'N/A' }}<br>
                                                <strong>Kontrak:</strong> {{ $spj->kontrak->nomor ?? 'N/A' }}<br>
                                                <strong>Total Realisasi:</strong> Rp {{ number_format($spj->total_realisasi ?? 0, 0, ',', '.') }}
                                            </p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="ti-arrow-left me-1"></i> Batal
                                            </button>
                                            <button type="submit" class="btn btn-success">
                                                <i class="ti-check me-1"></i> Ya, Verifikasi
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Modal Penolakan -->
                        <div class="modal fade" id="tolakModal" tabindex="-1" aria-labelledby="tolakModalLabel" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title fs-5" id="tolakModalLabel">Konfirmasi Penolakan</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form action="{{ route('spj.validasi', $spj) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status_verifikasi" value="rejected">
                                        <div class="modal-body">
                                            <p class="fs-5">Apakah Anda yakin ingin menolak SPJ ini?</p>
                                            <div class="mb-3">
                                                <label for="catatan" class="form-label fs-6">Catatan Penolakan (opsional)</label>
                                                <textarea name="catatan" id="catatan" class="form-control" rows="3" placeholder="Berikan alasan penolakan..."></textarea>
                                            </div>
                                            <p class="text-muted fs-6">
                                                <strong>Proposal:</strong> {{ $spj->kontrak->proposal->judul ?? 'N/A' }}<br>
                                                <strong>Kontrak:</strong> {{ $spj->kontrak->nomor ?? 'N/A' }}<br>
                                                <strong>Total Realisasi:</strong> Rp {{ number_format($spj->total_realisasi ?? 0, 0, ',', '.') }}
                                            </p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="ti-arrow-left me-1"></i> Batal
                                            </button>
                                            <button type="submit" class="btn btn-danger">
                                                <i class="ti-close me-1"></i> Ya, Tolak
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection