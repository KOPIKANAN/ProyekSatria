<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item active">Verifikasi Dataset</span>
  </nav>
  <div class="page-title">Verifikasi Dataset</div>
  <div class="page-subtitle">Pilih dataset lalu tekan Lihat untuk meninjau dan mengubah status.</div>
</div>
<?php
$filter = $_GET['status'] ?? 'waiting_for_verification';
$tabs = ['waiting_for_verification' => 'Menunggu', 'waiting_for_revision' => 'Perlu Revisi', 'approved' => 'Disetujui', '' => 'Semua'];
if (!isset($tabs[$filter])) $filter = 'waiting_for_verification';

// Sembunyikan data lama yang berstatus "Turun status" jika sudah ada versi barunya (judul & pengirim sama, ID/tanggal lebih baru)
$latestByKey = [];
foreach ($datasets as $row) {
    $key = strtolower(trim((string)($row['title'] ?? ''))) . '|' . strtolower(trim((string)($row['uploader'] ?? '')));
    $rowId = (int)($row['id'] ?? 0);
    $rowTs = !empty($row['created_at']) ? (int)strtotime((string)$row['created_at']) : 0;
    if (
        !isset($latestByKey[$key]) ||
        $rowTs > $latestByKey[$key]['ts'] ||
        ($rowTs === $latestByKey[$key]['ts'] && $rowId > $latestByKey[$key]['id'])
    ) {
        $latestByKey[$key] = ['id' => $rowId, 'ts' => $rowTs];
    }
}
$datasets = array_values(array_filter($datasets, function ($row) use ($latestByKey) {
    $key = strtolower(trim((string)($row['title'] ?? ''))) . '|' . strtolower(trim((string)($row['uploader'] ?? '')));
    $badgeLabel = SiklusDataset::badge($row)['label'] ?? '';
    $isTurunStatus = stripos($badgeLabel, 'turun status') !== false;
    if ($isTurunStatus && isset($latestByKey[$key]) && (int)($row['id'] ?? 0) !== $latestByKey[$key]['id']) {
        return false;
    }
    return true;
}));

$uploaderList = [];
foreach ($datasets as $row) {
    $uName = trim((string)($row['uploader'] ?? ''));
    if ($uName !== '' && !in_array($uName, $uploaderList, true)) {
        $uploaderList[] = $uName;
    }
}
sort($uploaderList, SORT_NATURAL | SORT_FLAG_CASE);
$uploaderFilter = trim((string)($_GET['uploader'] ?? ''));
$qFilter = trim((string)($_GET['q'] ?? ''));

$tabCounts = [
    'waiting_for_verification' => 0,
    'waiting_for_revision' => 0,
    'approved' => 0,
    '' => 0,
];
foreach ($datasets as $row) {
    if ($uploaderFilter !== '' && trim((string)($row['uploader'] ?? '')) !== $uploaderFilter) continue;
    if ($qFilter !== '' && stripos((string)($row['title'] ?? ''), $qFilter) === false) continue;
    $tabCounts['']++;
    if (SiklusDataset::needsRevision($row)) $tabCounts['waiting_for_revision']++;
    elseif (SiklusDataset::current($row) === 'disetujui') $tabCounts['approved']++;
    else $tabCounts['waiting_for_verification']++;
}

$datasets = array_values(array_filter($datasets, function ($d) use ($filter, $uploaderFilter, $qFilter) {
    if ($uploaderFilter !== '' && trim((string)($d['uploader'] ?? '')) !== $uploaderFilter) {
        return false;
    }
    if ($qFilter !== '' && stripos((string)($d['title'] ?? ''), $qFilter) === false) {
        return false;
    }
    if ($filter === '') return true;
    if (SiklusDataset::needsRevision($d)) return $filter === 'waiting_for_revision';
    if (SiklusDataset::current($d) === 'disetujui') return $filter === 'approved';
    return $filter === 'waiting_for_verification';
}));
?>
<div class="mb-3">
  <div class="d-flex flex-wrap gap-3 mb-3 pt-2" style="overflow: visible !important;">
    <?php foreach ($tabs as $k => $l): ?>
      <?php
        $tabUrl = 'index.php?route=approvals&status=' . urlencode($k);
        if ($uploaderFilter !== '') $tabUrl .= '&uploader=' . urlencode($uploaderFilter);
        if ($qFilter !== '') $tabUrl .= '&q=' . urlencode($qFilter);
        $cnt = (int)($tabCounts[$k] ?? 0);
      ?>
      <a class="btn btn-sm position-relative <?php echo $filter === $k ? 'btn-primary' : 'btn-outline-primary'; ?>" style="overflow: visible !important;" href="<?php echo $tabUrl; ?>">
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
    <input type="hidden" name="route" value="approvals">
    <input type="hidden" name="status" value="<?php echo htmlspecialchars($filter); ?>">
    <div class="col-12 col-md-8 col-lg-9 ps-md-0">
      <div class="input-group">
        <input type="search" id="approval-search" name="q" class="form-control" placeholder="Cari judul dataset..." value="<?php echo htmlspecialchars($qFilter); ?>">
        <button class="btn btn-outline-secondary" type="submit" title="Cari">
          <i class="bi bi-search"></i>
        </button>
      </div>
    </div>
    <div class="col-12 col-md-4 col-lg-3 pe-md-0">
      <select name="uploader" class="form-select w-100" onchange="this.form.submit()">
        <option value="">Semua Pengirim</option>
        <?php foreach ($uploaderList as $uName): ?>
          <option value="<?php echo htmlspecialchars($uName); ?>" <?php echo $uploaderFilter === $uName ? 'selected' : ''; ?>><?php echo htmlspecialchars($uName); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
</div>
<?php if (isset($_GET['ok'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    Berhasil diproses.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
<div class="table-responsive">
  <table class="table table-striped table-hover align-middle">
    <thead class="table-light">
      <tr>
        <th style="width:60px">ID</th>
        <th>Judul</th>
        <th style="width:140px">Pengirim</th>
        <th style="width:240px">Status</th>
        <th style="width:140px">Dibuat</th>
        <th style="width:110px">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($datasets as $d): ?>
        <?php $badge = SiklusDataset::badge($d); ?>
        <tr>
          <td>#<?php echo intval($d['id']); ?></td>
          <td><?php echo htmlspecialchars($d['title']); ?></td>
          <td><?php echo htmlspecialchars($d['uploader'] ?? '-'); ?></td>
          <td><span class="badge <?php echo $badge['class']; ?>"><?php echo htmlspecialchars($badge['label']); ?></span></td>
          <td class="text-nowrap"><?php echo htmlspecialchars($d['created_at']); ?></td>
          <td>
            <a class="btn btn-outline-dark btn-sm" href="index.php?route=approvals&action=show&id=<?php echo intval($d['id']); ?>">
              <i class="bi bi-eye me-1"></i>Lihat
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($datasets)): ?>
        <tr>
          <td colspan="6" class="text-center text-muted py-4">Belum ada dataset.</td>
        </tr>
      <?php else: ?>
        <tr id="approval-empty-search" style="display:none;">
          <td colspan="6" class="text-center text-muted py-4">Tidak ada dataset yang cocok dengan pencarian.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<script>
(() => {
  const input = document.getElementById('approval-search');
  const emptyRow = document.getElementById('approval-empty-search');
  if (!input) return;
  const rows = Array.from(document.querySelectorAll('.table tbody tr')).filter(tr => tr.id !== 'approval-empty-search' && tr.children.length > 1);
  input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    let visible = 0;
    rows.forEach(tr => {
      const title = (tr.children[1]?.textContent || '').toLowerCase();
      const show = !q || title.includes(q);
      tr.style.display = show ? '' : 'none';
      if (show) visible++;
    });
    if (emptyRow) emptyRow.style.display = visible === 0 ? '' : 'none';
  });
})();
</script>