<?php
$isPimpinan = strtolower(trim($role ?? '')) === 'pimpinan';
$isAdmin = strtolower(trim($role ?? '')) === 'super_admin';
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
    <div class="page-subtitle"><?php echo $isPimpinan ? 'Daftar feedback yang Anda kirim beserta respon yang diterima.' : ($isAdmin ? 'Kelola feedback dan pantau riwayat pengguna yang mengunduh dataset.' : 'Feedback dari Pimpinan beserta respon Anda.'); ?></div>
  </div>
  <div class="d-flex gap-2">
    <?php if ($isPimpinan): ?>
      <button class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#sendFeedbackModal">
        <i class="bi bi-send me-1"></i>Kirim Feedback
      </button>
    <?php endif; ?>
    <form method="get" action="index.php" class="d-flex gap-2">
      <input type="hidden" name="route" value="feedbacks">
      <input type="text" name="q" value="<?php echo htmlspecialchars($q ?? ''); ?>" class="form-control" placeholder="<?php echo $isAdmin ? 'Cari nama, email, instansi, atau dataset' : 'Cari nama/pesan'; ?>">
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
<?php if ($isAdmin): ?>
  <section class="mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
      <div>
        <h5 class="mb-1"><i class="bi bi-download me-2"></i>Riwayat Akses & Unduhan Dataset</h5>
        <p class="text-muted small mb-0">Daftar pengguna yang mengisi formulir dan mengunduh dokumen dari Katalog Data maupun Publikasi Riset dan Inovasi.</p>
      </div>
      <span class="badge text-bg-primary"><?php echo count($downloadHistory ?? []); ?> data ditampilkan</span>
    </div>

    <?php if (!empty($downloadHistoryError)): ?>
      <div class="alert alert-warning"><?php echo htmlspecialchars($downloadHistoryError, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php elseif (empty($downloadHistory)): ?>
      <div class="alert alert-info">Belum ada riwayat unduhan yang tercatat.</div>
    <?php else: ?>
      <form method="post" action="index.php?route=feedbacks&action=export_download_history" id="downloadHistoryExportForm">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
          <button type="submit" class="btn btn-success" name="export_all" value="1">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Semua
          </button>
          <button type="submit" class="btn btn-outline-success" name="export_selected" value="1" id="exportSelectedDownloads" disabled>
            <i class="bi bi-check2-square me-1"></i>Export Terpilih (<span id="selectedDownloadCount">0</span>)
          </button>
          <span class="small text-muted">Centang satu atau beberapa riwayat untuk mengekspor pilihan.</span>
        </div>
        <div class="table-responsive border rounded-3 bg-white">
          <table class="table table-hover table-striped align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width:44px;" class="text-center"><input type="checkbox" class="form-check-input" id="selectAllDownloads" aria-label="Pilih semua riwayat unduhan"></th>
              <th style="min-width:190px;">Pengguna</th>
              <th style="min-width:190px;">Instansi / Pekerjaan</th>
              <th style="min-width:150px;">Kategori</th>
              <th style="min-width:220px;">Dataset / Publikasi</th>
              <th style="min-width:220px;">File yang diunduh</th>
              <th style="min-width:155px;">Waktu unduh</th>
              <th style="min-width:190px;">Keperluan / Tujuan</th>
              <th style="min-width:185px;">Status email feedback</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (($downloadHistory ?? []) as $download): ?>
              <?php
                $downloadFiles = json_decode((string)($download['files_json'] ?? '[]'), true);
                if (!is_array($downloadFiles)) $downloadFiles = [];
                $downloadFiles = array_values(array_filter(array_map(function ($file) {
                  return basename((string)$file);
                }, $downloadFiles), function ($file) { return $file !== ''; }));
                $emailStatus = strtolower((string)($download['status'] ?? 'pending'));
                $statusMap = [
                  'pending' => ['Menunggu jadwal', 'text-bg-warning'],
                  'processing' => ['Sedang diproses', 'text-bg-info'],
                  'sent' => ['Email terkirim', 'text-bg-success'],
                  'failed' => ['Pengiriman gagal', 'text-bg-danger'],
                ];
                $statusInfo = $statusMap[$emailStatus] ?? ['Tidak diketahui', 'text-bg-secondary'];
              ?>
              <tr>
                <td class="text-center">
                  <input type="checkbox" class="form-check-input download-history-checkbox" name="download_ids[]" value="<?php echo (int)($download['id'] ?? 0); ?>" aria-label="Pilih riwayat unduhan <?php echo htmlspecialchars((string)($download['recipient_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                </td>
                <td>
                  <div class="fw-semibold"><?php echo htmlspecialchars((string)($download['recipient_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                  <a class="small" href="mailto:<?php echo htmlspecialchars((string)($download['recipient_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)($download['recipient_email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></a>
                </td>
                <td>
                  <div><?php echo htmlspecialchars((string)($download['instansi'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                  <div class="small text-muted"><?php echo htmlspecialchars((string)($download['pekerjaan'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                </td>
                <?php
                  $sourceType = strtolower(trim((string)($download['source_type'] ?? 'catalog')));
                  $isPublicationDownload = $sourceType === 'publication';
                  $documentId = $isPublicationDownload
                    ? (int)($download['publication_id'] ?? 0)
                    : (int)($download['dataset_id'] ?? 0);
                  $documentTitle = $isPublicationDownload
                    ? ($download['publication_title'] ?? ('Publikasi #' . $documentId))
                    : ($download['dataset_title'] ?? ('Dataset #' . $documentId));
                ?>
                <td>
                  <span class="badge <?php echo $isPublicationDownload ? 'text-bg-info' : 'text-bg-primary'; ?>">
                    <?php echo $isPublicationDownload ? 'Publikasi' : 'Katalog Data'; ?>
                  </span>
                </td>
                <td>
                  <div class="fw-semibold"><?php echo htmlspecialchars((string)$documentTitle, ENT_QUOTES, 'UTF-8'); ?></div>
                  <div class="small text-muted">ID: <?php echo $documentId; ?></div>
                </td>
                <td>
                  <?php if ($downloadFiles): ?>
                    <ul class="small mb-0 ps-3">
                      <?php foreach ($downloadFiles as $downloadFile): ?>
                        <li class="text-break"><?php echo htmlspecialchars($downloadFile, ENT_QUOTES, 'UTF-8'); ?></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php else: ?>
                    <span class="text-muted small">Nama file tidak tersedia</span>
                  <?php endif; ?>
                </td>
                <td>
                  <div><?php echo htmlspecialchars((string)($download['downloaded_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                  <div class="small text-muted">Email dijadwalkan: <?php echo htmlspecialchars((string)($download['scheduled_at'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                </td>
                <td>
                  <div><?php echo htmlspecialchars((string)($download['keperluan'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php if (!empty($download['tujuan_penggunaan'])): ?>
                    <div class="small text-muted" style="white-space:pre-wrap;word-break:break-word"><?php echo htmlspecialchars((string)$download['tujuan_penggunaan'], ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge <?php echo $statusInfo[1]; ?>"><?php echo htmlspecialchars($statusInfo[0], ENT_QUOTES, 'UTF-8'); ?></span>
                  <?php if (!empty($download['sent_at'])): ?>
                    <div class="small text-muted mt-1">Terkirim: <?php echo htmlspecialchars((string)$download['sent_at'], ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
          </table>
        </div>
      </form>
      <script>
      (function () {
        var form = document.getElementById('downloadHistoryExportForm');
        if (!form) return;
        var selectAll = document.getElementById('selectAllDownloads');
        var checkboxes = Array.prototype.slice.call(form.querySelectorAll('.download-history-checkbox'));
        var exportSelected = document.getElementById('exportSelectedDownloads');
        var countLabel = document.getElementById('selectedDownloadCount');
        function updateSelection() {
          var selectedCount = checkboxes.filter(function (checkbox) { return checkbox.checked; }).length;
          if (countLabel) countLabel.textContent = String(selectedCount);
          if (exportSelected) exportSelected.disabled = selectedCount === 0;
          if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
            selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
          }
        }
        if (selectAll) {
          selectAll.addEventListener('change', function () {
            checkboxes.forEach(function (checkbox) { checkbox.checked = selectAll.checked; });
            updateSelection();
          });
        }
        checkboxes.forEach(function (checkbox) { checkbox.addEventListener('change', updateSelection); });
        form.addEventListener('submit', function (event) {
          if (event.submitter && event.submitter.name === 'export_selected' && !checkboxes.some(function (checkbox) { return checkbox.checked; })) {
            event.preventDefault();
            alert('Pilih minimal satu riwayat unduhan terlebih dahulu.');
          }
        });
        updateSelection();
      })();
      </script>
      <p class="text-muted small mt-2 mb-0">Catatan: status di atas menunjukkan status pengiriman email feedback, bukan status pengisian formulir feedback. Riwayat ini mencatat permohonan yang diteruskan ke proses unduhan; pengguna yang hanya membuka preview tanpa mengunduh belum tercatat pada daftar ini.</p>
    <?php endif; ?>
  </section>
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
