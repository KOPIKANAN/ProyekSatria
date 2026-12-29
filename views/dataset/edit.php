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
                    <input type="number" name="metric_value[]" class="form-control" min="0" step="any" placeholder="Contoh: 3,91" value="<?php echo htmlspecialchars($m['metric_value'] ?? ''); ?>">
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
    <?php $isSuperAdminEdit = strtolower(trim($_SESSION['user']['role'] ?? '')) === 'super_admin'; ?>
    <div class="col-md-4">
      <label class="form-label"><?php echo $isSuperAdminEdit ? 'File Dataset' : 'File Dataset (boleh lebih dari satu)'; ?></label>
      <?php if (!$isSuperAdminEdit): ?>
        <input type="file" name="file[]" class="form-control" accept=".xls,.xlsx,.csv,.zip,.doc,.docx" multiple>
      <?php endif; ?>
      <?php if (!empty($datasetFiles ?? [])): ?>
        <div class="mt-2">
          <div class="text-muted small mb-1">File tersimpan</div>
          <div class="list-group">
            <?php foreach ($datasetFiles as $df): ?>
              <?php $fp = (string)($df['file_path'] ?? ''); ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="text-truncate" title="<?php echo htmlspecialchars($fp); ?>"><?php echo htmlspecialchars($fp); ?></div>
                <div class="d-flex gap-1 flex-shrink-0">
                  <button class="btn btn-sm btn-outline-primary" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($fp), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
                  <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_file_<?php echo intval($df['id'] ?? 0); ?>">Hapus</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php elseif (!empty($dataset['file_path'])): ?>
        <div class="list-group mt-2">
          <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
            <div class="text-truncate" title="<?php echo htmlspecialchars($dataset['file_path']); ?>"><?php echo htmlspecialchars($dataset['file_path']); ?></div>
            <button class="btn btn-sm btn-outline-primary flex-shrink-0" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($dataset['file_path']), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
          </div>
        </div>
      <?php elseif ($isSuperAdminEdit): ?>
        <div class="text-muted small">Belum ada file dataset.</div>
      <?php endif; ?>
    </div>
    <div class="col-md-4">
      <label class="form-label">File Data Word</label>
      <?php if (!$isSuperAdminEdit): ?>
        <input type="file" name="metadata[]" class="form-control" accept=".doc,.docx" multiple>
      <?php endif; ?>
      <?php if (!empty($datasetDocs ?? [])): ?>
        <div class="mt-2">
          <div class="text-muted small mb-1">Dokumen tersimpan</div>
          <div class="list-group">
            <?php foreach ($datasetDocs as $dd): ?>
              <?php $fp = (string)($dd['file_path'] ?? ''); ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="text-truncate" title="<?php echo htmlspecialchars($fp); ?>"><?php echo htmlspecialchars($fp); ?></div>
                <div class="d-flex gap-1 flex-shrink-0">
                  <button class="btn btn-sm btn-outline-primary" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($fp), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
                  <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_doc_<?php echo intval($dd['id'] ?? 0); ?>">Hapus</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php elseif (!empty($dataset['metadata_path'])): ?>
        <div class="list-group mt-2">
          <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
            <div class="text-truncate" title="<?php echo htmlspecialchars($dataset['metadata_path']); ?>"><?php echo htmlspecialchars($dataset['metadata_path']); ?></div>
            <button class="btn btn-sm btn-outline-primary flex-shrink-0" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($dataset['metadata_path']), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
          </div>
        </div>
      <?php elseif ($isSuperAdminEdit): ?>
        <div class="text-muted small">Belum ada dokumen Word.</div>
      <?php endif; ?>
    </div>
    <div class="col-md-4">
      <label class="form-label"><?php echo $isSuperAdminEdit ? 'File PDF' : 'Upload File PDF (boleh lebih dari satu)'; ?></label>
      <?php if (!$isSuperAdminEdit): ?>
        <input type="file" name="pdf[]" class="form-control" accept=".pdf" multiple>
      <?php endif; ?>
      <?php if (!empty($datasetPdfs ?? [])): ?>
        <div class="mt-2">
          <div class="text-muted small mb-1">File PDF tersimpan</div>
          <div class="list-group">
            <?php foreach ($datasetPdfs as $dpf): ?>
              <?php $fp = (string)($dpf['file_path'] ?? ''); ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="text-truncate" title="<?php echo htmlspecialchars($fp); ?>"><?php echo htmlspecialchars($fp); ?></div>
                <div class="d-flex gap-1 flex-shrink-0">
                  <button class="btn btn-sm btn-outline-primary" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($fp), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
                  <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_pdf_<?php echo intval($dpf['id'] ?? 0); ?>">Hapus</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php elseif (!empty($dataset['pdf_path'])): ?>
        <div class="list-group mt-2">
          <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
            <div class="text-truncate" title="<?php echo htmlspecialchars($dataset['pdf_path']); ?>"><?php echo htmlspecialchars($dataset['pdf_path']); ?></div>
            <button class="btn btn-sm btn-outline-primary flex-shrink-0" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($dataset['pdf_path']), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
          </div>
        </div>
      <?php elseif ($isSuperAdminEdit): ?>
        <div class="text-muted small">Belum ada file PDF.</div>
      <?php endif; ?>
    </div>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Update</button>
    <a class="btn btn-secondary" href="index.php?route=dataset">Kembali</a>
  </div>
</form>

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

<style>
  .csv-preview-toolbar { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; padding:10px 16px; background:#f8fafc; border-bottom:1px solid #e2e8f0; }
  .csv-preview-scroll { flex:1 1 auto; min-height:0; overflow:auto; background:#fff; }
  .csv-preview-table { width:max-content; min-width:100%; border-collapse:collapse; font-size:0.84rem; }
  .csv-preview-table th { position:sticky; top:0; z-index:2; background:#10253f; color:#fff; padding:10px 14px; text-align:left; font-weight:600; white-space:nowrap; border-bottom:2px solid #0b1a2d; }
  .csv-preview-table td { padding:8px 14px; border-bottom:1px solid #f1f5f9; color:#1e293b; max-width:340px; white-space:normal; word-break:break-word; vertical-align:top; }
  .csv-preview-table tbody tr:nth-child(even) { background:#f8fafc; }
  .csv-preview-table tbody tr:hover { background:#eff6ff; }
  .csv-preview-table .csv-no { width:48px; text-align:center; color:#64748b; background:#f8fafc; position:sticky; left:0; z-index:1; border-right:1px solid #e2e8f0; }
  .csv-preview-table thead .csv-no { background:#10253f; color:#fff; z-index:3; border-right-color:#1e3a5f; }
</style>

<div class="modal fade" id="editPreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: min(96vw, 1240px);">
    <div class="modal-content" style="border-radius:14px; overflow:hidden;">
      <div class="modal-header">
        <div>
          <h5 class="modal-title fw-bold" id="editPreviewTitle">Pratinjau Dokumen</h5>
          <small class="text-muted">Isi dokumen ditampilkan langsung di dalam popup.</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0 d-flex flex-column" style="height:75vh; overflow:hidden;">
        <div id="editPreviewLoading" class="d-flex align-items-center justify-content-center flex-grow-1 text-muted">
          Memuat pratinjau...
        </div>
        <div id="editPreviewContent" class="d-none flex-column flex-grow-1" style="min-height:0; overflow:hidden;"></div>
        <iframe id="editPreviewFrame" title="Pratinjau file dataset"
          class="d-none flex-grow-1"
          style="width:100%;height:100%;border:0;background:#fff;"
          referrerpolicy="same-origin"></iframe>
      </div>
    </div>
  </div>
</div>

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
function toggleMetricIconSource(select) {
  var wrap = select.closest('.metric-new-icon-wrap');
  var builtinSelect = wrap.querySelector('.metric-icon-builtin');
  var uploadInput = wrap.querySelector('.metric-icon-upload');
  var isUpload = select.value === 'upload';
  builtinSelect.classList.toggle('d-none', isUpload);
  uploadInput.classList.toggle('d-none', !isUpload);
  if (!isUpload) uploadInput.value = '';
}

function parseEditCsvRows(text) {
  var clean = String(text || '').replace(/^\uFEFF/, '');
  var firstLine = clean.split(/\r?\n/, 1)[0] || '';
  var delim = (firstLine.split(';').length > firstLine.split(',').length) ? ';' : ',';
  var rows = [], row = [], cell = '', inQuotes = false;
  for (var i = 0; i < clean.length; i++) {
    var ch = clean[i], next = clean[i + 1];
    if (inQuotes) {
      if (ch === '"' && next === '"') { cell += '"'; i++; }
      else if (ch === '"') inQuotes = false;
      else cell += ch;
    } else {
      if (ch === '"') inQuotes = true;
      else if (ch === delim) { row.push(cell.trim()); cell = ''; }
      else if (ch === '\r' && next === '\n') { row.push(cell.trim()); if (row.some(function(v){ return v !== ''; })) rows.push(row); row = []; cell = ''; i++; }
      else if (ch === '\n' || ch === '\r') { row.push(cell.trim()); if (row.some(function(v){ return v !== ''; })) rows.push(row); row = []; cell = ''; }
      else cell += ch;
    }
  }
  if (cell !== '' || row.length) {
    row.push(cell.trim());
    if (row.some(function(v){ return v !== ''; })) rows.push(row);
  }
  return rows;
}

function escapeEditPreviewHtml(str) {
  return String(str == null ? '' : str)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function renderEditCsvTable(container, csvText) {
  var rows = parseEditCsvRows(csvText);
  if (!rows.length) {
    container.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-muted p-4">File CSV kosong atau tidak memiliki data.</div>';
    return;
  }
  var header = rows[0], bodyRows = rows.slice(1), shownRows = bodyRows.slice(0, 300);
  var html = '<div class="csv-preview-toolbar">';
  html += '<span class="small text-muted fw-semibold">Menampilkan ' + shownRows.length + ' dari ' + bodyRows.length + ' baris</span>';
  html += '<input type="search" class="form-control form-control-sm" id="editCsvSearch" placeholder="Cari isi tabel..." style="max-width:240px;">';
  html += '</div><div class="csv-preview-scroll"><table class="csv-preview-table"><thead><tr><th class="csv-no">#</th>';
  header.forEach(function(col){ html += '<th>' + escapeEditPreviewHtml(col || '-') + '</th>'; });
  html += '</tr></thead><tbody id="editCsvTbody">';
  shownRows.forEach(function(r, idx){
    html += '<tr><td class="csv-no">' + (idx + 1) + '</td>';
    for (var c = 0; c < header.length; c++) html += '<td>' + escapeEditPreviewHtml(r[c] || '') + '</td>';
    html += '</tr>';
  });
  html += '</tbody></table></div>';
  container.innerHTML = html;

  var searchInput = document.getElementById('editCsvSearch');
  if (searchInput) {
    searchInput.addEventListener('input', function() {
      var q = searchInput.value.toLowerCase();
      container.querySelectorAll('#editCsvTbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
}

function openEditPreview(datasetId, fileName) {
  var modalEl = document.getElementById('editPreviewModal');
  var frame = document.getElementById('editPreviewFrame');
  var content = document.getElementById('editPreviewContent');
  var loading = document.getElementById('editPreviewLoading');
  var title = document.getElementById('editPreviewTitle');

  var ext = String(fileName).split('.').pop().toLowerCase();
  title.textContent = 'Pratinjau ' + ext.toUpperCase() + ' - ' + String(fileName).split(/[\\/]/).pop();

  frame.classList.add('d-none');
  frame.onload = null;
  frame.onerror = null;
  frame.src = 'about:blank';

  content.classList.add('d-none');
  content.classList.remove('d-flex');
  content.innerHTML = '';

  loading.classList.remove('d-none');
  loading.textContent = 'Memuat pratinjau...';

  var previewUrl = 'index.php?route=catalog_preview&dataset_id=' +
    encodeURIComponent(datasetId) + '&file=' + encodeURIComponent(fileName);

  bootstrap.Modal.getOrCreateInstance(modalEl).show();

  if (ext === 'csv') {
    fetch(previewUrl, { credentials: 'same-origin' })
      .then(function(r){ if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
      .then(function(text){
        loading.classList.add('d-none');
        content.classList.remove('d-none');
        content.classList.add('d-flex');
        if (/^\s*(<!doctype|<html|<table|<div)/i.test(text)) {
          var doc = new DOMParser().parseFromString(text, 'text/html');
          content.innerHTML = doc.body ? doc.body.innerHTML : text;
        } else {
          renderEditCsvTable(content, text);
        }
      })
      .catch(function(){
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

document.getElementById('editPreviewModal')?.addEventListener('hidden.bs.modal', function() {
  var frame = document.getElementById('editPreviewFrame');
  var content = document.getElementById('editPreviewContent');
  var loading = document.getElementById('editPreviewLoading');
  frame.src = 'about:blank';
  frame.classList.add('d-none');
  content.innerHTML = '';
  content.classList.add('d-none');
  content.classList.remove('d-flex');
  loading.classList.remove('d-none');
  loading.textContent = 'Memuat pratinjau...';
});
</script>