<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
    <span class="breadcrumb-item active">Guide Book</span>
  </nav>
  <div class="page-title">Guide Book</div>
  <div class="page-subtitle">Kelola file PDF buku panduan yang tampil di halaman utama (sebelum login). Upload file baru untuk menggantikan yang lama.</div>
</div>
<a href="index.php?route=dashboard" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Kembali</a>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">File Guide Book Saat Ini</div>
      <div class="card-body">
        <div class="d-flex align-items-center gap-3 mb-3">
          <div style="width:48px;height:48px;border-radius:10px;background:#fee2e2;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="bi bi-file-earmark-pdf-fill" style="font-size:1.5rem;color:#dc2626;"></i>
          </div>
          <div class="overflow-hidden">
            <div class="fw-semibold text-truncate"><?php echo htmlspecialchars($originalName); ?></div>
            <div class="text-muted small">
              <?php if ($fileSize !== null): ?>
                <?php echo number_format($fileSize / (1024 * 1024), 2); ?> MB
              <?php else: ?>
                Ukuran file tidak diketahui
              <?php endif; ?>
            </div>
          </div>
        </div>
        <a href="index.php?route=preview&file=<?php echo urlencode($file); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
          <i class="bi bi-eye me-1"></i>Lihat File Ini
        </a>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Ganti Guide Book</div>
      <div class="card-body">
        <form method="post" action="index.php?route=guidebook" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label">Pilih File PDF Baru <span class="text-danger">*</span></label>
            <input type="file" name="guidebook" class="form-control" accept="application/pdf,.pdf" required>
            <div class="form-text">Hanya file PDF, maksimal <?php echo intval(MAX_UPLOAD_SIZE / (1024 * 1024)); ?>MB. File lama akan digantikan oleh file baru ini di halaman utama.</div>
          </div>
          <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Upload &amp; Ganti</button>
        </form>
      </div>
    </div>
  </div>
</div>
