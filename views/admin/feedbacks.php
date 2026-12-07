<?php
$isPimpinan = strtolower(trim($role ?? '')) === 'pimpinan';
$isProdusen = in_array(strtolower(trim($role ?? '')), ['produsen_data', 'produsen']);
$roleLabel = [
  'super_admin' => 'Admin',
  'verifikator' => 'Verifikator',
  'produsen_data' => 'Produsen',
  'pimpinan' => 'Pimpinan',
][strtolower(trim($role ?? ''))] ?? 'Unknown';
?>
<div class="page-header mb-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
  <div>
    <nav class="breadcrumb" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
      <span class="breadcrumb-item active">Feedback</span>
    </nav>
    <div class="page-title"><?php echo $isPimpinan ? 'Riwayat Feedback' : 'Feedback'; ?></div>
    <div class="page-subtitle"><?php echo $isPimpinan ? 'Daftar feedback yang Anda kirim beserta respon yang diterima.' : 'Feedback dari Pimpinan beserta respon Anda.'; ?></div>
  </div>
  <div class="d-flex gap-2">
    <?php if ($isPimpinan): ?>
      <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#sendFeedbackModal">
        <i class="bi bi-send me-1"></i>Kirim Feedback
      </button>
    <?php endif; ?>
    <form method="get" action="index.php" class="d-flex gap-2">
      <input type="hidden" name="route" value="feedbacks">
      <input type="text" name="q" value="<?php echo htmlspecialchars($q ?? ''); ?>" class="form-control" placeholder="Cari nama/pesan">
      <button class="btn btn-secondary" type="submit"><i class="bi bi-search"></i></button>
    </form>
  </div>
</div>
<a href="index.php?route=dashboard" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
<?php if (isset($_GET['ok'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    Feedback berhasil dikirim.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
<?php if (isset($_GET['err'])): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    Feedback gagal dikirim. Dataset tidak memiliki produsen data dengan divisi yang valid.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>
<div class="list-group list-group-flush border rounded-3 overflow-hidden">
  <?php foreach (($feedbacks ?? []) as $fb): ?>
    <?php
      $fid = intval($fb['id']);
      $datasetId = intval($fb['dataset_id'] ?? 0);
      $msg = (string)($fb['message'] ?? '');
      $status = strtolower(trim((string)($fb['status'] ?? 'belum_dibaca')));
      $statusLabel = $status === 'sudah_dibaca' ? 'Sudah dibaca' : 'Belum dibaca';
      $statusClass = $status === 'sudah_dibaca' ? 'bg-success' : 'bg-warning text-dark';
      $divisiLabel = [
        'sekretariat' => 'Sekretariat',
        'inovasi' => 'Invensi Inovasi',
        'litbang' => 'Litbangjirap',
      ];
      $roleLabelFallback = [
        'super_admin' => 'Admin',
        'verifikator' => 'Verifikator',
        'produsen_data' => 'Produsen Data',
      ];
      $targetLabel = !empty($fb['divisi'])
        ? 'Produsen Data - ' . ($divisiLabel[$fb['divisi']] ?? $fb['divisi'])
        : ($roleLabelFallback[$fb['recipient_role'] ?? ''] ?? ($fb['recipient_role'] ?? '-'));
      $fbResponses = $responses[$fid] ?? [];
      $hasResponses = count($fbResponses) > 0;
    ?>
    <div class="list-group-item py-3">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div class="flex-grow-1" style="min-width:0;">
          <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
            <span class="text-muted small"><?php echo htmlspecialchars($fb['created_at'] ?? ''); ?></span>
            <span class="fw-semibold"><?php echo htmlspecialchars($isPimpinan ? $targetLabel : ($fb['sender_name'] ?? '-')); ?></span>
            <span class="badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
            <?php if ($hasResponses): ?>
              <span class="badge text-bg-info"><?php echo count($fbResponses); ?> respon</span>
            <?php endif; ?>
          </div>
          <div class="small text-muted mb-1">
            <?php if ($datasetId > 0): ?>
              <i class="bi bi-database me-1"></i>
              <a href="index.php?route=dataset&action=show&id=<?php echo intval($datasetId); ?>" target="_blank"><?php echo htmlspecialchars($fb['dataset_title'] ?? ('#' . $datasetId)); ?></a>
            <?php else: ?>
              <span>-</span>
            <?php endif; ?>
          </div>
          <div class="text-truncate" style="max-width:100%;"><?php echo htmlspecialchars(mb_strlen($msg) > 90 ? mb_substr($msg, 0, 90) . "\u{2026}" : $msg); ?></div>
        </div>
        <div class="flex-shrink-0 d-flex gap-2">
          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $fid; ?>">
            <i class="bi bi-info-circle me-1"></i>Lihat Detail
          </button>
          <?php if (!$isPimpinan): ?>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#responseModal<?php echo $fid; ?>">
              <i class="bi bi-reply me-1"></i>Kirim Respon
            </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($feedbacks)): ?>
    <div class="alert alert-info m-3 mb-0">Belum ada feedback.</div>
  <?php endif; ?>
</div>
<?php foreach (($feedbacks ?? []) as $fb): ?>
  <?php
    $fid = intval($fb['id']);
    $msg = (string)($fb['message'] ?? '');
    $fbResponses = $responses[$fid] ?? [];
  ?>
  <div class="modal fade" id="detailModal<?php echo $fid; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Detail Feedback</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold text-muted small text-uppercase">Dari</label>
            <p class="mb-0"><?php echo htmlspecialchars($isPimpinan ? $targetLabel : ($fb['sender_name'] ?? '-')); ?></p>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold text-muted small text-uppercase">Tanggal</label>
            <p class="mb-0"><?php echo htmlspecialchars($fb['created_at'] ?? ''); ?></p>
          </div>
          <?php if ($datasetId > 0): ?>
            <div class="mb-3">
              <label class="form-label fw-semibold text-muted small text-uppercase">Dataset</label>
              <p class="mb-0">
                <a href="index.php?route=dataset&action=show&id=<?php echo intval($datasetId); ?>" target="_blank"><?php echo htmlspecialchars($fb['dataset_title'] ?? ('#' . $datasetId)); ?></a>
              </p>
            </div>
          <?php endif; ?>
          <div class="mb-3">
            <label class="form-label fw-semibold text-muted small text-uppercase">Pesan</label>
            <div class="p-3 bg-light rounded border" style="white-space:pre-wrap;word-break:break-word"><?php echo nl2br(htmlspecialchars($msg)); ?></div>
          </div>
          <?php if ($hasResponses): ?>
            <div class="mb-0">
              <label class="form-label fw-semibold text-muted small text-uppercase">Respon</label>
              <?php foreach ($fbResponses as $resp): ?>
                <div class="p-3 bg-white rounded border mb-2">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold small"><?php echo htmlspecialchars($resp['sender_name'] ?? 'Unknown'); ?></span>
                    <span class="text-muted small"><?php echo htmlspecialchars($resp['created_at'] ?? ''); ?></span>
                  </div>
                  <div style="white-space:pre-wrap;word-break:break-word"><?php echo nl2br(htmlspecialchars($resp['message'])); ?></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="modal-footer">
          <?php if (!$isPimpinan): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#responseModal<?php echo $fid; ?>">
              <i class="bi bi-reply me-1"></i>Kirim Respon
            </button>
          <?php endif; ?>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
  <?php if (!$isPimpinan): ?>
    <div class="modal fade" id="responseModal<?php echo $fid; ?>" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form method="post" action="index.php?route=feedbacks&action=send_response">
            <div class="modal-header">
              <h5 class="modal-title">Kirim Respon</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <input type="hidden" name="feedback_id" value="<?php echo $fid; ?>">
              <div class="mb-3">
                <label class="form-label fw-semibold">Pesan Asli</label>
                <div class="p-2 bg-light rounded border text-muted small" style="max-height:120px;overflow-y:auto;white-space:pre-wrap;word-break:break-word"><?php echo nl2br(htmlspecialchars(mb_strlen($msg) > 200 ? mb_substr($msg, 0, 200) . "\u{2026}" : $msg)); ?></div>
              </div>
              <div class="mb-0">
                <label class="form-label fw-semibold">Tulis Respon Anda</label>
                <textarea name="response_message" class="form-control" rows="4" required placeholder="Tulis respon untuk pimpinan..."></textarea>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Kirim</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endforeach; ?>
<?php if ($isPimpinan): ?>
<div class="modal fade" id="sendFeedbackModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post" action="index.php?route=feedbacks&action=send_feedback">
        <div class="modal-header">
          <h5 class="modal-title">Kirim Feedback</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Dataset <span class="text-danger">*</span></label>
            <select name="dataset_id" id="feedbackDatasetSelect" class="form-select" required>
              <option value="">Pilih Dataset</option>
              <?php
                $divisiLabelMap = ['sekretariat' => 'Sekretariat', 'inovasi' => 'Invensi Inovasi', 'litbang' => 'Litbangjirap'];
              ?>
              <?php foreach (($allDatasets ?? []) as $ds): ?>
                <option value="<?php echo intval($ds['id']); ?>" data-divisi-label="<?php echo htmlspecialchars($divisiLabelMap[$ds['target_divisi'] ?? ''] ?? 'Tidak diketahui'); ?>"><?php echo htmlspecialchars($ds['title']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-0">
            <label class="form-label fw-semibold">Tujuan</label>
            <div class="form-control bg-light" id="feedbackTargetPreview" data-placeholder="Pilih dataset terlebih dahulu">Pilih dataset terlebih dahulu</div>
            <div class="form-text">Feedback otomatis ditujukan ke Produsen Data yang mengunggah dataset ini.</div>
          </div>
          <div class="mb-0 mt-3">
            <label class="form-label fw-semibold">Pesan <span class="text-danger">*</span></label>
            <textarea name="message" class="form-control" rows="4" required placeholder="Tulis feedback..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-accent"><i class="bi bi-send me-1"></i>Kirim</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
(function () {
  var sel = document.getElementById('feedbackDatasetSelect');
  var preview = document.getElementById('feedbackTargetPreview');
  if (!sel || !preview) return;
  function updatePreview() {
    var opt = sel.options[sel.selectedIndex];
    var label = opt ? opt.getAttribute('data-divisi-label') : null;
    preview.textContent = label ? ('Produsen Data - ' + label) : preview.getAttribute('data-placeholder');
  }
  sel.addEventListener('change', updatePreview);
  updatePreview();
})();
</script>
<?php endif; ?>
