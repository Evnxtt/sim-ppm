<!DOCTYPE html>
<html>
<head>
    <title>Laporan Proposal</title>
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
        .text-center { text-align: center; }
        .text-right { text-align: right; }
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
        <h1>LAPORAN PROPOSAL</h1>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Judul</th>
                <th>Ketua</th>
                <th>Skema</th>
                <th>Status</th>
                <th>Tgl Usul</th>
                <th>Total Usulan</th>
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
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>