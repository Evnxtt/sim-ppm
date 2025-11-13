@extends('layouts.app')

@section('title', 'Tambah SPJ')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Tambah Surat Pertanggungjawaban (SPJ)</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('spj.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="kontrak_id" class="form-label">Kontrak</label>
                            <select class="form-select" id="kontrak_id" name="kontrak_id" required>
                                <option value="">Pilih kontrak...</option>
                                @foreach($kontraks as $kontrak)
                                <option value="{{ $kontrak->id }}">{{ $kontrak->nomor }} - {{ $kontrak->proposal->judul ?? 'N/A' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="termin_id" class="form-label">Termin (opsional)</label>
                            <select class="form-select" id="terminSel" name="termin_id">
                                <option value="">Pilih kontrak terlebih dahulu</option>
                            </select>
                            <small class="text-muted">Pilih kontrak terlebih dahulu untuk menampilkan termin yang tersedia</small>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="{{ route('spj.index') }}" class="btn btn-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const kontrakSelect = document.getElementById('kontrak_id');
    const terminSelect = document.getElementById('terminSel');

    kontrakSelect.addEventListener('change', function() {
        const kontrakId = this.value;
        
        // Clear termin options
        terminSelect.innerHTML = '<option value="">Pilih termin...</option>';
        
        if (kontrakId) {
            // Fetch termin options for selected contract
            fetch(`/api/kontrak/${kontrakId}/termin`)
                .then(response => response.json())
                .then(termins => {
                    if (termins.length > 0) {
                        termins.forEach(termin => {
                            const option = document.createElement('option');
                            option.value = termin.id;
                            option.textContent = `Termin ${termin.termin_no} (Rp ${termin.nilai.toLocaleString('id-ID')})`;
                            terminSelect.appendChild(option);
                        });
                    } else {
                        terminSelect.innerHTML = '<option value="">Tidak ada termin tersedia</option>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching termin:', error);
                    terminSelect.innerHTML = '<option value="">Gagal memuat termin</option>';
                });
        } else {
            terminSelect.innerHTML = '<option value="">Pilih kontrak terlebih dahulu</option>';
        }
    });
});
</script>
@endsection