<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
    <span class="breadcrumb-item active">Kelola Data Cepat</span>
  </nav>
  <div class="page-title">Kelola Data Cepat Dashboard</div>
  <div class="page-subtitle">Pilih jenis "Data Cepat" (kartu KPI) mana saja yang tampil di dashboard, termasuk jenis baru yang dibuat lewat form Tambah/Ubah Dataset. Urutan centang menentukan urutan tampil di dashboard.</div>
</div>

<?php if (!empty($_GET['saved']) && empty($_GET['added'])): ?>
  <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Pengaturan Data Cepat berhasil disimpan.</div>
<?php endif; ?>
<?php if (!empty($_GET['added'])): ?>
  <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>Jenis Data Cepat baru berhasil ditambahkan.</div>
<?php endif; ?>
<?php if (!empty($_GET['error_msg'])): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i><?php echo htmlspecialchars($_GET['error_msg']); ?></div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-header">Tambah Data Cepat Baru</div>
  <div class="card-body">
    <div class="form-text mb-3">
      Buat jenis "Data Cepat" (kartu KPI) baru langsung dari sini, tanpa harus lewat form Tambah Dataset.
      Jenis baru otomatis langsung tampil di dashboard dan bisa dipilih saat mengisi dataset.
    </div>
    <form method="post" action="index.php?route=dashboard_metrics" enctype="multipart/form-data" id="addMetricTypeForm">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="new_metric_label">Nama Jenis Data Cepat</label>
          <input type="text" class="form-control" id="new_metric_label" name="new_metric_label" placeholder="mis. Kegiatan Sosialisasi" required>
        </div>
        <div class="col-md-6">
          <label class="form-label d-block">Sumber Ikon</label>
          <div class="d-flex gap-3">
            <div class="form-check">
              <input class="form-check-input" type="radio" name="new_metric_icon_source" id="iconSourceBuiltin" value="builtin" checked>
              <label class="form-check-label" for="iconSourceBuiltin">Pilih ikon bawaan program</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="new_metric_icon_source" id="iconSourceUpload" value="upload">
              <label class="form-check-label" for="iconSourceUpload">Upload ikon sendiri</label>
            </div>
          </div>
        </div>
        <div class="col-md-6" id="builtinIconWrap">
          <label class="form-label" for="new_metric_icon_builtin">Ikon Bawaan</label>
          <select class="form-select" id="new_metric_icon_builtin" name="new_metric_icon_builtin">
            <?php foreach (Dataset::builtinMetricIconChoices() as $iconClass => $iconLabel): ?>
              <option value="<?php echo htmlspecialchars($iconClass); ?>"><?php echo htmlspecialchars($iconLabel); ?> (<?php echo htmlspecialchars($iconClass); ?>)</option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Ikon disediakan oleh program (Bootstrap Icons), tidak perlu upload apa pun.</div>
        </div>
        <div class="col-md-6 d-none" id="uploadIconWrap">
          <label class="form-label" for="new_metric_icon_file">File Gambar Ikon</label>
          <input type="file" class="form-control" id="new_metric_icon_file" name="new_metric_icon_file" accept=".png,.jpg,.jpeg,.webp,.svg">
          <div class="form-text">Format PNG/JPG/WEBP/SVG, maksimal 1MB. Sebaiknya gambar persegi (mis. 64x64px) agar rapi di kartu KPI.</div>
        </div>
      </div>
      <button type="submit" name="add_metric_type" value="1" class="btn btn-primary mt-3"><i class="bi bi-plus-circle me-1"></i>Tambah Data Cepat</button>
    </form>
  </div>
</div>

<script>
(function () {
  var builtinRadio = document.getElementById('iconSourceBuiltin');
  var uploadRadio = document.getElementById('iconSourceUpload');
  var builtinWrap = document.getElementById('builtinIconWrap');
  var uploadWrap = document.getElementById('uploadIconWrap');
  var uploadInput = document.getElementById('new_metric_icon_file');
  function sync() {
    var isUpload = uploadRadio.checked;
    builtinWrap.classList.toggle('d-none', isUpload);
    uploadWrap.classList.toggle('d-none', !isUpload);
    if (!isUpload) uploadInput.value = '';
  }
  builtinRadio.addEventListener('change', sync);
  uploadRadio.addEventListener('change', sync);
  sync();
})();
</script>

<div class="card">
  <div class="card-header">Jenis Data Cepat yang Ditampilkan</div>
  <div class="card-body">
    <div class="form-text mb-3">
      Centang jenis yang ingin ditampilkan sebagai kartu KPI di dashboard. Tidak dicentang berarti disembunyikan dari dashboard,
      tapi datanya tetap tersimpan dan tetap bisa dipilih saat mengisi dataset. Seret (drag) baris untuk mengubah urutan tampil.
    </div>
    <form method="post" action="index.php?route=dashboard_metrics">
      <ul id="metricSortList" class="list-group mb-3">
        <?php
          // Urutan tampil awal: yang sudah aktif dulu (sesuai urutan tersimpan), lalu yang belum aktif di bawahnya.
          $orderedKeys = array_merge($visibleKeys, $hiddenKeys);
        ?>
        <?php foreach ($orderedKeys as $key): ?>
          <?php $meta = $allMeta[$key] ?? ['label' => $key, 'icon' => 'bi-graph-up']; ?>
          <?php $isVisible = in_array($key, $visibleKeys, true); ?>
          <li class="list-group-item d-flex align-items-center gap-3" draggable="true" data-key="<?php echo htmlspecialchars($key); ?>">
            <i class="bi bi-grip-vertical text-muted" style="cursor:grab;"></i>
            <div class="form-check form-switch mb-0 flex-grow-1 d-flex align-items-center gap-2">
              <input class="form-check-input" type="checkbox" role="switch" name="metric_keys[]" value="<?php echo htmlspecialchars($key); ?>" id="mk_<?php echo htmlspecialchars($key); ?>" <?php echo $isVisible ? 'checked' : ''; ?>>
              <label class="form-check-label d-flex align-items-center gap-2" for="mk_<?php echo htmlspecialchars($key); ?>">
                <?php echo Dataset::metricIconHtml($meta); ?>
                <span class="metric-label-text"><?php echo htmlspecialchars($meta['label']); ?></span>
              </label>
            </div>

            <?php
              $rawCurrent = $metricValues[$key] ?? 0;
              $displayCurrent = dc_val($rawCurrent);
              if ($displayCurrent === '-') $displayCurrent = '0';
              $inputVal = str_replace('.', '', $displayCurrent);
            ?>
            <div style="width: 140px;">
              <input type="text"
                     class="form-control form-control-sm text-end"
                     name="metric_values[<?php echo htmlspecialchars($key); ?>]"
                     value="<?php echo htmlspecialchars($inputVal); ?>"
                     placeholder="Contoh: 3,91"
                     title="Nilai angka (bisa pakai koma atau titik untuk desimal)">
            </div>
            
            <div class="d-flex gap-1">
              <button type="button" class="btn btn-sm btn-outline-primary" title="Edit Nama"
                      onclick="openRenameMetricModal('<?php echo htmlspecialchars($key, ENT_QUOTES); ?>', '<?php echo htmlspecialchars($meta['label'], ENT_QUOTES); ?>')">
                <i class="bi bi-pencil"></i>
              </button>
              <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus"
                      onclick="submitDeleteMetric('<?php echo htmlspecialchars($key, ENT_QUOTES); ?>', '<?php echo htmlspecialchars($meta['label'], ENT_QUOTES); ?>')">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="form-text mb-3">Belum pernah diatur sebelumnya? Secara default semua jenis akan tampil.</div>
      <div class="d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Simpan Pengaturan</button>
        <button class="btn btn-outline-secondary" type="submit" name="reset_all" value="1" onclick="return confirm('Tampilkan SEMUA jenis Data Cepat (termasuk yang sedang disembunyikan)? Ini tidak menghapus data, hanya mengembalikan tampilan dashboard seperti semula.');"><i class="bi bi-arrow-counterclockwise me-1"></i>Tampilkan Semua</button>
      </div>
    </form>
  </div>
</div>

<script>
// Drag-and-drop native sederhana untuk mengubah urutan <li> pada #metricSortList.
// Urutan input checkbox di DOM = urutan submit = urutan tampil di dashboard,
// jadi tidak perlu field hidden tambahan untuk urutan.
(function () {
  var list = document.getElementById('metricSortList');
  if (!list) return;
  var dragEl = null;
  list.addEventListener('dragstart', function (e) {
    var li = e.target.closest('li');
    if (!li) return;
    dragEl = li;
    e.dataTransfer.effectAllowed = 'move';
  });
  list.addEventListener('dragover', function (e) {
    e.preventDefault();
    var target = e.target.closest('li');
    if (!target || target === dragEl) return;
    var rect = target.getBoundingClientRect();
    var before = (e.clientY - rect.top) < rect.height / 2;
    list.insertBefore(dragEl, before ? target : target.nextSibling);
  });
})();
</script>

<!-- Form hidden untuk Hapus jenis Data Cepat -->
<form method="post" action="index.php?route=dashboard_metrics" id="deleteMetricForm" class="d-none">
  <input type="hidden" name="delete_metric" value="1">
  <input type="hidden" name="metric_key" id="deleteMetricKey">
</form>

<!-- Modal Edit Nama jenis Data Cepat -->
<div class="modal fade" id="renameMetricModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="index.php?route=dashboard_metrics" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Nama Data Cepat</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="rename_metric" value="1">
        <input type="hidden" name="metric_key" id="renameMetricKey">
        <label class="form-label" for="renameMetricLabel">Nama Baru</label>
        <input type="text" class="form-control" name="new_label" id="renameMetricLabel" required>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Nama</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRenameMetricModal(key, currentLabel) {
  document.getElementById('renameMetricKey').value = key;
  document.getElementById('renameMetricLabel').value = currentLabel;
  var modalEl = document.getElementById('renameMetricModal');
  var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  modal.show();
}

function submitDeleteMetric(key, label) {
  if (!confirm('Hapus jenis Data Cepat "' + label + '"? Semua angka untuk jenis ini juga akan dihapus dari dashboard.')) return;
  document.getElementById('deleteMetricKey').value = key;
  document.getElementById('deleteMetricForm').submit();
}
</script>
