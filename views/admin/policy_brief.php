<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
    <span class="breadcrumb-item active">Kelola Policy Brief</span>
  </nav>
  <div class="page-title">Kelola Policy Brief</div>
  <div class="page-subtitle">Unggah dan kelola dokumen Policy Brief beserta ringkasannya. Halaman pertama PDF otomatis digunakan sebagai gambar sampul.</div>
</div>

<div class="row g-4">
  <!-- Form Input / Edit -->
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header fw-semibold">
        <?php echo $editItem ? 'Edit Policy Brief' : 'Tambah Policy Brief Baru'; ?>
      </div>
      <div class="card-body">
        <form method="POST" action="index.php?route=policy-brief-admin&action=save" enctype="multipart/form-data">
          <input type="hidden" name="id" value="<?php echo (int)($editItem['id'] ?? 0); ?>">

          <div class="mb-3">
            <label class="form-label">Judul Policy Brief <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required
                   value="<?php echo htmlspecialchars($editItem['title'] ?? ''); ?>"
                   placeholder="Contoh: Strategi Hilirisasi Inovasi Daerah Jawa Timur">
          </div>

          <div class="row g-2 mb-3">
            <div class="col-md-7">
              <label class="form-label">Penulis / Tim Penyusun</label>
              <input type="text" name="author" class="form-control"
                     value="<?php echo htmlspecialchars($editItem['author'] ?? ''); ?>"
                     placeholder="Nama peneliti / bidang">
            </div>
            <div class="col-md-5">
              <label class="form-label">Tahun Terbit</label>
              <input type="number" name="year" class="form-control" min="2000" max="2099"
                     value="<?php echo htmlspecialchars($editItem['year'] ?? date('Y')); ?>">
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label">Bidang / Lingkup</label>
              <?php
                $selectedBidang = $editItem['bidang'] ?? '';
                $bidangOptions = ['Litbangjirap', 'Inovasi', 'Sekretariat'];
              ?>
              <select name="bidang" class="form-select">
                <option value="">-- Pilih Lingkup --</option>
                <?php foreach ($bidangOptions as $opt): ?>
                  <option value="<?php echo $opt; ?>" <?php echo strcasecmp($selectedBidang, $opt) === 0 ? 'selected' : ''; ?>>
                    <?php echo $opt; ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kata Kunci</label>
              <input type="text" name="keywords" class="form-control"
                     value="<?php echo htmlspecialchars($editItem['keywords'] ?? ''); ?>"
                     placeholder="Pisahkan dengan koma">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Summary Kebijakan <span class="text-danger">*</span></label>
            <textarea name="summary" class="form-control" rows="4" required
                      placeholder="Tuliskan ringkasan isi policy brief..."><?php echo htmlspecialchars($editItem['summary'] ?? ''); ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">Rekomendasi &amp; Implikasi Kebijakan</label>
            <textarea name="recommendation" class="form-control" rows="3"
                      placeholder="Poin rekomendasi kebijakan (opsional)..."><?php echo htmlspecialchars($editItem['recommendation'] ?? ''); ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">File Dokumen Policy Brief (PDF) <?php echo $editItem ? '' : '<span class="text-danger">*</span>'; ?></label>
            <input type="file" name="pdf_file" class="form-control" accept="application/pdf,.pdf" <?php echo $editItem ? '' : 'required'; ?>>
            <div class="form-text">Halaman ke-1 dari file PDF ini otomatis dijadikan sampul tampilan.</div>
            <?php if (!empty($editItem['original_pdf_name'])): ?>
              <div class="form-text text-success">File aktif: <?php echo htmlspecialchars($editItem['original_pdf_name']); ?></div>
            <?php endif; ?>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save me-1"></i><?php echo $editItem ? 'Simpan Perubahan' : 'Publikasikan'; ?>
            </button>
            <?php if ($editItem): ?>
              <a href="index.php?route=policy-brief-admin" class="btn btn-secondary">Batal Edit</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Tabel Daftar Policy Brief -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header fw-semibold">
        Daftar Policy Brief Terpublikasi
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Sampul</th>
                <th>Judul &amp; Info</th>
                <th>Tahun</th>
                <th class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($items)): ?>
                <tr>
                  <td colspan="4" class="text-center py-4 text-muted">Belum ada Policy Brief yang diunggah.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($items as $row): ?>
                  <tr>
                    <td style="width:65px;">
                      <?php if (!empty($row['pdf_path'])): ?>
                        <canvas class="pb-thumb-canvas border rounded" data-pdf-url="<?php echo htmlspecialchars($row['pdf_path']); ?>" style="width:48px;height:64px;object-fit:cover;display:block;background:#f8fafc;"></canvas>
                      <?php else: ?>
                        <div class="bg-light border rounded d-flex align-items-center justify-content-center" style="width:48px;height:64px;">
                          <i class="bi bi-file-earmark-pdf text-danger"></i>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="fw-semibold"><?php echo htmlspecialchars($row['title']); ?></div>
                      <div class="small text-muted">
                        <?php echo htmlspecialchars($row['author'] ?: '-'); ?>
                        <?php if (!empty($row['bidang'])): ?> • <?php echo htmlspecialchars($row['bidang']); ?><?php endif; ?>
                      </div>
                    </td>
                    <td><?php echo htmlspecialchars($row['year'] ?: '-'); ?></td>
                    <td class="text-end text-nowrap">
                      <a href="index.php?route=policy-brief&action=download&id=<?php echo (int)$row['id']; ?>" class="btn btn-outline-secondary btn-sm" title="Unduh PDF">
                        <i class="bi bi-download"></i>
                      </a>
                      <a href="index.php?route=policy-brief-admin&edit_id=<?php echo (int)$row['id']; ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <form method="POST" action="index.php?route=policy-brief-admin&action=delete" class="d-inline" onsubmit="return confirm('Hapus Policy Brief ini?');">
                        <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof pdfjsLib === 'undefined') return;
  pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

  document.querySelectorAll('.pb-thumb-canvas').forEach(function (canvas) {
    var url = canvas.getAttribute('data-pdf-url');
    if (!url) return;
    pdfjsLib.getDocument(url).promise.then(function (pdf) {
      return pdf.getPage(1);
    }).then(function (page) {
      var viewport = page.getViewport({ scale: 0.4 });
      canvas.height = viewport.height;
      canvas.width = viewport.width;
      return page.render({ canvasContext: canvas.getContext('2d'), viewport: viewport }).promise;
    }).catch(function () {});
  });
});
</script>