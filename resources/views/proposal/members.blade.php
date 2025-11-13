@extends('layouts.app')

@section('title', 'Anggota Proposal')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Anggota Proposal</h6>
                    <span class="badge bg-primary">{{ $proposal->kode }}</span>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6>{{ $proposal->judul }}</h6>
                            <p class="text-muted small mb-1">
                                <strong>Skema:</strong> {{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}<br>
                                <strong>Ketua:</strong> {{ $proposal->dosenKetua->name ?? 'N/A' }}<br>
                                <strong>Status:</strong> 
                                <span class="badge 
                                    @if(in_array($proposal->status, ['draft', 'revisi'])) bg-secondary
                                    @elseif(in_array($proposal->status, ['submitted', 'lolos_adm', 'dinilai'])) bg-info
                                    @elseif(in_array($proposal->status, ['diterima', 'dikontrak', 'berjalan'])) bg-success
                                    @elseif(in_array($proposal->status, ['monev', 'selesai'])) bg-primary
                                    @elseif(in_array($proposal->status, ['ditolak', 'arsip'])) bg-danger
                                    @else bg-secondary
                                    @endif
                                ">{{ $proposal->status }}</span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <strong>Perhatian:</strong> Minimal anggota untuk skema ini: {{ $proposal->skemaHibah->min_anggota ?? 1 }}<br>
                                Maksimal anggota: {{ $proposal->skemaHibah->max_anggota ?? 5 }}
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6>Daftar Anggota</h6>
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
                                <table class="table table-striped align-middle">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nama</th>
                                            <th>Role</th>
                                            <th>Kontribusi (%)</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($proposal->anggota as $index => $anggota)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $anggota->user->name ?? 'N/A' }}</td>
                                            <td>{{ ucfirst(str_replace('_', ' ', $anggota->peran)) }}</td>
                                            <td id="kontribusi-{{ $anggota->id }}">{{ $anggota->kontribusi_persen ?? 0 }}%</td>
                                            <td>
                                                @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                                                    <button type="button" class="btn btn-sm btn-outline-warning edit-btn" 
                                                            data-anggota-id="{{ $anggota->id }}" 
                                                            data-kontribusi="{{ $anggota->kontribusi_persen ?? 0 }}">
                                                        Edit
                                                    </button>
                                                    <form action="{{ route('proposal.members.remove', [$proposal, $anggota]) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                                onclick="return confirm('Yakin ingin menghapus anggota ini?')">Hapus</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="5" class="text-muted">Belum ada anggota ditambahkan.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <h6>Tambah Anggota</h6>
                            <form action="{{ route('proposal.members.add', $proposal) }}" method="POST">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Dosen/Mahasiswa</label>
                                    <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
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
                                    <label class="form-label">Peran</label>
                                    <select name="peran" class="form-select @error('peran') is-invalid @enderror" required>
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
                                    <label class="form-label">Kontribusi (%)</label>
                                    <input type="number" name="kontribusi_persen" class="form-control @error('kontribusi_persen') is-invalid @enderror" 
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
                                <button type="submit" class="btn btn-primary">Tambah Anggota</button>
                                @endif
                            </form>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <a class="btn btn-secondary" href="{{ route('proposal.index') }}">Kembali ke Daftar</a>
                        @if($proposal->status === 'draft' || $proposal->status === 'revisi')
                        <a class="btn btn-primary" href="{{ route('proposal.mitra', $proposal) }}">Lanjut ke Mitra</a>
                        @endif
                    </div>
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
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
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
    
</div>
@endsection