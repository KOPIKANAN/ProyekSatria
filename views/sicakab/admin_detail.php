<?php
$twMap = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
$triwulanLabels = [1 => 'Triwulan I', 2 => 'Triwulan II', 3 => 'Triwulan III', 4 => 'Triwulan IV'];
$triStatus = $triwulan['status'] ?? 'draft';
$badge = sicakabStatusInfo($triStatus);
$reportId = $report['id'] ?? '';
$divisiLabels = ['sekretariat' => 'Sekretariat', 'inovasi' => 'Invensi Inovasi', 'litbang' => 'Litbangjirap'];
?>

<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item"><a href="index.php?route=si-cakab-evaluasi">Evaluasi SI-CAKAB</a></span>
    <span class="breadcrumb-item active">Detail</span>
  </nav>
  <div class="page-title">Evaluasi SI-CAKAB | TW <?php echo $twMap[$tw] ?? $tw; ?></div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="index.php?route=si-cakab-evaluasi" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
  <div class="d-flex align-items-center gap-2">
    <a href="index.php?route=si-cakab&action=export_pdf&id=<?php echo urlencode($reportId); ?>&tw=<?php echo $tw; ?>" class="btn btn-outline-danger btn-sm" target="_blank">
      <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF (TW <?php echo $twMap[$tw] ?? $tw; ?>)
    </a>
    <a href="index.php?route=si-cakab&action=export_pdf&id=<?php echo urlencode($reportId); ?>" class="btn btn-outline-danger btn-sm" target="_blank">
      <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF (Semua)
    </a>
    <span class="badge <?php echo $badge['class']; ?>"><?php echo $badge['label']; ?></span>
  </div>
</div>

<?php if (!empty($_GET['ok'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_GET['ok_msg'] ?? 'Berhasil.'); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (!empty($_GET['error_msg'])): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_GET['error_msg']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<?php if (!empty($existingTws)): ?>
<ul class="nav nav-tabs mb-4">
  <?php foreach ($existingTws as $twNum): ?>
    <li class="nav-item">
      <a class="nav-link <?php echo ($twNum == $tw) ? 'active fw-semibold' : ''; ?>" href="index.php?route=si-cakab-evaluasi-detail&id=<?php echo urlencode($reportId); ?>&tw=<?php echo $twNum; ?>">
        TW <?php echo $twMap[$twNum] ?? $twNum; ?>
      </a>
    </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>

<?php if ($triwulan === null): ?>
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="bi bi-inbox display-4 text-muted"></i>
      <p class="mt-3 text-muted">Data triwulan TW <?php echo $twMap[$tw] ?? $tw; ?> tidak ditemukan untuk laporan ini.</p>
    </div>
  </div>
<?php else: ?>

<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold">Identitas Laporan</div>
      <div class="card-body">
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Nama Pelapor</label></div>
          <div class="col-7 fw-semibold"><?php echo htmlspecialchars($report['user_name'] ?? '-'); ?></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Substansi</label></div>
          <div class="col-7"><?php
            $userDivisiVal = $report['user_divisi'] ?? '';
            if (isset($divisiLabels[$userDivisiVal])) {
                echo htmlspecialchars($divisiLabels[$userDivisiVal]);
            } elseif (strtolower(trim($report['user_role'] ?? '')) === 'pimpinan') {
                // Akun Pimpinan tidak punya kolom users.divisi (selalu NULL),
                // jadi tampilkan label role-nya di sini alih-alih "-" kosong.
                echo 'Pimpinan';
            } else {
                echo htmlspecialchars($userDivisiVal !== '' ? $userDivisiVal : '-');
            }
          ?></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Substansi</label></div>
          <div class="col-7"><?php echo htmlspecialchars($report['bagian'] ?? '-'); ?></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Sub Substansi</label></div>
          <div class="col-7"><?php echo htmlspecialchars($report['sub_bagian'] ?? '-'); ?></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Program</label></div>
          <div class="col-7"><?php echo htmlspecialchars($report['program_kegiatan'] ?? '-'); ?></div>
        </div>
        <div class="row g-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Indikator</label></div>
          <div class="col-7"><?php echo htmlspecialchars($report['indikator_kinerja'] ?? '-'); ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold">Target &amp; Realisasi</div>
      <div class="card-body">
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Tahun</label></div>
          <div class="col-7 fw-semibold"><?php echo htmlspecialchars($report['tahun'] ?? '-'); ?></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Target Dokumen</label></div>
          <div class="col-7 fw-semibold"><?php echo htmlspecialchars($report['target'] ?? '-'); ?></div>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Realisasi TW <?php echo $twMap[$tw] ?? $tw; ?></label></div>
          <div class="col-7 fw-semibold"><?php echo htmlspecialchars($triwulan['realisasi'] ?? '-'); ?></div>
        </div>
        <?php
          $totalRekap = 0;
          foreach ($allTriwulans as $twRow) { $totalRekap += floatval($twRow['realisasi'] ?? 0); }
          $targetRekap = floatval($report['target'] ?? 0);
          $pctRekap = ($targetRekap > 0) ? round(($totalRekap / $targetRekap) * 100) : 0;
          $pctRekap = max(0, min(100, $pctRekap));
        ?>
        <div class="row g-2 mb-2">
          <div class="col-5"><label class="form-label small text-muted mb-1">Progress</label></div>
          <div class="col-7 fw-semibold text-success"><?php echo $pctRekap; ?>%</div>
        </div>
        <?php foreach ($allTriwulans as $twRow): ?>
        <div class="row g-2 mb-1">
          <div class="col-5"><small class="text-muted">TW <?php echo $twMap[$twRow['tw']] ?? $twRow['tw']; ?></small></div>
          <div class="col-7"><small><?php echo htmlspecialchars($twRow['realisasi'] ?? '0'); ?> dokumen</small></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header fw-semibold">Narasi Capaian</div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label fw-semibold">Keterangan</label>
        <div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['keterangan'] ?? '-')); ?></div>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">Faktor Pendukung</label>
        <div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['faktor_pendukung'] ?? '-')); ?></div>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">Permasalahan</label>
        <div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['peluang_hambatan'] ?? '-')); ?></div>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">Dokumen Pendukung</label>
        <div class="p-3 bg-light rounded">
          <?php if (!empty($triwulan['link_dokumen'])): ?>
            <a href="<?php echo htmlspecialchars($triwulan['link_dokumen']); ?>" target="_blank"><i class="bi bi-link-45deg me-1"></i>Lihat Dokumen</a>
          <?php elseif (!empty($triwulan['file_dokumen'])): ?>
            <a href="uploads/sicakab/<?php echo htmlspecialchars($triwulan['file_dokumen']); ?>" target="_blank"><i class="bi bi-file-earmark me-1"></i><?php echo htmlspecialchars($triwulan['file_dokumen']); ?></a>
          <?php else: ?>
            -
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($triStatus === 'menunggu_evaluasi'): ?>
  <div class="card mb-4" id="evaluasiFormCard">
    <div class="card-header fw-semibold">Evaluasi</div>
    <div class="card-body">
      <form id="formEvaluasi" method="post" action="index.php?route=si-cakab-evaluasi-detail&id=<?php echo urlencode($reportId); ?>&tw=<?php echo $tw; ?>&action=submit_evaluasi">
        <input type="hidden" name="report_id" value="<?php echo htmlspecialchars($reportId); ?>">
        <input type="hidden" name="tw" value="<?php echo $tw; ?>">

        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" id="toggleTidakAda" name="tidak_ada_evaluasi" value="1">
          <label class="form-check-label fw-semibold" for="toggleTidakAda">Tidak Ada Evaluasi</label>
        </div>

        <div id="evaluasiFields">
          <div class="mb-3">
            <label for="hasil_evaluasi" class="form-label fw-semibold">Hasil Evaluasi <span class="text-danger">*</span></label>
            <textarea class="form-control" id="hasil_evaluasi" name="evaluasi_hasil" rows="4"></textarea>
          </div>
          <div class="mb-3">
            <label for="rekomendasi" class="form-label fw-semibold">Rekomendasi <span class="text-danger">*</span></label>
            <textarea class="form-control" id="rekomendasi" name="evaluasi_rekomendasi" rows="4"></textarea>
          </div>
        </div>

        <div class="text-end">
          <button type="button" class="btn btn-primary px-4" onclick="sicakabConfirmEvaluasi()">
            <i class="bi bi-save me-1"></i>Simpan Evaluasi
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
  function sicakabConfirmEvaluasi() {
    var toggle = document.getElementById('toggleTidakAda');
    var form = document.getElementById('formEvaluasi');
    var isChecked = toggle.checked;
    var msg = isChecked ? 'Tandai evaluasi ini sebagai tidak ada evaluasi?' : 'Simpan evaluasi ini?';

    Swal.fire({
      title: 'Konfirmasi',
      text: msg,
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#0a2540',
      cancelButtonColor: '#6c757d',
      confirmButtonText: 'Ya, Simpan',
      cancelButtonText: 'Batal'
    }).then(function(result) {
      if (result.isConfirmed) {
        form.submit();
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function() {
    var toggle = document.getElementById('toggleTidakAda');
    var fields = document.getElementById('evaluasiFields');
    toggle.addEventListener('change', function() {
      fields.classList.toggle('d-none', this.checked);
    });
  });
  </script>

<?php elseif ($triStatus === 'sudah_dievaluasi' || $triStatus === 'tindak_lanjut_dikirim' || $triStatus === 'selesai'): ?>
  <div class="card mb-4" style="border-left:4px solid #ffc107;background:#fff9e6;">
    <div class="card-header fw-semibold">Evaluasi</div>
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label fw-semibold">Hasil Evaluasi</label>
        <div class="p-3 bg-white rounded"><?php echo nl2br(htmlspecialchars($triwulan['evaluasi_hasil'] ?? '-')); ?></div>
      </div>
      <div class="mb-0">
        <label class="form-label fw-semibold">Rekomendasi</label>
        <div class="p-3 bg-white rounded"><?php echo nl2br(htmlspecialchars($triwulan['evaluasi_rekomendasi'] ?? '-')); ?></div>
      </div>
    </div>
  </div>

<?php elseif ($triStatus === 'tidak_ada_evaluasi'): ?>
  <div class="card mb-4 border-info">
    <div class="card-body text-center py-4">
      <i class="bi bi-info-circle text-info display-6"></i>
      <p class="mt-2 mb-0 text-muted">Tidak ada evaluasi untuk triwulan ini.</p>
    </div>
  </div>
<?php endif; ?>

<?php if (!empty($triwulan['tindak_lanjut_rencana']) || !empty($triwulan['tindak_lanjut_batas_waktu'])): ?>
  <div class="card mb-4" style="border-left:4px solid #198754;">
    <div class="card-header fw-semibold">Tindak Lanjut</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label fw-semibold">Rencana Tindak Lanjut</label>
          <div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['tindak_lanjut_rencana'] ?? '-')); ?></div>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Batas Waktu</label>
          <div class="p-3 bg-light rounded"><?php echo !empty($triwulan['tindak_lanjut_batas_waktu']) ? date('d/m/Y', strtotime($triwulan['tindak_lanjut_batas_waktu'])) : '-'; ?></div>
        </div>
        <?php if (!empty($triwulan['tindak_lanjut_link']) || !empty($triwulan['tindak_lanjut_file'])): ?>
        <div class="col-12">
          <label class="form-label fw-semibold">Dokumen TL</label>
          <div class="d-flex gap-2">
            <?php if (!empty($triwulan['tindak_lanjut_link'])): ?>
              <a href="<?php echo htmlspecialchars($triwulan['tindak_lanjut_link']); ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-link-45deg me-1"></i>Lihat Dokumen</a>
            <?php endif; ?>
            <?php if (!empty($triwulan['tindak_lanjut_file'])): ?>
              <a href="uploads/sicakab/<?php echo htmlspecialchars($triwulan['tindak_lanjut_file']); ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark me-1"></i>Download</a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if (!empty($triwulan['tindak_lanjut_hasil']) || $triStatus === 'tindak_lanjut_dikirim'): ?>
  <div class="card mb-4" style="border-left:4px solid #0dcaf0;">
    <div class="card-header fw-semibold">Hasil Pelaksanaan Tindak Lanjut</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label fw-semibold">Hasil Evaluasi</label>
          <div class="p-3 bg-light rounded"><?php echo nl2br(htmlspecialchars($triwulan['tindak_lanjut_hasil'] ?? '-')); ?></div>
        </div>
        <?php
          $adminHasilFiles = [];
          $adminRawHasilFile = $triwulan['tindak_lanjut_hasil_file'] ?? '';
          if (!empty($adminRawHasilFile)) {
              $adminDecoded = json_decode($adminRawHasilFile, true);
              $adminHasilFiles = is_array($adminDecoded) ? $adminDecoded : [$adminRawHasilFile];
          }
        ?>
        <?php if (!empty($triwulan['tindak_lanjut_hasil_link']) || !empty($adminHasilFiles)): ?>
        <div class="col-12">
          <label class="form-label fw-semibold">Dokumen Hasil</label>
          <div class="d-flex flex-wrap gap-2">
            <?php if (!empty($triwulan['tindak_lanjut_hasil_link'])): ?>
              <a href="<?php echo htmlspecialchars($triwulan['tindak_lanjut_hasil_link']); ?>" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-link-45deg me-1"></i>Lihat Dokumen</a>
            <?php endif; ?>
            <?php foreach ($adminHasilFiles as $ahf): ?>
              <a href="uploads/sicakab/<?php echo htmlspecialchars($ahf); ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark me-1"></i><?php echo htmlspecialchars($ahf); ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php endif; ?>