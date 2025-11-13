@extends('layouts.app')

@section('title', 'Edit SPJ')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Edit Surat Pertanggungjawaban (SPJ)</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('spj.update', $spj) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="kontrak_id" class="form-label">Kontrak</label>
                            <select class="form-select" id="kontrak_id" name="kontrak_id" required>
                                <option value="">Pilih kontrak...</option>
                                @foreach($kontraks as $kontrak)
                                <option value="{{ $kontrak->id }}" {{ $spj->kontrak_id == $kontrak->id ? 'selected' : '' }}>{{ $kontrak->nomor }} - {{ $kontrak->proposal->judul ?? 'N/A' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="termin_id" class="form-label">Termin (opsional)</label>
                            <select class="form-select" id="terminSel" name="termin_id">
                                <option value="">Pilih kontrak terlebih dahulu</option>
                                @if($spj->kontrak_id)
                                    @foreach($spj->kontrak->termin as $termin)
                                        <option value="{{ $termin->id }}" {{ $spj->termin_id == $termin->id ? 'selected' : '' }}>
                                            Termin {{ $termin->termin_no }} (Rp {{ number_format($termin->nilai, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                            <small class="text-muted">Pilih kontrak terlebih dahulu untuk menampilkan termin yang tersedia</small>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="{{ route('spj.index') }}" class="btn btn-secondary">Kembali</a>
                            <button type="submit" class="btn btn-primary">Update</button>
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

    // Initialize termin options based on the current kontrak
    function initializeTerminOptions() {
        const currentKontrakId = kontrakSelect.value;
        const currentTerminId = "{{ $spj->termin_id }}";
        
        if(currentKontrakId) {
            // Fetch termin options for selected contract
            fetch(`/api/kontrak/${currentKontrakId}/termin`)
                .then(response => response.json())
                .then(termins => {
                    // Clear all options except the first one
                    terminSelect.innerHTML = '<option value="">Pilih termin...</option>';
                    
                    if (termins.length > 0) {
                        termins.forEach(termin => {
                            const option = document.createElement('option');
                            option.value = termin.id;
                            option.textContent = `Termin ${termin.termin_no} (Rp ${termin.nilai.toLocaleString('id-ID')})`;
                            if(termin.id == currentTerminId) {
                                option.selected = true;
                            }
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
        }
    }

    // Call initialization function on page load
    initializeTerminOptions();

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