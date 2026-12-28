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