<!DOCTYPE html>
<html>
<head>
    <title>Detail Logbook - {{ $logbook->id }}</title>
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
        <h1>DETAIL LOGBOOK - {{ $logbook->id }}</h1>
        <p>{{ $logbook->proposal->judul ?? 'N/A' }}</p>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <div class="section-header" style="font-size: 14px; font-weight: bold; margin: 15px 0 5px 0; border-bottom: 2px solid #333; padding-bottom: 3px;">
        INFORMASI LOGBOOK
    </div>
    <table>
        <tr>
            <td width="25%"><strong>ID Logbook</strong></td>
            <td width="2%">:</td>
            <td width="73%">{{ $logbook->id }}</td>
        </tr>
        <tr>
            <td><strong>Proposal</strong></td>
            <td>:</td>
            <td>{{ $logbook->proposal->judul ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Nama Ketua</strong></td>
            <td>:</td>
            <td>{{ $logbook->proposal->dosenKetua->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Aktivitas</strong></td>
            <td>:</td>
            <td>{{ $logbook->aktivitas }}</td>
        </tr>
        <tr>
            <td><strong>Tanggal</strong></td>
            <td>:</td>
            <td>{{ $logbook->tanggal ? \Carbon\Carbon::parse($logbook->tanggal)->format('d/m/Y') : '-' }}</td>
        </tr>
        <tr>
            <td><strong>Progres (%)</strong></td>
            <td>:</td>
            <td>{{ $logbook->progres_persen }}%</td>
        </tr>
        <tr>
            <td><strong>Kendala</strong></td>
            <td>:</td>
            <td>{{ $logbook->kendala ?: '-' }}</td>
        </tr>
    </table>
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>