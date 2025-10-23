<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../lib/helpers.php';
require_login();
require_any_role(['admin', 'manajer_skema', 'pimpinan']);

include __DIR__ . '/../../partials/header.php';
include __DIR__ . '/../../partials/navbar.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0">Dashboard Eksekutif</h6>
    <div class="input-group input-group-sm" style="width:220px;">
        <span class="input-group-text">Tahun</span>
        <select id="yearSel" class="form-select">
            <option value="0">Semua</option>
            <?php
            $yrs = $pdo->query("SELECT DISTINCT tahun_anggaran FROM kegiatan ORDER BY tahun_anggaran DESC")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($yrs as $y) {
                echo '<option value="' . (int)$y . '">' . (int)$y . '</option>';
            }
            ?>
        </select>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted">Total Proposal</div>
                <div class="h4 mb-0" id="cardTotal">0</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted">Diterima</div>
                <div class="h4 mb-0" id="cardAcc">0</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted">Berjalan</div>
                <div class="h4 mb-0" id="cardRun">0</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-muted">Ditolak</div>
                <div class="h4 mb-0" id="cardRej">0</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="mb-3">Tren Keuangan (Kontrak vs SPJ)</h6>
                <canvas id="chartKeu" height="120"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="mb-3">Distribusi Status Proposal</h6>
                <canvas id="chartPie" height="240"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="mb-3">Luaran per Jenis (tahun terpilih)</h6>
                <canvas id="chartLuaran" height="120"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h6 class="mb-3">Top 10 Dosen (proposal didanai)</h6>
                <div class="table-responsive" style="max-height:300px; overflow:auto">
                    <table class="table table-sm mb-0" id="tblTop">
                        <thead>
                            <tr>
                                <th>Dosen</th>
                                <th>Jml</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    let cKeu, cPie, cL;
    async function load(year = 0) {
        const res = await fetch('<?= e(BASE_URL) ?>/index.php?page=dashboard_api&year=' + year);
        const data = await res.json();
        // Cards
        document.getElementById('cardTotal').innerText = data.cards?.total_proposal ?? 0;
        document.getElementById('cardAcc').innerText = data.cards?.diterima ?? 0;
        document.getElementById('cardRun').innerText = data.cards?.berjalan ?? 0;
        document.getElementById('cardRej').innerText = data.cards?.ditolak ?? 0;

        // Keuangan (line)
        const lbl = data.keuangan.map(x => x.tahun);
        const kontrak = data.keuangan.map(x => +x.total_kontrak);
        const spj = data.keuangan.map(x => +x.total_spj);
        cKeu?.destroy();
        cKeu = new Chart(document.getElementById('chartKeu'), {
            type: 'line',
            data: {
                labels: lbl,
                datasets: [{
                        label: 'Total Kontrak (Rp)',
                        data: kontrak
                    },
                    {
                        label: 'Total SPJ (Rp)',
                        data: spj
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Pie status
        cPie?.destroy();
        cPie = new Chart(document.getElementById('chartPie'), {
            type: 'doughnut',
            data: {
                labels: data.pie_status.map(x => x.status),
                datasets: [{
                    data: data.pie_status.map(x => +x.cnt)
                }]
            },
            options: {
                responsive: true
            }
        });

        // Luaran bar
        cL?.destroy();
        cL = new Chart(document.getElementById('chartLuaran'), {
            type: 'bar',
            data: {
                labels: data.luaran.map(x => x.jenis),
                datasets: [{
                    label: 'Jumlah',
                    data: data.luaran.map(x => +x.cnt)
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Top dosen
        const tbody = document.querySelector('#tblTop tbody');
        tbody.innerHTML = '';
        (data.top_dosen || []).forEach(r => {
            const tr = document.createElement('tr');
            tr.innerHTML = `<td>${r.nama_lengkap}</td><td>${r.jml}</td>`;
            tbody.appendChild(tr);
        });
    }
    document.getElementById('yearSel').addEventListener('change', e => load(e.target.value));
    load();
</script>
<?php include __DIR__ . '/../../partials/footer.php'; ?>