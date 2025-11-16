<!DOCTYPE html>
<html>
<head>
    <title>Laporan Luaran</title>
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
        <h1>LAPORAN LUARAN</h1>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Proposal</th>
                <th>Jenis</th>
                <th>Judul</th>
                <th>Tahun</th>
                <th>Status Verifikasi</th>
                <th>Keterangan</th>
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
                <td>{{ $luaran->keterangan ?: '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada data luaran.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>