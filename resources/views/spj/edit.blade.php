@extends('layouts.app')

@section('title', 'Edit SPJ')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Pelaksanaan</a></li>
    <li class="breadcrumb-item"><a href="{{ route('spj.index') }}">SPJ</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-files me-1"></i> Edit Surat Pertanggungjawaban (SPJ)
                </div>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-4">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('spj.update', $spj) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="kontrak_id" class="form-label">Kontrak <span class="text-danger">*</span></label>
                                <select class="form-select" id="kontrak_id" name="kontrak_id" required>
                                    <option value="">Pilih kontrak...</option>
                                    @foreach($kontraks as $kontrak)
                                    <option value="{{ $kontrak->id }}" {{ $spj->kontrak_id == $kontrak->id ? 'selected' : '' }}>{{ $kontrak->nomor }} - {{ $kontrak->proposal->judul ?? 'N/A' }}</option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Pilih kontrak terkait SPJ</small>
                            </div>
                        </div>

                        <div class="col-md-6">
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
                                <small class="form-text text-muted">Pilih termin terkait (jika SPJ untuk termin tertentu)</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('spj.index') }}" class="btn btn-secondary">
                            <i class="ti-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti-check me-1"></i> Update SPJ
                        </button>
                    </div>
                </form>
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