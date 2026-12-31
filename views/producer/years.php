<?php
$h = function ($v) { return htmlspecialchars((string)$v); };
$stMap = [
  'waiting_for_verification' => ['Menunggu Verifikator', 'warning text-dark'],
  'pending' => ['Menunggu Verifikator', 'warning text-dark'],
  'waiting_for_revision' => ['Perlu Revisi', 'danger'],
  'approved' => ['Terverifikasi', 'success'],
  'published' => ['Terverifikasi', 'success'],
  'archived' => ['Diarsipkan (Lama)', 'secondary'],
];
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=input">Input Dataset</a></span>
    <span class="breadcrumb-item active">Pelaporan Data - <?php echo $h($f['name']); ?></span>
  </nav>
  <div class="page-title"><?php echo $h($f['name']); ?></div>
  <div class="page-subtitle">Pilih tahun untuk melihat atau mengubah data pelaporan.</div>
</div>

<?php if (!empty($_GET['error_msg'])): ?><div class="alert alert-danger"><?php echo $h($_GET['error_msg']); ?></div><?php endif; ?>

<div class="card mb-3">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <strong><i class="bi bi-folder2 me-2"></i><?php echo $h($f['name']); ?></strong>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <span class="badge bg-secondary" id="yearsDataCount"><?php echo count($list); ?> data</span>
      <button type="button" class="btn btn-sm btn-primary text-white" data-bs-toggle="modal" data-bs-target="#addYearModal">
        <i class="bi bi-plus-circle me-1"></i>Tambah Tahun Baru
      </button>
      <?php if (!empty($list)): ?>
        <select id="statusFilter" class="form-select form-select-sm w-auto" aria-label="Filter status">
          <option value="">Semua Status</option>
          <option value="Menunggu Verifikator">Menunggu Verifikator</option>
          <option value="Perlu Revisi">Perlu Revisi</option>
          <option value="Terverifikasi">Terverifikasi</option>
          <option value="Diarsipkan (Lama)">Diarsipkan (Lama)</option>
        </select>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <?php if (empty($list)): ?>
      <div class="alert alert-info mb-0">Belum ada data pelaporan untuk folder ini. Klik <b>+ Tambah Tahun Baru</b> untuk mulai mengisi.</div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-sm table-striped align-middle mb-0" id="yearsTable">
          <thead class="text-center">
            <tr>
              <th>Tahun</th>
              <th>Isi</th>
              <th>Status</th>
              <th style="padding-right: 5rem;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($list as $item):
              $badge = $stMap[$item['status']] ?? [$item['status'], 'secondary'];
              $reportUrl = 'index.php?route=input&action=report&folder=' . (int)$f['id'] . '&tahun=' . (int)$item['tahun']
                . ($item['status'] === 'archived' ? '&id=' . (int)$item['id'] : '');
            ?>
              <tr data-status="<?php echo $h($badge[0]); ?>">
                <td class="text-center"><i class="bi bi-calendar3 me-1"></i><?php echo (int)$item['tahun']; ?></td>
                <td class="text-center"><?php echo $h($item['isi']); ?></td>
                <td class="text-center"><span class="badge bg-<?php echo $badge[1]; ?>"><?php echo $h($badge[0]); ?></span></td>
                <td>
                  <div class="d-flex gap-2 flex-wrap align-items-center justify-content-center position-relative" style="padding-right: 5rem;">
                    <?php if ($item['locked']): ?>
                      <a class="btn btn-sm btn-outline-dark text-center" style="min-width: 76px;" href="<?php echo $reportUrl; ?>">Detail</a>
                    <?php else: ?>
                      <a class="btn btn-sm btn-outline-primary text-center" style="min-width: 76px;" href="<?php echo $reportUrl; ?>">Edit</a>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline-secondary" href="index.php?route=plan&title=<?php echo urlencode($f['name']); ?>&category=<?php echo urlencode($f['category']); ?>&tahun=<?php echo (int)$item['tahun']; ?>">
                      <i class="bi bi-journal-text me-1"></i>Perencanaan
                    </a>
                    <?php if ($item['locked']): ?>
                      <span class="small text-muted fst-italic position-absolute end-0">Terkunci <i class="bi bi-lock-fill ms-1"></i></span>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
            <tr id="yearsEmptyRow" style="display:none;">
              <td colspan="4" class="text-center text-muted py-3">Tidak ada data dengan status yang dipilih.</td>
            </tr>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="modal fade" id="addYearModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <form class="modal-content" method="get" action="index.php">
      <input type="hidden" name="route" value="input">
      <input type="hidden" name="action" value="report">
      <input type="hidden" name="folder" value="<?php echo (int)$f['id']; ?>">
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Tambah Tahun Baru</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label small fw-semibold">Pilih Tahun Pelaporan</label>
        <?php $cy = (int)date('Y'); ?>
        <input type="number"
               name="tahun"
               list="daftarTahunPelaporan"
               class="form-control"
               value="<?php echo $cy; ?>"
               placeholder="Contoh: 2035"
               required>
        <datalist id="daftarTahunPelaporan">
          <?php for ($t = $cy + 5; $t >= 2020; $t--): ?>
            <option value="<?php echo $t; ?>"></option>
          <?php endfor; ?>
        </datalist>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-sm btn-primary text-white">Lanjut Isi Data</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var select = document.getElementById('statusFilter');
  var table = document.getElementById('yearsTable');
  var countBadge = document.getElementById('yearsDataCount');
  var emptyRow = document.getElementById('yearsEmptyRow');
  if (!select || !table) return;

  select.addEventListener('change', function () {
    var val = this.value;
    var rows = table.querySelectorAll('tbody tr[data-status]');
    var visible = 0;

    rows.forEach(function (row) {
      var match = (val === '' || row.getAttribute('data-status') === val);
      row.style.display = match ? '' : 'none';
      if (match) visible++;
    });

    if (countBadge) countBadge.textContent = visible + ' data';
    if (emptyRow) emptyRow.style.display = visible === 0 ? '' : 'none';
  });
})();
</script>