<?php
/** @var SicakabDropdownItem $model */
$isRoot = empty($parent);
$currentLevel = $isRoot ? 0 : intval($parent['level']);
$nextLevelLabel = $isRoot ? 'Bagian' : ($childLevel !== null ? $model->levelLabel($childLevel) : null);
$canHaveChildren = $isRoot || $currentLevel < 4;
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item"><a href="index.php?route=si-cakab">SI-CAKAB</a></span>
    <span class="breadcrumb-item active">Kelola Data Dropdown</span>
  </nav>
  <div class="page-title">Kelola Data Dropdown SI-CAKAB</div>
  <div class="page-subtitle">Atur isi pilihan Bagian, Sub Bagian, Program/Kegiatan/Sub Kegiatan, dan Indikator Kinerja yang muncul di form laporan. Hanya admin yang bisa mengubah data ini.</div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
  <a href="index.php?route=si-cakab" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali ke SI-CAKAB</a>
  <a href="index.php?route=si-cakab-satuan" class="btn btn-outline-secondary"><i class="bi bi-rulers me-1"></i>Kelola Satuan Target</a>
</div>

<?php if (!empty($_GET['ok_msg'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_GET['ok_msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<?php if (!empty($_GET['error_msg'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_GET['error_msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!$isRoot): ?>
<nav aria-label="breadcrumb" class="mb-3">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php?route=si-cakab-dropdown">Bagian</a></li>
    <?php foreach ($breadcrumb as $i => $b): ?>
      <?php if ($i === count($breadcrumb) - 1): ?>
        <li class="breadcrumb-item active"><?= htmlspecialchars($b['label']) ?></li>
      <?php else: ?>
        <li class="breadcrumb-item"><a href="index.php?route=si-cakab-dropdown&parent_id=<?= intval($b['id']) ?>"><?= htmlspecialchars($b['label']) ?></a></li>
      <?php endif; ?>
    <?php endforeach; ?>
  </ol>
</nav>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">
        <?= $isRoot ? 'Tambah Bagian Baru' : 'Tambah ' . htmlspecialchars($nextLevelLabel ?? 'Item') ?>
      </div>
      <div class="card-body">
        <?php if (!$isRoot && $currentLevel === 4): ?>
          <div class="text-muted small">Indikator Kinerja adalah level paling bawah dan tidak memiliki turunan.</div>
        <?php else: ?>
        <form method="post" action="index.php?route=si-cakab-dropdown&action=store">
          <input type="hidden" name="parent_id" value="<?= $isRoot ? '' : intval($parent['id']) ?>">

          <?php if (!$isRoot && $currentLevel === 1 && $childLevel === null): ?>
            <div class="mb-3">
              <label class="form-label fw-semibold">Jenis turunan untuk Bagian ini <span class="text-danger">*</span></label>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="child_level" id="childLevel2" value="2" checked>
                <label class="form-check-label" for="childLevel2">Punya Sub Bagian dulu</label>
              </div>
              <div class="form-check mb-1">
                <input class="form-check-input" type="radio" name="child_level" id="childLevel3" value="3">
                <label class="form-check-label" for="childLevel3">Langsung Program/Kegiatan/Sub Kegiatan (tanpa Sub Bagian)</label>
              </div>
              <div class="form-text">Pilihan ini akan menentukan struktur Bagian ini seterusnya. Item pertama menentukan jenis untuk item-item berikutnya.</div>
            </div>
          <?php endif; ?>

          <div class="mb-3">
            <label class="form-label">Nama / Label <span class="text-danger">*</span></label>
            <textarea name="label" class="form-control" rows="2" maxlength="500" required placeholder="<?= $isRoot ? 'Cth: Bidang Data dan Informasi' : 'Cth: Jumlah dokumen ...' ?>"></textarea>
          </div>

          <?php if ($isRoot): ?>
          <div class="mb-3">
            <label class="form-label">Kode Internal <span class="text-muted small">(opsional)</span></label>
            <input type="text" name="item_key" class="form-control" maxlength="100" placeholder="Otomatis dari nama bila dikosongkan">
            <div class="form-text">Hanya dipakai untuk keperluan teknis internal, tidak tampil ke pengguna.</div>
          </div>
          <?php endif; ?>

          <button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-circle me-1"></i>Simpan</button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= $isRoot ? 'Daftar Bagian' : 'Isi dari "' . htmlspecialchars($parent['label']) . '"' ?></span>
        <span class="badge bg-secondary"><?= count($items) ?> item</span>
      </div>
      <div class="card-body p-0">
        <?php if (empty($items)): ?>
          <div class="alert alert-info m-3 mb-0">Belum ada data. Tambahkan lewat form di sebelah kiri.</div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($items as $item):
              $itemId = intval($item['id']);
              $rowId = 'sdi-' . $itemId;
              $childCount = $model->countChildren($itemId);
              $isReserved = $isRoot && in_array($item['item_key'], $reservedBagianKeys, true);
              $canDrillIn = intval($item['level']) < 4;
            ?>
            <div class="list-group-item py-3">
              <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                  <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                    <span class="fw-semibold"><?= htmlspecialchars($item['label']) ?></span>
                    <?php if ($isReserved): ?>
                      <span class="badge bg-info text-dark" title="Terhubung ke substansi pengguna, hati-hati saat menghapus">Terhubung ke Substansi</span>
                    <?php endif; ?>
                    <?php if ($childCount > 0): ?>
                      <span class="badge bg-light text-dark border"><?= $childCount ?> turunan</span>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                  <?php if ($canDrillIn): ?>
                    <a href="index.php?route=si-cakab-dropdown&parent_id=<?= $itemId ?>" class="btn btn-sm btn-outline-secondary">
                      <i class="bi bi-folder2-open me-1"></i>Kelola Isi
                    </a>
                  <?php endif; ?>
                  <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $rowId ?>">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form method="post" action="index.php?route=si-cakab-dropdown&action=delete" class="d-inline" onsubmit="return confirm('Hapus &quot;<?= htmlspecialchars(addslashes($item['label'])) ?>&quot;<?= $childCount > 0 ? ' beserta ' . $childCount . ' turunannya' : '' ?>? Tindakan ini tidak dapat dibatalkan.');">
                    <input type="hidden" name="id" value="<?= $itemId ?>">
                    <input type="hidden" name="redirect_parent_id" value="<?= $isRoot ? '' : intval($parent['id']) ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </div>
              <div class="collapse mt-3" id="<?= $rowId ?>">
                <form method="post" action="index.php?route=si-cakab-dropdown&action=update" class="border rounded-3 p-3 bg-light-subtle">
                  <input type="hidden" name="id" value="<?= $itemId ?>">
                  <input type="hidden" name="redirect_parent_id" value="<?= $isRoot ? '' : intval($parent['id']) ?>">
                  <div class="mb-2">
                    <label class="form-label small mb-1">Nama / Label</label>
                    <textarea name="label" class="form-control form-control-sm" rows="2" maxlength="500" required><?= htmlspecialchars($item['label']) ?></textarea>
                  </div>
                  <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Update</button>
                </form>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
