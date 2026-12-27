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
<form class="row g-2 mb-3 align-items-center" method="get" action="index.php">
  <input type="hidden" name="route" value="dataset">
  <div class="col-12 col-md-8">
    <div class="input-group">
      <input type="text" name="q" value="<?php echo htmlspecialchars($search ?? ''); ?>" class="form-control" placeholder="Cari">
      <button class="btn btn-outline-secondary" type="submit" title="Cari">
        <i class="bi bi-search"></i>
      </button>
    </div>
  </div>
  <div class="col-12 col-md-4">
    <select name="category" class="form-select" onchange="this.form.submit()">
      <option value="" <?php echo (($category ?? '') === '') ? 'selected' : ''; ?>>Semua</option>
      <?php foreach (['Sekretariat', 'Invensi Inovasi', 'Litbangjirap', 'Lainnya'] as $lingkupOpt): ?>
        <option value="<?php echo htmlspecialchars($lingkupOpt); ?>" <?php echo (($category ?? '') === $lingkupOpt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($lingkupOpt); ?></option>
      <?php endforeach; ?>
    </select>
  </div>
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
              <th style="width:65%">Nama Dataset</th>
              <th style="width:15%" class="text-center">Jumlah Data</th>
              <th style="width:20%" class="text-center">Aksi</th>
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
                <td class="text-center"><?php echo count($items); ?> data</td>
                <td class="text-center">
                  <div class="d-inline-flex gap-1 align-items-center justify-content-center">
                    <a class="btn btn-sm btn-outline-dark" href="index.php?route=dataset&action=years&title=<?php echo urlencode($themeTitle); ?>&category=<?php echo urlencode($categoryName); ?>&dataset_action=detail">Detail</a>
                    <?php if ($themeManageable): ?>
                      <form method="post" action="index.php?route=dataset&action=delete_theme" class="d-inline"
                            onsubmit="return confirm(<?php echo htmlspecialchars(json_encode('Hapus seluruh dataset "' . $themeTitle . '" beserta semua tahunnya (' . count($items) . ' data)? Tindakan ini tidak dapat dibatalkan.'), ENT_QUOTES, 'UTF-8'); ?>);">
                        <input type="hidden" name="title" value="<?php echo htmlspecialchars($themeTitle, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                      </form>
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