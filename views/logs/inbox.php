<?php
function parseContactDetails($details) {
    $details = (string) $details;
    if (preg_match('/^From:\s*(.*?)\s*<(.*?)>\s*\nSubject:\s*(.*?)\s*\nMessage:\s*(.*)$/s', $details, $m)) {
        return ['name' => $m[1], 'email' => $m[2], 'subject' => $m[3], 'message' => trim($m[4])];
    }
    return ['name' => '-', 'email' => '-', 'subject' => '-', 'message' => $details];
}
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
    <span class="breadcrumb-item active">Pesan Masuk</span>
  </nav>
  <div class="page-title">Pesan Masuk</div>
  <div class="page-subtitle">Pesan yang dikirim pengunjung melalui halaman Kontak.</div>
</div>
<a href="index.php?route=dashboard" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Kembali</a>

<div class="list-group list-group-flush border rounded-3 overflow-hidden">
  <?php foreach (($messages ?? []) as $m): ?>
    <?php
      $mid = intval($m['id']);
      $parsed = parseContactDetails($m['details'] ?? '');
      $preview = mb_strlen($parsed['message']) > 90 ? mb_substr($parsed['message'], 0, 90) . "\u{2026}" : $parsed['message'];
    ?>
    <div class="list-group-item py-3">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div class="flex-grow-1" style="min-width:0;">
          <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
            <span class="text-muted small"><?php echo htmlspecialchars($m['created_at'] ?? ''); ?></span>
            <span class="fw-semibold"><?php echo htmlspecialchars($parsed['name']); ?></span>
            <span class="text-muted small">&lt;<?php echo htmlspecialchars($parsed['email']); ?>&gt;</span>
          </div>
          <div class="small text-muted mb-1"><i class="bi bi-chat-square-text me-1"></i><?php echo htmlspecialchars($parsed['subject']); ?></div>
          <div class="text-truncate" style="max-width:100%;"><?php echo htmlspecialchars($preview); ?></div>
        </div>
        <div class="flex-shrink-0">
          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $mid; ?>">
            <i class="bi bi-info-circle me-1"></i>Lihat Detail
          </button>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (empty($messages)): ?>
    <div class="alert alert-info m-3 mb-0">Belum ada pesan masuk.</div>
  <?php endif; ?>
</div>

<?php foreach (($messages ?? []) as $m): ?>
  <?php
    $mid = intval($m['id']);
    $parsed = parseContactDetails($m['details'] ?? '');
  ?>
  <div class="modal fade" id="detailModal<?php echo $mid; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Detail Pesan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold text-muted small text-uppercase">Dari</label>
            <p class="mb-0"><?php echo htmlspecialchars($parsed['name']); ?> &lt;<?php echo htmlspecialchars($parsed['email']); ?>&gt;</p>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold text-muted small text-uppercase">Tanggal</label>
            <p class="mb-0"><?php echo htmlspecialchars($m['created_at'] ?? ''); ?></p>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold text-muted small text-uppercase">Subjek</label>
            <p class="mb-0"><?php echo htmlspecialchars($parsed['subject']); ?></p>
          </div>
          <div class="mb-0">
            <label class="form-label fw-semibold text-muted small text-uppercase">Pesan</label>
            <div class="p-3 bg-light rounded border" style="white-space:pre-wrap;word-break:break-word"><?php echo nl2br(htmlspecialchars($parsed['message'])); ?></div>
          </div>
        </div>
        <div class="modal-footer">
          <?php if ($parsed['email'] && $parsed['email'] !== '-'): ?>
            <a class="btn btn-primary" href="mailto:<?php echo htmlspecialchars($parsed['email']); ?>?subject=Re: <?php echo htmlspecialchars($parsed['subject']); ?>">
              <i class="bi bi-reply me-1"></i>Balas via Email
            </a>
          <?php endif; ?>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
<?php endforeach; ?>
