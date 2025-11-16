@extends('layouts.app')

@section('title', 'Penugasan Reviewer')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="#">Seleksi</a></li>
    <li class="breadcrumb-item active">Penugasan Reviewer</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="caption">
                    <i class="ti-clipboard"></i> Penugasan Reviewer
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="thead-dark">
                            <tr>
                                <th scope="col">No</th>
                                <th scope="col">Judul Proposal</th>
                                <th scope="col">Nama Ketua</th>
                                <th scope="col">Skema</th>
                                <th scope="col">Tanggal Pengajuan</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $count = 0; ?>
                            @forelse($proposals as $index => $proposal)
                                @if($proposal->penugasanReviewer->isEmpty())
                                    <?php $count++; ?>
                                    <tr>
                                        <td>{{ $count }}</td>
                                        <td style="max-width: 200px;">
                                            <div class="text-truncate" title="{{ $proposal->judul }}">{{ $proposal->judul }}</div>
                                        </td>
                                        <td>{{ $proposal->dosenKetua->nama_lengkap ?? '-' }}</td>
                                        <td>{{ $proposal->skemaHibah->nama_skema ?? '-' }}</td>
                                        <td>{{ $proposal->created_at ? $proposal->created_at->format('d/m/Y') : '-' }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                <a class="mr-2 btn btn-sm btn-outline-info" href="{{ route('proposal.show', $proposal) }}" title="Detail"><i class="ti-info"></i></a>

                                                <!-- Button trigger modal for assigning reviewer -->
                                                <button type="button" class="btn btn-sm btn-outline-success" data-toggle="modal" data-target="#assignReviewerModal{{ $proposal->id }}" title="Tugaskan">
                                                    <i class="ti-check-box"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">Belum ada proposal yang menunggu penugasan reviewer.</td>
                            </tr>
                            @endforelse
                            @if($count == 0)
                            <tr>
                                <td colspan="6" class="text-center text-muted">Tidak ada proposal yang menunggu penugasan reviewer.</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <nav aria-label="Page navigation">
                    <div class="d-flex justify-content-end">
                        {{ $proposals->links('vendor.pagination.bootstrap-5-sm') }}
                    </div>
                </nav>
            </div>
        </div>
    </div>
</div>

    <!-- Modal for each proposal -->
    @foreach($proposals as $proposal)
    <div class="modal fade" id="assignReviewerModal{{ $proposal->id }}" tabindex="-1" aria-labelledby="assignReviewerModalLabel{{ $proposal->id }}" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="assignReviewerModalLabel{{ $proposal->id }}">Tugaskan Reviewer - {{ Str::limit($proposal->judul, 30) }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <form action="{{ route('seleksi.rev_assign', $proposal) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="reviewer_id_{{ $proposal->id }}" class="form-label">Pilih Reviewer</label>
                            <select name="reviewer_id" id="reviewer_id_{{ $proposal->id }}" class="form-select form-control form-lg" required>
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
                        <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="ti-arrow-left me-1"></i>Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="ti-check me-1"></i>Tugaskan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
@endsection