<?php
$chartData = [
  'labels' => $labels ?? [],
  'counts' => $counts ?? [],
];
?>
<div class="page-header d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
  <div>
    <nav class="breadcrumb" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
      <span class="breadcrumb-item active">Perbandingan Tahunan</span>
    </nav>
    <div class="page-title"><?php echo htmlspecialchars($label ?? 'Perbandingan Tahunan'); ?></div>
    <div class="page-subtitle"><?php echo htmlspecialchars($description ?? ''); ?></div>
  </div>
  <a href="index.php?route=dashboard" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
  </a>
</div>
<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="card">
      <div class="card-body">
        <div class="kpi-label">Kategori Sumber</div>
        <div class="h5 mb-0"><?php echo htmlspecialchars($category ?? '-'); ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card">
      <div class="card-body">
        <div class="kpi-label">Total Data</div>
        <div class="h5 mb-0"><?php echo intval($total ?? 0); ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card">
      <div class="card-body">
        <div class="kpi-label">Jumlah Tahun Terdata</div>
        <div class="h5 mb-0"><?php echo count($series ?? []); ?></div>
      </div>
    </div>
  </div>
</div>
<div class="card mb-3 chart-card">
  <div class="card-header">Grafik <?php echo htmlspecialchars($label ?? 'Perbandingan Tahunan'); ?></div>
  <div class="card-body" style="height: 380px;">
    <?php if (!empty($chartData['labels'])): ?>
      <canvas id="metricYearChart"></canvas>
    <?php else: ?>
      <div class="d-flex align-items-center justify-content-center text-muted h-100">Belum ada data untuk ditampilkan</div>
    <?php endif; ?>
  </div>
</div>
<div class="card">
  <div class="card-header">Rincian per Tahun</div>
  <div class="card-body table-responsive">
    <table class="table table-striped align-middle mb-0">
      <thead>
        <tr>
          <th>Tahun</th>
          <th>Jumlah</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($series)): ?>
          <?php foreach ($series as $row): ?>
            <tr>
              <td><?php echo htmlspecialchars($row['year']); ?></td>
              <td><?php echo htmlspecialchars($row['count']); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="2" class="text-center text-muted">Tidak ada data tahun yang cocok.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php if (!empty($chartData['labels'])): ?>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('metricYearChart');
    if (!canvas || typeof Chart === 'undefined') return;
    new Chart(canvas, {
      type: 'line',
      data: {
        labels: <?php echo json_encode($chartData['labels']); ?>,
        datasets: [{
          label: <?php echo json_encode($label ?? 'Data'); ?>,
          data: <?php echo json_encode($chartData['counts']); ?>,
          borderColor: '#0d6efd',
          backgroundColor: 'rgba(13, 110, 253, 0.15)',
          tension: 0.2,
          fill: true,
          pointRadius: 4,
          pointHoverRadius: 4,
          borderWidth: 2
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        animation: false,
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              precision: 0
            }
          }
        },
        plugins: {
          legend: {
            display: true,
            position: 'top'
          },
          tooltip: {
            enabled: true
          }
        }
      }
    });
  });
</script>
<?php endif; ?>
