<div class="page-header mb-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
  <div>
    <div class="page-title">Halo, Selamat Datang Admin</div>
    <div class="page-subtitle">Area administrasi SATRIA BRIDA</div>
  </div>
</div>
<?php
$metricLinks = [
  'riset' => 'index.php?route=stats&metric=riset',
  'inovasi' => 'index.php?route=stats&metric=inovasi',
  'peneliti' => 'index.php?route=stats&metric=peneliti',
  'publikasi' => 'index.php?route=stats&metric=publikasi',
  'hki' => 'index.php?route=stats&metric=hki',
  'kebijakan' => 'index.php?route=stats&metric=kebijakan',
  'perangkat_lunak' => 'index.php?route=stats&metric=perangkat_lunak',
];
?>
<div class="kpi-grid mb-2">
  <a href="<?php echo $metricLinks['riset']; ?>" class="text-decoration-none text-reset">
  <div class="card kpi-card">
    <div class="card-body"><span class="kpi-icon"><i class="bi bi-file-earmark-bar-graph"></i></span>
      <div>
        <div class="kpi-label">Total Riset</div>
        <div class="kpi-value"><?php echo $stats['riset']; ?></div>
      </div>
    </div>
  </div>
  </a>
  <a href="<?php echo $metricLinks['inovasi']; ?>" class="text-decoration-none text-reset">
  <div class="card kpi-card">
    <div class="card-body"><span class="kpi-icon" style="background:linear-gradient(135deg,var(--brand-accent-50),var(--brand-accent-100));color:var(--brand-accent);"><i class="bi bi-lightbulb"></i></span>
      <div>
        <div class="kpi-label">Total Inovasi</div>
        <div class="kpi-value"><?php echo $stats['inovasi']; ?></div>
      </div>
    </div>
  </div>
  </a>
  <a href="<?php echo $metricLinks['peneliti']; ?>" class="text-decoration-none text-reset">
  <div class="card kpi-card">
    <div class="card-body"><span class="kpi-icon"><i class="bi bi-people"></i></span>
      <div>
        <div class="kpi-label">Total Peneliti</div>
        <div class="kpi-value"><?php echo $stats['peneliti']; ?></div>
      </div>
    </div>
  </div>
  </a>
  <a href="<?php echo $metricLinks['publikasi']; ?>" class="text-decoration-none text-reset">
  <div class="card kpi-card">
    <div class="card-body"><span class="kpi-icon"><i class="bi bi-journal-text"></i></span>
      <div>
        <div class="kpi-label">Total Publikasi</div>
        <div class="kpi-value"><?php echo $stats['publikasi']; ?></div>
      </div>
    </div>
  </div>
  </a>
  <a href="<?php echo $metricLinks['hki']; ?>" class="text-decoration-none text-reset">
  <div class="card kpi-card">
    <div class="card-body"><span class="kpi-icon" style="background:linear-gradient(135deg,var(--brand-accent-50),var(--brand-accent-100));color:var(--brand-accent);"><i class="bi bi-shield-lock"></i></span>
      <div>
        <div class="kpi-label">Total HKI</div>
        <div class="kpi-value"><?php echo $stats['hki']; ?></div>
      </div>
    </div>
  </div>
  </a>
  <a href="<?php echo $metricLinks['kebijakan']; ?>" class="text-decoration-none text-reset">
  <div class="card kpi-card">
    <div class="card-body"><span class="kpi-icon"><i class="bi bi-file-earmark"></i></span>
      <div>
        <div class="kpi-label">Naskah Kebijakan</div>
        <div class="kpi-value"><?php echo $stats['kebijakan']; ?></div>
      </div>
    </div>
  </div>
  </a>
  <a href="<?php echo $metricLinks['perangkat_lunak']; ?>" class="text-decoration-none text-reset">
  <div class="card kpi-card">
    <div class="card-body"><span class="kpi-icon" style="background:linear-gradient(135deg,var(--brand-accent-50),var(--brand-accent-100));color:var(--brand-accent);"><i class="bi bi-cpu"></i></span>
      <div>
        <div class="kpi-label">Perangkat Lunak</div>
        <div class="kpi-value"><?php echo $stats['perangkat_lunak']; ?></div>
      </div>
    </div>
  </div>
  </a>
</div>
<div class="row mt-4">
  <div class="col-md-6">
    <div class="card chart-card">
      <div class="card-header py-3 px-4">
        <span class="fw-semibold" style="font-size:.92rem;">Perkembangan Inovasi per Tahun</span>
      </div>
      <div class="card-body px-4 pb-4" style="height:320px;"><canvas id="chartInovasi"></canvas></div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card chart-card">
      <div class="card-header py-3 px-4">
        <span class="fw-semibold" style="font-size:.92rem;">Jumlah Riset per Bidang</span>
      </div>
      <div class="card-body px-4 pb-4" style="height:320px;"><canvas id="chartRiset"></canvas></div>
    </div>
  </div>
</div>
<?php if (!empty($feedbacks ?? [])): ?>
  <div class="row mt-4">
    <div class="col-12">
      <div class="card">
        <div class="card-header py-3 px-4">
          <span class="fw-semibold" style="font-size:.92rem;">Feedback Terbaru</span>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
              <thead>
                <tr>
                  <th>Waktu</th>
                  <th>Pengirim</th>
                  <th>Dataset</th>
                  <th>Feedback</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($feedbacks as $fb): ?>
                  <?php
                  $ds = intval($fb['dataset_id'] ?? 0);
                  $msg = (string)($fb['message'] ?? '');
                  ?>
                  <tr>
                    <td class="text-muted" style="font-size:.85rem;"><?php echo htmlspecialchars($fb['created_at']); ?></td>
                    <td><?php echo htmlspecialchars($fb['sender_name'] ?? '-'); ?></td>
                    <td><a href="index.php?route=dataset&action=show&id=<?php echo intval($ds); ?>">#<?php echo htmlspecialchars($ds); ?></a></td>
                    <td style="max-width:300px;"><?php echo nl2br(htmlspecialchars($msg)); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
