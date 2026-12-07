<?php
function statusBadge($status) {
  $map = [
    'waiting_for_verification' => ['label' => 'Waiting for Verification', 'class' => 'bg-warning text-dark'],
    'pending' => ['label' => 'Waiting for Verification', 'class' => 'bg-warning text-dark'],
    'waiting_for_revision' => ['label' => 'Waiting for Revision', 'class' => 'bg-warning text-dark'],
    'revised' => ['label' => 'Waiting for Revision', 'class' => 'bg-warning text-dark'],
    'approved' => ['label' => 'Approved', 'class' => 'bg-success'],
    'published' => ['label' => 'Published', 'class' => 'bg-info text-dark'],
  ];
  $st = strtolower(trim((string)$status));
  $m = $map[$st] ?? ['label' => htmlspecialchars($status), 'class' => 'bg-secondary'];
  return '<span class="badge ' . $m['class'] . '">' . $m['label'] . '</span>';
}
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item active">Verifikasi Berkas</span>
  </nav>
  <div class="page-title">Verifikasi Berkas</div>
  <div class="page-subtitle">Periksa, setujui, atau minta revisi data dari produsen.</div>
</div>
<a href="index.php?route=dashboard" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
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
        <th style="width:140px">Uploader</th>
        <th style="width:180px">Status</th>
        <th style="width:140px">Dibuat</th>
        <th style="width:260px">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($datasets as $d): ?>
        <tr>
          <td>#<?php echo intval($d['id']); ?></td>
          <td><?php echo htmlspecialchars($d['title']); ?></td>
          <td><?php echo htmlspecialchars($d['uploader'] ?? '-'); ?></td>
          <td><?php echo statusBadge($d['status'] ?? 'pending'); ?></td>
          <td class="text-nowrap"><?php echo htmlspecialchars($d['created_at']); ?></td>
          <td>
            <div class="d-flex gap-2 flex-nowrap">
              <a class="btn btn-outline-dark btn-sm" href="index.php?route=dataset&action=show&id=<?php echo intval($d['id']); ?>" target="_blank">
                <i class="bi bi-eye me-1"></i>Lihat
              </a>
              <form method="post" action="index.php?route=approvals&action=approve" class="d-inline">
                <input type="hidden" name="id" value="<?php echo intval($d['id']); ?>">
                <input type="hidden" name="note" value="Disetujui oleh verifikator">
                <button class="btn btn-outline-success btn-sm" type="submit">
                  <i class="bi bi-check2 me-1"></i>Setujui
                </button>
              </form>
              <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#revisiModal<?php echo intval($d['id']); ?>">
                <i class="bi bi-arrow-repeat me-1"></i>Revisi
              </button>
            </div>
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
<?php foreach ($datasets as $d): ?>
<div class="modal fade" id="revisiModal<?php echo intval($d['id']); ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="index.php?route=approvals&action=revise">
        <div class="modal-header">
          <h5 class="modal-title">Minta Revisi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?php echo intval($d['id']); ?>">
          <div class="mb-3">
            <label class="form-label fw-semibold">Dokumen</label>
            <p class="mb-0"><?php echo htmlspecialchars($d['title']); ?></p>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Catatan Revisi <span class="text-danger">*</span></label>
            <textarea name="note" class="form-control" rows="4" required placeholder="Jelaskan bagian mana yang harus diperbaiki..."></textarea>
          </div>
          <div class="row g-3">
            <div class="col-md-7">
              <label class="form-label fw-semibold">Deadline Tanggal</label>
              <input type="date" name="deadline_date" class="form-control">
            </div>
            <div class="col-md-5">
              <label class="form-label fw-semibold">Jam</label>
              <input type="time" name="deadline_time" class="form-control" value="23:59">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-warning"><i class="bi bi-arrow-repeat me-1"></i>Kirim Revisi</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endforeach; ?>
