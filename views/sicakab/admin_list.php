<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item active">Evaluasi SI-CAKAB</span>
  </nav>
  <div class="page-title">Evaluasi SI-CAKAB</div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="index.php?route=dashboard" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
  <span class="badge bg-primary"><?php echo count($reports); ?> Laporan</span>
</div>

<?php if (!empty($_SESSION['ok'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_SESSION['ok']); unset($_SESSION['ok']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (!empty($_SESSION['error_msg'])): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_SESSION['error_msg']); unset($_SESSION['error_msg']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (empty($reports)): ?>
<div class="card">
  <div class="card-body text-center py-5">
    <i class="bi bi-inbox fs-1 text-muted"></i>
    <p class="mt-3 text-muted">Tidak ada data laporan.</p>
  </div>
</div>
<?php else: ?>
<div class="card">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th style="width:50px">No</th>
            <th>Tanggal</th>
            <th>Nama Pelapor</th>
            <th>Bagian</th>
            <th>Program/Kegiatan</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $twMap = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
          foreach ($reports as $idx => $r):
            $status = $r['latest_status'] ?? 'draft';
            $badge = sicakabStatusInfo($status);
          ?>
          <tr>
            <td><?php echo $idx + 1; ?></td>
            <td><?php echo date('d/m/Y', strtotime($r['created_at'] ?? 'now')); ?></td>
            <td><?php echo htmlspecialchars($r['user_name'] ?? '-'); ?></td>
            <td><?php echo htmlspecialchars($r['bagian'] ?? '-'); ?></td>
            <td><?php echo htmlspecialchars($r['program_kegiatan'] ?? '-'); ?></td>
            <td><span class="badge <?php echo $badge['class']; ?>"><?php echo $badge['label']; ?></span></td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="btn-group btn-group-sm">
                  <?php if ($status === 'draft' && empty($r['existing_tws'])): ?>
                    <a href="index.php?route=si-cakab&id=<?php echo urlencode($r['id']); ?>&action=edit"
                       class="btn btn-outline-secondary">
                      <i class="bi bi-pencil-square me-1"></i>Lanjutkan Isi
                    </a>
                  <?php endif; ?>
                  <?php foreach ($r['existing_tws'] as $twNum): ?>
                    <a href="index.php?route=si-cakab-evaluasi-detail&id=<?php echo urlencode($r['id']); ?>&tw=<?php echo $twNum; ?>"
                       class="btn btn-outline-primary" style="min-width:38px" title="Triwulan <?php echo $twMap[$twNum] ?? $twNum; ?>">
                      <?php echo $twNum; ?>
                    </a>
                  <?php endforeach; ?>
                </div>
                <?php if (!empty($isAdmin)): ?>
                <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus"
                        onclick="confirmDeleteEvaluasi(<?php echo intval($r['id']); ?>, '<?php echo htmlspecialchars(addslashes($r['user_name'] ?? 'Laporan'), ENT_QUOTES); ?>')">
                  <i class="bi bi-trash"></i>
                </button>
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
<?php endif; ?>

<script>
function confirmDeleteEvaluasi(id, userName) {
  Swal.fire({
    title: 'Hapus laporan SI-CAKAB?',
    html: 'Apakah Anda yakin ingin menghapus laporan ini?<br><small class="text-muted">' + userName + '</small>',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Ya, Hapus',
    cancelButtonText: 'Batal'
  }).then(function(result) {
    if (result.isConfirmed) {
      var form = document.createElement('form');
      form.method = 'POST';
      form.action = 'index.php?route=si-cakab&action=delete&id=' + id;

      var fromInput = document.createElement('input');
      fromInput.type = 'hidden';
      fromInput.name = 'from';
      fromInput.value = 'evaluasi';
      form.appendChild(fromInput);

      document.body.appendChild(form);
      form.submit();
    }
  });
}
</script>