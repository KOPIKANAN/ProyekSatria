<?php
$metricTrendOptions = [
    'hki' => 'HKI',
    'publikasi' => 'Publikasi',
    'riset' => 'Riset',
    'inovasi' => 'Total Inovasi',
    'peneliti' => 'Total Peneliti',
    'perangkat_lunak' => 'Perangkat Lunak',
    'kebijakan' => 'Riset Kebijakan (Policy Brief + Policy Paper)',
];
?>
<div class="row mt-4">
  <div class="col-12">
    <div class="card chart-card">
      <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-3 px-4">
        <span class="fw-semibold" style="font-size:.92rem;">Tren Data per Tahun</span>
        <select id="metricTrendType" class="form-select form-select-sm" style="width:auto;border-radius:var(--radius-sm);">
          <?php foreach ($metricTrendOptions as $val => $label): ?>
            <option value="<?php echo htmlspecialchars($val); ?>"><?php echo htmlspecialchars($label); ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="card-body px-4 pb-4">
        <div id="metricTrendEmpty" class="text-center text-muted py-5" style="display:none;">
          <i class="bi bi-bar-chart" style="font-size:2rem;opacity:.3;"></i>
          <p class="mt-2 mb-0 small">Belum ada data untuk jenis ini</p>
        </div>
        <div class="row" id="metricTrendCharts">
          <div class="col-md-6">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="small fw-semibold" style="color:var(--text-muted);font-size:.8rem;">Tren Antar Tahun</span>
            </div>
            <div style="height:290px;"><canvas id="metricTrendLine"></canvas></div>
          </div>
          <div class="col-md-6">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="small fw-semibold" style="color:var(--text-muted);font-size:.8rem;">Perbandingan Dataset per Bidang</span>
            </div>
            <div style="height:290px;overflow-x:auto;overflow-y:hidden;">
              <div id="metricTrendBarWrap" style="height:290px;"><canvas id="metricTrendBar"></canvas></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
