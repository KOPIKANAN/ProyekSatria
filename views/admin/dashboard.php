<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
  <div>
    <nav class="breadcrumb" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
      <span class="breadcrumb-item active">Dashboard</span>
    </nav>
    <div class="page-title">Halo, Selamat Datang Admin</div>
    <div class="page-subtitle">Waktu sekarang: <span id="adminClock" class="fw-semibold"></span></div>
  </div>
  <span class="kpi-icon"><i class="bi bi-clock"></i></span>
  <script>
    (function () {
      var el = document.getElementById('adminClock');
      function t() {
        var d = new Date();
        el.textContent = d.toLocaleString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
      }
      t();
      setInterval(t, 1000);
    })();
  </script>
</div>

<?php
// Kartu KPI dirender otomatis dari Dataset::dashboardMetricMetaVisible(), yang berisi
// jenis bawaan + jenis custom yang ditambahkan lewat form dataset. Jadi jenis
// Data Cepat baru langsung tampil di sini tanpa perlu edit file view ini lagi.
$kpiMeta = Dataset::dashboardMetricMetaVisible(); // hanya jenis yang dipilih admin untuk tampil
$kpiItems = [];
foreach ($kpiMeta as $key => $meta) {
    if (!array_key_exists($key, $stats)) continue;
    $kpiItems[] = ['key' => $key, 'label' => $meta['label'], 'icon' => $meta['icon'], 'icon_type' => $meta['icon_type'] ?? 'bootstrap'];
}
// Satu grid dinamis (flexbox, lihat .kpi-grid di style.css) untuk semua
// kartu KPI, apa pun jumlahnya. Tidak perlu dipecah manual per 3 lagi:
// baris terakhir yang tidak penuh otomatis ditengahkan oleh CSS, jadi
// jumlah jenis Data Cepat aktif berapa pun tetap rapi.
?>
<div class="kpi-grid">
  <?php foreach ($kpiItems as $i => $item): ?>
    <?php $delay = ($i % 4) + 1; $accent = ($i % 2 === 1); ?>
    <div class="kpi-card animate-in delay-<?php echo $delay; ?>">
      <div class="card-body">
        <span class="kpi-icon"<?php echo $accent ? ' style="background:linear-gradient(135deg,var(--brand-accent-50),var(--brand-accent-100));color:var(--brand-accent);"' : ''; ?>><?php echo Dataset::metricIconHtml($item); ?></span>
        <div>
          <div class="kpi-label">Total <?php echo htmlspecialchars($item['label']); ?></div>
          <div class="kpi-value"><?php echo dc_val($stats[$item['key']]); ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../dashboard/_year_filter.php'; ?>

<div class="card mt-3 animate-in delay-3">
  <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-3 py-3 px-4">
    <div class="d-flex align-items-center gap-3">
      <span class="stat-icon"><i class="bi bi-folder2-open"></i></span>
      <div>
        <div class="fw-semibold" style="font-size:.95rem;">Kelola Dataset</div>
        <div class="page-subtitle mb-0" style="font-size:.85rem;">Tambah, ubah, atau hapus data per kategori dan tahun</div>
      </div>
    </div>
    <a class="btn btn-accent btn-sm" href="index.php?route=dataset"><i class="bi bi-plus-circle me-1"></i>Kelola Dataset</a>
  </div>
</div>

<?php include __DIR__ . '/../dashboard/_metric_trend.php'; ?>
