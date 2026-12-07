<div class="hero p-4 p-md-5 mb-4 animate-in">
  <div class="hero-content py-3">
    <div class="hero-text">

      <h1 class="display-5 fw-bold mb-3" style="letter-spacing:-.03em;line-height:1.15;">SATRIA<br class="d-md-none"> BRIDA</h1>
      <p class="mb-4" style="font-size:1.05rem;max-width:520px;line-height:1.7;opacity:.9;">
        Sistem Satu Data Riset dan Inovasi BRIDA Jawa Timur untuk integrasi data riset dan inovasi daerah yang mendukung pengambilan kebijakan berbasis data.
      </p>
      <div class="d-flex flex-wrap gap-3">
        <a class="btn btn-accent btn-lg px-4" href="index.php?route=catalog">
          <i class="bi bi-collection me-1"></i>Lihat Katalog Data
        </a>
        <a class="btn btn-lg px-4" href="index.php?route=preview&file=<?php echo urlencode($guidebookFile ?? 'assets/pdf/Guidebook SATRIA BRIDA.pdf'); ?>" target="_blank" style="background:rgba(255,255,255,.12);color:#fff;border:1.5px solid rgba(255,255,255,.25);backdrop-filter:blur(4px);">
          <i class="bi bi-file-earmark-pdf me-1"></i>Guide Book
        </a>
      </div>
    </div>
    <div class="hero-visual d-none d-md-flex">
      <div class="text-center" style="position:relative;">
        <div style="width:200px;height:200px;border-radius:50%;background:linear-gradient(135deg,rgba(255,255,255,.1),rgba(255,255,255,.03));border:1.5px solid rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;position:relative;">
          <i class="bi bi-graph-up-arrow" style="font-size:4rem;color:rgba(255,255,255,.7);"></i>
          <div style="position:absolute;top:-8px;right:-8px;width:60px;height:60px;border-radius:50%;background:var(--brand-accent);display:flex;align-items:center;justify-content:center;box-shadow:0 4px 20px rgba(255,111,30,.4);">
            <i class="bi bi-lightbulb" style="font-size:1.4rem;color:#fff;"></i>
          </div>
          <div style="position:absolute;bottom:-5px;left:-12px;width:52px;height:52px;border-radius:50%;background:rgba(255,255,255,.15);display:flex;align-items:center;justify-content:center;border:1.5px solid rgba(255,255,255,.2);">
            <i class="bi bi-database" style="font-size:1.2rem;color:rgba(255,255,255,.8);"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<h5 class="section-title mb-3 animate-in">Statistik Cepat</h5>
<?php
// Kartu KPI dirender otomatis dari Dataset::dashboardMetricMetaVisible(), sama seperti
// views/dashboard/public_dashboard.php dan views/admin/dashboard.php. Sebelumnya halaman
// ini hardcode 6 kartu tetap (dan malah kelewatan jenis 'kebijakan'), sehingga jumlah
// kartu di Home tidak pernah ikut berubah walau admin ubah pengaturan Kelola Data Cepat,
// beda dengan halaman Dashboard yang sudah dinamis. Ini yang menyebabkan dashboard
// terlihat tidak sinkron antara halaman Home dan halaman Dashboard.
$kpiMeta = Dataset::dashboardMetricMetaVisible();
$kpiItems = [];
foreach ($kpiMeta as $key => $meta) {
    if (!array_key_exists($key, $stats)) continue;
    $kpiItems[] = ['key' => $key, 'label' => $meta['label'], 'icon' => $meta['icon'], 'icon_type' => $meta['icon_type'] ?? 'bootstrap'];
}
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
      <span class="stat-icon"><i class="bi bi-graph-up-arrow"></i></span>
      <span class="kpi-label mb-0 fw-semibold" style="font-size:.92rem;">Lihat rekap statistik riset dan inovasi selengkapnya</span>
    </div>
    <a class="btn btn-accent btn-sm" href="index.php?route=dashboard"><i class="bi bi-arrow-right me-1"></i>Dashboard Statistik</a>
  </div>
</div>

<?php include __DIR__ . '/../dashboard/_metric_trend.php'; ?>