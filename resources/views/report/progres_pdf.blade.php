<!DOCTYPE html>
<html>
<head>
    <title>Laporan Progres</title>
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
        <h1>LAPORAN PROGRES</h1>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Proposal</th>
                <th>Ketua</th>
                <th>Aktivitas</th>
                <th>Tanggal</th>
                <th>Progres (%)</th>
                <th>Kendala</th>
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
                <td>{{ $logbook->kendala ?: '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada data logbook.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>