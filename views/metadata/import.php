<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=metadata">Metadata</a></span>
    <span class="breadcrumb-item active">Import</span>
  </nav>
  <div class="page-title">Import Metadata</div>
  <div class="page-subtitle">Unggah berkas metadata untuk memperbarui dataset secara massal.</div>
</div>
<div class="row justify-content-center">
  <div class="col-md-8">
    <div class="card mb-3">
      <div class="card-header">Download Template Metadata</div>
      <div class="card-body">
        <p class="mb-2">Gunakan template berikut untuk menyusun metadata Anda sebelum diunggah.</p>
        <a class="btn btn-outline-primary" href="index.php?route=preview&file=<?php echo urlencode('assets/templates/metadata_template.csv'); ?>" target="_blank">Download Template Metadata (CSV)</a>
        <div class="mt-3 small text-muted">
          Kolom yang digunakan: title, category, year, agency, researcher, location, description.
        </div>
      </div>
    </div>
    <div class="card">
      <div class="card-header">Upload Metadata</div>
      <div class="card-body">
        <form method="post" action="index.php?route=metadata&action=import" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label">File Metadata (.xlsx/.xls/.csv)</label>
            <input type="file" name="excel" class="form-control" accept=".xlsx,.xls,.csv" required>
            <small class="text-muted">
              - Excel: setiap sheet menjadi kategori; baris pertama sebagai header metadata.<br>
              - CSV: satu file menjadi satu kategori (nama file); baris pertama sebagai header metadata.
            </small>
          </div>
          <div class="d-flex gap-2">
            <button class="btn btn-primary" type="submit">Import</button>
            <a href="index.php?route=metadata" class="btn btn-secondary">Kembali</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
