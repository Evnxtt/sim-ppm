<!DOCTYPE html>
<html>
<head>
    <title>Detail Proposal - {{ $proposal->judul }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            background-color: #f2f2f2;
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            font-weight: bold;
        }
        td {
            border: 1px solid #ddd;
            padding: 8px;
        }
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10px;
        }
        .bg-success { background-color: #28a745; color: white; }
        .bg-danger { background-color: #dc3545; color: white; }
        .bg-warning { background-color: #ffc107; color: black; }
        .bg-info { background-color: #17a2b8; color: white; }
        .bg-secondary { background-color: #6c757d; color: white; }
        .bg-dark { background-color: #343a40; color: white; }
        .bg-light { background-color: #f8f9fa; color: black; }
        .section-header {
            font-size: 14px;
            font-weight: bold;
            margin: 15px 0 5px 0;
            border-bottom: 2px solid #333;
            padding-bottom: 3px;
        }
        .page-number {
            position: fixed;
            bottom: 20px;
            right: 20px;
            font-size: 10px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>DETAIL PROPOSAL</h1>
        <p>{{ $proposal->judul }}</p>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <!-- Detail Proposal Utama -->
    <div class="section-header">INFORMASI PROPOSAL</div>
    <table>
        <tr>
            <td width="25%"><strong>Kode Proposal</strong></td>
            <td width="2%">:</td>
            <td width="73%">{{ $proposal->kode }}</td>
        </tr>
        <tr>
            <td><strong>Judul</strong></td>
            <td>:</td>
            <td>{{ $proposal->judul }}</td>
        </tr>
        <tr>
            <td><strong>Nama Ketua</strong></td>
            <td>:</td>
            <td>{{ $proposal->dosenKetua->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Skema Hibah</strong></td>
            <td>:</td>
            <td>{{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Program Studi</strong></td>
            <td>:</td>
            <td>{{ $proposal->prodi->nama ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Jurusan</strong></td>
            <td>:</td>
            <td>{{ $proposal->prodi->jurusan->nama ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Ringkasan</strong></td>
            <td>:</td>
            <td>{{ $proposal->ringkasan }}</td>
        </tr>
        <tr>
            <td><strong>Status</strong></td>
            <td>:</td>
            <td>
                <span class="badge
                    @if($proposal->status === 'draft') bg-secondary
                    @elseif($proposal->status === 'submitted') bg-warning
                    @elseif($proposal->status === 'lolos_adm') bg-info
                    @elseif($proposal->status === 'dinilai') bg-primary
                    @elseif($proposal->status === 'diterima') bg-success
                    @elseif($proposal->status === 'ditolak') bg-danger
                    @elseif($proposal->status === 'revisi') bg-warning
                    @elseif($proposal->status === 'arsip') bg-dark
                    @else bg-light
                    @endif
                text-white">{{ $proposal->status_label ?? $proposal->status }}</span>
            </td>
        </tr>
        <tr>
            <td><strong>Total Usulan</strong></td>
            <td>:</td>
            <td>Rp {{ number_format($proposal->total_usulan ?? 0, 0, ',', '.') }}</td>
        </tr>
    </table>
    
    <!-- Anggota Tim -->
    <div class="section-header">ANGGOTA TIM</div>
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Peran</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proposal->anggota as $anggota)
            <tr>
                <td>{{ $anggota->user->name ?? 'N/A' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $anggota->peran)) }}</td>
                <td>{{ $anggota->user->email ?? 'N/A' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="text-center">Tidak ada anggota tim</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <!-- Luaran -->
    <div class="section-header">LUARAN</div>
    <table>
        <thead>
            <tr>
                <th>Jenis</th>
                <th>Judul</th>
                <th>Tahun</th>
                <th>Status Verifikasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proposal->luaran as $luaran)
            <tr>
                <td>{{ str_replace('_', ' ', ucfirst($luaran->jenis)) }}</td>
                <td>{{ $luaran->judul }}</td>
                <td>{{ $luaran->tahun }}</td>
                <td>
                    <span class="badge
                        @if($luaran->status_verifikasi === 'valid') bg-success
                        @elseif($luaran->status_verifikasi === 'diajukan') bg-warning
                        @elseif($luaran->status_verifikasi === 'invalid') bg-danger
                        @else bg-secondary
                        @endif
                    text-white">{{ $luaran->status_verifikasi }}</span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center">Tidak ada luaran</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <!-- RAB Items -->
    <div class="section-header">RENCANA ANGGARAN BIAYA</div>
    <table>
        <thead>
            <tr>
                <th>Uraian</th>
                <th>Jumlah</th>
                <th>Harga Satuan</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proposal->rabItems as $item)
            <tr>
                <td>{{ $item->uraian }}</td>
                <td>{{ $item->qty }}</td>
                <td>Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($item->total, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="4" class="text-center">Tidak ada item RAB</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <!-- Evaluasi dan Review -->
    <div class="section-header">EVALUASI DAN REVIEW</div>
    <table>
        <thead>
            <tr>
                <th>Reviewer</th>
                <th>Total Skor</th>
                <th>Rekomendasi</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proposal->penugasanReviewer as $penugasan)
                @foreach($penugasan->penilaian as $penilaian)
                <tr>
                    <td>{{ $penugasan->reviewer->name ?? 'N/A' }}</td>
                    <td>{{ $penilaian->total_skor }}</td>
                    <td>{{ $penilaian->rekomendasi }}</td>
                    <td>{{ $penilaian->created_at ? $penilaian->created_at->format('d/m/Y') : 'N/A' }}</td>
                </tr>
                @endforeach
            @empty
            <tr>
                <td colspan="4" class="text-center">Belum ada penilaian</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <!-- SPJ Information -->
    @if($proposal->spj->count() > 0)
    <div class="section-header">SURAT PERTANGGUNGJAWABAN (SPJ)</div>
    <table>
        <thead>
            <tr>
                <th>ID SPJ</th>
                <th>Termin</th>
                <th>Total Realisasi</th>
                <th>Status Verifikasi</th>
                <th>Tanggal SPJ</th>
            </tr>
        </thead>
        <tbody>
            @foreach($proposal->spj as $spj)
            <tr>
                <td>{{ $spj->id }}</td>
                <td>{{ $spj->termin ? 'Termin ' . $spj->termin->termin_no : 'Umum' }}</td>
                <td>Rp {{ number_format($spj->total_realisasi, 0, ',', '.') }}</td>
                <td>
                    <span class="badge
                        @if($spj->status_verifikasi === 'submitted') bg-warning
                        @elseif($spj->status_verifikasi === 'verified') bg-success
                        @elseif($spj->status_verifikasi === 'rejected') bg-danger
                        @else bg-secondary
                        @endif
                    text-white">{{ $spj->status_verifikasi ?? '-' }}</span>
                </td>
                <td>{{ $spj->tanggal ? $spj->tanggal->format('d/m/Y') : 'N/A' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
    
    <!-- Logbook/Monev Information -->
    @if($proposal->monevLogbook->count() > 0)
    <div class="section-header">LOGBOOK MONITORING EVALUASI</div>
    <table>
        <thead>
            <tr>
                <th>Aktivitas</th>
                <th>Tanggal</th>
                <th>Progres (%)</th>
                <th>Kendala</th>
            </tr>
        </thead>
        <tbody>
            @foreach($proposal->monevLogbook as $logbook)
            <tr>
                <td>{{ $logbook->aktivitas }}</td>
                <td>{{ $logbook->tanggal ? $logbook->tanggal->format('d/m/Y') : 'N/A' }}</td>
                <td>{{ $logbook->progres_persen }}%</td>
                <td>{{ $logbook->kendala ?: '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>