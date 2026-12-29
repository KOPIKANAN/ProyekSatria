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
$datasets = array_values(array_filter($datasets, function ($d) use ($filter) {
    if ($filter === '') return true;
    if (SiklusDataset::needsRevision($d)) return $filter === 'waiting_for_revision';
    if (SiklusDataset::current($d) === 'disetujui') return $filter === 'approved';
    return $filter === 'waiting_for_verification';
}));
?>
<div class="btn-group mb-3">
  <?php foreach ($tabs as $k => $l): ?>
    <a class="btn btn-sm <?php echo $filter === $k ? 'btn-primary' : 'btn-outline-primary'; ?>" href="index.php?route=approvals&status=<?php echo $k; ?>"><?php echo $l; ?></a>
  <?php endforeach; ?>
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
      <?php endif; ?>
    </tbody>
  </table>
</div>