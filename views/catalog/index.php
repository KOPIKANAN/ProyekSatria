<?php
$role = strtolower(trim($_SESSION['user']['role'] ?? ''));
$isPimpinan = $role === 'pimpinan';
$canEvaluasiDataset = in_array($role, ['pimpinan', 'super_admin'], true);
$catalogQuery = $_GET;
unset($catalogQuery['route'], $catalogQuery['fb']);
$catalogRedirectUrl = 'index.php?route=catalog' . (!empty($catalogQuery) ? '&' . http_build_query($catalogQuery) : '');

function catalogPreview($datasets) {
    foreach ($datasets as $d) {
        $desc = trim((string)($d['description'] ?? ''));
        if ($desc !== '') {
            $periodPos = strpos($desc, '.');
            if ($periodPos !== false) return substr($desc, 0, $periodPos + 1);
            return $desc;
        }
    }
    $title = trim((string)($datasets[0]['title'] ?? ''));
    return 'Dataset ini berisi informasi mengenai ' . $title . '.';
}
?>



<style>
  .catalog-card { position: relative; display: flex; flex-direction: column; height: 100%; }
  .catalog-card .card-body { display: flex; flex-direction: column; flex: 1; position: relative; padding: 1.25rem; }
  .catalog-card .card-title { font-weight: 600; margin-bottom: .35rem; line-height: 1.35; font-size: .95rem; }
  .catalog-card .card-bidang { font-size: .78rem; color: var(--text-muted, #6c757d); margin-bottom: .5rem; display:flex; align-items:center; gap:.35rem; }
  .catalog-card .card-bidang i { font-size:.72rem; opacity:.6; }
  .catalog-card .card-preview { font-size: .88rem; color: var(--text-body, #495057); flex: 1; margin-bottom: .75rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height:1.55; }
  .catalog-year-dropdown { position: absolute; left: 0; right: 0; bottom: 0; z-index: 10; background: var(--bg-card, #fff); border-top: 1px solid var(--border-subtle, #e9ecef); padding: .65rem .85rem; border-radius: 0 0 var(--radius-md, 14px) var(--radius-md, 14px); box-shadow: 0 -4px 16px rgba(10,37,64,.08); opacity: 0; transform: translateY(8px); pointer-events: none; transition: opacity .2s ease, transform .2s ease; }
  .catalog-year-dropdown.open { opacity: 1; transform: translateY(0); pointer-events: auto; }
  .catalog-year-btn { display: inline-flex; align-items:center; gap:.3rem; padding: .3rem .75rem; margin: .15rem; border: 1.5px solid var(--border-strong, #dee2e6); border-radius: var(--radius-sm, 8px); font-size: .84rem; font-weight:500; cursor: pointer; transition: all .15s ease; background: #fff; color: var(--text-body, #333); text-decoration: none; }
  .catalog-year-btn:hover { background: var(--brand-accent, #ff6f1e); color: #fff; border-color: var(--brand-accent, #ff6f1e); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(255,111,30,.2); }
  .catalog-empty { text-align: center; padding: 4rem 1rem; color: var(--text-muted, #6c757d); }
  .catalog-empty i { opacity: .3; }
  @keyframes catalogModalIn { from { opacity: 0; transform: scale(.96) translateY(8px); } to { opacity: 1; transform: scale(1) translateY(0); } }
  #catalogDetailModal .modal-content { animation: catalogModalIn .2s var(--ease-out, ease); }
  .catalog-modal-header { display: flex; align-items: center; justify-content: space-between; padding: .85rem 1.25rem; border-bottom: 1px solid var(--border-subtle, #e9ecef); }
  .catalog-modal-header .btn-close-left { background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--text-muted, #6c757d); padding: .25rem; line-height: 1; transition: color .15s; }
  .catalog-modal-header .btn-close-left:hover { color: var(--text-dark, #333); }

/* PERBAIKAN SCROLL MODAL FORMULIR UNDUHAN */
#downloadRequestModal .modal-dialog {
    height: calc(100vh - 2rem);
    max-height: calc(100vh - 2rem);
    margin: 1rem auto;
}

#downloadRequestModal .modal-content {
    height: 100%;
    max-height: 100%;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

#downloadRequestModal #downloadRequestForm {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    overflow: hidden;
}

#downloadRequestModal .modal-body {
    display: block;
    flex: 1 1 auto;
    min-height: 0;
    height: 0;
    overflow-y: auto !important;
    overflow-x: hidden;
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
}

#downloadRequestModal .modal-footer {
    flex: 0 0 auto;
    background: #fff;
    border-top: 1px solid #dee2e6;
}

@media (max-width: 576px) {
    #downloadRequestModal .modal-dialog {
        height: calc(100vh - 1rem);
        margin: 0.5rem;
    }
}
</style>

<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=home">Beranda</a></span>
    <span class="breadcrumb-item active">Katalog Data</span>
  </nav>
  <div class="page-title">Katalog Data Riset dan Inovasi</div>
  <div class="page-subtitle">Jelajahi, cari, dan unduh data riset dan inovasi daerah Provinsi Jawa Timur.</div>
</div>

<?php if (isset($_GET['fb'])): ?>
  <?php if ($_GET['fb'] == '1'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      Feedback berhasil dikirim.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php else: ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      Feedback gagal dikirim, pesan tidak boleh kosong.
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
<?php endif; ?>

<form class="row g-2 mb-3 align-items-center" method="get" action="index.php" id="catalogFilterForm">
  <input type="hidden" name="route" value="catalog">
  <div class="col-md-8">
    <div class="input-group">
      <input type="text" name="q" id="catalogSearchInput" value="<?php echo htmlspecialchars($search); ?>" class="form-control border-end-0" placeholder="Cari" autocomplete="off">
      <button class="btn btn-outline-secondary bg-white border-start-0" type="submit" title="Cari" style="border-color: var(--bs-border-color, #dee2e6);">
        <i class="bi bi-search text-muted"></i>
      </button>
    </div>
  </div>
  <div class="col-md-4">
    <select name="category" id="catalogCategorySelect" class="form-select">
      <option value="">Semua</option>
      <?php
      $kategoriModel = new Kategori($this->pdo);
      $kats = $kategoriModel->all();
      foreach ($kats as $k) {
        $sel = ($category === $k['nama_kategori']) ? 'selected' : '';
        echo '<option value="' . htmlspecialchars($k['nama_kategori']) . '" ' . $sel . '>' . htmlspecialchars($k['nama_kategori']) . '</option>';
      }
      ?>
    </select>
  </div>
</form>

<?php
$totalCards = 0;
foreach ($grouped as $lingkup => $titles) {
    $totalCards += count($titles);
}
?>

<?php if ($totalCards === 0): ?>
  <div class="catalog-empty">
    <i class="bi bi-inbox" style="font-size:3rem;"></i>
    <p class="mt-2 mb-0">Tidak ada dataset ditemukan.</p>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($grouped as $lingkup => $titles): ?>
      <?php foreach ($titles as $title => $items): ?>
        <?php
          $preview = catalogPreview($items);
          $cardId = 'catalog_' . md5($lingkup . '_' . $title);
          $years = [];
          foreach ($items as $item) {
              $y = intval($item['tahun_data'] ?? $item['year'] ?? 0);
              if ($y > 0) $years[$y] = $item;
          }
          krsort($years);
        ?>
        <div class="col-md-4">
          <div class="card catalog-card h-100">
            <div class="card-body">
              <div class="card-bidang"><i class="bi bi-building me-1"></i><?php echo htmlspecialchars($lingkup); ?></div>
              <h5 class="card-title"><?php echo htmlspecialchars($title); ?></h5>
              <div class="card-preview"><?php echo htmlspecialchars($preview); ?></div>
              <button class="btn btn-outline-primary btn-sm catalog-detail-btn" type="button"
                data-card="<?php echo $cardId; ?>"
                onclick="toggleYearDropdown(this)">
                <i class="bi bi-folder2-open me-1"></i>Detail
              </button>
              <div class="catalog-year-dropdown" id="<?php echo $cardId; ?>_years">
                <div class="small text-muted mb-1 fw-semibold">Pilih tahun untuk melihat detail:</div>
                <?php foreach ($years as $y => $item): ?>
                  <a class="catalog-year-btn" href="javascript:void(0)"
                    onclick="event.stopPropagation();openCatalogModal(<?php echo intval($item['id']); ?>, <?php echo htmlspecialchars(json_encode($title)); ?>, <?php echo htmlspecialchars(json_encode($lingkup)); ?>, '<?php echo $y; ?>')">
                    <i class="bi bi-calendar3 me-1"></i><?php echo $y; ?>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<div class="modal fade" id="catalogDetailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-md">
    <div class="modal-content" style="border-radius:12px;overflow:hidden;">
      <div class="catalog-modal-header">
        <button type="button" class="btn-close-left" data-bs-dismiss="modal" title="Tutup">
          <i class="bi bi-arrow-left"></i>
        </button>
        <span class="fw-semibold" style="font-size:.95rem;">Detail Dataset</span>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <div class="mb-3">
          <div class="small text-muted mb-1">Judul Dataset</div>
          <div class="fw-semibold fs-6" id="modalCatalogTitle">-</div>
        </div>
        <div class="mb-3">
          <div class="small text-muted mb-1">Bidang</div>
          <span class="badge bg-primary-subtle text-primary-emphasis" id="modalCatalogBidang">-</span>
        </div>
        <div class="mb-3">
          <div class="small text-muted mb-1">Tahun</div>
          <div class="fw-semibold" id="modalCatalogYear">-</div>
        </div>
      </div>
      <div class="modal-footer border-top-0 d-flex gap-2 justify-content-end" id="modalCatalogDownloads">
      </div>
      <?php if ($canEvaluasiDataset): ?>
      <div class="border-top">
        <div class="d-flex align-items-center justify-content-between px-4 py-2">
          <span class="fw-semibold small">Evaluasi / Feedback</span>
          <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#catalogFeedbackForm">
            <i class="bi bi-chat-left-text me-1"></i>Berikan Feedback
          </button>
        </div>
        <div class="collapse" id="catalogFeedbackForm">
          <div class="px-4 pb-3">
            <form method="post" action="index.php?route=dataset&action=feedback">
              <input type="hidden" name="dataset_id" id="modalCatalogFeedbackDatasetId" value="">
              <input type="hidden" name="redirect_url" value="<?php echo htmlspecialchars($catalogRedirectUrl); ?>">
              <div class="mb-2">
                <label class="form-label small mb-1">Tujuan Feedback</label>
                <select name="recipient_role" class="form-select form-select-sm" required>
                  <option value="">Pilih tujuan</option>
                  <option value="produsen_data:sekretariat">Produsen Data - Sekretariat</option>
                  <option value="produsen_data:inovasi">Produsen Data - Inovasi</option>
                  <option value="produsen_data:litbang">Produsen Data - Litbang</option>
                </select>
              </div>
              <div class="mb-2">
                <label class="form-label small mb-1">Isi Feedback</label>
                <textarea name="message" class="form-control form-control-sm" rows="3" required placeholder="Tulis tanggapan/evaluasi Anda..."></textarea>
              </div>
              <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-send me-1"></i>Kirim Feedback</button>
            </form>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>


<style>
  .csv-preview-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: space-between;
    padding: 10px 16px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
  }
  .csv-preview-scroll {
    flex: 1 1 auto;
    min-height: 0;
    overflow: auto;
    background: #fff;
  }
  .csv-preview-table {
    width: max-content;
    min-width: 100%;
    border-collapse: collapse;
    font-size: 0.84rem;
  }
  .csv-preview-table th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: #10253f;
    color: #fff;
    padding: 10px 14px;
    text-align: left;
    font-weight: 600;
    white-space: nowrap;
    border-bottom: 2px solid #0b1a2d;
  }
  .csv-preview-table td {
    padding: 8px 14px;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
    max-width: 340px;
    white-space: normal;
    word-break: break-word;
    vertical-align: top;
  }
  .csv-preview-table tbody tr:nth-child(even) { background: #f8fafc; }
  .csv-preview-table tbody tr:hover { background: #eff6ff; }
  .csv-preview-table .csv-no {
    width: 48px;
    text-align: center;
    color: #64748b;
    background: #f8fafc;
    position: sticky;
    left: 0;
    z-index: 1;
    border-right: 1px solid #e2e8f0;
  }
  .csv-preview-table thead .csv-no {
    background: #10253f;
    color: #fff;
    z-index: 3;
    border-right-color: #1e3a5f;
  }
</style>

<!-- MODAL PRATINJAU FILE KATALOG: tetap di halaman yang sama -->
<div class="modal fade" id="catalogPreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: min(96vw, 1240px);">
    <div class="modal-content" style="border-radius:14px; overflow:hidden;">
      <div class="modal-header">
        <div>
          <h5 class="modal-title fw-bold" id="catalogPreviewTitle">Pratinjau Dokumen</h5>
          <small class="text-muted">Isi dokumen ditampilkan langsung di website.</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0 d-flex flex-column" style="height:75vh; overflow:hidden;">
        <div id="csvKopSurat" class="d-none align-items-center justify-content-center gap-3 px-3 py-2 bg-white flex-shrink-0" style="border-bottom: 4px solid #6c757d;">
          <img src="assets/img/logo_jatim.jpg" alt="Logo Pemprov Jatim" style="height: 75px; width: auto; object-fit: contain;">
          <div class="text-center" style="line-height: 1.25; color: #6c757d;">
            <div style="font-size: 15px; letter-spacing: 0.5px;">PEMERINTAH PROVINSI JAWA TIMUR</div>
            <div style="font-size: 19px; font-weight: 700; letter-spacing: 0.5px;">BADAN RISET DAN INOVASI DAERAH</div>
            <div style="font-size: 12.5px;">Jl. Gayung Kebonsari No.56 Surabaya, Jawa Timur 60235</div>
            <div style="font-size: 12.5px;">
              Telp. (031) 8290738 Pos-el
              <a href="mailto:brida@jatimprov.go.id" style="color: #6ea8fe;">brida@jatimprov.go.id</a>
            </div>
          </div>
        </div>
        <div id="catalogPreviewLoading" class="d-flex align-items-center justify-content-center flex-grow-1 text-muted">
          Memuat pratinjau...
        </div>
        <div id="catalogPreviewContent" class="d-none flex-column flex-grow-1" style="min-height:0; overflow:hidden;"></div>
        <iframe id="catalogPreviewFrame" title="Pratinjau file dataset"
          class="d-none flex-grow-1"
          style="width:100%;height:100%;border:0;background:#fff;"
          referrerpolicy="same-origin"></iframe>
      </div>
    </div>
  </div>
</div>

<!-- MODAL FORMULIR PERMOHONAN UNDUHAN -->
<div class="modal fade" id="downloadRequestModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
    <div class="modal-content" style="border-radius: 14px;">

      <div class="modal-header">
        <div>
          <h5 class="modal-title fw-bold">Formulir Permohonan Unduhan</h5>
          <small class="text-muted">
            Lengkapi identitas dan pilih dokumen yang ingin diunduh.
          </small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <form method="POST" action="index.php?route=download_request" id="downloadRequestForm">

        <div class="modal-body">

          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['download_request_csrf'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="dataset_id" id="downloadDatasetId">
          <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden;">
            <label for="downloadWebsite">Jangan isi kolom ini</label>
            <input type="text" id="downloadWebsite" name="website" tabindex="-1" autocomplete="off">
          </div>

          <div class="alert alert-info small">
            Data yang Anda isi digunakan untuk pencatatan permohonan
            dan evaluasi pemanfaatan data SATRIA BRIDA Jawa Timur.
          </div>

          <h6 class="fw-bold mb-3">A. Identitas Pengunduh</h6>

          <div class="mb-3">
            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
            <input type="text" name="nama" class="form-control"
                   maxlength="150" required placeholder="Masukkan nama lengkap">
          </div>

          <div class="mb-3">
            <label class="form-label">Pekerjaan/Jabatan <span class="text-danger">*</span></label>
            <input type="text" name="pekerjaan" class="form-control"
                   maxlength="150" required placeholder="Contoh: Mahasiswa, Peneliti, ASN">
          </div>

          <div class="mb-3">
            <label class="form-label">Instansi <span class="text-danger">*</span></label>
            <input type="text" name="instansi" class="form-control"
                   maxlength="200" required placeholder="Nama instansi atau organisasi">
          </div>

          <div class="mb-3">
            <label class="form-label">Email <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control"
                   maxlength="150" required autocomplete="email" placeholder="nama@email.com">
          </div>

          <hr>

          <h6 class="fw-bold mb-3">B. Keperluan Pengunduhan</h6>

          <div class="mb-3">
            <label class="form-label">Keperluan <span class="text-danger">*</span></label>
            <select name="keperluan" class="form-select" required>
              <option value="">Pilih keperluan</option>
              <option value="Penelitian">Penelitian</option>
              <option value="Pendidikan">Pendidikan/Tugas Kuliah</option>
              <option value="Penyusunan Kebijakan">Penyusunan Kebijakan</option>
              <option value="Pekerjaan">Pekerjaan</option>
              <option value="Analisis Data">Analisis Data</option>
              <option value="Lainnya">Lainnya</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Tujuan Penggunaan Data</label>
            <textarea name="tujuan_penggunaan" class="form-control"
                      rows="3" placeholder="Jelaskan secara singkat tujuan penggunaan data..."></textarea>
          </div>

          <hr>

          <h6 class="fw-bold mb-2">C. Pilih File yang Akan Diunduh</h6>
          <p class="text-muted small">
            Anda dapat memilih lebih dari satu file.
          </p>

          <div id="downloadFileOptions" class="border rounded p-3">
            <div class="text-muted small">
              Daftar file akan ditampilkan di sini.
            </div>
          </div>

          <div class="small text-muted mt-2">
            <span class="text-danger">*</span> Wajib diisi.
          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">
            Batal
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-download me-1"></i>
            Kirim Formulir dan Unduh
          </button>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
var _activeCatalogDropdown = null;
window.catalogDownloadFiles = null;

function toggleYearDropdown(btn) {
  var cardId = btn.getAttribute('data-card');
  var el = document.getElementById(cardId + '_years');
  if (!el) return;

  if (_activeCatalogDropdown && _activeCatalogDropdown !== el) {
    _activeCatalogDropdown.classList.remove('open');
    var prevBtn = _activeCatalogDropdown.closest('.card-body').querySelector('.catalog-detail-btn');
    if (prevBtn) {
      prevBtn.classList.remove('btn-primary');
      prevBtn.classList.add('btn-outline-primary');
    }
  }

  el.classList.toggle('open');
  if (el.classList.contains('open')) {
    btn.classList.remove('btn-outline-primary');
    btn.classList.add('btn-primary');
    _activeCatalogDropdown = el;
  } else {
    btn.classList.remove('btn-primary');
    btn.classList.add('btn-outline-primary');
    _activeCatalogDropdown = null;
  }
}

document.addEventListener('click', function(e) {
  if (_activeCatalogDropdown &&
      !e.target.closest('.catalog-year-dropdown') &&
      !e.target.closest('.catalog-detail-btn')) {
    _activeCatalogDropdown.classList.remove('open');
    var prevBtn = _activeCatalogDropdown.closest('.card-body').querySelector('.catalog-detail-btn');
    if (prevBtn) {
      prevBtn.classList.remove('btn-primary');
      prevBtn.classList.add('btn-outline-primary');
    }
    _activeCatalogDropdown = null;
  }
});

function openCatalogModal(id, title, bidang, year) {
  document.getElementById('modalCatalogTitle').textContent = title;
  document.getElementById('modalCatalogBidang').textContent = bidang;
  document.getElementById('modalCatalogYear').textContent = year;
  document.getElementById('modalCatalogDownloads').innerHTML = '';

  var fbDatasetIdEl = document.getElementById('modalCatalogFeedbackDatasetId');
  if (fbDatasetIdEl) fbDatasetIdEl.value = id;

  var fbForm = document.getElementById('catalogFeedbackForm');
  if (fbForm) {
    fbForm.classList.remove('show');
    var msgEl = fbForm.querySelector('textarea[name="message"]');
    var selEl = fbForm.querySelector('select[name="recipient_role"]');
    if (msgEl) msgEl.value = '';
    if (selEl) selEl.value = '';
  }

  window.catalogDownloadFiles = null;

  fetch('index.php?route=api/catalog_detail&id=' + encodeURIComponent(id))
    .then(function(r) {
      if (!r.ok) throw new Error('Gagal mengambil detail dataset');
      return r.json();
    })
    .then(function(d) {
      if (!d) throw new Error('Detail dataset tidak ditemukan');

      var dl = document.getElementById('modalCatalogDownloads');
      var file = d.file_path || '';
      var pdf = d.pdf_path || '';
      var csvFiles = Array.isArray(d.csv_files) ? d.csv_files.slice() : [];
      var excelFiles = Array.isArray(d.excel_files) ? d.excel_files.slice() : [];
      var pdfFiles = Array.isArray(d.pdfs) ? d.pdfs.slice() : [];
      var docFiles = Array.isArray(d.docs) ? d.docs.slice() : [];

      var fileExt = file ? file.split('.').pop().toLowerCase() : '';
      if (file && fileExt === 'csv' && !csvFiles.includes(file)) csvFiles.push(file);
      if (file && (fileExt === 'xls' || fileExt === 'xlsx') && !excelFiles.includes(file)) excelFiles.push(file);
      if (file && fileExt === 'pdf' && !pdfFiles.includes(file)) pdfFiles.push(file);
      if (file && (fileExt === 'doc' || fileExt === 'docx') && !docFiles.includes(file)) docFiles.push(file);
      if (pdf && !pdfFiles.includes(pdf)) pdfFiles.push(pdf);

      // Hapus nilai kosong dan duplikat.
      csvFiles = [...new Set(csvFiles.filter(Boolean))];
      excelFiles = [...new Set(excelFiles.filter(Boolean))];
      pdfFiles = [...new Set(pdfFiles.filter(Boolean))];
      docFiles = [...new Set(docFiles.filter(Boolean))];

      var allFiles = csvFiles.concat(excelFiles, pdfFiles, docFiles);
      if (!allFiles.length) {
        dl.innerHTML = '<span class="text-muted small">Belum ada dokumen untuk dilihat.</span>';
        return;
      }

      if (!d.can_view) {
        dl.innerHTML = '<span class="text-muted small">Data ini hanya bisa dilihat oleh pihak yang berwenang.</span>';
        return;
      }

      window.catalogDownloadFiles = {
        datasetId: Number(id),
        csv: csvFiles,
        excel: excelFiles,
        pdf: pdfFiles,
        doc: docFiles
      };

      var html = '';
      function addPreviewButton(label, fileVal) {
        if (!fileVal) return;
        var safeEncodedFile = encodeURIComponent(fileVal);
        html += '<button type="button" class="btn btn-outline-primary btn-sm" onclick="openCatalogPreview(' +
          Number(id) + ', decodeURIComponent(\'' + safeEncodedFile + '\'), \'' + label + '\')">' +
          '<i class="bi bi-eye me-1"></i>Lihat ' + label + '</button>';
      }

      // Semua file dapat dipilih melalui satu formulir untuk pengunjung publik.
      addPreviewButton('CSV', csvFiles[0]);
      addPreviewButton('PDF', pdfFiles[0]);
      addPreviewButton('DOC/DOCX', docFiles[0]);
      if (excelFiles[0] && d.can_download) {
        html += '<a class="btn btn-outline-primary btn-sm" target="_blank" href="index.php?route=preview&file=' +
          encodeURIComponent(excelFiles[0]) + '"><i class="bi bi-eye me-1"></i>Lihat Excel</a>';
      }

      if (d.can_download) {
        // Jalur lama tetap digunakan untuk pengguna internal yang berwenang.
        function addInternalDownload(label, fileVal) {
          if (!fileVal) return;
          html += '<a class="btn btn-primary btn-sm" href="index.php?route=download&file=' +
            encodeURIComponent(fileVal) + '"><i class="bi bi-download me-1"></i>Unduh ' + label + '</a>';
        }
        addInternalDownload('CSV', csvFiles[0]);
        addInternalDownload('Excel', excelFiles[0]);
        addInternalDownload('PDF', pdfFiles[0]);
        addInternalDownload('DOCX', docFiles[0]);
      } else {
        html += '<button type="button" class="btn btn-primary btn-sm" onclick="openDownloadRequest(' +
          Number(id) + ')"><i class="bi bi-download me-1"></i>Ajukan Unduhan</button>';
      }

      dl.innerHTML = html;
    })
    .catch(function(error) {
      console.error(error);
      document.getElementById('modalCatalogDownloads').innerHTML =
        '<span class="text-danger small">Gagal memuat daftar dokumen. Silakan muat ulang halaman.</span>';
    });

  bootstrap.Modal.getOrCreateInstance(document.getElementById('catalogDetailModal')).show();
}

function parseCsvRows(text) {
  var clean = String(text || '').replace(/^\uFEFF/, '');
  var firstLine = clean.split(/\r?\n/, 1)[0] || '';
  var delim = (firstLine.split(';').length > firstLine.split(',').length) ? ';' : ',';
  var rows = [];
  var row = [];
  var cell = '';
  var inQuotes = false;

  for (var i = 0; i < clean.length; i++) {
    var ch = clean[i];
    var next = clean[i + 1];

    if (inQuotes) {
      if (ch === '"' && next === '"') {
        cell += '"';
        i++;
      } else if (ch === '"') {
        inQuotes = false;
      } else {
        cell += ch;
      }
    } else {
      if (ch === '"') {
        inQuotes = true;
      } else if (ch === delim) {
        row.push(cell.trim());
        cell = '';
      } else if (ch === '\r' && next === '\n') {
        row.push(cell.trim());
        if (row.some(function(v) { return v !== ''; })) rows.push(row);
        row = [];
        cell = '';
        i++;
      } else if (ch === '\n' || ch === '\r') {
        row.push(cell.trim());
        if (row.some(function(v) { return v !== ''; })) rows.push(row);
        row = [];
        cell = '';
      } else {
        cell += ch;
      }
    }
  }
  if (cell !== '' || row.length) {
    row.push(cell.trim());
    if (row.some(function(v) { return v !== ''; })) rows.push(row);
  }
  return rows;
}

function escapeHtmlPreview(str) {
  return String(str == null ? '' : str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function renderCsvTable(container, csvText) {
  var rows = parseCsvRows(csvText);
  if (!rows.length) {
    container.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-muted p-4">File CSV kosong atau tidak memiliki data.</div>';
    return;
  }

  var header = rows[0];
  var bodyRows = rows.slice(1);
  var maxShow = 300;
  var shownRows = bodyRows.slice(0, maxShow);

  var infoText = 'Menampilkan ' + shownRows.length + ' dari ' + bodyRows.length + ' baris';
  var html = '<div class="csv-preview-toolbar">';
  html += '<span class="small text-muted fw-semibold">' + infoText + '</span>';
  html += '<input type="search" class="form-control form-control-sm" id="csvPreviewSearch" placeholder="Cari isi tabel..." style="max-width:240px;">';
  html += '</div>';
  html += '<div class="csv-preview-scroll"><table class="csv-preview-table"><thead><tr><th class="csv-no">No</th>';

  header.forEach(function(col) {
    html += '<th>' + escapeHtmlPreview(col || '-') + '</th>';
  });
  html += '</tr></thead><tbody id="csvPreviewTbody">';

  shownRows.forEach(function(r, idx) {
    html += '<tr><td class="csv-no">' + (idx + 1) + '</td>';
    for (var c = 0; c < header.length; c++) {
      html += '<td>' + escapeHtmlPreview(r[c] || '') + '</td>';
    }
    html += '</tr>';
  });
  html += '</tbody></table></div>';

  container.innerHTML = html;

  var searchInput = document.getElementById('csvPreviewSearch');
  if (searchInput) {
    searchInput.addEventListener('input', function() {
      var q = searchInput.value.toLowerCase();
      var trs = container.querySelectorAll('#csvPreviewTbody tr');
      trs.forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
}

function openCatalogPreview(datasetId, fileName, label) {
  var modalEl = document.getElementById('catalogPreviewModal');
  var frame = document.getElementById('catalogPreviewFrame');
  var content = document.getElementById('catalogPreviewContent');
  var loading = document.getElementById('catalogPreviewLoading');
  var title = document.getElementById('catalogPreviewTitle');
  var kop = document.getElementById('csvKopSurat');

  title.textContent = 'Pratinjau ' + label + ' - ' + String(fileName).split(/[\\/]/).pop();

  // Reset tampilan dengan class d-none (agar tidak kalah dengan d-flex Bootstrap)
  if (kop) {
    kop.classList.add('d-none');
    kop.classList.remove('d-flex');
  }

  frame.classList.add('d-none');
  frame.onload = null;
  frame.onerror = null;
  frame.src = 'about:blank';

  content.classList.add('d-none');
  content.classList.remove('d-flex');
  content.innerHTML = '';

  loading.classList.remove('d-none');
  loading.textContent = 'Memuat pratinjau...';

  var ext = String(fileName).split('.').pop().toLowerCase();
  var previewUrl = 'index.php?route=catalog_preview&dataset_id=' +
    encodeURIComponent(datasetId) + '&file=' + encodeURIComponent(fileName);

  bootstrap.Modal.getOrCreateInstance(modalEl).show();

  if (ext === 'csv') {
    fetch(previewUrl, { credentials: 'same-origin' })
      .then(function(r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.text();
      })
      .then(function(text) {
        loading.classList.add('d-none');
        if (kop) {
          kop.classList.remove('d-none');
          kop.classList.add('d-flex');
        }
        content.classList.remove('d-none');
        content.classList.add('d-flex');
        // Jika backend sudah mengirim HTML tabel, tampilkan langsung; jika CSV mentah, render jadi tabel rapi
        // Jika backend sudah mengirim HTML tabel (termasuk <div>), tampilkan langsung
        if (/^\s*(<!doctype|<html|<table|<div)/i.test(text)) {
          var doc = new DOMParser().parseFromString(text, 'text/html');
          var bodyHtml = doc.body ? doc.body.innerHTML : text;
          content.innerHTML = bodyHtml;
        } else {
          renderCsvTable(content, text);
        }
      })
      .catch(function() {
        loading.textContent = 'Pratinjau CSV gagal dimuat. Pastikan file tersedia di server.';
      });
    return;
  }

  if (ext === 'pdf') previewUrl += '#toolbar=0&navpanes=0';

  frame.onload = function() {
    if (frame.src === 'about:blank') return;
    loading.classList.add('d-none');
    frame.classList.remove('d-none');
  };
  frame.onerror = function() {
    loading.textContent = 'Pratinjau gagal dimuat. Silakan coba lagi.';
  };
  frame.src = previewUrl;
}

document.getElementById('catalogPreviewModal')?.addEventListener('hidden.bs.modal', function() {
  var frame = document.getElementById('catalogPreviewFrame');
  var content = document.getElementById('catalogPreviewContent');
  var loading = document.getElementById('catalogPreviewLoading');
  var kop = document.getElementById('csvKopSurat');
  if (kop) {
    kop.classList.add('d-none');
    kop.classList.remove('d-flex');
  }
  frame.src = 'about:blank';
  frame.classList.add('d-none');
  content.innerHTML = '';
  content.classList.add('d-none');
  content.classList.remove('d-flex');
  loading.classList.remove('d-none');
  loading.textContent = 'Memuat pratinjau...';
});

function openDownloadRequest(datasetId) {
  var data = window.catalogDownloadFiles;
  if (!data || Number(data.datasetId) !== Number(datasetId)) {
    alert('Daftar file belum tersedia. Silakan buka kembali detail dataset.');
    return;
  }

  document.getElementById('downloadDatasetId').value = datasetId;
  var container = document.getElementById('downloadFileOptions');
  container.innerHTML = '';

  var groups = [
    {label: 'File CSV', files: data.csv},
    {label: 'File Excel', files: data.excel || []},
    {label: 'File PDF', files: data.pdf},
    {label: 'File DOC/DOCX', files: data.doc}
  ];
  var count = 0;

  groups.forEach(function(group) {
    if (!group.files.length) return;
    var heading = document.createElement('div');
    heading.className = 'fw-semibold small mt-2 mb-2';
    heading.textContent = group.label;
    container.appendChild(heading);

    group.files.forEach(function(file) {
      count++;
      var wrapper = document.createElement('div');
      wrapper.className = 'form-check mb-2';

      var checkbox = document.createElement('input');
      checkbox.type = 'checkbox';
      checkbox.className = 'form-check-input';
      checkbox.name = 'files[]';
      checkbox.value = file;
      checkbox.id = 'download_file_' + count;

      var label = document.createElement('label');
      label.className = 'form-check-label small';
      label.htmlFor = checkbox.id;
      label.textContent = file.split(/[\\\\/]/).pop();

      wrapper.appendChild(checkbox);
      wrapper.appendChild(label);
      container.appendChild(wrapper);
    });
  });

  if (!count) {
    container.textContent = 'Tidak ada file yang tersedia.';
    return;
  }

  bootstrap.Modal.getOrCreateInstance(document.getElementById('catalogDetailModal')).hide();
  bootstrap.Modal.getOrCreateInstance(document.getElementById('downloadRequestModal')).show();
}

document.addEventListener('DOMContentLoaded', function() {
  var form = document.getElementById('downloadRequestForm');
  if (!form) return;

  var modalEl = document.getElementById('downloadRequestModal');
  var fileOptions = document.getElementById('downloadFileOptions');
  var submitButton = form.querySelector('button[type="submit"]');
  var defaultButtonHtml = submitButton ? submitButton.innerHTML : '';
  var errorBox = null;

  function showDownloadError(message) {
    if (!errorBox) {
      errorBox = document.createElement('div');
      errorBox.id = 'downloadRequestError';
      errorBox.className = 'alert alert-danger small mb-3';
      errorBox.setAttribute('role', 'alert');
      var modalBody = form.querySelector('.modal-body');
      if (modalBody) modalBody.insertBefore(errorBox, modalBody.firstChild);
    }
    errorBox.textContent = message;
    errorBox.style.display = '';
  }

  function clearDownloadError() {
    if (errorBox) {
      errorBox.textContent = '';
      errorBox.style.display = 'none';
    }
  }

  function getServerErrorMessage(responseText) {
    try {
      var parsed = new DOMParser().parseFromString(responseText, 'text/html');
      var serverMessage = parsed.querySelector('.box p');
      if (serverMessage && serverMessage.textContent.trim()) {
        return serverMessage.textContent.trim();
      }
    } catch (err) {
      // Gunakan pesan umum jika respons server tidak dapat dibaca sebagai HTML.
    }
    return 'Permohonan unduhan belum berhasil diproses. Silakan periksa kembali data dan coba lagi.';
  }

  form.addEventListener('submit', async function(e) {
    var selected = form.querySelectorAll('input[name="files[]"]:checked');
    if (!selected.length) {
      e.preventDefault();
      alert('Silakan pilih minimal satu file yang ingin diunduh.');
      return;
    }

    // Kirim form melalui fetch agar halaman katalog tetap terbuka saat file diunduh.
    e.preventDefault();
    if (form.dataset.submitting === '1') return;

    form.dataset.submitting = '1';
    clearDownloadError();
    if (submitButton) {
      submitButton.disabled = true;
      submitButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses unduhan...';
    }

    try {
      var response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': '*/*'
        }
      });

      var disposition = response.headers.get('Content-Disposition') || '';
      if (!response.ok || !/attachment/i.test(disposition)) {
        var responseText = await response.text();
        throw new Error(getServerErrorMessage(responseText));
      }

      var blob = await response.blob();
      if (!blob || blob.size === 0) {
        throw new Error('File unduhan kosong atau tidak berhasil dibuat. Silakan coba lagi.');
      }

      var fileName = 'unduhan-satria-brida';
      var fileNameMatch = disposition.match(/filename="?([^";]+)"?/i);
      if (fileNameMatch && fileNameMatch[1]) {
        try {
          fileName = decodeURIComponent(fileNameMatch[1]);
        } catch (err) {
          fileName = fileNameMatch[1];
        }
      }

      var objectUrl = URL.createObjectURL(blob);
      var downloadLink = document.createElement('a');
      downloadLink.href = objectUrl;
      downloadLink.download = fileName;
      downloadLink.style.display = 'none';
      document.body.appendChild(downloadLink);
      downloadLink.click();
      downloadLink.remove();
      window.setTimeout(function() { URL.revokeObjectURL(objectUrl); }, 60000);

      // Hanya reset setelah server mengembalikan file unduhan dengan sukses.
      form.reset();
      form.dataset.submitting = '0';
      if (fileOptions) {
        fileOptions.innerHTML = '<div class="text-muted small">Daftar file akan ditampilkan di sini.</div>';
      }
      var datasetInput = document.getElementById('downloadDatasetId');
      if (datasetInput) datasetInput.value = '';
      window.catalogDownloadFiles = null;
      clearDownloadError();

      if (modalEl && window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      }
    } catch (err) {
      showDownloadError(err && err.message ? err.message : 'Unduhan gagal diproses. Silakan coba lagi.');
      form.dataset.submitting = '0';
    } finally {
      if (submitButton) {
        submitButton.disabled = false;
        submitButton.innerHTML = defaultButtonHtml;
      }
    }
  });
});

document.addEventListener('DOMContentLoaded', function() {
  var filterForm = document.getElementById('catalogFilterForm');
  var searchInput = document.getElementById('catalogSearchInput');
  var catSelect = document.getElementById('catalogCategorySelect');
  var debounceTimer;

  if (filterForm && searchInput) {
    searchInput.addEventListener('input', function() {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(function() {
        filterForm.submit();
      }, 400);
    });
  }

  if (filterForm && catSelect) {
    catSelect.addEventListener('change', function() {
      filterForm.submit();
    });
  }
});

</script>