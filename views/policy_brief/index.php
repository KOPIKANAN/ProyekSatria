<style>
  .pb-list-scroll {
    max-height: 620px;
    overflow-y: auto;
  }
  .pb-list-item {
    display: block;
    padding: 12px 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    margin-bottom: 10px;
    text-decoration: none;
    color: #1e293b;
    background: #fff;
    transition: all .18s ease;
  }
  .pb-list-item:hover {
    border-color: var(--brand-primary, #0a2540);
    background: #f8fafc;
    color: #0a2540;
  }
  .pb-list-item.active {
    background: #0a2540;
    border-color: #0a2540;
    color: #fff;
  }
  .pb-list-item.active .text-muted {
    color: rgba(255, 255, 255, 0.75) !important;
  }
  .pb-cover-box {
    position: relative;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    min-height: 460px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 10px;
  }
  .pb-cover-box img,
  .pb-cover-box canvas {
    width: 100%;
    height: auto;
    max-height: 540px;
    object-fit: contain;
    display: block;
    border-radius: 6px;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
    background: #fff;
  }
  .pb-download-fab {
    position: absolute;
    right: 16px;
    bottom: 16px;
    box-shadow: 0 6px 18px rgba(10, 37, 64, 0.25);
    border-radius: 10px;
    padding: 10px 16px;
    font-weight: 600;
    z-index: 5;
  }
</style>

<div class="page-header mb-4">
  <div class="page-title">Policy Brief</div>
  <div class="page-subtitle">Ringkasan kebijakan berbasis riset dan inovasi daerah BRIDA Provinsi Jawa Timur.</div>
</div>

<?php if (empty($items)): ?>
  <div class="card">
    <div class="card-body text-center py-5 text-muted">
      <i class="bi bi-journal-text fs-1 d-block mb-2"></i>
      Belum ada dokumen Policy Brief yang dipublikasikan.
    </div>
  </div>
<?php else: ?>
  <div class="row g-4 align-items-stretch">
    <!-- KOLOM 1 (KIRI): LIST POLICY BRIEF -->
    <div class="col-lg-3">
      <div class="card h-100">
        <div class="card-header fw-semibold">
          <i class="bi bi-list-ul me-1"></i>Daftar Policy Brief
        </div>
        <div class="card-body p-3 pb-list-scroll">
          <?php foreach ($items as $item): ?>
            <?php $isActive = ($selected && (int)$selected['id'] === (int)$item['id']); ?>
            <a href="index.php?route=policy-brief&id=<?php echo (int)$item['id']; ?>"
               class="pb-list-item<?php echo $isActive ? ' active' : ''; ?>">
              <div class="fw-semibold small mb-1" style="line-height:1.4;">
                <?php echo htmlspecialchars($item['title']); ?>
              </div>
              <div class="text-muted" style="font-size:.75rem;">
                <?php if (!empty($item['year'])): ?>
                  <span><i class="bi bi-calendar3 me-1"></i><?php echo htmlspecialchars($item['year']); ?></span>
                <?php endif; ?>
                <?php if (!empty($item['bidang'])): ?>
                  <span class="ms-2">• <?php echo htmlspecialchars($item['bidang']); ?></span>
                <?php endif; ?>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- KOLOM 2 (TENGAH): PREVIEW SAMPUL (HALAMAN 1 PDF) + TOMBOL DOWNLOAD -->
    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header fw-semibold">
          <i class="bi bi-file-earmark-richtext me-1"></i>Preview Sampul
        </div>
        <div class="card-body d-flex flex-column">
          <div class="pb-cover-box flex-grow-1">
            <?php if (!empty($selected['cover_path']) && is_file(__DIR__ . '/../../' . $selected['cover_path'])): ?>
              <img src="<?php echo htmlspecialchars($selected['cover_path']); ?>" alt="Sampul <?php echo htmlspecialchars($selected['title']); ?>">
            <?php elseif (!empty($selected['pdf_path']) && is_file(__DIR__ . '/../../' . $selected['pdf_path'])): ?>
              <div id="pdfCoverLoading" class="text-center text-muted small py-5">
                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                <div>Memuat sampul halaman 1...</div>
              </div>
              <canvas id="pdfCoverCanvas" class="d-none" data-pdf-url="<?php echo htmlspecialchars($selected['pdf_path']); ?>"></canvas>
            <?php else: ?>
              <div class="text-center p-4 text-muted">
                <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size:4rem;"></i>
                <div class="fw-semibold mt-2 text-dark"><?php echo htmlspecialchars($selected['title']); ?></div>
                <div class="small mt-1">Dokumen PDF tidak ditemukan</div>
              </div>
            <?php endif; ?>

            <!-- Tombol Download di pojok kanan bawah kotak sampul -->
            <a href="index.php?route=policy-brief&action=download&id=<?php echo (int)$selected['id']; ?>"
               class="btn btn-primary pb-download-fab" title="Unduh Dokumen PDF Policy Brief">
              <i class="bi bi-download me-1"></i>Unduh PDF
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- KOLOM 3 (KANAN): KOTAK SUMMARY & DETAIL KEBIJAKAN -->
    <div class="col-lg-5 d-flex flex-column gap-3">
      <div class="card">
        <div class="card-header fw-semibold">
          <i class="bi bi-card-text me-1"></i>Summary Kebijakan
        </div>
        <div class="card-body">
          <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($selected['title']); ?></h5>
          <p class="mb-0 text-secondary" style="line-height:1.7; white-space:pre-line;">
            <?php echo htmlspecialchars($selected['summary']); ?>
          </p>
        </div>
      </div>

      <div class="card">
        <div class="card-header fw-semibold">
          <i class="bi bi-lightbulb me-1"></i>Rekomendasi &amp; Implikasi Kebijakan
        </div>
        <div class="card-body">
          <?php if (!empty($selected['recommendation'])): ?>
            <p class="mb-0 text-secondary" style="line-height:1.65; white-space:pre-line;">
              <?php echo htmlspecialchars($selected['recommendation']); ?>
            </p>
          <?php else: ?>
            <span class="text-muted small">Tidak ada catatan rekomendasi tambahan.</span>
          <?php endif; ?>
        </div>
      </div>

      <div class="card">
        <div class="card-header fw-semibold">
          <i class="bi bi-info-circle me-1"></i>Informasi Dokumen
        </div>
        <div class="card-body">
          <div class="row g-2 small">
            <div class="col-sm-6">
              <div class="text-muted">Penulis / Tim Penyusun</div>
              <div class="fw-semibold"><?php echo htmlspecialchars($selected['author'] ?: 'Tim Riset BRIDA Jatim'); ?></div>
            </div>
            <div class="col-sm-6">
              <div class="text-muted">Tahun Terbit</div>
              <div class="fw-semibold"><?php echo htmlspecialchars($selected['year'] ?: '-'); ?></div>
            </div>
            <div class="col-sm-6 mt-2">
              <div class="text-muted">Bidang / Lingkup</div>
              <div class="fw-semibold"><?php echo htmlspecialchars($selected['bidang'] ?: '-'); ?></div>
            </div>
            <div class="col-sm-6 mt-2">
              <div class="text-muted">Kata Kunci</div>
              <div class="fw-semibold"><?php echo htmlspecialchars($selected['keywords'] ?: '-'); ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var canvas = document.getElementById('pdfCoverCanvas');
  var loader = document.getElementById('pdfCoverLoading');
  if (!canvas || typeof pdfjsLib === 'undefined') return;

  pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  var pdfUrl = canvas.getAttribute('data-pdf-url');

  pdfjsLib.getDocument(pdfUrl).promise.then(function (pdf) {
    return pdf.getPage(1); // Ambil halaman pertama saja sebagai cover
  }).then(function (page) {
    var viewport = page.getViewport({ scale: 1.5 });
    var context = canvas.getContext('2d');
    canvas.height = viewport.height;
    canvas.width = viewport.width;

    return page.render({
      canvasContext: context,
      viewport: viewport
    }).promise;
  }).then(function () {
    if (loader) loader.classList.add('d-none');
    canvas.classList.remove('d-none');
  }).catch(function () {
    if (loader) {
      loader.innerHTML = '<i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size:3.5rem;"></i><div class="mt-2">Pratinjau sampul tidak tersedia</div>';
    }
  });
});
</script>