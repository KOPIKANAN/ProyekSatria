<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
    <span class="breadcrumb-item active">Integrasi API</span>
  </nav>
  <div class="page-title">API Integrasi Data</div>
  <div class="page-subtitle">Endpoint yang tersedia untuk konsumsi data oleh sistem eksternal.</div>
</div>
<div class="row g-3">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><i class="bi bi-plug me-2"></i>Endpoint Internal</div>
      <div class="card-body">
        <ul class="mb-0">
          <li><strong>Dataset</strong>: <code><?php echo htmlspecialchars(APP_BASE); ?>/index.php?route=api/datasets</code></li>
          <li><strong>Inovasi</strong>: <code><?php echo htmlspecialchars(APP_BASE); ?>/index.php?route=api/inovasi</code></li>
          <li><strong>Peneliti</strong>: <code><?php echo htmlspecialchars(APP_BASE); ?>/index.php?route=api/peneliti</code></li>
        </ul>
        <div class="mt-2">
          <small class="text-muted">Semua endpoint mengembalikan JSON.</small>
        </div>
      </div>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card">
      <div class="card-header"><i class="bi bi-diagram-3 me-2"></i>Integrasi Eksternal</div>
      <div class="card-body">
        <ul class="mb-0">
          <li><strong>Website BRIDA Jawa Timur</strong>: Konsumsi endpoint internal di atas</li>
          <li><strong>SATA JATIM</strong>: Konsumsi endpoint internal di atas</li>
          <li><strong>E-Walidata</strong>: Konsumsi endpoint internal di atas</li>
        </ul>
        <div class="mt-2">
          <small class="text-muted">Dokumentasi detail dapat ditambahkan sesuai kebutuhan integrasi.</small>
        </div>
      </div>
    </div>
  </div>
</div>
