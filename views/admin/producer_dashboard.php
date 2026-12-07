<div class="page-header mb-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
  <div>
    <nav class="breadcrumb" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    </nav>
    <div class="page-title">Halo, Selamat Datang <?php echo htmlspecialchars($userName); ?></div>
    <div class="page-subtitle">Waktu sekarang: <span id="producerClock" class="fw-semibold"></span></div>
  </div>
  <span class="kpi-icon"><i class="bi bi-clock-history"></i></span>
  <script>
    (function () {
      var el = document.getElementById('producerClock');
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
  <div class="card-body py-3 px-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <div class="h5 mb-0 fw-bold" style="font-size:1rem;">Aksi Cepat</div>
      <div class="text-muted small">Halo, <?php echo htmlspecialchars($userName); ?></div>
    </div>
    <div class="row g-3">
      <div class="col-md-3"><a class="btn btn-accent w-100" href="index.php?route=dataset&action=create"><i class="bi bi-upload me-1"></i> Upload Dataset</a></div>
      <div class="col-md-3"><a class="btn btn-warning w-100" href="index.php?route=revisions"><i class="bi bi-arrow-repeat me-1"></i> Lihat Revisi</a></div>
      <div class="col-md-3"><a class="btn btn-primary w-100" href="index.php?route=feedbacks"><i class="bi bi-chat-left-text me-1"></i> Lihat Feedback</a></div>
      <div class="col-md-3"><a class="btn btn-outline-secondary w-100" href="index.php?route=dataset"><i class="bi bi-collection me-1"></i> Dataset Saya</a></div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../dashboard/_metric_trend.php'; ?>

<div class="row mt-4">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header py-3 px-4">
        <span class="fw-semibold" style="font-size:.92rem;">Dataset Terbaru Saya</span>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead>
              <tr>
                <th>Judul Dataset</th>
                <th>Kategori</th>
                <th>Tahun</th>
                <th>Status</th>
                <th>Tanggal Upload</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($latest as $d): ?>
                <tr>
                  <td><?php echo htmlspecialchars($d['title']); ?></td>
                  <td><?php echo htmlspecialchars($d['category']); ?></td>
                  <td><?php echo htmlspecialchars($d['year']); ?></td>
                  <td>
                    <?php
                      $st = strtolower(trim((string)($d['status'] ?? 'pending')));
                      $stLabel = 'Pending';
                      $stClass = 'bg-secondary';
                      if (in_array($st, ['approved', 'published'], true)) { $stLabel = 'Disetujui'; $stClass = 'bg-success'; }
                      elseif (in_array($st, ['revised', 'waiting_for_revision'], true)) { $stLabel = 'Revisi'; $stClass = 'bg-warning text-dark'; }
                      elseif (in_array($st, ['waiting_for_verification'], true)) { $stLabel = 'Menunggu Verifikasi'; $stClass = 'bg-info text-dark'; }
                    ?>
                    <span class="badge <?php echo $stClass; ?>"><?php echo $stLabel; ?></span>
                  </td>
                  <td class="text-muted" style="font-size:.85rem;"><?php echo htmlspecialchars($d['created_at'] ?? '-'); ?></td>
                  <td>
                    <a class="btn btn-sm btn-outline-primary" href="index.php?route=dataset&action=edit&id=<?php echo $d['id']; ?>">Edit</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php if (empty($latest)): ?>
            <div class="alert alert-info m-3">Belum ada dataset.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header py-3 px-4">
        <span class="fw-semibold" style="font-size:.92rem;">Notifikasi Sistem</span>
      </div>
      <div class="card-body">
        <ul class="mb-0" style="font-size:.88rem;">
          <?php foreach ($latest as $d): ?>
            <?php
              $st = strtolower(trim((string)($d['status'] ?? 'pending')));
              $title = htmlspecialchars($d['title']);
            ?>
            <?php if ($st === 'approved' || $st === 'published'): ?>
              <li class="mb-1"><i class="bi bi-check-circle-fill text-success me-1"></i>Dataset "<?php echo $title; ?>" disetujui</li>
            <?php elseif (in_array($st, ['revised', 'waiting_for_revision'], true)): ?>
              <li class="mb-1"><i class="bi bi-pencil-square text-warning me-1"></i>Dataset "<?php echo $title; ?>" perlu revisi</li>
            <?php elseif (in_array($st, ['waiting_for_verification', 'pending'], true)): ?>
              <li class="mb-1"><i class="bi bi-hourglass-split text-info me-1"></i>Dataset "<?php echo $title; ?>" menunggu persetujuan</li>
            <?php else: ?>
              <li class="mb-1"><i class="bi bi-info-circle text-secondary me-1"></i>Dataset "<?php echo $title; ?>" status: <?php echo htmlspecialchars($d['status']); ?></li>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php if (empty($latest)): ?>
            <li class="text-muted">Tidak ada notifikasi.</li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
    <div class="card">
      <div class="card-header py-3 px-4">
        <span class="fw-semibold" style="font-size:.92rem;">Profil Singkat</span>
      </div>
      <div class="card-body" style="font-size:.88rem;">
        <div class="mb-1"><span class="text-muted">Nama Bidang:</span> <span class="fw-semibold"><?php echo htmlspecialchars($userName); ?></span></div>
        <div class="mb-1"><span class="text-muted">Jumlah Dataset:</span> <span class="fw-semibold"><?php echo $stats['total_my']; ?></span></div>
        <div><span class="text-muted">Upload Terakhir:</span> <span class="fw-semibold"><?php echo htmlspecialchars($latest[0]['created_at'] ?? '-'); ?></span></div>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($notifications)): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swal === 'undefined') return;
    const items = <?php echo json_encode(array_map(function ($n) {
      return ['title' => $n['title'], 'status' => $n['status']];
    }, $notifications)); ?>;
    items.slice(0, 3).forEach(function (n, idx) {
      const isApproved = n.status === 'approved' || n.status === 'published';
      const isRevision = n.status === 'revised' || n.status === 'waiting_for_revision';
      setTimeout(function () {
        Swal.mixin({
          toast: true,
          position: 'top-end',
          showConfirmButton: false,
          timer: 4000,
          timerProgressBar: true
        }).fire({
          icon: isApproved ? 'success' : 'warning',
          title: (isApproved ? 'Disetujui: ' : (isRevision ? 'Perlu Revisi: ' : 'Update: ')) + n.title
        });
      }, idx * 600);
    });
  });
</script>
<?php endif; ?>