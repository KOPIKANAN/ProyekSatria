<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dataset">Manajemen Dataset</a></span>
    <span class="breadcrumb-item active">Template Metadata</span>
  </nav>
  <div class="page-title">Template Metadata dan Standar Data</div>
  <div class="page-subtitle">Unduh template dan ikuti standar data sebelum mengunggah dataset.</div>
</div>
<a href="index.php?route=dataset" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
<div class="card">
  <div class="card-body p-4">
    <p>Unduh template metadata untuk pengunggahan dataset.</p>
    <a class="btn btn-outline-primary mb-3" href="index.php?route=preview&file=<?php echo urlencode('assets/templates/metadata_template.csv'); ?>" target="_blank"><i class="bi bi-download me-1"></i>Download Template Metadata (CSV)</a>
    <hr>
    <h6 class="section-title">Informasi Standar Data</h6>
    <ul class="ps-3 mb-0">
      <li>Gunakan format UTF-8.</li>
      <li>Kolom wajib: title, category, year, agency, researcher, location, description.</li>
      <li>Nilai tahun berupa angka empat digit.</li>
    </ul>
  </div>
</div>
