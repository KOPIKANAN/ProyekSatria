<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
  <div>
    <nav class="breadcrumb" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=home">Beranda</a></span>
      <span class="breadcrumb-item active">Dashboard</span>
    </nav>
    <div class="page-title">Dashboard Statistik</div>
    <div class="page-subtitle">Ringkasan data riset dan inovasi daerah Provinsi Jawa Timur.</div>
  </div>
</div>

<?php
// Kartu KPI dirender otomatis dari Dataset::dashboardMetricMetaVisible(), yang berisi
// jenis bawaan + jenis custom yang ditambahkan lewat form dataset. Jadi jenis
// Data Cepat baru langsung tampil di sini tanpa perlu edit file view ini lagi.
// Hanya jenis yang ada nilainya (bukan null) yang ditampilkan.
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

<?php include __DIR__ . '/_year_filter.php'; ?>
<?php include __DIR__ . '/_metric_trend.php'; ?>
