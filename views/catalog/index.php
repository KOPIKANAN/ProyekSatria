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

<form class="row g-2 mb-3" method="get" action="index.php">
  <input type="hidden" name="route" value="catalog">
  <div class="col-md-6">
    <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" class="form-control" placeholder="Cari data riset atau inovasi...">
  </div>
  <div class="col-md-4">
    <select name="category" class="form-select">
      <option value="">Semua Bidang</option>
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
  <div class="col-md-2">
    <button class="btn btn-primary w-100" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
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

<script>
var _activeCatalogDropdown = null;

function toggleYearDropdown(btn) {
  var cardId = btn.getAttribute('data-card');
  var el = document.getElementById(cardId + '_years');
  if (!el) return;

  if (_activeCatalogDropdown && _activeCatalogDropdown !== el) {
    _activeCatalogDropdown.classList.remove('open');
    var prevBtn = _activeCatalogDropdown.closest('.card-body').querySelector('.catalog-detail-btn');
    if (prevBtn) { prevBtn.classList.remove('btn-primary'); prevBtn.classList.add('btn-outline-primary'); }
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
  if (_activeCatalogDropdown && !e.target.closest('.catalog-year-dropdown') && !e.target.closest('.catalog-detail-btn')) {
    _activeCatalogDropdown.classList.remove('open');
    var prevBtn = _activeCatalogDropdown.closest('.card-body').querySelector('.catalog-detail-btn');
    if (prevBtn) { prevBtn.classList.remove('btn-primary'); prevBtn.classList.add('btn-outline-primary'); }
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

  fetch('index.php?route=api/catalog_detail&id=' + id)
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (!d) return;
      var dl = document.getElementById('modalCatalogDownloads');
      var file = d.file_path || '';
      var meta = d.metadata_path || '';
      var pdf = d.pdf_path || '';
      var csvFiles = (d.csv_files || []).slice();
      var pdfFiles = (d.pdfs || []).slice();
      var docFiles = (d.docs || []).slice();
      var fileExt = file ? file.split('.').pop().toLowerCase() : '';
      if (fileExt === 'csv' && csvFiles.indexOf(file) === -1) csvFiles.push(file);
      else if (fileExt === 'pdf' && pdfFiles.indexOf(pdf) === -1) pdfFiles.push(file);
      else if ((fileExt === 'doc' || fileExt === 'docx') && docFiles.indexOf(file) === -1) docFiles.push(file);
      if (pdf && pdfFiles.indexOf(pdf) === -1) pdfFiles.push(pdf);

      var hasAnyFile = csvFiles.length || pdfFiles.length || docFiles.length;
      if (!hasAnyFile) {
        dl.innerHTML = '<span class="text-muted small">Belum ada dokumen untuk dilihat.</span>';
        return;
      }
      if (!d.can_view) {
        dl.innerHTML = '<span class="text-muted small">Data ini hanya bisa diunduh oleh pihak terkait (silakan login dengan akun yang berwenang).</span>';
        return;
      }

      // Satu tombol rapi per jenis file. Kalau berhak unduh -> tombol "Unduh"
      // langsung ke route=download. Kalau cuma pengunjung publik yang belum
      // login (belum berhak unduh, hanya berhak lihat) -> tombol jadi "Lihat"
      // ke route=preview, supaya tetap bisa melihat isinya tanpa harus login.
      var html = '';
      function addFileButton(label, fileVal) {
        if (!fileVal) return;
        if (d.can_download) {
          html += '<a class="btn btn-primary btn-sm" href="index.php?route=download&file=' + encodeURIComponent(fileVal) + '"><i class="bi bi-download me-1"></i>Unduh ' + label + '</a>';
        } else {
          html += '<a class="btn btn-outline-primary btn-sm" href="index.php?route=preview&file=' + encodeURIComponent(fileVal) + '" target="_blank" rel="noopener"><i class="bi bi-eye me-1"></i>Lihat ' + label + '</a>';
        }
      }
      addFileButton('CSV', csvFiles[0]);
      addFileButton('PDF', pdfFiles[0]);
      addFileButton('DOCX', docFiles[0]);
      dl.innerHTML = html;
    })
    .catch(function() {});

  var modal = new bootstrap.Modal(document.getElementById('catalogDetailModal'));
  modal.show();
}
</script>
