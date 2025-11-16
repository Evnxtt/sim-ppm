<!DOCTYPE html>
<html>
<head>
    <title>Detail Luaran - {{ $luaran->id }}</title>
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
        .bg-light { background-color: #f8f9fa; color: black; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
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
        <h1>DETAIL LUARAN - {{ $luaran->id }}</h1>
        <p>{{ $luaran->judul }}</p>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <div class="section-header">INFORMASI LUARAN</div>
    <table>
        <tr>
            <td width="25%"><strong>ID Luaran</strong></td>
            <td width="2%">:</td>
            <td width="73%">{{ $luaran->id }}</td>
        </tr>
        <tr>
            <td><strong>Proposal</strong></td>
            <td>:</td>
            <td>{{ $luaran->proposal->judul ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Nama Ketua</strong></td>
            <td>:</td>
            <td>{{ $luaran->proposal->dosenKetua->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Jenis</strong></td>
            <td>:</td>
            <td>{{ str_replace('_', ' ', ucfirst($luaran->jenis)) }}</td>
        </tr>
        <tr>
            <td><strong>Judul</strong></td>
            <td>:</td>
            <td>{{ $luaran->judul }}</td>
        </tr>
        <tr>
            <td><strong>Tahun</strong></td>
            <td>:</td>
            <td>{{ $luaran->tahun }}</td>
        </tr>
        <tr>
            <td><strong>Status Verifikasi</strong></td>
            <td>:</td>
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
        <tr>
            <td><strong>Keterangan</strong></td>
            <td>:</td>
            <td>{{ $luaran->keterangan ?: '-' }}</td>
        </tr>
    </table>
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>