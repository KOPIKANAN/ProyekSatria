<?php
function revKey($r) { return (($r['kind'] ?? '') === 'plan' ? 'p' : '') . intval($r['id']); } function revisionStatusBadge($status) {
  $map = [
    'not_revised_yet' => ['label' => 'Not Revised Yet', 'class' => 'bg-warning text-dark'],
    'waiting_for_verification' => ['label' => 'Waiting for Verification', 'class' => 'bg-info text-dark'],
    'approved' => ['label' => 'Approved', 'class' => 'bg-success'],  'plan_revision' => ['label' => 'Not Revised Yet', 'class' => 'bg-warning text-dark'],
  ];
  $m = $map[$status] ?? ['label' => htmlspecialchars($status), 'class' => 'bg-secondary'];
  return '<span class="badge ' . $m['class'] . '">' . $m['label'] . '</span>';
}
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item active">Revisi</span>
  </nav>
  <div class="page-title">Revisi</div>
  <div class="page-subtitle">Kelola permintaan revisi dari verifikator.</div>
</div>
<a href="index.php?route=dashboard" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
<?php if (isset($_GET['ok'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_GET['ok_msg'] ?? 'Berhasil diproses.'); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
<?php if (isset($_GET['error_msg'])): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_GET['error_msg']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
<div class="row g-4">
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-arrow-repeat"></i>
        <span>Daftar Revisi</span>
        <?php if (count($activeRevisions) > 0): ?>
          <span class="badge bg-warning ms-auto"><?php echo count($activeRevisions); ?> aktif</span>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($activeRevisions)): ?>
          <div class="text-center text-muted py-4">Tidak ada revisi yang perlu diproses.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Nama Dokumen</th>
                  <th>Tanggal Diminta</th>
                  <th style="width:100px">Catatan Revisi</th>
                  <th>Deadline</th>
                  <th>Status</th>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($activeRevisions as $r): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($r['dataset_title']); ?><?php if (($r['kind'] ?? '') === 'plan'): ?> <span class="badge bg-primary ms-1">Perencanaan</span><?php endif; ?></td>
                    <td class="text-nowrap"><?php echo htmlspecialchars($r['created_at']); ?></td>
                    <td>
                      <button class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo revKey($r); ?>">
                        <i class="bi bi-info-circle me-1"></i>Lihat Detail
                      </button>
                    </td>
                    <td class="text-nowrap">
                      <?php if (!empty($r['deadline_at'])): ?>
                        <?php echo htmlspecialchars(date('d M Y H:i', strtotime($r['deadline_at']))); ?>
                      <?php else: ?>
                        -
                      <?php endif; ?>
                    </td>
                    <td><?php echo revisionStatusBadge($r['status']); ?></td>
                    <td>
                      <?php if ($r['status'] === 'not_revised_yet'): ?>
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#submitRevisiModal<?php echo intval($r['id']); ?>">
                          <i class="bi bi-upload me-1"></i>Kirim Revisi
                        </button>
                      <?php elseif (($r['kind'] ?? '') === 'plan'): ?><a class="btn btn-outline-primary btn-sm" href="<?php echo htmlspecialchars($r['plan_url']); ?>"><i class="bi bi-pencil-square me-1"></i>Perbaiki Perencanaan</a><?php elseif ($r['status'] === 'waiting_for_verification'): ?>
                        <span class="text-muted small">Menunggu verifikasi</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-check2-all"></i>
        <span>Riwayat Revisi</span>
        <?php if (count($revisionHistory) > 0): ?>
          <span class="badge bg-success ms-auto"><?php echo count($revisionHistory); ?> selesai</span>
        <?php endif; ?>
      </div>
      <div class="card-body p-0">
        <?php if (empty($revisionHistory)): ?>
          <div class="text-center text-muted py-4">Belum ada riwayat revisi.</div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Nama Dokumen</th>
                  <th>Tanggal Diminta</th>
                  <th style="width:100px">Catatan Revisi</th>
                  <th>Deadline</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($revisionHistory as $r): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($r['dataset_title']); ?><?php if (($r['kind'] ?? '') === 'plan'): ?> <span class="badge bg-primary ms-1">Perencanaan</span><?php endif; ?></td>
                    <td class="text-nowrap"><?php echo htmlspecialchars($r['created_at']); ?></td>
                    <td>
                      <button class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo revKey($r); ?>">
                        <i class="bi bi-info-circle me-1"></i>Lihat Detail
                      </button>
                    </td>
                    <td class="text-nowrap">
                      <?php if (!empty($r['deadline_at'])): ?>
                        <?php echo htmlspecialchars(date('d M Y H:i', strtotime($r['deadline_at']))); ?>
                      <?php else: ?>
                        -
                      <?php endif; ?>
                    </td>
                    <td><?php echo revisionStatusBadge($r['status']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php
$allRevisions = array_merge($activeRevisions, $revisionHistory);
foreach ($allRevisions as $r): ?>
<div class="modal fade" id="detailModal<?php echo revKey($r); ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Revisi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-0">
          <label class="form-label fw-semibold text-muted small text-uppercase">Catatan Revisi</label>
          <div class="p-3 bg-light rounded border" style="max-height:400px;overflow-y:auto;white-space:pre-wrap;word-break:break-word"><?php echo htmlspecialchars($r['note']); ?></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>
<?php endforeach; ?>
<?php foreach ($activeRevisions as $r): ?>
<?php if ($r['status'] === 'not_revised_yet'): ?>
<div class="modal fade" id="submitRevisiModal<?php echo intval($r['id']); ?>" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="index.php?route=dataset&action=submit_revision" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title">Kirim Revisi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" value="<?php echo intval($r['dataset_id']); ?>">
          <div class="mb-3">
            <label class="form-label fw-semibold">Dokumen</label>
            <p class="mb-0"><?php echo htmlspecialchars($r['dataset_title']); ?></p>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Catatan Verifikator</label>
            <div class="p-2 bg-light rounded border text-muted small" style="max-height:150px;overflow-y:auto;white-space:pre-wrap;word-break:break-word"><?php echo htmlspecialchars($r['note']); ?></div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Upload File Revisi</label>
            <input type="file" name="file[]" class="form-control" accept=".pdf,.xls,.xlsx,.csv,.zip,.doc,.docx" required>
            <div class="form-text">Unggah file hasil revisi untuk diperiksa ulang oleh verifikator.</div>
          </div>
          <?php if (!empty($r['deadline_at'])): ?>
            <div class="alert alert-warning mb-0 py-2 small">
              <i class="bi bi-clock me-1"></i> Deadline: <?php echo htmlspecialchars(date('d M Y H:i', strtotime($r['deadline_at']))); ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Kirim Revisi</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
<?php endforeach; ?>
