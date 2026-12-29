<style>
  .pb-admin-row {
    cursor: pointer;
    transition: background-color .15s ease;
  }
  .pb-admin-row:hover {
    background-color: #f8fafc;
  }
  .pb-admin-row.active {
    background-color: #eff6ff;
  }
  .pb-preview-cover {
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    min-height: 280px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    padding: 10px;
  }
  .pb-preview-cover canvas,
  .pb-preview-cover img {
    width: 100%;
    height: auto;
    max-height: 360px;
    object-fit: contain;
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
  }
</style>

<div class="page-header mb-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
  <div>
    <nav class="breadcrumb mb-1" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
      <span class="breadcrumb-item active">Kelola Publikasi Riset dan Inovasi</span>
    </nav>
    <div class="page-title">Kelola Publikasi Riset dan Inovasi</div>
    <div class="page-subtitle">Klik salah satu dokumen di daftar untuk melihat pratinjau sampul dan informasinya di sebelah kanan.</div>
  </div>
  <a href="index.php?route=policy-brief-admin&action=form" class="btn btn-primary">
    <i class="bi bi-plus-lg me-1"></i>Tambah Publikasi
  </a>
</div>

<div class="row g-4 align-items-start">
  <!-- KOLOM KIRI (col-lg-7): DAFTAR POLICY BRIEF -->
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
        <span>Daftar Publikasi Riset dan Inovasi Terpublikasi</span>
        <span class="badge bg-light text-dark border"><?php echo count($items); ?> dokumen</span>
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
                  <td colspan="4" class="text-center py-5 text-muted">Belum ada publikasi yang diunggah.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($items as $idx => $row): ?>
                  <?php
                    $rawDate     = $row['published_date'] ?? $row['created_at'] ?? '';
                    $displayDate = $rawDate ? date('d M Y', strtotime($rawDate)) : ($row['year'] ?: '-');
                    $payload = [
                      'id'             => (int)$row['id'],
                      'title'          => (string)($row['title'] ?? ''),
                      'summary'        => (string)($row['summary'] ?? ''),
                      'recommendation' => (string)($row['recommendation'] ?? ''),
                      'author'         => (string)($row['author'] ?? 'Tim Riset BRIDA Jatim'),
                      'bidang'         => (string)($row['bidang'] ?? '-'),
                      'year'           => (string)($row['year'] ?? '-'),
                      'keywords'       => (string)($row['keywords'] ?? '-'),
                      'cover_url'      => (string)($row['cover_path'] ?? ''),
                      'pdf_url'        => (string)($row['pdf_path'] ?? ''),
                      'download_url'   => 'index.php?route=policy-brief&action=download&id=' . (int)$row['id'],
                      'edit_url'       => 'index.php?route=policy-brief-admin&action=form&edit_id=' . (int)$row['id'],
                    ];
                  ?>
                  <tr class="pb-admin-row<?php echo $idx === 0 ? ' active' : ''; ?>"
                      data-pb='<?php echo htmlspecialchars(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>'
                      onclick="selectAdminPolicyBrief(this, event)">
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
                    <td><?php echo htmlspecialchars($displayDate); ?></td>
                    <td class="text-end text-nowrap" onclick="event.stopPropagation();">
                      <a href="index.php?route=policy-brief&action=download&id=<?php echo (int)$row['id']; ?>" class="btn btn-outline-secondary btn-sm" title="Unduh PDF">
                        <i class="bi bi-download"></i>
                      </a>
                      <a href="index.php?route=policy-brief-admin&action=form&edit_id=<?php echo (int)$row['id']; ?>" class="btn btn-outline-primary btn-sm" title="Edit">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <form method="POST" action="index.php?route=policy-brief-admin&action=delete" class="d-inline" onsubmit="return confirm('Hapus Dokumen ini?');">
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

  <!-- KOLOM KANAN (col-lg-5): PREVIEW DOKUMEN -->
  <div class="col-lg-5">
    <div class="card sticky-top" style="top:16px;">
      <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-eye me-1"></i>Preview Dokumen</span>
        <div class="d-flex gap-1" id="pvActions" style="display:none!important;">
          <a href="#" id="pvEditBtn" class="btn btn-outline-primary btn-sm py-0 px-2" title="Edit">
            <i class="bi bi-pencil"></i>
          </a>
          <a href="#" id="pvDownloadBtn" class="btn btn-primary btn-sm py-0 px-2" title="Unduh PDF">
            <i class="bi bi-download"></i>
          </a>
        </div>
      </div>
      <div class="card-body">
        <div id="pvEmpty" class="text-center text-muted py-5">
          <i class="bi bi-file-earmark-text fs-1 d-block mb-2"></i>
          Klik salah satu dokumen di daftar sebelah kiri untuk melihat preview.
        </div>

        <div id="pvContent" class="d-none">
          <div class="pb-preview-cover mb-3">
            <div id="pvCoverLoader" class="text-center text-muted small d-none">
              <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
              <div>Memuat sampul halaman 1...</div>
            </div>
            <img id="pvCoverImg" class="d-none" alt="Cover Preview">
            <canvas id="pvCoverCanvas" class="d-none"></canvas>
          </div>

          <h6 class="fw-bold mb-2" id="pvTitle"></h6>

          <div class="row g-2 small border-top border-bottom py-2 mb-3">
            <div class="col-6">
              <div class="text-muted">Penulis / Tim</div>
              <div class="fw-semibold" id="pvAuthor"></div>
            </div>
            <div class="col-6">
              <div class="text-muted">Tahun Terbit</div>
              <div class="fw-semibold" id="pvYear"></div>
            </div>
            <div class="col-6">
              <div class="text-muted">Bidang / Lingkup</div>
              <div class="fw-semibold" id="pvBidang"></div>
            </div>
            <div class="col-6">
              <div class="text-muted">Kata Kunci</div>
              <div class="fw-semibold" id="pvKeywords"></div>
            </div>
          </div>

          <div class="mb-3">
            <div class="small fw-semibold text-dark mb-1">Summary Kebijakan</div>
            <div class="small text-secondary" id="pvSummary" style="line-height:1.6; white-space:pre-line;"></div>
          </div>

          <div>
            <div class="small fw-semibold text-dark mb-1">Rekomendasi &amp; Implikasi Kebijakan</div>
            <div class="small text-secondary" id="pvRecommendation" style="line-height:1.6; white-space:pre-line;"></div>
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

function renderPdfThumb(url, canvas, loader, scale) {
  if (!url || !canvas || typeof pdfjsLib === 'undefined') return;
  if (loader) loader.classList.remove('d-none');
  canvas.classList.add('d-none');
  pdfjsLib.getDocument(url).promise.then(function (pdf) {
    return pdf.getPage(1);
  }).then(function (page) {
    var viewport = page.getViewport({ scale: scale || 0.6 });
    canvas.height = viewport.height;
    canvas.width = viewport.width;
    return page.render({ canvasContext: canvas.getContext('2d'), viewport: viewport }).promise;
  }).then(function () {
    if (loader) loader.classList.add('d-none');
    canvas.classList.remove('d-none');
  }).catch(function () {
    if (loader) loader.innerHTML = '<div class="small text-danger">Sampul tidak tersedia</div>';
  });
}

function selectAdminPolicyBrief(rowEl) {
  document.querySelectorAll('.pb-admin-row').forEach(function (r) { r.classList.remove('active'); });
  rowEl.classList.add('active');

  var data = JSON.parse(rowEl.getAttribute('data-pb') || '{}');
  document.getElementById('pvEmpty').classList.add('d-none');
  document.getElementById('pvContent').classList.remove('d-none');
  document.getElementById('pvActions').style.setProperty('display', 'flex', 'important');

  document.getElementById('pvTitle').textContent = data.title || '-';
  document.getElementById('pvAuthor').textContent = data.author || '-';
  document.getElementById('pvYear').textContent = data.year || '-';
  document.getElementById('pvBidang').textContent = data.bidang || '-';
  document.getElementById('pvKeywords').textContent = data.keywords || '-';
  document.getElementById('pvSummary').textContent = data.summary || '-';
  document.getElementById('pvRecommendation').textContent = data.recommendation || 'Tidak ada catatan rekomendasi tambahan.';
  document.getElementById('pvDownloadBtn').setAttribute('href', data.download_url || '#');
  document.getElementById('pvEditBtn').setAttribute('href', data.edit_url || '#');

  var img = document.getElementById('pvCoverImg');
  var canvas = document.getElementById('pvCoverCanvas');
  var loader = document.getElementById('pvCoverLoader');
  img.classList.add('d-none');
  canvas.classList.add('d-none');
  loader.classList.add('d-none');

  if (data.cover_url) {
    img.src = data.cover_url;
    img.classList.remove('d-none');
  } else if (data.pdf_url) {
    renderPdfThumb(data.pdf_url, canvas, loader, 1.0);
  }
}

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.pb-thumb-canvas').forEach(function (c) {
    renderPdfThumb(c.getAttribute('data-pdf-url'), c, null, 0.35);
  });
  var firstRow = document.querySelector('.pb-admin-row');
  if (firstRow) selectAdminPolicyBrief(firstRow);
});
</script>