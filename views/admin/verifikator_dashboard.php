<div class="page-header mb-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
  <div>
    <nav class="breadcrumb" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    </nav>
    <div class="page-title">Halo, <?php echo htmlspecialchars($userName ?? 'Verifikator'); ?></div>
    <div class="page-subtitle">Waktu sekarang: <span id="verifikatorClock" class="fw-semibold"></span></div>
  </div>
  <span class="kpi-icon"><i class="bi bi-check-circle"></i></span>
  <script>
    (function () {
      var el = document.getElementById('verifikatorClock');
      function t() {
        var d = new Date();
        el.textContent = d.toLocaleString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
      }
      t();
      setInterval(t, 1000);
    })();
  </script>
</div>

<div class="kpi-grid mt-3">
  <div class="kpi-card animate-in delay-1">
    <div class="card-body">
      <span class="kpi-icon"><i class="bi bi-file-earmark-bar-graph"></i></span>
      <div>
        <div class="kpi-label">Total Riset</div>
        <div class="kpi-value"><?php echo dc_val($stats['riset']); ?></div>
      </div>
    </div>
  </div>
  <div class="kpi-card animate-in delay-2">
    <div class="card-body">
      <span class="kpi-icon" style="background:linear-gradient(135deg,var(--brand-accent-50),var(--brand-accent-100));color:var(--brand-accent);"><i class="bi bi-lightbulb"></i></span>
      <div>
        <div class="kpi-label">Total Inovasi</div>
        <div class="kpi-value"><?php echo dc_val($stats['inovasi']); ?></div>
      </div>
    </div>
  </div>
  <div class="kpi-card animate-in delay-3">
    <div class="card-body">
      <span class="kpi-icon"><i class="bi bi-person-badge"></i></span>
      <div>
        <div class="kpi-label">Total Peneliti</div>
        <div class="kpi-value"><?php echo dc_val($stats['peneliti']); ?></div>
      </div>
    </div>
  </div>
</div>
<div class="kpi-grid mt-3">
  <div class="kpi-card animate-in delay-2">
    <div class="card-body">
      <span class="kpi-icon"><i class="bi bi-journal-text"></i></span>
      <div>
        <div class="kpi-label">Total Publikasi</div>
        <div class="kpi-value"><?php echo dc_val($stats['publikasi']); ?></div>
      </div>
    </div>
  </div>
  <div class="kpi-card animate-in delay-3">
    <div class="card-body">
      <span class="kpi-icon" style="background:linear-gradient(135deg,var(--brand-accent-50),var(--brand-accent-100));color:var(--brand-accent);"><i class="bi bi-shield-lock"></i></span>
      <div>
        <div class="kpi-label">Total HKI</div>
        <div class="kpi-value"><?php echo dc_val($stats['hki']); ?></div>
      </div>
    </div>
  </div>
  <div class="kpi-card animate-in delay-4">
    <div class="card-body">
      <span class="kpi-icon"><i class="bi bi-cpu"></i></span>
      <div>
        <div class="kpi-label">Total Perangkat Lunak</div>
        <div class="kpi-value"><?php echo dc_val($stats['perangkat_lunak']); ?></div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../dashboard/_year_filter.php'; ?>

<div class="card mt-3 animate-in delay-3">
  <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3 py-3 px-4">
    <div class="d-flex align-items-center gap-3">
      <span class="stat-icon"><i class="bi bi-clipboard-check"></i></span>
      <div>
        <div class="fw-semibold" style="font-size:.95rem;">Verifikasi Dataset</div>
        <div class="page-subtitle mb-0" style="font-size:.85rem;">Periksa dan verifikasi dataset yang diunggah produsen data</div>
      </div>
    </div>
    <a class="btn btn-accent btn-sm" href="index.php?route=approvals"><i class="bi bi-clipboard-check me-1"></i>Verifikasi Dataset</a>
  </div>
</div>
<div class="alert alert-info mt-3" style="border-radius:var(--radius-md);">
  <i class="bi bi-info-circle me-2"></i>
  <strong>Tugas Anda:</strong> Periksa dan verifikasi dataset yang telah diunggah oleh produsen data. Klik tombol "Verifikasi Dataset" untuk melihat daftar dataset yang perlu diverifikasi.
</div>

<?php include __DIR__ . '/../dashboard/_metric_trend.php'; ?>