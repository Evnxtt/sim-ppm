<!DOCTYPE html>
<html>
<head>
    <title>Detail SPJ - {{ $spj->id }}</title>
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
        <h1>DETAIL SPJ - {{ $spj->id }}</h1>
        <p>{{ $spj->proposal->judul ?? 'N/A' }}</p>
        <p>Dicetak pada: {{ date('d/m/Y H:i:s') }}</p>
    </div>
    
    <div class="section-header">INFORMASI SPJ</div>
    <table>
        <tr>
            <td width="25%"><strong>ID SPJ</strong></td>
            <td width="2%">:</td>
            <td width="73%">{{ $spj->id }}</td>
        </tr>
        <tr>
            <td><strong>Proposal</strong></td>
            <td>:</td>
            <td>{{ $spj->proposal->judul ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Kontrak</strong></td>
            <td>:</td>
            <td>{{ $spj->kontrak->nomor ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Nama Ketua</strong></td>
            <td>:</td>
            <td>{{ $spj->proposal->dosenKetua->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Total Realisasi</strong></td>
            <td>:</td>
            <td>Rp {{ number_format($spj->total_realisasi ?? 0, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td><strong>Status Verifikasi</strong></td>
            <td>:</td>
            <td>
                <span class="badge
                    @if($spj->status_verifikasi === 'submitted') bg-warning
                    @elseif($spj->status_verifikasi === 'verified') bg-success
                    @elseif($spj->status_verifikasi === 'rejected') bg-danger
                    @elseif($spj->status_verifikasi === 'draft') bg-secondary
                    @else bg-light
                    @endif
                text-white">{{ $spj->status_verifikasi }}</span>
            </td>
        </tr>
        <tr>
            <td><strong>Tanggal Verifikasi</strong></td>
            <td>:</td>
            <td>{{ $spj->verified_at ? $spj->verified_at->format('d/m/Y H:i') : '-' }}</td>
        </tr>
    </table>

    <div class="section-header">DAFTAR ITEM SPJ</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Uraian</th>
                <th>Qty</th>
                <th>Harga Satuan</th>
                <th>Total</th>
                <th>Bukti</th>
            </tr>
        </thead>
        <tbody>
            @forelse($spj->spjItem as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item->tanggal ? \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') : '-' }}</td>
                <td>{{ $item->uraian }}</td>
                <td>{{ $item->qty }}</td>
                <td>Rp {{ number_format($item->harga_satuan ?? 0, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($item->total ?? 0, 0, ',', '.') }}</td>
                <td>{{ $item->bukti_uri ?: '-' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center">Tidak ada item SPJ.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    
    <div class="page-number">Halaman <span class="page"></span></div>
</body>
</html>