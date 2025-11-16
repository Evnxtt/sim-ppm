<!DOCTYPE html>
<html>
<head>
    <title>Laporan Rekonsiliasi</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 16px;
            margin: 0;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            background-color: #f2f2f2;
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
            font-weight: bold;
            font-size: 10px;
        }
        td {
            border: 1px solid #ddd;
            padding: 6px;
            font-size: 10px;
        }
        .badge {
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 8px;
        }
        .bg-success { background-color: #28a745; color: white; }
        .bg-danger { background-color: #dc3545; color: white; }
        .bg-warning { background-color: #ffc107; color: black; }
        .bg-info { background-color: #17a2b8; color: white; }
        .bg-secondary { background-color: #6c757d; color: white; }
        .bg-dark { background-color: #343a40; color: white; }
        .text-center { text-align: center; }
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
        <h1>REKONSILIASI LAPORAN</h1>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <!-- Proposals Section -->
    <div class="section-header">LAPORAN PROPOSAL</div>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Judul</th>
                <th>Ketua</th>
                <th>Skema</th>
                <th>Status</th>
                <th>Tgl Usul</th>
                <th>Usulan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($proposals as $proposal)
            <tr>
                <td>{{ $proposal->kode }}</td>
                <td>{{ $proposal->judul }}</td>
                <td>{{ $proposal->dosenKetua->name ?? 'N/A' }}</td>
                <td>{{ $proposal->skemaHibah->nama_skema ?? 'N/A' }}</td>
                <td>
                    <span class="badge
                        @if($proposal->status === 'selesai' || $proposal->status === 'arsip') bg-success
                        @elseif($proposal->status === 'draft') bg-secondary
                        @elseif($proposal->status === 'submitted') bg-warning
                        @elseif($proposal->status === 'lolos_adm') bg-info
                        @elseif($proposal->status === 'dinilai') bg-primary
                        @elseif($proposal->status === 'diterima') bg-success
                        @elseif($proposal->status === 'ditolak') bg-danger
                        @elseif($proposal->status === 'revisi') bg-warning
                        @else bg-light
                        @endif
                    ">{{ $proposal->status_label ?? $proposal->status }}</span>
                </td>
                <td>{{ $proposal->tgl_usul ? $proposal->tgl_usul->format('d/m/Y') : '-' }}</td>
                <td>Rp {{ number_format($proposal->total_usulan ?? 0, 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada data proposal.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <!-- Financial Reports Section -->
    <div class="section-header">LAPORAN KEUANGAN</div>
    <table>
        <thead>
            <tr>
                <th>ID SPJ</th>
                <th>Proposal</th>
                <th>Kontrak</th>
                <th>Ketua</th>
                <th>Realisasi</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($spj as $item)
            <tr>
                <td>{{ $item->id }}</td>
                <td>{{ $item->proposal->judul ?? 'N/A' }}</td>
                <td>{{ $item->kontrak->nomor ?? 'N/A' }}</td>
                <td>{{ $item->proposal->dosenKetua->name ?? 'N/A' }}</td>
                <td>Rp {{ number_format($item->total_realisasi ?? 0, 0, ',', '.') }}</td>
                <td>
                    <span class="badge
                        @if($item->status_verifikasi === 'submitted') bg-warning
                        @elseif($item->status_verifikasi === 'verified') bg-success
                        @elseif($item->status_verifikasi === 'rejected') bg-danger
                        @elseif($item->status_verifikasi === 'draft') bg-secondary
                        @else bg-light
                        @endif
                    ">{{ $item->status_verifikasi }}</span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">Tidak ada data SPJ.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <!-- Outcome Reports Section -->
    <div class="section-header">LAPORAN LUARAN</div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Proposal</th>
                <th>Jenis</th>
                <th>Judul</th>
                <th>Tahun</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($luarans as $luaran)
            <tr>
                <td>{{ $luaran->id }}</td>
                <td>{{ $luaran->proposal->judul ?? 'N/A' }}</td>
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
                    ">{{ $luaran->status_verifikasi }}</span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">Tidak ada data luaran.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <!-- Progress Reports Section -->
    <div class="section-header">LAPORAN PROGRES</div>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Proposal</th>
                <th>Ketua</th>
                <th>Aktivitas</th>
                <th>Tanggal</th>
                <th>Progres</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logbooks as $logbook)
            <tr>
                <td>{{ $logbook->id }}</td>
                <td>{{ $logbook->proposal->judul ?? 'N/A' }}</td>
                <td>{{ $logbook->proposal->dosenKetua->name ?? 'N/A' }}</td>
                <td>{{ $logbook->aktivitas }}</td>
                <td>{{ $logbook->tanggal ? $logbook->tanggal->format('d/m/Y') : '-' }}</td>
                <td>{{ $logbook->progres_persen }}%</td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center">Tidak ada data logbook.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>