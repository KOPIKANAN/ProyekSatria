<?php
/** @var SicakabSatuan $model */
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item"><a href="index.php?route=si-cakab">SI-CAKAB</a></span>
    <span class="breadcrumb-item active">Kelola Satuan Target</span>
  </nav>
  <div class="page-title">Kelola Satuan Target SI-CAKAB</div>
  <div class="page-subtitle">Atur pilihan "Jenis Target" (satuan) yang muncul di form laporan dan set target, mis. Dokumen, Persen, Laporan, Paket, Unit, Rekomendasi, Indeks. Hanya admin yang bisa mengubah data ini.</div>
</div>

<div class="d-flex gap-2 mb-3">
  <a href="index.php?route=si-cakab" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali ke SI-CAKAB</a>
  <a href="index.php?route=si-cakab-dropdown" class="btn btn-outline-secondary"><i class="bi bi-diagram-3 me-1"></i>Kelola Data Dropdown</a>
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

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Tambah Satuan Baru</div>
      <div class="card-body">
        <form method="post" action="index.php?route=si-cakab-satuan&action=store">
          <div class="mb-3">
            <label class="form-label">Nama Satuan <span class="text-danger">*</span></label>
            <input type="text" name="label" class="form-control" maxlength="100" required placeholder="Cth: Rekomendasi">
            <div class="form-text">Contoh lain: Laporan, Paket, Unit, Indeks. Nama ini yang akan tampil di dropdown "Jenis Target".</div>
          </div>
          <div class="mb-3 form-check">
            <input type="checkbox" class="form-check-input" name="is_percen" id="isPercenNew" value="1">
            <label class="form-check-label" for="isPercenNew">Satuan persen (%)</label>
            <div class="form-text">Centang hanya untuk satuan seperti "Persen" &mdash; nilainya otomatis dibatasi 0&ndash;100 dan ditampilkan dengan tanda %. Untuk satuan lain (Laporan, Paket, Unit, dst), biarkan tidak dicentang; nilainya berupa angka bebas seperti Dokumen.</div>
          </div>
          <button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-circle me-1"></i>Simpan</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Daftar Satuan Target</span>
        <span class="badge bg-secondary"><?= count($items) ?> item</span>
      </div>
      <div class="card-body p-0">
        <?php if (empty($items)): ?>
          <div class="alert alert-info m-3 mb-0">Belum ada data.</div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($items as $item):
              $itemId = intval($item['id']);
              $rowId = 'sat-' . $itemId;
              $isReserved = $model->isReserved($item['item_key']);
              $usage = $model->countUsage($item['item_key']);
              $isActive = intval($item['is_active']) === 1;
            ?>
            <div class="list-group-item py-3">
              <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                  <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                    <span class="fw-semibold <?= $isActive ? '' : 'text-muted text-decoration-line-through' ?>"><?= htmlspecialchars($item['label']) ?></span>
                    <?php if (intval($item['is_percen']) === 1): ?>
                      <span class="badge bg-primary-subtle text-primary-emphasis border">Persen (%)</span>
                    <?php endif; ?>
                    <?php if (!$isActive): ?>
                      <span class="badge bg-secondary">Nonaktif</span>
                    <?php endif; ?>
                    <?php if ($isReserved): ?>
                      <span class="badge bg-info text-dark" title="Dipakai sebagai bawaan sistem">Bawaan Sistem</span>
                    <?php endif; ?>
                    <?php if ($usage > 0): ?>
                      <span class="badge bg-light text-dark border"><?= $usage ?> data memakai</span>
                    <?php endif; ?>
                  </div>
                  <div class="text-muted small">Contoh tampilan: 5<?= htmlspecialchars($model->displaySuffix($item)) ?></div>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                  <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $rowId ?>">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <form method="post" action="index.php?route=si-cakab-satuan&action=toggle" class="d-inline">
                    <input type="hidden" name="id" value="<?= $itemId ?>">
                    <button class="btn btn-sm btn-outline-secondary" type="submit" title="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>">
                      <i class="bi <?= $isActive ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                    </button>
                  </form>
                  <?php if (!$isReserved && $usage === 0): ?>
                  <form method="post" action="index.php?route=si-cakab-satuan&action=delete" class="d-inline" onsubmit="return confirm('Hapus satuan &quot;<?= htmlspecialchars(addslashes($item['label'])) ?>&quot;? Tindakan ini tidak dapat dibatalkan.');">
                    <input type="hidden" name="id" value="<?= $itemId ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                  </form>
                  <?php else: ?>
                  <button class="btn btn-sm btn-outline-danger" type="button" disabled title="<?= $isReserved ? 'Satuan bawaan sistem, nonaktifkan saja' : 'Masih dipakai data lain, nonaktifkan saja' ?>"><i class="bi bi-trash"></i></button>
                  <?php endif; ?>
                </div>
              </div>
              <div class="collapse mt-3" id="<?= $rowId ?>">
                <form method="post" action="index.php?route=si-cakab-satuan&action=update" class="border rounded-3 p-3 bg-light-subtle">
                  <input type="hidden" name="id" value="<?= $itemId ?>">
                  <div class="mb-2">
                    <label class="form-label small mb-1">Nama Satuan</label>
                    <input type="text" name="label" class="form-control form-control-sm" maxlength="100" required value="<?= htmlspecialchars($item['label']) ?>">
                  </div>
                  <div class="mb-2 form-check">
                    <input type="checkbox" class="form-check-input" name="is_percen" id="isPercen<?= $itemId ?>" value="1" <?= intval($item['is_percen']) === 1 ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="isPercen<?= $itemId ?>">Satuan persen (%)</label>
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
