<style>
  .pb-grid-card {
    cursor: pointer;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    overflow: hidden;
    background: #fff;
    transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    height: 100%;
    display: flex;
    flex-direction: column;
  }
  .pb-grid-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(10, 37, 64, 0.12);
    border-color: var(--brand-primary, #0a2540);
  }
  .pb-grid-cover {
    position: relative;
    background: #f1f5f9;
    aspect-ratio: 3 / 4;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-bottom: 1px solid #e2e8f0;
  }
  .pb-grid-cover img,
  .pb-grid-cover canvas {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .pb-grid-title {
    font-weight: 700;
    font-size: .92rem;
    line-height: 1.38;
    color: #0f172a;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    margin-bottom: 6px;
  }
  .pb-modal-cover-box {
    position: relative;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    min-height: 400px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 10px;
  }
  .pb-modal-cover-box img,
  .pb-modal-cover-box canvas {
    width: 100%;
    height: auto;
    max-height: 520px;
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
    box-shadow: 0 6px 18px rgba(10, 37, 64, 0.28);
    border-radius: 10px;
    padding: 10px 16px;
    font-weight: 600;
    z-index: 5;
  }
  .pb-btn-cari {
    background-color: #0a2540;
    border-color: #0a2540;
    color: #fff;
    font-weight: 600;
  }
  .pb-btn-cari:hover {
    background-color: #13385f;
    border-color: #13385f;
    color: #fff;
  }
</style>

<!-- BANNER FULL-WIDTH (Sama seperti halaman Katalog Data) -->
<div class="page-header mb-4">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=home">Beranda</a></span>
    <span class="breadcrumb-item active">Publikasi Riset dan Inovasi</span>
  </nav>
  <div class="page-title">Publikasi Riset dan Inovasi</div>
  <div class="page-subtitle">Koleksi ringkasan kebijakan berbasis riset dan inovasi daerah BRIDA Provinsi Jawa Timur.</div>
</div>

<!-- BARIS SEARCH & FILTER BIDANG FULL-WIDTH -->
<?php if (!empty($items)): ?>
  <form id="pbFilterForm" class="row g-2 mb-4" onsubmit="return false;">
    <div class="col-md-6">
      <input type="text" id="pbSearchInput" class="form-control" placeholder="Cari judul, penulis, bidang, atau tahun...">
    </div>
    <div class="col-md-4">
      <select id="pbBidangFilter" class="form-select">
        <option value="">Semua Bidang</option>
        <option value="dokumen penelitian">Dokumen Penelitian</option>
        <option value="dokumen inovasi">Dokumen Inovasi</option>
        <option value="dokumen laporan kinerja">Dokumen Laporan Kinerja</option>
        <option value="dokumen kebijakan">Dokumen Kebijakan</option>
      </select>
    </div>
    <div class="col-md-2 d-grid">
      <button type="submit" id="pbSearchBtn" class="btn pb-btn-cari">
        <i class="bi bi-search me-1"></i>Cari
      </button>
    </div>
  </form>
<?php endif; ?>

<?php if (empty($items)): ?>
  <div class="card">
    <div class="card-body text-center py-5 text-muted">
      <i class="bi bi-journal-text fs-1 d-block mb-2"></i>
      Belum ada dokumen Publikasi Riset dan Inovasi yang dipublikasikan.
    </div>
  </div>
<?php else: ?>
  <div class="row g-4" id="pbGrid">
    <?php foreach ($items as $item): ?>
      <?php
        $hasCoverImg = !empty($item['cover_path']) && is_file(__DIR__ . '/../../' . $item['cover_path']);
        $hasPdfFile  = !empty($item['pdf_path']) && is_file(__DIR__ . '/../../' . $item['pdf_path']);
        $rawDate     = $item['published_date'] ?? $item['created_at'] ?? '';
        $displayDate = $rawDate ? date('d M Y', strtotime($rawDate)) : ($item['year'] ?: '-');
        $bidangLower = strtolower(trim((string)($item['bidang'] ?? '')));
        $searchBlob  = strtolower(trim(implode(' ', [
          $item['title'] ?? '',
          $item['author'] ?? '',
          $item['bidang'] ?? '',
          $item['year'] ?? '',
          $item['keywords'] ?? '',
        ])));
        $payload = [
          'id'             => (int)$item['id'],
          'title'          => (string)($item['title'] ?? ''),
          'summary'        => (string)($item['summary'] ?? ''),
          'recommendation' => (string)($item['recommendation'] ?? ''),
          'author'         => (string)($item['author'] ?? 'Tim Riset BRIDA Jatim'),
          'bidang'         => (string)($item['bidang'] ?? '-'),
          'year'           => (string)$displayDate,
          'keywords'       => (string)($item['keywords'] ?? '-'),
          'cover_url'      => $hasCoverImg ? (string)$item['cover_path'] : '',
          'pdf_url'        => $hasPdfFile ? (string)$item['pdf_path'] : '',
          'download_url'   => 'index.php?route=policy-brief&action=download&id=' . (int)$item['id'],
        ];
      ?>
      <div class="col-6 col-md-4 col-lg-3 pb-grid-col"
           data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
           data-bidang="<?php echo htmlspecialchars($bidangLower, ENT_QUOTES, 'UTF-8'); ?>">
        <div class="pb-grid-card"
             role="button"
             tabindex="0"
             data-pb='<?php echo htmlspecialchars(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>'
             onclick="openPolicyBriefModal(this)">
          <div class="pb-grid-cover">
            <?php if ($hasCoverImg): ?>
              <img src="<?php echo htmlspecialchars($item['cover_path']); ?>" alt="Sampul <?php echo htmlspecialchars($item['title']); ?>">
            <?php elseif ($hasPdfFile): ?>
              <div class="pb-card-loader text-center text-muted small p-3">
                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                <div>Memuat sampul...</div>
              </div>
              <canvas class="pb-grid-canvas d-none" data-pdf-url="<?php echo htmlspecialchars($item['pdf_path']); ?>"></canvas>
            <?php else: ?>
              <div class="text-center p-3 text-muted">
                <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size:3rem;"></i>
                <div class="small mt-1">PDF belum tersedia</div>
              </div>
            <?php endif; ?>
          </div>
          <div class="p-3 d-flex flex-column flex-grow-1">
            <div class="pb-grid-title"><?php echo htmlspecialchars($item['title']); ?></div>
            <div class="mt-auto text-muted small d-flex flex-wrap align-items-center gap-2" style="font-size:.78rem;">
              <?php if (!empty($item['year'])): ?>
                <span><i class="bi bi-calendar3 me-1"></i><?php echo htmlspecialchars($displayDate); ?></span>
              <?php endif; ?>
              <?php if (!empty($item['bidang'])): ?>
                <span class="badge bg-light text-dark border fw-normal"><?php echo htmlspecialchars($item['bidang']); ?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div id="pbNoResult" class="card d-none mt-3">
    <div class="card-body text-center py-4 text-muted">
      <i class="bi bi-search fs-3 d-block mb-2"></i>
      Tidak ada publikasi yang cocok dengan pencarian Anda.
    </div>
  </div>
<?php endif; ?>

<!-- MODAL POP-UP DETAIL POLICY BRIEF -->
<div class="modal fade" id="pbDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
    <div class="modal-content" style="border-radius:16px;">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="pbModalTitle">Detail Publikasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-4">
        <div class="row g-4 align-items-start">
          <!-- Kolom Kiri Pop-up: Preview Sampul + Tombol Unduh -->
          <div class="col-lg-5">
            <div class="pb-modal-cover-box">
              <div id="pbModalCoverLoader" class="text-center text-muted small py-5 d-none">
                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                <div>Memuat sampul halaman 1...</div>
              </div>
              <img id="pbModalCoverImg" class="d-none" alt="Sampul Policy Brief">
              <canvas id="pbModalCoverCanvas" class="d-none"></canvas>
              <a id="pbModalDownloadBtn" href="#" class="btn btn-primary pb-download-fab">
                <i class="bi bi-download me-1"></i>Unduh PDF
              </a>
            </div>
          </div>

          <!-- Kolom Kanan Pop-up: Summary, Rekomendasi, Metadata -->
          <div class="col-lg-7 d-flex flex-column gap-3">
            <div class="card" id="pbModalSummaryWrap">
              <div class="card-header fw-semibold">
                <i class="bi bi-card-text me-1"></i>Summary Kebijakan
              </div>
              <div class="card-body">
                <p id="pbModalSummary" class="mb-0 text-secondary" style="line-height:1.7; white-space:pre-line;"></p>
              </div>
            </div>

            <div class="card" id="pbModalRecommendationWrap">
              <div class="card-header fw-semibold">
                <i class="bi bi-lightbulb me-1"></i>Rekomendasi &amp; Implikasi Kebijakan
              </div>
              <div class="card-body">
                <p id="pbModalRecommendation" class="mb-0 text-secondary" style="line-height:1.65; white-space:pre-line;"></p>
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
                    <div class="fw-semibold" id="pbModalAuthor"></div>
                  </div>
                  <div class="col-sm-6">
                    <div class="text-muted">Tahun Terbit</div>
                    <div class="fw-semibold" id="pbModalYear"></div>
                  </div>
                  <div class="col-sm-6 mt-2">
                    <div class="text-muted">Bidang / Lingkup</div>
                    <div class="fw-semibold" id="pbModalBidang"></div>
                  </div>
                  <div class="col-sm-6 mt-2">
                    <div class="text-muted">Kata Kunci</div>
                    <div class="fw-semibold" id="pbModalKeywords"></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
if (typeof pdfjsLib !== 'undefined') {
  pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
}

function renderPdfFirstPage(url, canvas, loader, scale) {
  if (!url || !canvas || typeof pdfjsLib === 'undefined') return;
  if (loader) loader.classList.remove('d-none');
  canvas.classList.add('d-none');

  pdfjsLib.getDocument(url).promise.then(function (pdf) {
    return pdf.getPage(1);
  }).then(function (page) {
    var viewport = page.getViewport({ scale: scale || 0.8 });
    canvas.height = viewport.height;
    canvas.width = viewport.width;
    return page.render({
      canvasContext: canvas.getContext('2d'),
      viewport: viewport
    }).promise;
  }).then(function () {
    if (loader) loader.classList.add('d-none');
    canvas.classList.remove('d-none');
  }).catch(function () {
    if (loader) {
      loader.innerHTML = '<i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size:2.5rem;"></i><div class="small mt-1">Sampul tidak tersedia</div>';
    }
  });
}

function openPolicyBriefModal(cardEl) {
  var raw = cardEl.getAttribute('data-pb');
  if (!raw) return;
  var data = JSON.parse(raw);

  document.getElementById('pbModalTitle').textContent = data.title || 'Detail Publikasi Riset dan Inovasi';

  var summaryText = (data.summary || '').trim();
  var summaryWrap = document.getElementById('pbModalSummaryWrap');
  var summaryEl   = document.getElementById('pbModalSummary');
  if (summaryWrap && summaryEl) {
    if (summaryText && summaryText !== '-') {
      summaryEl.textContent = summaryText;
      summaryWrap.classList.remove('d-none');
    } else {
      summaryEl.textContent = '';
      summaryWrap.classList.add('d-none');
    }
  }

  var recText = (data.recommendation || '').trim();
  var recWrap = document.getElementById('pbModalRecommendationWrap');
  var recEl   = document.getElementById('pbModalRecommendation');
  if (recWrap && recEl) {
    if (recText && recText !== '-') {
      recEl.textContent = recText;
      recWrap.classList.remove('d-none');
    } else {
      recEl.textContent = '';
      recWrap.classList.add('d-none');
    }
  }

  document.getElementById('pbModalAuthor').textContent = data.author || 'Tim Riset BRIDA Jatim';
  document.getElementById('pbModalYear').textContent = data.year || '-';
  document.getElementById('pbModalBidang').textContent = data.bidang || '-';
  document.getElementById('pbModalKeywords').textContent = data.keywords || '-';
  document.getElementById('pbModalDownloadBtn').setAttribute('href', data.download_url || '#');

  var img = document.getElementById('pbModalCoverImg');
  var canvas = document.getElementById('pbModalCoverCanvas');
  var loader = document.getElementById('pbModalCoverLoader');

  img.classList.add('d-none');
  canvas.classList.add('d-none');
  loader.classList.add('d-none');

  if (data.cover_url) {
    img.src = data.cover_url;
    img.classList.remove('d-none');
  } else if (data.pdf_url) {
    renderPdfFirstPage(data.pdf_url, canvas, loader, 1.3);
  }

  bootstrap.Modal.getOrCreateInstance(document.getElementById('pbDetailModal')).show();
}

function applyPbFilters() {
  var searchInput = document.getElementById('pbSearchInput');
  var bidangFilter = document.getElementById('pbBidangFilter');
  var noResult = document.getElementById('pbNoResult');

  var q = searchInput ? searchInput.value.toLowerCase().trim() : '';
  var b = bidangFilter ? bidangFilter.value.toLowerCase().trim() : '';
  var cols = document.querySelectorAll('.pb-grid-col');
  var visible = 0;

  cols.forEach(function (col) {
    var hay = col.getAttribute('data-search') || '';
    var colBidang = col.getAttribute('data-bidang') || '';
    var matchQuery = (q === '' || hay.indexOf(q) !== -1);
    var matchBidang = (b === '' || colBidang === b);
    var show = matchQuery && matchBidang;
    col.classList.toggle('d-none', !show);
    if (show) visible++;
  });

  if (noResult) {
    noResult.classList.toggle('d-none', visible > 0);
  }
}

document.addEventListener('DOMContentLoaded', function () {
  // Render semua thumbnail cover PDF di grid
  document.querySelectorAll('.pb-grid-canvas').forEach(function (canvas) {
    var loader = canvas.parentElement.querySelector('.pb-card-loader');
    renderPdfFirstPage(canvas.getAttribute('data-pdf-url'), canvas, loader, 0.7);
  });

  // Event filter & search real-time
  var searchInput = document.getElementById('pbSearchInput');
  var bidangFilter = document.getElementById('pbBidangFilter');
  var filterForm = document.getElementById('pbFilterForm');

  if (searchInput) searchInput.addEventListener('input', applyPbFilters);
  if (bidangFilter) bidangFilter.addEventListener('change', applyPbFilters);
  if (filterForm) filterForm.addEventListener('submit', function (e) {
    e.preventDefault();
    applyPbFilters();
  });
});
</script>
```[cite: 11]