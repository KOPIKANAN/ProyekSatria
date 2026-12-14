<?php $isAddYear = !empty($prefillTitle); ?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dataset">Manajemen Dataset</a></span>
    <span class="breadcrumb-item active"><?php echo $isAddYear ? 'Tambah Tahun Baru' : 'Tambah Dataset'; ?></span>
  </nav>
  <div class="page-title"><?php echo $isAddYear ? 'Tambah Tahun Baru - ' . htmlspecialchars($prefillTitle) : 'Tambah Dataset'; ?></div>
  <div class="page-subtitle">Lengkapi informasi, metadata, dan unggah berkas dataset.</div>
</div>
<form class="mb-3" method="get" action="index.php">
  <input type="hidden" name="route" value="dataset">
  <input type="hidden" name="action" value="create">
  <?php if ($isAddYear): ?><input type="hidden" name="title" value="<?php echo htmlspecialchars($prefillTitle); ?>"><?php endif; ?>
  <div class="row g-2 align-items-end">
    <div class="col-md-6">
      <label class="form-label">Kategori Dataset</label>
      <select name="category_id" class="form-select">
        <option value="">-- Pilih Kategori --</option>
        <?php foreach (($categories ?? []) as $c): ?>
          <option value="<?php echo $c['id']; ?>" <?php echo (($categoryId ?? 0) == $c['id']) ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($c['nama_kategori']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3">
      <button class="btn btn-secondary w-100" type="submit">Terapkan</button>
    </div>
  </div>
</form>
<form method="post" action="index.php?route=dataset&action=store" enctype="multipart/form-data">
  <?php if (!empty($categoryId)): ?>
    <input type="hidden" name="category_id" value="<?php echo intval($categoryId); ?>">
    <?php
    foreach (($categories ?? []) as $c) {
      if ($c['id'] == ($categoryId ?? 0)) {
        echo '<input type="hidden" name="category" value="' . htmlspecialchars($c['nama_kategori']) . '">';
        break;
      }
    }
    ?>
  <?php endif; ?>
  <div class="row g-3">
    <div class="col-12">
      <div class="card">
        <div class="card-header" style="color: #F97316;">Informasi Dataset</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Judul Dataset</label>
              <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($prefillTitle ?? ''); ?>" <?php echo $isAddYear ? 'readonly' : ''; ?> required>
              <?php if ($isAddYear): ?><div class="form-text">Judul dikunci supaya data baru ini tetap satu tema dengan data tahun sebelumnya.</div><?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kategori Dataset</label>
              <input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($selectedCategoryName ?? ''); ?>" readonly>
            </div>
            <?php if (strtolower(trim($_SESSION['user']['role'] ?? '')) === 'super_admin'): ?>
            <div class="col-md-6">
              <label class="form-label">Divisi Pemilik Data</label>
              <select name="target_divisi" class="form-select" required>
                <option value="">-- Pilih Divisi --</option>
                <option value="sekretariat">Sekretariat</option>
                <option value="inovasi">Invensi Inovasi</option>
                <option value="litbang">Litbangjirap</option>
              </select>
              <div class="form-text">Karena admin bisa mengisi data lintas divisi, pilih divisi pemilik sebenarnya supaya dataset ini muncul di katalog divisi yang benar.</div>
            </div>
            <?php endif; ?>
            <div class="col-md-6">
              <label class="form-label">Jenis Data</label>
              <select name="jenis_data" class="form-select" required>
                <option value="">-- Pilih Jenis --</option>
                <option value="Tahunan">Tahunan</option>
                <option value="Semester">Semester</option>
                <option value="Triwulan">Triwulan</option>
                <option value="Bulanan">Bulanan</option>
                <option value="Harian">Harian</option>
                <option value="Insidental">Insidental</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tahun Data</label>
              <input type="number" name="tahun_data" class="form-control" min="1900" max="2100">
            </div>
            <div class="col-md-6">
              <label class="form-label">Instansi / Produsen Data</label>
              <input type="text" name="instansi" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Frekuensi Pembaharuan Data</label>
              <select name="frekuensi_update" class="form-select">
                <option value="">-- Pilih Frekuensi --</option>
                <option value="Tahunan">Tahunan</option>
                <option value="Semester">Semester</option>
                <option value="Triwulan">Triwulan</option>
                <option value="Bulanan">Bulanan</option>
                <option value="Tidak Berkala">Tidak Berkala</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Tanggal Pembaharuan Data</label>
              <input type="date" name="tanggal_update" class="form-control">
            </div>
            <div class="col-md-12">
              <label class="form-label">Deskripsi Dataset</label>
              <textarea name="deskripsi" rows="4" class="form-control"></textarea>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-12">
      <div class="card">
        <div class="card-header" style="color: #2563EB;">Data Cepat Dashboard</div>
        <div class="card-body">
          <div class="form-text mb-2">Satu dataset boleh mengisi lebih dari satu Data Cepat sekaligus (mis. dokumen ini sekaligus berisi jumlah peneliti DAN jumlah publikasi). Tambah baris kalau perlu.</div>
          <div id="metricRows">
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
    <div class="col-12">
      <div class="card">
        <div class="card-header" style="color: #16A34A;">Metadata Dataset</div>
        <div class="card-body">
          <div class="row g-3">
            <?php if (!empty($schema)): ?>
              <?php foreach ($schema as $f): ?>
                <div class="col-md-6">
                  <label class="form-label"><?php echo htmlspecialchars($f['nama_field']); ?></label>
                  <input type="text" name="meta_<?php echo htmlspecialchars($f['nama_field']); ?>" class="form-control">
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="col-12 text-muted">Pilih kategori di atas untuk menampilkan field metadata dinamis.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
    <div class="col-12">
      <div class="card">
        <div class="card-header" style="color: #DC2626;">Upload File</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">File Dataset (boleh lebih dari satu)</label>
              <input type="file" name="file[]" class="form-control" accept=".xls,.xlsx,.csv,.zip,.doc,.docx" multiple>
            </div>
            <div class="col-md-4">
              <label class="form-label">File Data Word (boleh lebih dari satu)</label>
              <input type="file" name="metadata[]" class="form-control" accept=".doc,.docx" multiple>
            </div>
            <div class="col-md-4">
              <label class="form-label">Upload File PDF (boleh lebih dari satu)</label>
              <input type="file" name="pdf[]" class="form-control" accept=".pdf" multiple>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Simpan</button>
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