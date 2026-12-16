<style>
  .pb-list-scroll {
    max-height: 540px;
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
  .pb-filter-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }
  .pb-filter-btn {
    font-size: 0.74rem;
    font-weight: 500;
    padding: 4px 10px;
    border-radius: 20px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .pb-filter-btn:hover {
    border-color: #0a2540;
    color: #0a2540;
  }
  .pb-filter-btn.active {
    background: #0a2540;
    border-color: #0a2540;
    color: #fff;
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
    cursor: zoom-in;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .pb-cover-box img:hover,
  .pb-cover-box canvas:hover {
    transform: scale(1.015);
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.16);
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
  /* Custom PDF Viewer dengan Sidebar Halaman */
  .pb-pdf-viewer {
    display: flex;
    height: 82vh;
    background: #e2e8f0;
  }
  .pb-pdf-thumbs {
    width: 175px;
    flex-shrink: 0;
    background: #1e293b;
    overflow-y: auto;
    padding: 14px 12px;
    display: flex;
    flex-direction: column;
    gap: 14px;
    border-right: 1px solid #334155;
  }
  .pb-thumb-item {
    cursor: pointer;
    text-align: center;
    padding: 6px;
    border-radius: 8px;
    border: 2px solid transparent;
    transition: all 0.15s ease;
  }
  .pb-thumb-item:hover {
    background: rgba(255, 255, 255, 0.08);
  }
  .pb-thumb-item.active {
    border-color: #38bdf8;
    background: rgba(56, 189, 248, 0.15);
  }
  .pb-thumb-item canvas {
    width: 100%;
    height: auto;
    display: block;
    border-radius: 4px;
    background: #fff;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
  }
  .pb-thumb-label {
    color: #cbd5e1;
    font-size: 0.75rem;
    margin-top: 6px;
    font-weight: 500;
  }
  .pb-thumb-item.active .pb-thumb-label {
    color: #fff;
    font-weight: 600;
  }
  .pb-pdf-pages {
    flex-grow: 1;
    overflow-y: auto;
    padding: 24px 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    scroll-behavior: smooth;
  }
  .pb-pdf-pages canvas {
    max-width: 100%;
    height: auto !important;
    background: #fff;
    border-radius: 4px;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.18);
  }
  @media (max-width: 768px) {
    .pb-pdf-thumbs {
      width: 110px;
      padding: 10px 8px;
    }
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
    <!-- KOLOM 1 (KIRI): LIST POLICY BRIEF + PENCARIAN & FILTER BIDANG -->
    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header fw-semibold">
          <i class="bi bi-list-ul me-1"></i>Daftar Policy Brief
        </div>
        <div class="card-body p-3 d-flex flex-column">
          <!-- Kotak Pencarian Judul -->
          <div class="input-group input-group-sm mb-2">
            <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
            <input type="text" id="pbSearchInput" class="form-control border-start-0 ps-0"
                   placeholder="Cari judul policy brief..." autocomplete="off">
            <button type="button" id="pbClearSearch" class="btn btn-outline-secondary d-none" title="Hapus pencarian">
              <i class="bi bi-x"></i>
            </button>
          </div>

          <!-- Filter Per Bidang (3 Bidang + Semua) -->
          <div class="pb-filter-pills mb-3" id="pbBidangFilter">
            <button type="button" class="pb-filter-btn active" data-bidang="">Semua</button>
            <button type="button" class="pb-filter-btn" data-bidang="litbangjirap">Litbangjirap</button>
            <button type="button" class="pb-filter-btn" data-bidang="inovasi">Inovasi</button>
            <button type="button" class="pb-filter-btn" data-bidang="sekretariat">Sekretariat</button>
          </div>

          <!-- Daftar Item Policy Brief -->
          <div class="pb-list-scroll flex-grow-1" id="pbListContainer">
            <?php foreach ($items as $item): ?>
              <?php
                $isActive = ($selected && (int)$selected['id'] === (int)$item['id']);
                $itemTitleLower = strtolower(trim((string)($item['title'] ?? '')));
                $itemBidangLower = strtolower(trim((string)($item['bidang'] ?? '')));
              ?>
              <a href="index.php?route=policy-brief&id=<?php echo (int)$item['id']; ?>"
                 class="pb-list-item<?php echo $isActive ? ' active' : ''; ?>"
                 data-title="<?php echo htmlspecialchars($itemTitleLower); ?>"
                 data-bidang="<?php echo htmlspecialchars($itemBidangLower); ?>">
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

            <div id="pbEmptyFilterMsg" class="text-center text-muted small py-4 d-none">
              <i class="bi bi-inbox fs-4 d-block mb-1"></i>
              Tidak ada Policy Brief yang sesuai.
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- KOLOM 2 (TENGAH): PREVIEW SAMPUL (HALAMAN 1 PDF) + TOMBOL DOWNLOAD -->
    <div class="col-lg-4">
      <div class="card h-100">
        <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
          <span><i class="bi bi-file-earmark-richtext me-1"></i>Preview Sampul</span>
          <span class="badge bg-light text-secondary fw-normal border" style="font-size:.72rem;">
            <i class="bi bi-zoom-in me-1"></i>Klik sampul untuk baca
          </span>
        </div>
        <div class="card-body d-flex flex-column">
          <div class="pb-cover-box flex-grow-1">
            <?php if (!empty($selected['cover_path']) && is_file(__DIR__ . '/../../' . $selected['cover_path'])): ?>
              <img src="<?php echo htmlspecialchars($selected['cover_path']); ?>"
                   alt="Sampul <?php echo htmlspecialchars($selected['title']); ?>"
                   role="button" data-bs-toggle="modal" data-bs-target="#pbPreviewModal"
                   title="Klik untuk memperbesar / membaca dokumen">
            <?php elseif (!empty($selected['pdf_path']) && is_file(__DIR__ . '/../../' . $selected['pdf_path'])): ?>
              <div id="pdfCoverLoading" class="text-center text-muted small py-5">
                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                <div>Memuat sampul halaman 1...</div>
              </div>
              <canvas id="pdfCoverCanvas" class="d-none"
                      data-pdf-url="<?php echo htmlspecialchars($selected['pdf_path']); ?>"
                      role="button" data-bs-toggle="modal" data-bs-target="#pbPreviewModal"
                      title="Klik untuk membaca dokumen PDF"></canvas>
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
    <div class="col-lg-4 d-flex flex-column gap-4">
      <div class="card">
        <div class="card-header fw-semibold py-3">
          <i class="bi bi-card-text me-1"></i>Summary Kebijakan
        </div>
        <div class="card-body p-4">
          <h5 class="fw-bold mb-3"><?php echo htmlspecialchars(trim($selected['title'])); ?></h5>
          <div class="text-secondary" style="line-height:1.65; white-space:pre-line;"><?php echo htmlspecialchars(trim($selected['summary'])); ?></div>
        </div>
      </div>

      <div class="card">
        <div class="card-header fw-semibold py-3">
          <i class="bi bi-lightbulb me-1"></i>Rekomendasi &amp; Implikasi Kebijakan
        </div>
        <div class="card-body p-4">
          <?php if (!empty(trim((string)$selected['recommendation']))): ?>
            <div class="text-secondary" style="line-height:1.65; white-space:pre-line;"><?php echo htmlspecialchars(trim($selected['recommendation'])); ?></div>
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

  <!-- MODAL PREVIEW POP-UP DOKUMEN POLICY BRIEF -->
  <div class="modal fade" id="pbPreviewModal" tabindex="-1" aria-labelledby="pbPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
        <div class="modal-header bg-light">
          <h5 class="modal-title fw-bold fs-6" id="pbPreviewModalLabel">
            <i class="bi bi-file-earmark-pdf text-danger me-2"></i><?php echo htmlspecialchars(trim($selected['title'])); ?>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body p-0">
          <?php if (!empty($selected['pdf_path']) && is_file(__DIR__ . '/../../' . $selected['pdf_path'])): ?>
            <div class="pb-pdf-viewer" id="pbCustomPdfViewer" data-pdf-url="<?php echo htmlspecialchars($selected['pdf_path']); ?>">
              <!-- Sidebar Kiri: Daftar Thumbnail Halaman -->
              <div class="pb-pdf-thumbs" id="pbPdfThumbs"></div>
              <!-- Area Kanan: Konten Halaman PDF -->
              <div class="pb-pdf-pages" id="pbPdfPages">
                <div id="pbModalPdfLoading" class="text-center text-muted my-auto py-5">
                  <div class="spinner-border text-primary mb-2" role="status"></div>
                  <div class="fw-semibold">Memuat halaman dokumen...</div>
                </div>
              </div>
            </div>
          <?php elseif (!empty($selected['cover_path']) && is_file(__DIR__ . '/../../' . $selected['cover_path'])): ?>
            <div class="d-flex align-items-center justify-content-center bg-dark p-3" style="height: 82vh;">
              <img src="<?php echo htmlspecialchars($selected['cover_path']); ?>" class="img-fluid rounded" style="max-height: 100%;" alt="Sampul">
            </div>
          <?php else: ?>
            <div class="d-flex align-items-center justify-content-center bg-dark text-white" style="height: 82vh;">
              Dokumen tidak tersedia untuk pratinjau.
            </div>
          <?php endif; ?>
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
  if (canvas && typeof pdfjsLib !== 'undefined') {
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
  }

  // Fitur Pencarian Judul & Filter Bidang pada Daftar Policy Brief
  var searchInput = document.getElementById('pbSearchInput');
  var clearBtn = document.getElementById('pbClearSearch');
  var filterBtns = document.querySelectorAll('#pbBidangFilter .pb-filter-btn');
  var listItems = document.querySelectorAll('#pbListContainer .pb-list-item');
  var emptyMsg = document.getElementById('pbEmptyFilterMsg');
  var selectedBidang = '';

  function applyPbFilter() {
    var keyword = searchInput ? searchInput.value.toLowerCase().trim() : '';
    if (clearBtn) {
      clearBtn.classList.toggle('d-none', keyword === '');
    }

    var visibleCount = 0;
    listItems.forEach(function (item) {
      var title = item.getAttribute('data-title') || '';
      var bidang = item.getAttribute('data-bidang') || '';

      var matchTitle = (keyword === '' || title.indexOf(keyword) !== -1);
      var matchBidang = (selectedBidang === '' || bidang === selectedBidang);

      if (matchTitle && matchBidang) {
        item.classList.remove('d-none');
        visibleCount++;
      } else {
        item.classList.add('d-none');
      }
    });

    if (emptyMsg) {
      emptyMsg.classList.toggle('d-none', visibleCount > 0);
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', applyPbFilter);
  }
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      searchInput.value = '';
      applyPbFilter();
      searchInput.focus();
    });
  }
  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      filterBtns.forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      selectedBidang = (btn.getAttribute('data-bidang') || '').toLowerCase();
      applyPbFilter();
    });
  });

  // Render Custom PDF Viewer dengan Sidebar Halaman di dalam Modal Pop-up
  var previewModal = document.getElementById('pbPreviewModal');
  var modalRendered = false;
  if (previewModal && typeof pdfjsLib !== 'undefined') {
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    previewModal.addEventListener('shown.bs.modal', function () {
      if (modalRendered) return;
      var viewer = document.getElementById('pbCustomPdfViewer');
      if (!viewer) return;
      modalRendered = true;

      var modalPdfUrl = viewer.getAttribute('data-pdf-url');
      var thumbsContainer = document.getElementById('pbPdfThumbs');
      var pagesContainer = document.getElementById('pbPdfPages');
      var modalLoader = document.getElementById('pbModalPdfLoading');

      pdfjsLib.getDocument(modalPdfUrl).promise.then(function (pdf) {
        if (modalLoader) modalLoader.remove();

        for (var pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
          (function (num) {
            var thumbItem = document.createElement('div');
            thumbItem.className = 'pb-thumb-item' + (num === 1 ? ' active' : '');
            thumbItem.setAttribute('data-page', num);

            var thumbCanvas = document.createElement('canvas');
            var thumbLabel = document.createElement('div');
            thumbLabel.className = 'pb-thumb-label';
            thumbLabel.textContent = num;
            thumbItem.appendChild(thumbCanvas);
            thumbItem.appendChild(thumbLabel);
            thumbsContainer.appendChild(thumbItem);

            var mainCanvas = document.createElement('canvas');
            mainCanvas.id = 'pb-page-' + num;
            pagesContainer.appendChild(mainCanvas);

            thumbItem.addEventListener('click', function () {
              document.querySelectorAll('.pb-thumb-item').forEach(function (el) {
                el.classList.remove('active');
              });
              thumbItem.classList.add('active');
              mainCanvas.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });

            pdf.getPage(num).then(function (page) {
              var thumbVp = page.getViewport({ scale: 0.35 });
              thumbCanvas.width = thumbVp.width;
              thumbCanvas.height = thumbVp.height;
              page.render({ canvasContext: thumbCanvas.getContext('2d'), viewport: thumbVp });

              var mainVp = page.getViewport({ scale: 1.5 });
              mainCanvas.width = mainVp.width;
              mainCanvas.height = mainVp.height;
              page.render({ canvasContext: mainCanvas.getContext('2d'), viewport: mainVp });
            });
          })(pageNum);
        }

        pagesContainer.addEventListener('scroll', function () {
          var canvases = pagesContainer.querySelectorAll('canvas');
          var currentNum = 1;
          var containerTop = pagesContainer.getBoundingClientRect().top;
          canvases.forEach(function (c, idx) {
            var rect = c.getBoundingClientRect();
            if (rect.top - containerTop <= 150) {
              currentNum = idx + 1;
            }
          });
          document.querySelectorAll('.pb-thumb-item').forEach(function (el) {
            el.classList.toggle('active', parseInt(el.getAttribute('data-page'), 10) === currentNum);
          });
        });
      }).catch(function () {
        if (modalLoader) {
          modalLoader.innerHTML = '<div class="text-danger fw-semibold">Gagal memuat dokumen PDF.</div>';
        }
      });
    });
  }
});
</script>