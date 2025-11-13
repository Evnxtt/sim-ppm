@extends('layouts.app')

@section('title', 'Penugasan Reviewer')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Penugasan Reviewer</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Proposal</th>
                                    <th>Nama Ketua</th>
                                    <th>Skema</th>
                                    <th>Tanggal Pengajuan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($proposals as $index => $proposal)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $proposal->judul }}</td>
                                    <td>{{ $proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                    <td>{{ $proposal->skemaHibah->nama_skema ?? '-' }}</td>
                                    <td>{{ $proposal->created_at->format('d/m/Y') }}</td>
                                    <td>
                                        <a href="{{ route('proposal.show', $proposal) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                                        
                                        <!-- Button trigger modal for assigning reviewer -->
                                        <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#assignReviewerModal-{{ $proposal->id }}">
                                            Tugaskan Reviewer
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-muted">Belum ada proposal yang menunggu penugasan reviewer.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $proposals->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal for each proposal -->
    @foreach($proposals as $proposal)
    <div class="modal fade" id="assignReviewerModal-{{ $proposal->id }}" tabindex="-1" aria-labelledby="assignReviewerModalLabel-{{ $proposal->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="assignReviewerModalLabel-{{ $proposal->id }}">Tugaskan Reviewer - {{ Str::limit($proposal->judul, 30) }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('seleksi.rev_assign', $proposal) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="reviewer_id_{{ $proposal->id }}" class="form-label">Pilih Reviewer</label>
                            <select name="reviewer_id" id="reviewer_id_{{ $proposal->id }}" class="form-select" required>
                                <option value="">Pilih reviewer...</option>
                                @php
                                    $reviewers = \App\Models\User::whereHas('roles', function($q) {
                                        $q->where('name', 'reviewer');
                                    })->get();
                                @endphp
                                @foreach($reviewers as $reviewer)
                                    <option value="{{ $reviewer->id }}">{{ $reviewer->nama_lengkap }} ({{ $reviewer->email }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Tugaskan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection