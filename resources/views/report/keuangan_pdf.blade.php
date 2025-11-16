<!DOCTYPE html>
<html>
<head>
    <title>Laporan Keuangan</title>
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
        <h1>LAPORAN KEUANGAN</h1>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>ID SPJ</th>
                <th>Proposal</th>
                <th>Kontrak</th>
                <th>Ketua</th>
                <th>Total Realisasi</th>
                <th>Status Verifikasi</th>
                <th>Tgl Verifikasi</th>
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
                <td>{{ $item->verified_at ? $item->verified_at->format('d/m/Y H:i') : '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada data SPJ.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>