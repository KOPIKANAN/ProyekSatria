<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dataset">Manajemen Dataset</a></span>
    <span class="breadcrumb-item active">Edit Dataset</span>
  </nav>
  <div class="page-title">Edit Dataset</div>
  <div class="page-subtitle"><?php echo htmlspecialchars($dataset['title'] ?? ''); ?></div>
</div>
<form method="post" action="index.php?route=dataset&action=update" enctype="multipart/form-data">
  <input type="hidden" name="id" value="<?php echo $dataset['id']; ?>">
  <div class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Judul Dataset</label>
      <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($dataset['title']); ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Kategori</label>
      <select name="category" class="form-select" required>
        <?php
        $allOpts = ['Invensi Inovasi', 'Litbangjirap', 'Sekretariat'];
        $filtered = is_array($allowedCategories ?? null) ? $allowedCategories : $allOpts;
        $cur = trim((string)($dataset['category'] ?? ''));
        foreach ($filtered as $o) {
          $sel = ($cur === $o) ? 'selected' : '';
          echo '<option value="' . htmlspecialchars($o) . '" ' . $sel . '>' . htmlspecialchars($o) . '</option>';
        }
        ?>
      </select>
    </div>
    <?php if (strtolower(trim($_SESSION['user']['role'] ?? '')) === 'super_admin'): ?>
    <div class="col-md-6">
      <label class="form-label">Divisi Pemilik Data</label>
      <select name="target_divisi" class="form-select" required>
        <?php $curDivisi = strtolower(trim((string)($dataset['target_divisi'] ?? ''))); ?>
        <option value="sekretariat" <?php echo $curDivisi === 'sekretariat' ? 'selected' : ''; ?>>Sekretariat</option>
        <option value="inovasi" <?php echo $curDivisi === 'inovasi' ? 'selected' : ''; ?>>Invensi Inovasi</option>
        <option value="litbang" <?php echo $curDivisi === 'litbang' ? 'selected' : ''; ?>>Litbangjirap</option>
      </select>
      <div class="form-text">Karena admin bisa mengisi data lintas divisi, pilih divisi pemilik sebenarnya supaya dataset ini muncul di katalog divisi yang benar.</div>
    </div>
    <?php endif; ?>
    <div class="col-md-12">
      <label class="form-label">Deskripsi</label>
      <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($dataset['description']); ?></textarea>
    </div>
    <div class="col-md-3">
      <label class="form-label">Tahun</label>
      <input type="number" name="tahun_data" class="form-control" value="<?php echo htmlspecialchars($dataset['tahun_data'] ?? $dataset['year']); ?>" required>
    </div>
    <div class="col-md-3">
      <label class="form-label">Instansi</label>
      <input type="text" name="agency" class="form-control" value="<?php echo htmlspecialchars($dataset['agency']); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Peneliti</label>
      <input type="text" name="researcher" class="form-control" value="<?php echo htmlspecialchars($dataset['researcher']); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Lokasi</label>
      <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($dataset['location']); ?>">
    </div>
    <div class="col-12">
      <div class="card">
        <div class="card-header">Data Cepat Dashboard</div>
        <div class="card-body">
          <div class="form-text mb-2">Satu dataset boleh mengisi lebih dari satu Data Cepat sekaligus. Tambah baris kalau perlu.</div>
          <div id="metricRows">
            <?php $existingMetrics = $datasetMetrics ?? []; ?>
            <?php if (empty($existingMetrics)): ?>
              <div class="row g-2 align-items-end metric-row mb-2">
                <div class="col-md-5">
                  <label class="form-label">Jenis Data Cepat</label>
                  <select name="metric_type[]" class="form-select" onchange="toggleNewMetricInput(this)">
                    <option value="">-- Tidak ditampilkan di Data Cepat --</option>
                    <?php foreach (Dataset::dashboardMetricOptions() as $val => $label): ?>
                      <option value="<?php echo $val; ?>"><?php echo htmlspecialchars($label); ?></option>
                    <?php endforeach; ?>
                    <option value="__new__">+ Jenis Data Cepat baru...</option>
                  </select>
                  <input type="text" name="metric_type_new[]" class="form-control mt-1 d-none" placeholder="Nama jenis Data Cepat baru, mis. Kegiatan">
                  <div class="metric-new-icon-wrap d-none mt-2 p-2 border rounded">
                    <label class="form-label mb-1">Sumber Ikon Jenis Baru</label>
                    <select name="metric_icon_source[]" class="form-select form-select-sm metric-icon-source mb-2" onchange="toggleMetricIconSource(this)">
                      <option value="builtin">Pilih ikon bawaan program</option>
                      <option value="upload">Upload ikon sendiri</option>
                    </select>
                    <select name="metric_icon_builtin[]" class="form-select form-select-sm metric-icon-builtin">
                      <?php foreach (Dataset::builtinMetricIconChoices() as $iconClass => $iconLabel): ?>
                        <option value="<?php echo htmlspecialchars($iconClass); ?>"><?php echo htmlspecialchars($iconLabel); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input type="file" name="metric_icon_file[]" class="form-control form-control-sm metric-icon-upload d-none" accept=".png,.jpg,.jpeg,.webp,.svg">
                    <div class="form-text">Ikon bawaan: pilih dari daftar. Upload sendiri: PNG/JPG/WEBP/SVG, maks 1MB.</div>
                  </div>
                </div>
                <div class="col-md-5">
                  <label class="form-label">Jumlah untuk Data Cepat</label>
                  <input type="number" name="metric_value[]" class="form-control" min="0" step="any" placeholder="Contoh: 3,91">
                </div>
                <div class="col-md-2">
                  <button type="button" class="btn btn-outline-danger w-100" onclick="removeMetricRow(this)">Hapus</button>
                </div>
              </div>
            <?php else: ?>
              <?php foreach ($existingMetrics as $m): ?>
                <div class="row g-2 align-items-end metric-row mb-2">
                  <div class="col-md-5">
                    <label class="form-label">Jenis Data Cepat</label>
                    <select name="metric_type[]" class="form-select" onchange="toggleNewMetricInput(this)">
                      <option value="">-- Tidak ditampilkan di Data Cepat --</option>
                      <?php foreach (Dataset::dashboardMetricOptions() as $val => $label): ?>
                        <option value="<?php echo $val; ?>" <?php echo (($m['metric_type'] ?? '') === $val) ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                      <?php endforeach; ?>
                      <option value="__new__">+ Jenis Data Cepat baru...</option>
                    </select>
                    <input type="text" name="metric_type_new[]" class="form-control mt-1 d-none" placeholder="Nama jenis Data Cepat baru, mis. Kegiatan">
                  <div class="metric-new-icon-wrap d-none mt-2 p-2 border rounded">
                    <label class="form-label mb-1">Sumber Ikon Jenis Baru</label>
                    <select name="metric_icon_source[]" class="form-select form-select-sm metric-icon-source mb-2" onchange="toggleMetricIconSource(this)">
                      <option value="builtin">Pilih ikon bawaan program</option>
                      <option value="upload">Upload ikon sendiri</option>
                    </select>
                    <select name="metric_icon_builtin[]" class="form-select form-select-sm metric-icon-builtin">
                      <?php foreach (Dataset::builtinMetricIconChoices() as $iconClass => $iconLabel): ?>
                        <option value="<?php echo htmlspecialchars($iconClass); ?>"><?php echo htmlspecialchars($iconLabel); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input type="file" name="metric_icon_file[]" class="form-control form-control-sm metric-icon-upload d-none" accept=".png,.jpg,.jpeg,.webp,.svg">
                    <div class="form-text">Ikon bawaan: pilih dari daftar. Upload sendiri: PNG/JPG/WEBP/SVG, maks 1MB.</div>
                  </div>
                  </div>
                  <div class="col-md-5">
                    <label class="form-label">Jumlah untuk Data Cepat</label>
                    <input type="number" name="metric_value[]" class="form-control" min="0" step="any" placeholder="Contoh: 3,91">
                  </div>
                  <div class="col-md-2">
                    <button type="button" class="btn btn-outline-danger w-100" onclick="removeMetricRow(this)">Hapus</button>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          <button type="button" class="btn btn-sm btn-secondary" onclick="addMetricRow()">+ Tambah Data Cepat Lain</button>
          <div class="form-text mt-2">Pilih <strong>"+ Jenis Data Cepat baru..."</strong> kalau jenis yang kamu butuhkan belum ada di daftar. Jenis baru otomatis muncul jadi pilihan untuk dataset lain juga, dan langsung tampil sebagai kartu KPI di dashboard.</div>
          <template id="metricRowTemplate">
            <div class="row g-2 align-items-end metric-row mb-2">
              <div class="col-md-5">
                <label class="form-label">Jenis Data Cepat</label>
                <select name="metric_type[]" class="form-select" onchange="toggleNewMetricInput(this)">
                  <option value="">-- Tidak ditampilkan di Data Cepat --</option>
                  <?php foreach (Dataset::dashboardMetricOptions() as $val => $label): ?>
                    <option value="<?php echo $val; ?>"><?php echo htmlspecialchars($label); ?></option>
                  <?php endforeach; ?>
                  <option value="__new__">+ Jenis Data Cepat baru...</option>
                </select>
                <input type="text" name="metric_type_new[]" class="form-control mt-1 d-none" placeholder="Nama jenis Data Cepat baru, mis. Kegiatan">
                  <div class="metric-new-icon-wrap d-none mt-2 p-2 border rounded">
                    <label class="form-label mb-1">Sumber Ikon Jenis Baru</label>
                    <select name="metric_icon_source[]" class="form-select form-select-sm metric-icon-source mb-2" onchange="toggleMetricIconSource(this)">
                      <option value="builtin">Pilih ikon bawaan program</option>
                      <option value="upload">Upload ikon sendiri</option>
                    </select>
                    <select name="metric_icon_builtin[]" class="form-select form-select-sm metric-icon-builtin">
                      <?php foreach (Dataset::builtinMetricIconChoices() as $iconClass => $iconLabel): ?>
                        <option value="<?php echo htmlspecialchars($iconClass); ?>"><?php echo htmlspecialchars($iconLabel); ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input type="file" name="metric_icon_file[]" class="form-control form-control-sm metric-icon-upload d-none" accept=".png,.jpg,.jpeg,.webp,.svg">
                    <div class="form-text">Ikon bawaan: pilih dari daftar. Upload sendiri: PNG/JPG/WEBP/SVG, maks 1MB.</div>
                  </div>
              </div>
              <div class="col-md-5">
                <label class="form-label">Jumlah untuk Data Cepat</label>
                <input type="number" name="metric_value[]" class="form-control" min="0" step="any" placeholder="Contoh: 3,91">
              </div>
              <div class="col-md-2">
                <button type="button" class="btn btn-outline-danger w-100" onclick="removeMetricRow(this)">Hapus</button>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <label class="form-label">File Dataset (boleh lebih dari satu)</label>
      <input type="file" name="file[]" class="form-control" accept=".xls,.xlsx,.csv,.zip,.doc,.docx" multiple>
      <?php if (!empty($datasetFiles ?? [])): ?>
        <div class="mt-2">
          <div class="text-muted small mb-1">File tersimpan</div>
          <div class="list-group">
            <?php foreach ($datasetFiles as $df): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="text-truncate"><?php echo htmlspecialchars($df['file_path'] ?? ''); ?></div>
                <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_file_<?php echo intval($df['id'] ?? 0); ?>">Hapus</button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php elseif (!empty($dataset['file_path'])): ?>
        <small class="text-muted">Saat ini: <?php echo htmlspecialchars($dataset['file_path']); ?></small>
      <?php endif; ?>
    </div>
    <div class="col-md-4">
      <label class="form-label">File Data Word</label>
      <input type="file" name="metadata[]" class="form-control" accept=".doc,.docx" multiple>
      <?php if (!empty($datasetDocs ?? [])): ?>
        <div class="mt-2">
          <div class="text-muted small mb-1">Dokumen tersimpan</div>
          <div class="list-group">
            <?php foreach ($datasetDocs as $dd): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="text-truncate"><?php echo htmlspecialchars($dd['file_path'] ?? ''); ?></div>
                <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_doc_<?php echo intval($dd['id'] ?? 0); ?>">Hapus</button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php elseif (!empty($dataset['metadata_path'])): ?>
        <small class="text-muted">Saat ini: <?php echo htmlspecialchars($dataset['metadata_path']); ?></small>
      <?php endif; ?>
    </div>
    <div class="col-md-4">
      <label class="form-label">Upload File PDF (boleh lebih dari satu)</label>
      <input type="file" name="pdf[]" class="form-control" accept=".pdf" multiple>
      <?php if (!empty($datasetPdfs ?? [])): ?>
        <div class="mt-2">
          <div class="text-muted small mb-1">File PDF tersimpan</div>
          <div class="list-group">
            <?php foreach ($datasetPdfs as $dpf): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="text-truncate"><?php echo htmlspecialchars($dpf['file_path'] ?? ''); ?></div>
                <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_pdf_<?php echo intval($dpf['id'] ?? 0); ?>">Hapus</button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php elseif (!empty($dataset['pdf_path'])): ?>
        <small class="text-muted">Saat ini: <?php echo htmlspecialchars($dataset['pdf_path']); ?></small>
      <?php endif; ?>
    </div>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Update</button>
    <a class="btn btn-secondary" href="index.php?route=dataset">Kembali</a>
  </div>
</form>
<script>
function addMetricRow() {
  var tpl = document.getElementById('metricRowTemplate');
  document.getElementById('metricRows').appendChild(tpl.content.cloneNode(true));
}
function removeMetricRow(btn) {
  var rows = document.querySelectorAll('#metricRows .metric-row');
  var row = btn.closest('.metric-row');
  if (rows.length <= 1) {
    row.querySelector('select').value = '';
    row.querySelector('input').value = '';
    var newInput = row.querySelector('input[name="metric_type_new[]"]');
    if (newInput) { newInput.classList.add('d-none'); newInput.value = ''; }
    resetNewMetricIconWrap(row);
    return;
  }
  row.remove();
}
// Menampilkan/menyembunyikan kolom nama jenis baru + kolom Sumber Ikon
// (dipakai bareng dengan halaman Kelola Data Cepat) saat opsi
// "+ Jenis Data Cepat baru..." dipilih di salah satu baris.
function toggleNewMetricInput(select) {
  var row = select.closest('.metric-row');
  var input = row.querySelector('input[name="metric_type_new[]"]');
  var iconWrap = row.querySelector('.metric-new-icon-wrap');
  if (select.value === '__new__') {
    input.classList.remove('d-none');
    input.focus();
    if (iconWrap) iconWrap.classList.remove('d-none');
  } else {
    input.classList.add('d-none');
    input.value = '';
    if (iconWrap) resetNewMetricIconWrap(row);
  }
}
function resetNewMetricIconWrap(row) {
  var iconWrap = row.querySelector('.metric-new-icon-wrap');
  if (!iconWrap) return;
  iconWrap.classList.add('d-none');
  var sourceSelect = iconWrap.querySelector('.metric-icon-source');
  var builtinSelect = iconWrap.querySelector('.metric-icon-builtin');
  var uploadInput = iconWrap.querySelector('.metric-icon-upload');
  if (sourceSelect) sourceSelect.value = 'builtin';
  if (builtinSelect) builtinSelect.classList.remove('d-none');
  if (uploadInput) { uploadInput.classList.add('d-none'); uploadInput.value = ''; }
}
// Sama seperti toggle "Sumber Ikon" di halaman Kelola Data Cepat: pilih
// ikon bawaan program (dropdown) atau upload gambar ikon sendiri.
function toggleMetricIconSource(select) {
  var wrap = select.closest('.metric-new-icon-wrap');
  var builtinSelect = wrap.querySelector('.metric-icon-builtin');
  var uploadInput = wrap.querySelector('.metric-icon-upload');
  var isUpload = select.value === 'upload';
  builtinSelect.classList.toggle('d-none', isUpload);
  uploadInput.classList.toggle('d-none', !isUpload);
  if (!isUpload) uploadInput.value = '';
}
</script>

<?php if (!empty($datasetFiles ?? [])): ?>
  <?php foreach ($datasetFiles as $df): ?>
    <form id="delete_file_<?php echo intval($df['id'] ?? 0); ?>" method="post" action="index.php?route=dataset&action=delete_file" class="d-none">
      <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
      <input type="hidden" name="file_id" value="<?php echo intval($df['id'] ?? 0); ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($datasetDocs ?? [])): ?>
  <?php foreach ($datasetDocs as $dd): ?>
    <form id="delete_doc_<?php echo intval($dd['id'] ?? 0); ?>" method="post" action="index.php?route=dataset&action=delete_doc" class="d-none">
      <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
      <input type="hidden" name="doc_id" value="<?php echo intval($dd['id'] ?? 0); ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($datasetPdfs ?? [])): ?>
  <?php foreach ($datasetPdfs as $dpf): ?>
    <form id="delete_pdf_<?php echo intval($dpf['id'] ?? 0); ?>" method="post" action="index.php?route=dataset&action=delete_pdf" class="d-none">
      <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
      <input type="hidden" name="pdf_id" value="<?php echo intval($dpf['id'] ?? 0); ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>