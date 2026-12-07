<?php

$bulanIndo = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
if (!function_exists('formatTanggalIndo')) {
    function formatTanggalIndo($ts, $bulanIndo) {
        return date('d', $ts) . ' ' . $bulanIndo[intval(date('n', $ts))] . ' ' . date('Y, H:i', $ts);
    }
}
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
    <span class="breadcrumb-item active">Set Tenggat Waktu</span>
  </nav>
  <div class="page-title">Set Tenggat Waktu</div>
  <div class="page-subtitle">Atur periode (tanggal mulai - tanggal akhir) pengumpulan berkas lengkap dengan nama event/kegiatannya, supaya semua pihak tahu tenggat itu untuk apa dan sedang di fase mana.</div>
</div>
<a href="index.php?route=dashboard" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Tambah Tenggat Baru</div>
      <div class="card-body">
        <form method="post" action="index.php?route=deadlines&action=store">
          <div class="mb-3">
            <label class="form-label">Nama Event / Kegiatan <span class="text-danger">*</span></label>
            <input type="text" name="nama_event" class="form-control" placeholder="Cth: Pengumpulan Laporan Triwulan Litbang" maxlength="150" required>
            <div class="form-text">Nama ini yang akan muncul di notifikasi produsen &amp; verifikator.</div>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-7">
              <label class="form-label">Tanggal Mulai</label>
              <input type="date" name="start_date" class="form-control">
            </div>
            <div class="col-5">
              <label class="form-label">Jam</label>
              <input type="time" name="start_time" class="form-control" value="00:00">
            </div>
          </div>
          <div class="form-text mb-3">Kosongkan tanggal mulai kalau tenggat langsung aktif sejak sekarang.</div>
          <div class="row g-2 mb-3">
            <div class="col-7">
              <label class="form-label">Tanggal Akhir <span class="text-danger">*</span></label>
              <input type="date" name="deadline_date" class="form-control" required>
            </div>
            <div class="col-5">
              <label class="form-label">Jam</label>
              <input type="time" name="deadline_time" class="form-control" value="23:59">
            </div>
          </div>
          <button class="btn btn-primary w-100" type="submit"><i class="bi bi-save me-1"></i>Simpan Tenggat</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Daftar Tenggat</span>
        <span class="badge bg-secondary"><?php echo count($deadlines ?? []); ?> tenggat</span>
      </div>
      <div class="card-body p-0">
        <?php if (empty($deadlines)): ?>
          <div class="alert alert-info m-3 mb-0">Belum ada tenggat waktu. Tambahkan lewat form di sebelah kiri.</div>
        <?php else: ?>
          <div class="list-group list-group-flush">
            <?php foreach ($deadlines as $dl):
              $deadlineAtRaw = (string)($dl['deadline_at'] ?? '');
              $endTs = $deadlineAtRaw ? strtotime($deadlineAtRaw) : false;
              $endDateValue = $endTs ? date('Y-m-d', $endTs) : '';
              $endTimeValue = $endTs ? date('H:i', $endTs) : '23:59';

              $startAtRaw = (string)($dl['start_at'] ?? '');
              $startTs = $startAtRaw ? strtotime($startAtRaw) : false;
              $startDateValue = $startTs ? date('Y-m-d', $startTs) : '';
              $startTimeValue = $startTs ? date('H:i', $startTs) : '00:00';

              $namaEvent = trim((string)($dl['nama_event'] ?? '')) ?: 'Tenggat Dokumen';

              
              $diffDaysEnd = null;
              $diffDaysStart = null;
              $badgeClass = 'bg-secondary';
              $badgeLabel = '-';
              if ($endTs) {
                  $today = strtotime(date('Y-m-d'));
                  $endDay = strtotime(date('Y-m-d', $endTs));
                  $diffDaysEnd = intval(($endDay - $today) / 86400);
                  if ($startTs) {
                      $startDay = strtotime(date('Y-m-d', $startTs));
                      $diffDaysStart = intval(($startDay - $today) / 86400);
                  }
                  if ($diffDaysStart !== null && $diffDaysStart > 0) {
                      $badgeClass = 'bg-info text-dark'; $badgeLabel = 'Belum Dimulai (H-' . $diffDaysStart . ')';
                  } elseif ($diffDaysEnd < 0) {
                      $badgeClass = 'bg-danger'; $badgeLabel = 'Berakhir ' . abs($diffDaysEnd) . ' hari lalu';
                  } elseif ($diffDaysEnd === 0) {
                      $badgeClass = 'bg-warning text-dark'; $badgeLabel = 'Berakhir Hari Ini';
                  } elseif ($diffDaysEnd <= 3) {
                      $badgeClass = 'bg-warning text-dark'; $badgeLabel = 'Berlangsung (H-' . $diffDaysEnd . ')';
                  } else {
                      $badgeClass = 'bg-success'; $badgeLabel = 'Berlangsung (' . $diffDaysEnd . ' hari lagi)';
                  }
              }
              $rowId = 'dl-' . intval($dl['id']);
            ?>
            <div class="list-group-item py-3">
              <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                  <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($badgeLabel); ?></span>
                    <span class="fw-semibold"><?php echo htmlspecialchars($namaEvent); ?></span>
                  </div>
                  <div class="small text-muted">
                    <i class="bi bi-calendar-event me-1"></i>
                    <?php if ($startTs): ?>
                      <?php echo htmlspecialchars(formatTanggalIndo($startTs, $bulanIndo)); ?> &rarr; <?php echo $endTs ? htmlspecialchars(formatTanggalIndo($endTs, $bulanIndo)) : '-'; ?>
                    <?php else: ?>
                      s.d. <?php echo $endTs ? htmlspecialchars(formatTanggalIndo($endTs, $bulanIndo)) : '-'; ?>
                    <?php endif; ?>
                    <span class="mx-1">&middot;</span>
                    <i class="bi bi-person me-1"></i>Dibuat oleh <?php echo htmlspecialchars($dl['creator_name'] ?? '-'); ?>
                  </div>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                  <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $rowId; ?>">
                    <i class="bi bi-pencil me-1"></i>Edit
                  </button>
                  <form method="post" action="index.php?route=deadlines&action=delete" class="d-inline" onsubmit="return confirm('Hapus tenggat &quot;<?php echo htmlspecialchars(addslashes($namaEvent)); ?>&quot;?');">
                    <input type="hidden" name="id" value="<?php echo intval($dl['id']); ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </div>
              <div class="collapse mt-3" id="<?php echo $rowId; ?>">
                <form method="post" action="index.php?route=deadlines&action=update" class="border rounded-3 p-3 bg-light-subtle">
                  <input type="hidden" name="id" value="<?php echo intval($dl['id']); ?>">
                  <div class="mb-2">
                    <label class="form-label small mb-1">Nama Event / Kegiatan</label>
                    <input type="text" name="nama_event" value="<?php echo htmlspecialchars($namaEvent); ?>" class="form-control form-control-sm" maxlength="150" required>
                  </div>
                  <div class="row g-2 mb-1">
                    <div class="col-7">
                      <label class="form-label small mb-1">Tanggal Mulai</label>
                      <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDateValue); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-5">
                      <label class="form-label small mb-1">Jam Mulai</label>
                      <input type="time" name="start_time" value="<?php echo htmlspecialchars($startTimeValue); ?>" class="form-control form-control-sm">
                    </div>
                  </div>
                  <div class="form-text small mb-2">Kosongkan tanggal mulai kalau tenggat langsung aktif sejak sekarang.</div>
                  <div class="row g-2 mb-2">
                    <div class="col-7">
                      <label class="form-label small mb-1">Tanggal Akhir</label>
                      <input type="date" name="deadline_date" value="<?php echo htmlspecialchars($endDateValue); ?>" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-5">
                      <label class="form-label small mb-1">Jam Akhir</label>
                      <input type="time" name="deadline_time" value="<?php echo htmlspecialchars($endTimeValue); ?>" class="form-control form-control-sm">
                    </div>
                  </div>
                  <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Update</button>
                </form>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
