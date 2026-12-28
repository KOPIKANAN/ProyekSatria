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
  <input type="hidden" name="category_id" value="<?php echo intval($categoryId ?? 0); ?>">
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
              <input type="text" name="category" class="form-control" value="<?php echo htmlspecialchars($selectedCategoryName ?? ''); ?>" placeholder="Pilih kategori di atas" readonly required>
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