<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<div class="page-header mb-3">
  <div class="page-title">Verifikasi Perencanaan</div>
  <div class="page-subtitle">Pilih perencanaan lalu tekan Lihat untuk meninjau dan mengubah status.</div>
</div>
<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?php echo $h($_GET['ok']); ?></div><?php endif; ?>
<?php
$tabs = ['waiting_for_verification' => 'Menunggu', 'waiting_for_revision' => 'Perlu Revisi', 'approved' => 'Disetujui', '' => 'Semua'];
$uploaderList = [];
foreach ($plans as $row) {
    $uName = trim((string)($row['user_name'] ?? ''));
    if ($uName !== '' && !in_array($uName, $uploaderList, true)) {
        $uploaderList[] = $uName;
    }
}
sort($uploaderList, SORT_NATURAL | SORT_FLAG_CASE);

$uploaderFilter = trim((string)($_GET['uploader'] ?? ''));
$qFilter = trim((string)($_GET['q'] ?? ''));

if (!isset($tabCounts) || !is_array($tabCounts)) {
    $tabCounts = [
        'waiting_for_verification' => 0,
        'waiting_for_revision' => 0,
        'approved' => 0,
        '' => 0,
    ];
    foreach ($plans as $row) {
        if ($uploaderFilter !== '' && trim((string)($row['user_name'] ?? '')) !== $uploaderFilter) continue;
        if ($qFilter !== '' && stripos((string)($row['dataset_title'] ?? ''), $qFilter) === false) continue;
        $tabCounts['']++;
        if (SiklusDataset::needsRevision($row)) $tabCounts['waiting_for_revision']++;
        elseif (SiklusDataset::current($row) === 'disetujui') $tabCounts['approved']++;
        else $tabCounts['waiting_for_verification']++;
    }
}

$plans = array_values(array_filter($plans, function ($p) use ($uploaderFilter, $qFilter) {
    if ($uploaderFilter !== '' && trim((string)($p['user_name'] ?? '')) !== $uploaderFilter) {
        return false;
    }
    if ($qFilter !== '' && stripos((string)($p['dataset_title'] ?? ''), $qFilter) === false) {
        return false;
    }
    return true;
}));
?>
<div class="mb-3">
  <div class="d-flex flex-wrap gap-3 mb-3 pt-2" style="overflow: visible !important;">
    <?php foreach ($tabs as $k => $l): ?>
      <?php
        $tabUrl = 'index.php?route=plan&action=list&status=' . urlencode($k);
        if ($uploaderFilter !== '') $tabUrl .= '&uploader=' . urlencode($uploaderFilter);
        if ($qFilter !== '') $tabUrl .= '&q=' . urlencode($qFilter);
        $cnt = (int)($tabCounts[$k] ?? 0);
      ?>
      <a class="btn btn-sm position-relative <?php echo $status === $k ? 'btn-primary' : 'btn-outline-primary'; ?>" style="overflow: visible !important;" href="<?php echo $tabUrl; ?>">
        <?php echo $l; ?>
        <?php if ($cnt > 0): ?>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill <?php echo $k === 'waiting_for_revision' ? 'bg-danger' : ($k === 'approved' ? 'bg-success' : 'bg-warning text-dark'); ?>" style="z-index: 2;">
            <?php echo $cnt; ?>
          </span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </div>

  <form method="get" action="index.php" class="row g-2 align-items-center m-0">
    <input type="hidden" name="route" value="plan">
    <input type="hidden" name="action" value="list">
    <input type="hidden" name="status" value="<?php echo $h($status); ?>">
    <div class="col-12 col-md-8 col-lg-9 ps-md-0">
      <div class="input-group">
        <input type="search" id="plan-search" name="q" class="form-control" placeholder="Cari judul dataset..." value="<?php echo $h($qFilter); ?>">
        <button class="btn btn-outline-secondary" type="submit" title="Cari">
          <i class="bi bi-search"></i>
        </button>
      </div>
    </div>
    <div class="col-12 col-md-4 col-lg-3 pe-md-0">
      <select name="uploader" class="form-select w-100" onchange="this.form.submit()">
        <option value="">Semua Pengirim</option>
        <?php foreach ($uploaderList as $uName): ?>
          <option value="<?php echo $h($uName); ?>" <?php echo $uploaderFilter === $uName ? 'selected' : ''; ?>><?php echo $h($uName); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
</div>
<div class="table-responsive card">
  <table class="table table-hover mb-0">
    <thead><tr><th>Dataset</th><th>Lingkup</th><th>Tahun</th><th>Pengirim</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php foreach ($plans as $p): ?>
        <?php $badge = SiklusDataset::badge($p); ?>
        <tr>
          <td><?php echo $h($p['dataset_title']); ?></td><td><?php echo $h($p['category']); ?></td><td><?php echo (int)$p['tahun']; ?></td>
          <td><?php echo $h($p['user_name'] ?? '-'); ?></td>
          <td><span class="badge <?php echo $badge['class']; ?>"><?php echo $h($badge['label']); ?></span></td>
          <td class="text-nowrap"><?php echo $h($p['created_at'] ?? ''); ?></td>
          <td><a class="btn btn-sm btn-outline-dark" href="index.php?route=plan&action=show&id=<?php echo (int)$p['id']; ?>"><i class="bi bi-eye me-1"></i>Lihat</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$plans): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada perencanaan.</td></tr>
      <?php else: ?>
        <tr id="plan-empty-search" style="display:none;">
          <td colspan="7" class="text-center text-muted py-4">Tidak ada perencanaan yang cocok dengan pencarian.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<script>
(() => {
  const input = document.getElementById('plan-search');
  const emptyRow = document.getElementById('plan-empty-search');
  if (!input) return;
  const rows = Array.from(document.querySelectorAll('.table tbody tr')).filter(tr => tr.id !== 'plan-empty-search' && tr.children.length > 1);
  input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    let visible = 0;
    rows.forEach(tr => {
      const title = (tr.children[0]?.textContent || '').toLowerCase();
      const show = !q || title.includes(q);
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    if (emptyRow) emptyRow.style.display = visible === 0 ? '' : 'none';
  });
})();
</script>