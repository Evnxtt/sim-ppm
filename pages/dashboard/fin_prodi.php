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
  <h6 class="mb-0">Keuangan per Prodi</h6>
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

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <div class="table-responsive">
      <table class="table table-striped align-middle" id="tbl">
        <thead>
          <tr>
            <th>Jurusan</th>
            <th>Prodi</th>
            <th>Total Kontrak (Rp)</th>
            <th>Dicairkan (Rp)</th>
            <th>SPJ (Rp)</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <h6 class="mb-3">Grafik (Kontrak vs SPJ) per Prodi</h6>
    <canvas id="chart" height="140"></canvas>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  let chart;
  async function load(year = 0) {
    const res = await fetch('<?= e(BASE_URL) ?>/index.php?page=dashboard_api_fin_prodi&year=' + year);
    const data = await res.json();
    const tb = document.querySelector('#tbl tbody');
    tb.innerHTML = '';
    const labels = [],
      kontrak = [],
      spj = [];
    (data.data || []).forEach(r => {
      const tr = document.createElement('tr');
      tr.innerHTML = `<td>${r.jurusan}</td><td>${r.prodi}</td>
      <td>${Number(r.total_kontrak).toLocaleString('id-ID')}</td>
      <td>${Number(r.total_cair).toLocaleString('id-ID')}</td>
      <td>${Number(r.total_spj).toLocaleString('id-ID')}</td>`;
      tb.appendChild(tr);
      labels.push(r.prodi);
      kontrak.push(+r.total_kontrak);
      spj.push(+r.total_spj);
    });
    chart?.destroy();
    chart = new Chart(document.getElementById('chart'), {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
            label: 'Total Kontrak',
            data: kontrak
          },
          {
            label: 'Total SPJ',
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
  }
  document.getElementById('yearSel').addEventListener('change', e => load(e.target.value));
  load();
</script>
<?php include __DIR__ . '/../../partials/footer.php'; ?>