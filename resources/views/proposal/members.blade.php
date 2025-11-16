@extends('layouts.app')

@section('title', 'Anggota Proposal')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">PPM</a></li>
    <li class="breadcrumb-item"><a href="{{ route('proposal.index') }}">Proposal</a></li>
    <li class="breadcrumb-item active">Anggota</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Progress Bar -->
        <div class="card mb-3">
            <div class="card-body p-4">
                <div class="step-container">
                    <div class="step-item active">
                        <div class="step-circle filled-green">
                            <i class="ti-check"></i>
                        </div>
                        <div class="step-label step-label-green">Pembuatan Proposal</div>
                    </div>
                    <div class="step-connector completed-green"></div>
                    <div class="step-item active">
                        <div class="step-circle filled-warning">
                            <span>!</span>
                        </div>
                        <div class="step-label step-label-warning">Penambahan Anggota</div>
                    </div>
                    <div class="step-connector"></div>
                    <div class="step-item">
                        <div class="step-circle">
                            <span>3</span>
                        </div>
                        <div class="step-label">Penambahan Mitra</div>
                    </div>
                    <div class="step-connector"></div>
                    <div class="step-item">
                        <div class="step-circle">
                            <span>4</span>
                        </div>
                        <div class="step-label">Pembuatan RAB</div>
                    </div>
                    <div class="step-connector"></div>
                    <div class="step-item">
                        <div class="step-circle">
                            <span>5</span>
                        </div>
                        <div class="step-label">Pembuatan Output Rencana</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-user me-1"></i> Anggota Proposal
                </div>
                <span class="badge bg-primary" style="color: white;">{{ $proposal->kode }}</span>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5 class="fw-bold">{{ $proposal->judul }}</h5>
                        <p class="text-muted mb-2">
                            <strong class="fs-6">Skema:</strong> <span class="fs-6">{{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}</span><br>
                            <strong class="fs-6">Ketua:</strong> <span class="fs-6">{{ $proposal->dosenKetua->name ?? 'N/A' }}</span><br>
                            <strong class="fs-6">Status:</strong>
                            <span class="badge
                                @if(in_array($proposal->status, ['draft', 'revisi'])) bg-secondary
                                @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) bg-info
                                @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) bg-success
                                @elseif(in_array($proposal->status, ['monev', 'selesai'])) bg-primary
                                @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) bg-danger
                                @else bg-secondary
                                @endif
                            " style="color: white;">{{ $proposal->status }}</span>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-info">
                            <strong class="fs-6">Perhatian:</strong> Minimal anggota untuk skema ini: {{ $proposal->skemaHibah->min_anggota ?? 1 }}<br>
                            Maksimal anggota: {{ $proposal->skemaHibah->max_anggota ?? 5 }}
                        </div>
                    </div>
                </div>

                <!-- Display success or error messages -->
                @if(session('success'))
                    <div class="alert alert-success" role="alert">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-8">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Daftar Anggota</h6>
                            <div class="alert alert-info mb-0" style="font-size: 0.9em; padding: 0.5rem 1rem;">
                                <strong>Total Kontribusi: {{ $proposal->anggota->sum('kontribusi_persen') }}%</strong>
                                @if($proposal->anggota->sum('kontribusi_persen') > 100)
                                    <span class="text-danger">(Melebihi 100%)</span>
                                @elseif($proposal->anggota->sum('kontribusi_persen') == 100)
                                    <span class="text-success">(Sudah mencapai 100%)</span>
                                @else
                                    <span>(Belum mencapai 100%)</span>
                                @endif
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="thead-dark">
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Nama</th>
                                        <th scope="col">Role</th>
                                        <th scope="col">Kontribusi (%)</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($proposal->anggota as $index => $anggota)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td style="max-width: 200px;">
                                            <div class="text-truncate" title="{{ $anggota->user->name ?? 'N/A' }}">{{ $anggota->user->name ?? 'N/A' }}</div>
                                        </td>
                                        <td>{{ ucfirst(str_replace('_', ' ', $anggota->peran)) }}</td>
                                        <td id="kontribusi-{{ $anggota->id }}">{{ $anggota->kontribusi_persen ?? 0 }}%</td>
                                        <td>
                                            @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                                <div class="d-flex flex-wrap gap-1">
                                                    <form action="{{ route('proposal.members.remove', [$proposal, $anggota]) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                                onclick="return confirm('Yakin ingin menghapus anggota ini?')" title="Hapus Anggota">
                                                            <i class="ti-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">Belum ada anggota ditambahkan.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="caption">
                                    <i class="ti-plus me-1"></i> Tambah Anggota
                                </div>
                            </div>
                            <div class="card-body">
                                <form action="{{ route('proposal.members.add', $proposal) }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="user_id" class="form-label">Dosen/Mahasiswa</label>
                                        <select name="user_id" id="user_id" class="form-select form-control form-control-lg @error('user_id') is-invalid @enderror" required>
                                            <option value="">Pilih Pengguna</option>
                                            @foreach($dosenOptions as $dosen)
                                            <option value="{{ $dosen->id }}">{{ $dosen->name }} ({{ $dosen->email }})</option>
                                            @endforeach
                                        </select>
                                        @error('user_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="peran" class="form-label">Peran</label>
                                        <select name="peran" id="peran" class="form-select form-control form-control-lg @error('peran') is-invalid @enderror" required>
                                            <option value="">Pilih Peran</option>
                                            <option value="anggota_dosen">Anggota Dosen</option>
                                            <option value="mahasiswa">Mahasiswa</option>
                                            <option value="mitra">Mitra</option>
                                        </select>
                                        @error('peran')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label for="kontribusi_persen" class="form-label">Kontribusi (%)</label>
                                        <input type="number" name="kontribusi_persen" id="kontribusi_persen" class="form-control @error('kontribusi_persen') is-invalid @enderror"
                                               value="{{ old('kontribusi_persen', 0) }}" min="0" max="100" required>
                                        @error('kontribusi_persen')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3 form-check">
                                        <input type="checkbox" name="pbl_tefa_flag" value="1" class="form-check-input" id="pblTefaFlag">
                                        <label class="form-check-label" for="pblTefaFlag">PBL/TEFA Flag</label>
                                    </div>

                                    @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="ti-plus me-1"></i> Tambah Anggota
                                    </button>
                                    @endif
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a class="btn btn-secondary" href="{{ route('proposal.index') }}">
                        <i class="ti-arrow-left me-1"></i> Kembali ke Daftar
                    </a>
                    @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                    <a class="btn btn-primary" href="{{ route('proposal.mitra', $proposal) }}">
                        Lanjut ke Mitra <i class="ti-arrow-right ms-1"></i>
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk edit kontribusi -->
    <div class="modal fade" id="editKontribusiModal" tabindex="-1" aria-labelledby="editKontribusiModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editKontribusiModalLabel">Edit Kontribusi Anggota</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editKontribusiForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_kontribusi_persen" class="form-label">Kontribusi (%)</label>
                            <input type="number" class="form-control" id="edit_kontribusi_persen" name="kontribusi_persen" min="0" max="100" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="ti-arrow-left me-1"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti-check me-1"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const editButtons = document.querySelectorAll('.edit-btn');
            const modal = new bootstrap.Modal(document.getElementById('editKontribusiModal'));
            const form = document.getElementById('editKontribusiForm');
            const kontribusiInput = document.getElementById('edit_kontribusi_persen');

            editButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const anggotaId = this.getAttribute('data-anggota-id');
                    const currentKontribusi = this.getAttribute('data-kontribusi');

                    // Set nilai awal
                    kontribusiInput.value = currentKontribusi;

                    // Set action form
                    form.action = `/proposal/{{ $proposal->id }}/members/${anggotaId}/update`;

                    // Tampilkan modal
                    modal.show();
                });
            });
        });
    </script>

    @push('styles')
    <style>
    .step-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        flex: 1;
        position: relative;
    }

    .step-circle {
        width: 40px;
        height: 40px;
        border: 2px solid #dee2e6; /* Warna outline abu-abu terang */
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #fff;
        color: #6c757d;
        font-weight: bold;
        z-index: 2;
        position: relative;
    }

    .step-circle.filled {
        background-color: #ffc107; /* Warna kuning bootstrap warning */
        border-color: #ffc107; /* Warna kuning bootstrap warning */
        color: #212529; /* Warna teks tetap gelap agar kontras */
    }

    .step-label {
        font-size: 0.85rem;
        text-align: center;
        color: #495057;
        margin-top: 8px;
    }

    .step-item.active .step-label {
        font-weight: bold;
        color: #ffc107; /* Warna kuning bootstrap warning */
    }

    .step-item.active .step-circle {
        background-color: #ffc107; /* Latar belakang lingkaran menjadi kuning saat aktif */
        border-color: #ffc107; /* Border lingkaran menjadi kuning saat aktif */
        color: #212529; /* Teks dalam lingkaran menjadi hitam agar kontras dengan kuning */
    }

    .step-connector {
        flex: 1;
        height: 2px;
        background-color: #dee2e6;
        position: relative;
        top: 21px; /* Sesuaikan dengan posisi tengah lingkaran */
        z-index: 0;
    }

    .step-container {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        width: 100%;
        position: relative;
    }

    /* Garis yang menunjukkan progress selesai */
    .step-connector.completed {
        background-color: #ffc107; /* Warna kuning bootstrap warning */
    }

    /* Warna hijau untuk langkah yang selesai */
    .step-circle.filled-green {
        background-color: #28a745; /* Warna hijau sukses */
        border-color: #28a745; /* Warna hijau sukses */
        color: white; /* Teks putih untuk kontras dengan hijau */
    }

    /* Spesifik yang lebih tinggi untuk filled-green agar tidak ditimpa oleh active */
    .step-item:not(.active) .step-circle.filled-green,
    .step-circle.filled-green {
        background-color: #28a745 !important; /* Warna hijau sukses */
        border-color: #28a745 !important; /* Warna hijau sukses */
        color: white !important; /* Teks putih untuk kontras dengan hijau */
    }

    /* Menjadikan label untuk langkah hijau juga berwarna hijau */
    .step-item:not(.active) .step-label.step-label-green,
    .step-label.step-label-green {
        color: #28a745 !important;
        font-weight: bold !important;
    }

    /* Spesifik yang lebih tinggi untuk filled-warning agar tidak ditimpa oleh active */
    .step-item:not(.active) .step-circle.filled-warning,
    .step-circle.filled-warning {
        background-color: #ffc107 !important; /* Warna kuning warning */
        border-color: #ffc107 !important; /* Warna kuning warning */
        color: #212529 !important; /* Teks hitam untuk kontras dengan kuning */
    }

    /* Menjadikan label untuk langkah warning juga berwarna kuning */
    .step-item:not(.active) .step-label.step-label-warning,
    .step-label.step-label-warning {
        color: #ffc107 !important;
        font-weight: bold !important;
    }

    .step-connector.completed-green {
        background-color: #28a745; /* Warna hijau untuk garis yang selesai */
    }

    .step-connector.completed-warning {
        background-color: #ffc107; /* Warna kuning untuk garis warning */
    }
    </style>
    @endpush
</div>
@endsection