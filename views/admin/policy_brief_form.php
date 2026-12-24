<div class="page-header mb-3 d-flex justify-content-between align-items-center">
  <div>
    <nav class="breadcrumb mb-1" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
      <span class="breadcrumb-item"><a href="index.php?route=policy-brief-admin">Kelola Policy Brief</a></span>
      <span class="breadcrumb-item active"><?php echo $editItem ? 'Edit' : 'Tambah'; ?></span>
    </nav>
    <div class="page-title"><?php echo $editItem ? 'Edit Policy Brief' : 'Tambah Policy Brief Baru'; ?></div>
    <div class="page-subtitle">Isi formulir di sebelah kiri, pratinjau tampilan dokumen akan muncul otomatis di sebelah kanan.</div>
  </div>
  <a href="index.php?route=policy-brief-admin" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>Kembali
  </a>
</div>

<div class="row g-4 align-items-start">
  <!-- KOLOM KIRI: FORM -->
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header fw-semibold">
        <?php echo $editItem ? 'Edit Data Policy Brief' : 'Form Input Policy Brief'; ?>
      </div>
      <div class="card-body">
        <form method="POST" action="index.php?route=policy-brief-admin&action=save" enctype="multipart/form-data">
          <input type="hidden" name="id" value="<?php echo (int)($editItem['id'] ?? 0); ?>">

          <div class="mb-3">
            <label class="form-label">Judul Policy Brief <span class="text-danger">*</span></label>
            <input type="text" id="inTitle" name="title" class="form-control" required
                   value="<?php echo htmlspecialchars($editItem['title'] ?? ''); ?>"
                   placeholder="Contoh: Strategi Hilirisasi Inovasi Daerah Jawa Timur">
          </div>

          <div class="row g-2 mb-3">
            <div class="col-md-7">
              <label class="form-label">Penulis / Tim Penyusun</label>
              <input type="text" id="inAuthor" name="author" class="form-control"
                     value="<?php echo htmlspecialchars($editItem['author'] ?? ''); ?>"
                     placeholder="Nama peneliti / bidang">
            </div>
            <div class="col-md-5">
              <label class="form-label">Tahun Terbit</label>
              <input type="number" id="inYear" name="year" class="form-control" min="2000" max="2099"
                     value="<?php echo htmlspecialchars($editItem['year'] ?? date('Y')); ?>">
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-md-6">
              <label class="form-label">Bidang / Lingkup</label>
              <?php
                $selectedBidang = $editItem['bidang'] ?? '';
                $bidangOptions = ['Dokumen Penelitian', 'Dokumen Inovasi', 'Dokumen Laporan Kinerja', 'Dokumen Kerbijakan'];
              ?>
              <select id="inBidang" name="bidang" class="form-select">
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
              <input type="text" id="inKeywords" name="keywords" class="form-control"
                     value="<?php echo htmlspecialchars($editItem['keywords'] ?? ''); ?>"
                     placeholder="Pisahkan dengan koma">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Summary Kebijakan <span class="text-danger">*</span></label>
            <textarea id="inSummary" name="summary" class="form-control" rows="4" required
                      placeholder="Tuliskan ringkasan isi policy brief..."><?php echo htmlspecialchars($editItem['summary'] ?? ''); ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">Rekomendasi &amp; Implikasi Kebijakan</label>
            <textarea id="inRecommendation" name="recommendation" class="form-control" rows="3"
                      placeholder="Poin rekomendasi kebijakan (opsional)..."><?php echo htmlspecialchars($editItem['recommendation'] ?? ''); ?></textarea>
          </div>

          <div class="mb-3">
            <label class="form-label">File Dokumen Policy Brief (PDF) <?php echo $editItem ? '' : '<span class="text-danger">*</span>'; ?></label>
            <input type="file" id="inPdf" name="pdf_file" class="form-control" accept="application/pdf,.pdf" <?php echo $editItem ? '' : 'required'; ?>>
            <div class="form-text">Halaman ke-1 dari file PDF otomatis dijadikan sampul tampilan.</div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-save me-1"></i><?php echo $editItem ? 'Simpan Perubahan' : 'Publikasikan'; ?>
            </button>
            <a href="index.php?route=policy-brief-admin" class="btn btn-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- KOLOM KANAN: LIVE PREVIEW SEBELUM DISIMPAN -->
  <div class="col-lg-6">
    <div class="card sticky-top" style="top:16px;">
      <div class="card-header fw-semibold">
        <i class="bi bi-eye me-1"></i>Preview Dokumen (Sebelum Disimpan)
      </div>
      <div class="card-body">
        <div class="border rounded bg-light d-flex align-items-center justify-content-center mb-3 p-2" style="min-height:280px;">
          <div id="liveCoverEmpty" class="text-center text-muted small">
            <i class="bi bi-file-earmark-pdf fs-1 d-block mb-2"></i>
            Pilih file PDF untuk melihat preview sampul halaman 1.
          </div>
          <canvas id="liveCoverCanvas" class="d-none rounded shadow-sm bg-white" style="max-width:100%;max-height:360px;"></canvas>
        </div>

        <h6 class="fw-bold mb-2" id="liveTitle"><?php echo htmlspecialchars($editItem['title'] ?? 'Judul Policy Brief'); ?></h6>

        <div class="row g-2 small border-top border-bottom py-2 mb-3">
          <div class="col-6">
            <div class="text-muted">Penulis / Tim</div>
            <div class="fw-semibold" id="liveAuthor"><?php echo htmlspecialchars($editItem['author'] ?? '-'); ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted">Tahun Terbit</div>
            <div class="fw-semibold" id="liveYear"><?php echo htmlspecialchars($editItem['year'] ?? date('Y')); ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted">Bidang / Lingkup</div>
            <div class="fw-semibold" id="liveBidang"><?php echo htmlspecialchars($editItem['bidang'] ?? '-'); ?></div>
          </div>
          <div class="col-6">
            <div class="text-muted">Kata Kunci</div>
            <div class="fw-semibold" id="liveKeywords"><?php echo htmlspecialchars($editItem['keywords'] ?? '-'); ?></div>
          </div>
        </div>

        <div class="mb-3">
          <div class="small fw-semibold text-dark mb-1">Summary Kebijakan</div>
          <div class="small text-secondary" id="liveSummary" style="line-height:1.6; white-space:pre-line;"><?php echo htmlspecialchars($editItem['summary'] ?? 'Ringkasan kebijakan akan tampil di sini...'); ?></div>
        </div>

        <div>
          <div class="small fw-semibold text-dark mb-1">Rekomendasi &amp; Implikasi Kebijakan</div>
          <div class="small text-secondary" id="liveRecommendation" style="line-height:1.6; white-space:pre-line;"><?php echo htmlspecialchars($editItem['recommendation'] ?? 'Tidak ada catatan rekomendasi tambahan.'); ?></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof pdfjsLib !== 'undefined') {
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
  }

  function bindLive(inputId, outId, fallback) {
    var inp = document.getElementById(inputId);
    var out = document.getElementById(outId);
    if (!inp || !out) return;
    inp.addEventListener('input', function () {
      out.textContent = inp.value.trim() || fallback;
    });
    inp.addEventListener('change', function () {
      out.textContent = inp.value.trim() || fallback;
    });
  }

  bindLive('inTitle', 'liveTitle', 'Judul Policy Brief');
  bindLive('inAuthor', 'liveAuthor', '-');
  bindLive('inYear', 'liveYear', '-');
  bindLive('inBidang', 'liveBidang', '-');
  bindLive('inKeywords', 'liveKeywords', '-');
  bindLive('inSummary', 'liveSummary', 'Ringkasan kebijakan akan tampil di sini...');
  bindLive('inRecommendation', 'liveRecommendation', 'Tidak ada catatan rekomendasi tambahan.');

  var pdfInput = document.getElementById('inPdf');
  var canvas = document.getElementById('liveCoverCanvas');
  var empty = document.getElementById('liveCoverEmpty');

  function renderFromArrayBuffer(data) {
    if (typeof pdfjsLib === 'undefined') return;
    pdfjsLib.getDocument(data).promise.then(function (pdf) {
      return pdf.getPage(1);
    }).then(function (page) {
      var viewport = page.getViewport({ scale: 1.0 });
      canvas.height = viewport.height;
      canvas.width = viewport.width;
      return page.render({ canvasContext: canvas.getContext('2d'), viewport: viewport }).promise;
    }).then(function () {
      empty.classList.add('d-none');
      canvas.classList.remove('d-none');
    }).catch(function () {});
  }

  <?php if (!empty($editItem['pdf_path'])): ?>
    renderFromArrayBuffer(<?php echo json_encode($editItem['pdf_path']); ?>);
  <?php endif; ?>

  if (pdfInput) {
    pdfInput.addEventListener('change', function () {
      var file = pdfInput.files && pdfInput.files[0];
      if (!file) return;
      var reader = new FileReader();
      reader.onload = function (e) {
        renderFromArrayBuffer({ data: new Uint8Array(e.target.result) });
      };
      reader.readAsArrayBuffer(file);
    });
  }
});
</script>