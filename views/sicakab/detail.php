<?php
$reportId = $report['id'] ?? 0;
$triwulanName = [1 => 'Triwulan I', 2 => 'Triwulan II', 3 => 'Triwulan III', 4 => 'Triwulan IV'];
$twLabel = $triwulanName[$tw] ?? "Triwulan $tw";
$currentStatus = $triwulan['status'] ?? 'draft';
$badge = sicakabStatusInfo($currentStatus);
$badgeHtml = '<span class="badge ' . htmlspecialchars($badge['class']) . '">' . htmlspecialchars($badge['label']) . '</span>';
?>
<style>
  .tw-active { border-left: 4px solid #0d6efd; background: #f0f7ff; }
</style>

<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item"><a href="index.php?route=si-cakab">SI-CAKAB</a></span>
    <span class="breadcrumb-item active">Detail</span>
  </nav>
  <div class="page-title">Detail Laporan SI-CAKAB</div>
  <div class="page-subtitle"><?php echo $twLabel; ?> | <?php echo htmlspecialchars($report['user_name'] ?? '-'); ?></div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="index.php?route=si-cakab" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
  <div class="d-flex align-items-center gap-2">
    <a href="index.php?route=si-cakab&action=export_pdf&id=<?php echo $reportId; ?>&tw=<?php echo $tw; ?>" class="btn btn-outline-danger btn-sm" target="_blank">
      <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF (<?php echo $twLabel; ?>)
    </a>
    <?php echo $badgeHtml; ?>
  </div>
</div>

<?php if (isset($_GET['ok'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_GET['ok_msg'] ?? 'Berhasil diproses.'); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (!empty($existingTws)): ?>
<ul class="nav nav-tabs mb-4">
  <?php foreach ($existingTws as $twNum): ?>
    <li class="nav-item">
      <a class="nav-link <?php echo $twNum == $tw ? 'active fw-semibold' : ''; ?>" href="index.php?route=si-cakab&id=<?php echo $reportId; ?>&action=detail&tw=<?php echo $twNum; ?>">
        <?php echo $triwulanName[$twNum] ?? "TW $twNum"; ?>
      </a>
    </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>

<?php if ($triwulan === null): ?>
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="bi bi-inbox display-4 text-muted"></i>
      <p class="mt-3 text-muted fs-5">Data triwulan tidak ditemukan</p>
      <a href="index.php?route=si-cakab" class="btn btn-primary btn-sm mt-2">Kembali ke Daftar</a>
    </div>
  </div>
<?php else: ?>

<div class="row g-4">
  <div class="col-lg-8">

    <div class="card mb-3">
      <div class="card-header fw-semibold">Identitas Laporan</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label small text-muted mb-1">Bagian</label><div class="fw-semibold"><?php echo htmlspecialchars($report['bagian'] ?? '-'); ?></div></div>
          <div class="col-md-6"><label class="form-label small text-muted mb-1">Sub Bagian</label><div class="fw-semibold"><?php echo htmlspecialchars($report['sub_bagian'] ?? '-'); ?></div></div>
          <div class="col-md-6"><label class="form-label small text-muted mb-1">Program / Kegiatan</label><div class="fw-semibold"><?php echo htmlspecialchars($report['program_kegiatan'] ?? '-'); ?></div></div>
          <div class="col-md-6"><label class="form-label small text-muted mb-1">Indikator Kinerja</label><div class="fw-semibold"><?php echo htmlspecialchars($report['indikator_kinerja'] ?? '-'); ?></div></div>
          <div class="col-md-6"><label class="form-label small text-muted mb-1">Tahun</label><div class="fw-semibold"><?php echo htmlspecialchars($report['tahun'] ?? '-'); ?></div></div>
          <div class="col-md-6"><label class="form-label small text-muted mb-1">Pelapor</label><div class="fw-semibold"><?php echo htmlspecialchars($report['user_name'] ?? '-'); ?></div></div>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header fw-semibold">Target &amp; Realisasi | <?php echo $twLabel; ?></div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-4">
            <div class="p-3 rounded bg-light text-center">
              <small class="text-muted d-block">Target Dokumen Tahun <?php echo htmlspecialchars($report['tahun'] ?? ''); ?></small>
              <span class="fs-4 fw-bold text-primary"><?php echo htmlspecialchars($report['target'] ?? '-'); ?></span>
            </div>
          </div>
          <div class="col-md-4">
            <div class="p-3 rounded text-center" style="background:#e8f0fe;">
              <small class="text-muted d-block">Realisasi <?php echo $twLabel; ?></small>
              <span class="fs-4 fw-bold text-dark"><?php echo htmlspecialchars($triwulan['realisasi'] ?? '-'); ?></span>
            </div>
          </div>
          <div class="col-md-4">
            <?php
              $totalRealisasi = 0;
              foreach ($allTriwulans as $at) { $totalRealisasi += floatval($at['realisasi'] ?? 0); }
              $targetVal = floatval($report['target'] ?? 0);
              $progressPct = ($targetVal > 0) ? round(($totalRealisasi / $targetVal) * 100) : 0;
              $progressPct = max(0, min(100, $progressPct));
            ?>
            <div class="p-3 rounded bg-light text-center">
              <small class="text-muted d-block">Progress</small>
              <span class="fs-4 fw-bold text-success"><?php echo $progressPct; ?>%</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header fw-semibold">Narasi Capaian</div>
      <div class="card-body">
        <div class="mb-3"><label class="form-label small text-muted mb-1">Keterangan</label><div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['keterangan'] ?? '-')); ?></div></div>
        <div class="mb-3"><label class="form-label small text-muted mb-1">Faktor Pendukung</label><div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['faktor_pendukung'] ?? '-')); ?></div></div>
        <div><label class="form-label small text-muted mb-1">Permasalahan</label><div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['peluang_hambatan'] ?? '-')); ?></div></div>
      </div>
    </div>

    <?php if (!empty($triwulan['link_dokumen']) || !empty($triwulan['file_dokumen'])): ?>
    <div class="card mb-3">
      <div class="card-header fw-semibold">Dokumen Pendukung</div>
      <div class="card-body d-flex flex-wrap gap-2">
        <?php if (!empty($triwulan['link_dokumen'])): ?>
          <a href="<?php echo htmlspecialchars($triwulan['link_dokumen']); ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-link-45deg me-1"></i>Lihat Dokumen</a>
        <?php endif; ?>
        <?php if (!empty($triwulan['file_dokumen'])): ?>
          <a href="uploads/sicakab/<?php echo htmlspecialchars($triwulan['file_dokumen']); ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark me-1"></i>Download File</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">

    <?php if ($currentStatus === 'sudah_dievaluasi'): ?>
    <div class="card mb-3" style="border-left:4px solid #ffc107;background:#fff9e6;">
      <div class="card-header fw-semibold">Evaluasi</div>
      <div class="card-body">
        <div class="mb-3"><label class="form-label small text-muted mb-1">Hasil Evaluasi</label><div class="p-2 bg-white rounded"><?php echo nl2br(htmlspecialchars($triwulan['evaluasi_hasil'] ?? '-')); ?></div></div>
        <div><label class="form-label small text-muted mb-1">Rekomendasi</label><div class="p-2 bg-white rounded"><?php echo nl2br(htmlspecialchars($triwulan['evaluasi_rekomendasi'] ?? '-')); ?></div></div>
      </div>
    </div>
    <?php elseif ($currentStatus === 'tidak_ada_evaluasi'): ?>
    <div class="card mb-3 border-info">
      <div class="card-body text-center py-4">
        <i class="bi bi-info-circle text-info display-6"></i>
        <p class="mt-2 mb-0 text-muted">Tidak ada evaluasi untuk triwulan ini.</p>
      </div>
    </div>
    <?php endif; ?>

    <?php
      // Rencana Tindak Lanjut (tahap 1) dianggap sudah dikirim jika statusnya
      // sudah melewati "sudah_dievaluasi" ke salah satu status tahap TL.
      $tlTahap1Terkirim = in_array($currentStatus, ['menunggu_pelaksanaan_tl', 'tindak_lanjut_dikirim'], true);
      $tlBisaMulai = $currentStatus === 'sudah_dievaluasi' && !$tlTahap1Terkirim;
      $tlTahap2Aktif = $currentStatus === 'menunggu_pelaksanaan_tl';
      $tlTahap2Selesai = $currentStatus === 'tindak_lanjut_dikirim';
    ?>

    <?php if ($tlTahap1Terkirim || $tlBisaMulai): ?>
    <div class="card mb-3" style="border-left:4px solid #198754;">
      <div class="card-header fw-semibold">Tindak Lanjut</div>
      <div class="card-body">

        <?php if ($canEdit): ?>
        <form id="formTL" method="POST" action="index.php?route=si-cakab&action=submit_tl" enctype="multipart/form-data">
          <fieldset <?php echo $tlTahap1Terkirim ? 'disabled' : ''; ?>>
            <input type="hidden" name="report_id" value="<?php echo $reportId; ?>">
            <input type="hidden" name="tw" value="<?php echo $tw; ?>">
            <div class="mb-3">
              <label class="form-label fw-semibold">Rencana Tindak Lanjut <span class="text-danger">*</span></label>
              <textarea name="sicakabRencanaTL" class="form-control" rows="4" required placeholder="Tuliskan rencana tindak lanjut..."><?php echo htmlspecialchars($triwulan['tindak_lanjut_rencana'] ?? ''); ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Tanggal Rencana Evaluasi <span class="text-danger">*</span></label>
              <input type="date" name="sicakabBatasWaktuTL" class="form-control" required value="<?php echo !empty($triwulan['tindak_lanjut_batas_waktu']) ? htmlspecialchars(date('Y-m-d', strtotime($triwulan['tindak_lanjut_batas_waktu']))) : ''; ?>">
            </div>
          </fieldset>
          <?php if (!$tlTahap1Terkirim): ?>
          <button type="button" class="btn btn-success w-100" onclick="sicakabConfirmTL()">
            <i class="bi bi-send me-1"></i>Kirim Rencana Tindak Lanjut
          </button>
          <?php else: ?>
          <div class="alert alert-secondary mb-0 py-2 small mt-2"><i class="bi bi-lock-fill me-1"></i>Rencana tindak lanjut sudah dikirim dan tidak dapat diubah.</div>
          <?php endif; ?>
        </form>
        <?php else: ?>
          <?php if ($tlTahap1Terkirim): ?>
          <!-- Mode lihat-saja: rencana tindak lanjut yang sudah dikirim ditampilkan
               sebagai teks, bukan form, untuk siapa pun yang bukan pemilik/Bagian
               terkait laporan ini. -->
          <div class="mb-3"><label class="form-label small text-muted mb-1">Rencana Tindak Lanjut</label><div class="p-2 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['tindak_lanjut_rencana'] ?? '-')); ?></div></div>
          <div><label class="form-label small text-muted mb-1">Tanggal Rencana Evaluasi</label><div class="p-2 bg-light rounded"><?php echo !empty($triwulan['tindak_lanjut_batas_waktu']) ? htmlspecialchars(date('d/m/Y', strtotime($triwulan['tindak_lanjut_batas_waktu']))) : '-'; ?></div></div>
          <?php else: ?>
          <p class="text-muted mb-0 small"><i class="bi bi-hourglass-split me-1"></i>Menunggu pelapor mengisi rencana tindak lanjut.</p>
          <?php endif; ?>
        <?php endif; ?>

        <?php if ($tlTahap2Aktif && $canEdit): ?>
        <hr class="my-4">
        <form id="formTLHasil" method="POST" action="index.php?route=si-cakab&action=submit_tl_hasil" enctype="multipart/form-data">
          <input type="hidden" name="report_id" value="<?php echo $reportId; ?>">
          <input type="hidden" name="tw" value="<?php echo $tw; ?>">
          <h6 class="fw-semibold mb-3">Hasil Pelaksanaan Tindak Lanjut</h6>
          <div class="mb-3">
            <label class="form-label fw-semibold">Hasil Evaluasi <span class="text-danger">*</span></label>
            <textarea name="sicakabHasilTL" class="form-control" rows="4" required placeholder="Tuliskan hasil pelaksanaan tindak lanjut..."></textarea>
          </div>
          <div class="mb-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="toggleDokumenHasilTL">
              <label class="form-check-label fw-semibold" for="toggleDokumenHasilTL">Tambahkan Dokumen</label>
            </div>
          </div>
          <div id="dokumenHasilSection" class="sicakab-collapse">
            <div class="mb-3">
              <label class="form-label">Link Dokumen (opsional)</label>
              <input type="url" name="sicakabLinkHasilTL" class="form-control" placeholder="https://...">
            </div>
            <div class="mb-3">
              <label class="form-label">Upload File Hasil Evaluasi (opsional, bisa lebih dari 1 file)</label>
              <input type="file" name="sicakabUploadHasilTL[]" class="form-control" multiple>
              <input type="hidden" name="sicakabUseDokumenHasilTL" value="0" id="sicakabUseDokHasilTLHidden">
            </div>
          </div>
          <button type="button" class="btn btn-success w-100" onclick="sicakabConfirmTLHasil()">
            <i class="bi bi-send me-1"></i>Kirim Hasil Evaluasi
          </button>
        </form>
        <?php elseif ($tlTahap2Aktif && !$canEdit): ?>
        <hr class="my-4">
        <p class="text-muted mb-0 small"><i class="bi bi-hourglass-split me-1"></i>Menunggu pelaksanaan tindak lanjut oleh pelapor.</p>
        <?php endif; ?>

        <?php if ($tlTahap2Selesai): ?>
        <hr class="my-4">
        <h6 class="fw-semibold mb-3">Hasil Pelaksanaan Tindak Lanjut</h6>
        <div class="mb-3"><label class="form-label small text-muted mb-1">Hasil Evaluasi</label><div class="p-2 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['tindak_lanjut_hasil'] ?? '-')); ?></div></div>
        <?php if (!empty($triwulan['tindak_lanjut_hasil_link'])): ?>
          <a href="<?php echo htmlspecialchars($triwulan['tindak_lanjut_hasil_link']); ?>" target="_blank" class="btn btn-outline-primary btn-sm mb-2"><i class="bi bi-link-45deg me-1"></i>Dokumen Hasil</a>
        <?php endif; ?>
        <?php
          // tindak_lanjut_hasil_file berisi JSON array nama file (multi-upload).
          // Fallback: jika data lama berupa string nama file tunggal (bukan JSON),
          // tetap ditampilkan sebagai satu file.
          $hasilFiles = [];
          $rawHasilFile = $triwulan['tindak_lanjut_hasil_file'] ?? '';
          if (!empty($rawHasilFile)) {
              $decoded = json_decode($rawHasilFile, true);
              $hasilFiles = is_array($decoded) ? $decoded : [$rawHasilFile];
          }
        ?>
        <?php if (!empty($hasilFiles)): ?>
          <div class="d-flex flex-wrap gap-2 mb-2">
            <?php foreach ($hasilFiles as $hf): ?>
              <a href="uploads/sicakab/<?php echo htmlspecialchars($hf); ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark me-1"></i><?php echo htmlspecialchars($hf); ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php endif; ?>

      </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($allTriwulans) && count($allTriwulans) > 1): ?>
    <div class="card mb-3">
      <div class="card-header fw-semibold">Semua Triwulan</div>
      <div class="list-group list-group-flush">
        <?php foreach ($allTriwulans as $at): ?>
          <?php $atTw = intval($at['tw']); ?>
          <a href="index.php?route=si-cakab&id=<?php echo $reportId; ?>&action=detail&tw=<?php echo $atTw; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?php echo $atTw == $tw ? 'tw-active' : ''; ?>">
            <span class="fw-semibold"><?php echo $triwulanName[$atTw] ?? "TW $atTw"; ?></span>
            <?php $atBadge = sicakabStatusInfo($at['status'] ?? null); ?>
            <span class="badge <?php echo htmlspecialchars($atBadge['class']); ?>"><?php echo htmlspecialchars($atBadge['label']); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
      <div class="card-body pt-2">
        <a href="index.php?route=si-cakab&action=export_pdf&id=<?php echo $reportId; ?>" class="btn btn-outline-danger btn-sm w-100" target="_blank">
          <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF (Semua Triwulan)
        </a>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>

<?php endif; ?>

<style>
  .sicakab-collapse { max-height: 0; overflow: hidden; transition: max-height .35s ease, opacity .3s ease; opacity: 0; }
  .sicakab-collapse.show { max-height: 600px; opacity: 1; }
</style>

<script>
function sicakabConfirmTL() {
  var useDok = document.getElementById('sicakabUseDokTLHidden');
  var togl = document.getElementById('toggleDokumenTL');
  if (useDok && togl) useDok.value = togl.checked ? '1' : '0';

  Swal.fire({
    title: 'Kirim Tindak Lanjut?',
    text: 'Pastikan data yang diisi sudah benar sebelum mengirim.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#198754',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Ya, Kirim',
    cancelButtonText: 'Batal'
  }).then(function(result) {
    if (result.isConfirmed) {
      document.getElementById('formTL').submit();
    }
  });
}

function sicakabConfirmTLHasil() {
  var useDok = document.getElementById('sicakabUseDokHasilTLHidden');
  var togl = document.getElementById('toggleDokumenHasilTL');
  if (useDok && togl) useDok.value = togl.checked ? '1' : '0';

  Swal.fire({
    title: 'Kirim Hasil Evaluasi?',
    text: 'Pastikan data yang diisi sudah benar sebelum mengirim.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#0dcaf0',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Ya, Kirim',
    cancelButtonText: 'Batal'
  }).then(function(result) {
    if (result.isConfirmed) {
      document.getElementById('formTLHasil').submit();
    }
  });
}

document.addEventListener('DOMContentLoaded', function() {
  var toggle = document.getElementById('toggleDokumenTL');
  var section = document.getElementById('dokumenSection');
  if (toggle && section) {
    toggle.addEventListener('change', function() {
      section.classList.toggle('show', this.checked);
    });
  }

  var toggleHasil = document.getElementById('toggleDokumenHasilTL');
  var sectionHasil = document.getElementById('dokumenHasilSection');
  if (toggleHasil && sectionHasil) {
    toggleHasil.addEventListener('change', function() {
      sectionHasil.classList.toggle('show', this.checked);
    });
  }
});
</script>