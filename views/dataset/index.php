<div class="page-header mb-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div>
    <nav class="breadcrumb" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
      <span class="breadcrumb-item active">Manajemen Dataset</span>
    </nav>
    <div class="page-title">Manajemen Dataset</div>
    <div class="page-subtitle">Kelola seluruh dataset riset dan inovasi yang telah didaftarkan.</div>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-primary" href="index.php?route=download&file=<?php echo urlencode('assets/templates/template_dataset.doc'); ?>"><i class="bi bi-download me-1"></i>Template Dataset</a>
    <a class="btn btn-primary" href="index.php?route=dataset&action=create"><i class="bi bi-plus-circle me-1"></i>Tambah Dataset</a>
  </div>
</div>
<form class="row g-2 mb-3" method="get" action="index.php">
  <input type="hidden" name="route" value="dataset">
  <div class="col-12 col-md-5"><input type="text" name="q" value="<?php echo htmlspecialchars($search ?? ''); ?>" class="form-control" placeholder="Cari"></div>
  <div class="col-12 col-md-4">
    <select name="category" class="form-select">
      <option value="">Semua Lingkup</option>
      <?php foreach (['Sekretariat', 'Invensi Inovasi', 'Litbangjirap', 'Lainnya'] as $lingkupOpt): ?>
        <option value="<?php echo htmlspecialchars($lingkupOpt); ?>" <?php echo (($category ?? '') === $lingkupOpt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($lingkupOpt); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-12 col-md-3"><button class="btn btn-secondary w-100" type="submit">Filter</button></div>
</form>
<?php $canManageItem = $canManageItem ?? function ($d) { return false; }; ?>
<?php $__role = strtolower(trim($_SESSION['user']['role'] ?? '')); $canEvaluasiDataset = in_array($__role, ['pimpinan', 'super_admin'], true); ?>
<?php foreach (($groupedByTitle ?? []) as $categoryName => $themes): ?>
  <?php
    $groupTotal = 0;
    foreach ($themes as $items) $groupTotal += count($items);
  ?>
  <?php
    $categoryColors = [
      'Sekretariat'      => '#F28C28',
      'Invensi Inovasi'  => '#8BC53F',
      'Litbangjirap'     => '#1E5AA8',
      'Lainnya'          => '#F4C430',
    ];
    $catColor = $categoryColors[$categoryName] ?? '#6c757d';
  ?>
  <div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <strong><i class="bi bi-folder2 me-2" style="color:<?php echo $catColor; ?>;"></i><span style="color:<?php echo $catColor; ?>;"><?php echo htmlspecialchars($categoryName); ?></span></strong>
      <span class="badge bg-secondary"><?php echo $groupTotal; ?> data</span>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-sm table-striped align-middle mb-0">
          <thead>
            <tr>
              <th style="width:50%">Nama Dataset</th>
              <th style="width:15%">Jumlah Data</th>
              <th style="width:35%">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($themes as $themeTitle => $items): ?>
              <?php
                
                
                
                $themeManageable = false;
                foreach ($items as $it) {
                    if ($canManageItem($it)) { $themeManageable = true; break; }
                }
              ?>
              <tr>
                <td><?php echo htmlspecialchars($themeTitle); ?></td>
                <td><?php echo count($items); ?> data</td>
                <td>
                  <div class="d-flex gap-1 flex-wrap">
                    <a class="btn btn-sm btn-outline-dark" href="index.php?route=dataset&action=years&title=<?php echo urlencode($themeTitle); ?>&category=<?php echo urlencode($categoryName); ?>&dataset_action=detail">Detail</a>
                    <?php if ($canEvaluasiDataset): ?>
                      <a class="btn btn-sm btn-outline-success" href="index.php?route=dataset&action=years&title=<?php echo urlencode($themeTitle); ?>&category=<?php echo urlencode($categoryName); ?>&dataset_action=detail" title="Berikan evaluasi/feedback untuk data pada tema ini">
                        <i class="bi bi-clipboard-check me-1"></i>Evaluasi
                      </a>
                    <?php endif; ?>
                    <?php if ($themeManageable): ?>
                      <a class="btn btn-sm btn-outline-primary" href="index.php?route=dataset&action=years&title=<?php echo urlencode($themeTitle); ?>&category=<?php echo urlencode($categoryName); ?>&dataset_action=edit">Edit</a>
                      <a class="btn btn-sm btn-outline-secondary" href="index.php?route=plan&title=<?php echo urlencode($themeTitle); ?>&category=<?php echo urlencode($categoryName); ?>"><i class="bi bi-journal-text me-1"></i>Perencanaan</a>
                      <form method="post" action="index.php?route=dataset&action=delete_theme" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus tema \'<?php echo htmlspecialchars($themeTitle, ENT_QUOTES); ?>\' beserta seluruh datanya?')">
                        <input type="hidden" name="title" value="<?php echo htmlspecialchars($themeTitle); ?>">
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($categoryName); ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                      </form>
                    <?php else: ?>
                      <a class="btn btn-sm btn-outline-primary disabled" href="#" tabindex="-1" aria-disabled="true" title="Hanya divisi pemilik data yang dapat mengubah">Edit</a>
                      <button class="btn btn-sm btn-outline-danger" type="button" disabled title="Hanya divisi pemilik data yang dapat menghapus">Hapus</button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
<?php endforeach; ?>
<?php if (empty($datasets)): ?>
  <div class="alert alert-info">Belum ada data.</div>
<?php endif; ?>