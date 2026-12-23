<?php
  $actionLabel = ($datasetAction === 'edit') ? 'Edit' : 'Detail';
  $__role = strtolower(trim($_SESSION['user']['role'] ?? ''));
  $canEvaluasiDataset = in_array($__role, ['pimpinan', 'super_admin'], true);
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dataset">Manajemen Dataset</a></span>
    <span class="breadcrumb-item active"><?php echo htmlspecialchars($actionLabel); ?> - <?php echo htmlspecialchars($title); ?></span>
  </nav>
  <div class="page-title"><?php echo htmlspecialchars($title); ?></div>
  <div class="page-subtitle">Pilih tahun untuk melihat <?php echo strtolower($actionLabel); ?> data.</div>
</div>

<?php if (!empty($_GET['ok_msg'])): ?>
  <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
    <?php echo htmlspecialchars($_GET['ok_msg']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php elseif (!empty($_GET['error_msg'])): ?>
  <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
    <?php echo htmlspecialchars($_GET['error_msg']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-body">
    <div class="d-flex justify-content-between align-items-start gap-3">
      <div>
        <div class="small text-muted fw-semibold mb-1">Deskripsi Katalog</div>
        <div class="text-body">
          <?php echo !empty($themeDesc) ? nl2br(htmlspecialchars($themeDesc)) : '<span class="text-muted fst-italic">Belum ada deskripsi.</span>'; ?>
        </div>
      </div>
      <?php if ($__role === 'super_admin'): ?>
        <button class="btn btn-sm btn-outline-primary text-nowrap" type="button" data-bs-toggle="collapse" data-bs-target="#editDescBox" aria-expanded="false" aria-controls="editDescBox">
          <i class="bi bi-pencil-square me-1"></i>Edit Deskripsi
        </button>
      <?php endif; ?>
    </div>
    <?php if ($__role === 'super_admin'): ?>
      <div class="collapse mt-3" id="editDescBox">
        <form method="post" action="index.php?route=dataset&action=update_theme_desc">
          <input type="hidden" name="title" value="<?php echo htmlspecialchars($title); ?>">
          <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
          <input type="hidden" name="dataset_action" value="<?php echo htmlspecialchars($datasetAction); ?>">
          <textarea name="description" class="form-control mb-2" rows="3" placeholder="Tulis deskripsi singkat yang tampil di kartu Katalog Data..."><?php echo htmlspecialchars($themeDesc ?? ''); ?></textarea>
          <div class="d-flex gap-2 justify-content-end">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#editDescBox">Batal</button>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i>Simpan Deskripsi</button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center">
    <strong><i class="bi bi-folder2 me-2"></i><?php echo htmlspecialchars($title); ?></strong>
    <div class="d-flex align-items-center gap-2">
      <span class="badge bg-secondary"><?php echo $totalData; ?> data</span>
      <?php if (!empty($canAddNew)): ?>
        <a class="btn btn-sm btn-primary" href="index.php?route=dataset&action=create&category_id=<?php echo intval($categoryId ?? 0); ?>&title=<?php echo urlencode($title); ?>">
          <i class="bi bi-plus-circle me-1"></i>Tambah Tahun Baru
        </a>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <?php if (empty($byYear)): ?>
      <div class="alert alert-info mb-0">Belum ada data untuk dataset ini.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm table-striped align-middle mb-0">
          <thead>
            <tr>
              <th>Tahun</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($byYear as $yearLabel => $items): ?>
              <?php foreach ($items as $d): ?>
                <?php
                  $itemYear = intval($d['tahun_data'] ?? $d['year'] ?? 0);
                  $isArchived = strtolower(trim((string)($d['status'] ?? ''))) === 'archived';
                  $tag = $isArchived
                    ? ['class' => 'secondary', 'label' => 'Diarsipkan']
                    : Dataset::activeStatusTag($itemYear, $maxYear ?? 0);
                  $itemManageable = isset($canManageItem) ? $canManageItem($d) : false;
                ?>
                <tr>
                  <td>
                    <i class="bi bi-calendar3 me-1"></i><?php echo htmlspecialchars($yearLabel); ?>
                  </td>
                  <td>
                    <span class="badge bg-<?php echo $tag['class']; ?>">
                      <?php echo htmlspecialchars($tag['label']); ?>
                    </span>
                  </td>
                  <td>
                    <div class="d-flex gap-2 flex-wrap">
                      <a class="btn btn-sm btn-outline-dark" href="index.php?route=dataset&action=show&id=<?php echo intval($d['id']); ?>">Detail</a>
                      <?php if ($canEvaluasiDataset): ?>
                        <a class="btn btn-sm btn-outline-success" href="index.php?route=dataset&action=show&id=<?php echo intval($d['id']); ?>&open_feedback=1" title="Berikan feedback/evaluasi untuk data tahun ini">
                          <i class="bi bi-clipboard-check me-1"></i>Evaluasi
                        </a>
                      <?php endif; ?>
                      <?php if ($itemManageable): ?>
                        <a class="btn btn-sm btn-outline-primary" href="index.php?route=dataset&action=edit&id=<?php echo intval($d['id']); ?>">Edit</a>
                        <a class="btn btn-sm btn-outline-secondary" href="index.php?route=plan&title=<?php echo urlencode($title); ?>&category=<?php echo urlencode($category); ?>"><i class="bi bi-journal-text me-1"></i>Perencanaan</a>
                        <form method="post" action="index.php?route=dataset&action=delete" class="d-inline">
                          <input type="hidden" name="id" value="<?php echo intval($d['id']); ?>">
                          <input type="hidden" name="title" value="<?php echo htmlspecialchars($title); ?>">
                          <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                          <input type="hidden" name="dataset_action" value="edit">
                          <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Yakin ingin menghapus data tahun <?php echo htmlspecialchars($yearLabel); ?> ini?')">Hapus</button>
                        </form>
                      <?php else: ?>
                        <a class="btn btn-sm btn-outline-primary disabled" href="#" tabindex="-1" aria-disabled="true" title="Hanya divisi pemilik data yang dapat mengubah">Edit</a>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>