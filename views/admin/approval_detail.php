<?php
$e = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$stages = SiklusDataset::stages();
$keys = array_keys($stages);
$curIdx = array_search($curKey, $keys, true);
$visible = array_values(array_filter($keys, function ($k) use ($curKey, $pernahRevisi) {
      if ($k === 'proses_verifikasi_kembali') return $pernahRevisi || $curKey === $k;
    if ($k === 'turun_status') return $curKey === $k;
    return true;
}));
$badge = SiklusDataset::badge($dataset);
$divisiLabel = trim((string)($dataset['target_divisi'] ?? '')) !== '' ? $dataset['target_divisi'] : ($uploader['divisi'] ?? '');
$metaRows = [
    'Judul Dataset' => $dataset['title'] ?? '',
    'Kategori Dataset' => ($dataset['category'] ?? '') ?: ($dataset['category_id'] ?? ''),
    'Divisi Pemilik Data' => ucfirst((string)$divisiLabel),
    'Jenis Data' => $dataset['jenis_data'] ?? '',
    'Tahun Data' => $dataset['tahun_data'] ?? $dataset['year'] ?? '',
    'Instansi / Produsen Data' => $dataset['instansi'] ?? $dataset['agency'] ?? '',
    'Frekuensi Pembaruan Data' => $dataset['frekuensi_update'] ?? '',
    'Tanggal Pembaruan Data' => $dataset['tanggal_update'] ?? '',
];
$noteValue = ($perluRevisi && $activeRevision) ? $activeRevision['note'] : '';
$deadlineValue = ($perluRevisi && $activeRevision && !empty($activeRevision['deadline_at'])) ? $activeRevision['deadline_at'] : '';
?>
<style>
  .sk-item { display: grid; grid-template-columns: 32px 1fr; column-gap: 14px; }
  .sk-rail { display: flex; flex-direction: column; align-items: center; }
  .sk-dot { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .85rem; font-weight: 600; flex-shrink: 0; }
  .sk-dot.done { background: #dcfce7; color: #166534; }
  .sk-dot.warn { background: #fef3c7; color: #92400e; }
  .sk-dot.act { background: #dbeafe; color: #1e40af; }
  .sk-dot.down { background: #fee2e2; color: #991b1b; }
  .sk-dot.pend { border: 1.5px dashed #94a3b8; color: #64748b; }
  .sk-line { width: 2px; flex: 1; min-height: 22px; background: #cbd5e1; }
  .sk-line.done { background: #86efac; }
  .sk-body { padding-bottom: 1.1rem; }
  .sk-item:last-child .sk-body { padding-bottom: 0; }
  .sk-tag { font-size: .7rem; font-weight: 500; padding: .15rem .5rem; border-radius: .5rem; margin-left: .4rem; }
  .sk-tag.warn { background: #fef3c7; color: #92400e; }
  .sk-tag.act { background: #dbeafe; color: #1e40af; }
  .sk-tag.done { background: #dcfce7; color: #166534; }
  .sk-tag.down { background: #fee2e2; color: #991b1b; }
  .sk-note { background: #fffbeb; border: 1px solid #fcd34d; border-radius: .5rem; padding: .75rem .9rem; margin-top: .6rem; }
  .apv-sheet-wrap { border: 1px solid #cbd5e1; border-radius: .5rem; overflow: hidden; background: #fff; }
  .apv-sheet-toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; padding: 8px 12px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
  .apv-sheet-scroll { max-height: 420px; overflow: auto; }
  .apv-sheet-table { width: max-content; min-width: 100%; border-collapse: collapse; font-size: .84rem; }
  .apv-sheet-table th, .apv-sheet-table td { border: 1px solid #e2e8f0; padding: 6px 10px; vertical-align: top; max-width: 320px; word-break: break-word; }
  .apv-sheet-table thead th { position: sticky; top: 0; z-index: 2; background: #f1f5f9; color: #0f172a; font-weight: 600; white-space: nowrap; }
  .apv-sheet-table .apv-no { width: 44px; text-align: center; background: #f8fafc; color: #64748b; position: sticky; left: 0; z-index: 1; }
  .apv-sheet-table thead .apv-no { background: #e2e8f0; z-index: 3; }
  .apv-sheet-table tbody tr:hover td { background: #eff6ff; }
</style>

<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=approvals">Verifikasi Dataset</a></span>
    <span class="breadcrumb-item active">Detail</span>
  </nav>
  <div class="page-title"><?php echo $e($dataset['title'] ?? ''); ?> <small class="text-muted fs-6">#<?php echo intval($dataset['id']); ?></small></div>
  <div class="page-subtitle">Diunggah oleh <?php echo $e($uploader['name'] ?? '-'); ?> · <?php echo $e(SiklusDataset::formatTime($dataset['created_at'] ?? '')); ?></div>
</div>

<div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
  <span class="badge <?php echo $badge['class']; ?> ms-auto fs-6"><?php echo $e($badge['label']); ?></span>
</div>

<?php if (!empty($_GET['ok'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    Status dataset berhasil disimpan.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>
<?php if (!empty($_GET['err'])): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo $e($_GET['err']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">

    <div class="card">
      <div class="card-header">Informasi Dataset</div>
      <div class="card-body">
        <div class="text-muted small mb-3">Diisi oleh produsen data pada sesi Tambah Dataset. Metadata ini menjadi acuan untuk menilai berkas yang diunggah.</div>
        <div class="row g-3">
          <?php foreach ($metaRows as $label => $value): ?>
            <div class="col-md-6">
              <div class="text-muted small"><?php echo $e($label); ?></div>
              <div><?php echo $value !== '' && $value !== null ? $e($value) : '-'; ?></div>
            </div>
          <?php endforeach; ?>
          <div class="col-12">
            <div class="text-muted small">Deskripsi Dataset</div>
            <div><?php echo nl2br($e($dataset['deskripsi'] ?? $dataset['description'] ?? '-')); ?></div>
          </div>
        </div>

        <div class="fw-semibold mt-4 mb-2">Berkas</div>
        <?php if (empty($files)): ?>
          <div class="text-muted">Belum ada berkas.</div>
        <?php else: ?>
          <div class="list-group">
            <?php foreach ($files as $f): ?>
              <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div class="text-truncate">
                  <span class="badge bg-secondary me-2"><?php echo $e(strtoupper($f['ext'] ?: 'file')); ?></span>
                  <span><?php echo $e($f['name']); ?></span>
                </div>
                <?php if ($f['isPdf']): ?>
                  <button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0 js-pdf"
                          data-src="index.php?route=preview&amp;file=<?php echo urlencode($f['name']); ?>"
                          data-name="<?php echo $e($f['name']); ?>">
                    <i class="bi bi-eye me-1"></i>Pratinjau berkas
                  </button>
                <?php else: ?>
                  <a class="btn btn-sm btn-outline-secondary flex-shrink-0" href="index.php?route=download&amp;file=<?php echo urlencode($f['name']); ?>">
                    <i class="bi bi-download me-1"></i>Unduh
                  </a>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($datasetTables)): ?>
          <?php foreach ($datasetTables as $tIdx => $tbl): ?>
            <div class="mt-3">
              <div class="fw-semibold small mb-2">
                <i class="bi bi-table me-1"></i>Pratinjau Isi Berkas: <?php echo $e(basename($tbl['file'])); ?>
              </div>
              <?php if (!empty($tbl['error'])): ?>
                <div class="alert alert-warning small py-2 mb-0"><?php echo $e($tbl['error']); ?></div>
              <?php else: ?>
                <div class="apv-sheet-wrap" data-sheet-idx="<?php echo $tIdx; ?>">
                  <div class="apv-sheet-toolbar">
                    <span class="small text-muted">
                      Menampilkan <?php echo count($tbl['rows']); ?> dari <?php echo intval($tbl['total_rows'] ?? count($tbl['rows'])); ?> baris
                    </span>
                    <input type="search" class="form-control form-control-sm js-sheet-search" placeholder="Cari isi tabel..." style="max-width:220px;">
                  </div>
                  <div class="apv-sheet-scroll">
                    <table class="apv-sheet-table">
                      <thead>
                        <tr>
                          <th class="apv-no">#</th>
                          <?php foreach ($tbl['header'] as $col): ?>
                            <th><?php echo $e($col !== '' ? $col : '-'); ?></th>
                          <?php endforeach; ?>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($tbl['rows'] as $rIdx => $row): ?>
                          <tr>
                            <td class="apv-no"><?php echo $rIdx + 1; ?></td>
                            <?php for ($c = 0; $c < count($tbl['header']); $c++): ?>
                              <td><?php echo $e($row[$c] ?? ''); ?></td>
                            <?php endfor; ?>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header">Metadata Lengkap</div>
      <div class="card-body">
        <div class="text-muted small mb-3">Diisi oleh produsen data. Dipakai sebagai acuan untuk menilai berkas yang diunggah.</div>
        <?php if (!empty($meta)): ?>
          <div class="table-responsive">
            <table class="table table-striped mb-0">
              <thead>
                <tr><th>Nama Field</th><th>Nilai</th></tr>
              </thead>
              <tbody>
                <?php foreach ($meta as $m): ?>
                  <tr>
                    <td><?php echo $e($m['nama_field']); ?></td>
                    <td><?php echo $e($m['nilai_field']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-muted">Belum ada metadata.</div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header">Siklus Status</div>
      <div class="card-body">
        <?php foreach ($visible as $p => $k): ?>
          <?php
          $i = array_search($k, $keys, true);
          if ($k === 'diunggah' || $i < $curIdx) $state = 'done';
          elseif ($i > $curIdx) $state = 'pend';
                    elseif ($k === 'disetujui') $state = 'done';
          elseif ($k === 'turun_status') $state = 'down';
          else $state = $perluRevisi ? 'warn' : 'act';
          $last = ($p === count($visible) - 1);
          $time = ($state === 'pend') ? '' : SiklusDataset::formatTime(($dataset[$stages[$k]['col']] ?? '') ?: ($k === 'diunggah' ? ($dataset['created_at'] ?? '') : ''));
          $tagText = '';
          if ($state === 'warn') $tagText = 'Perlu revisi';
          elseif ($state === 'act') $tagText = 'Sedang berjalan';
                    elseif ($k === 'disetujui' && $state === 'done') $tagText = 'Selesai';
          elseif ($state === 'down') $tagText = 'Diturunkan';
          ?>
          <div class="sk-item">
            <div class="sk-rail">
              <div class="sk-dot <?php echo $state; ?>">
                <?php if ($state === 'done'): ?><i class="bi bi-check-lg" aria-hidden="true"></i>
                <?php elseif ($state === 'warn'): ?><i class="bi bi-exclamation-lg" aria-hidden="true"></i>
                <?php elseif ($state === 'down'): ?><i class="bi bi-arrow-down" aria-hidden="true"></i>
                <?php else: echo $p + 1; endif; ?>
              </div>
              <?php if (!$last): ?><div class="sk-line <?php echo $state === 'done' ? 'done' : ''; ?>"></div><?php endif; ?>
            </div>
            <div class="sk-body">
              <div class="d-flex justify-content-between flex-wrap gap-2">
                <div class="fw-semibold <?php echo $state === 'pend' ? 'text-muted' : ''; ?>">
                  <?php echo ($p + 1) . '. ' . $e($stages[$k]['label']); ?>
                  <?php if ($tagText !== ''): ?><span class="sk-tag <?php echo $state; ?>"><?php echo $e($tagText); ?></span><?php endif; ?>
                </div>
                <div class="text-muted small"><?php echo $e($time); ?></div>
              </div>
              <div class="small text-muted"><?php echo $e($stages[$k]['desc']); ?></div>
              <?php if ($state === 'warn' && $activeRevision): ?>
                <div class="sk-note">
                  <div class="small fw-semibold" style="color:#92400e;"><i class="bi bi-journal-text me-1"></i>Catatan revisi dari Verifikator</div>
                  <div style="white-space:pre-line;"><?php echo $e($activeRevision['note']); ?></div>
                  <div class="small mt-1" style="color:#92400e;">
                    <?php echo $e($activeRevision['requestor_name'] ?? 'Verifikator'); ?> · <?php echo $e(SiklusDataset::formatTime($activeRevision['created_at'] ?? '')); ?>
                    <?php if (!empty($activeRevision['deadline_at'])): ?> · Batas revisi <?php echo $e(SiklusDataset::formatTime($activeRevision['deadline_at'])); ?><?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Ubah Status</div>
      <div class="card-body">
        <div class="text-muted small mb-3">Khusus verifikator</div>
        <form method="post" action="index.php?route=approvals&amp;action=update_status" id="statusForm">
          <input type="hidden" name="id" value="<?php echo intval($dataset['id']); ?>">
          <div class="mb-3">
            <label class="form-label fw-semibold" for="stage">Tahap status</label>
            <select name="stage" id="stage" class="form-select">
              <?php foreach ($stages as $k => $s): if ($k === 'diunggah') continue; ?>
                <option value="<?php echo $e($k); ?>"<?php echo $k === $curKey ? ' selected' : ''; ?>><?php echo $e($s['label']); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-check mb-3" id="revWrap">
            <input class="form-check-input" type="checkbox" name="perlu_revisi" value="1" id="perluRevisi"<?php echo $perluRevisi ? ' checked' : ''; ?>>
            <label class="form-check-label" for="perluRevisi">Perlu revisi pada tahap ini</label>
          </div>
          <div id="noteWrap">
            <div class="mb-3">
              <label class="form-label fw-semibold" for="note">Catatan revisi <span class="text-danger">*</span></label>
              <textarea name="note" id="note" class="form-control" rows="5" placeholder="Jelaskan bagian yang perlu diperbaiki"><?php echo $e($noteValue); ?></textarea>
              <div class="text-danger small mt-1" id="noteErr" hidden>Tulis catatan revisi sebelum menyimpan.</div>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-7">
                <label class="form-label" for="deadline_date">Batas waktu revisi (opsional)</label>
                <input type="date" name="deadline_date" id="deadline_date" class="form-control" value="<?php echo $e($deadlineValue ? substr($deadlineValue, 0, 10) : ''); ?>">
              </div>
              <div class="col-5">
                <label class="form-label" for="deadline_time">Jam</label>
                <input type="time" name="deadline_time" id="deadline_time" class="form-control" value="<?php echo $e($deadlineValue ? substr($deadlineValue, 11, 5) : '23:59'); ?>">
              </div>
            </div>
          </div>
          <button type="submit" class="btn btn-accent w-100"><i class="bi bi-save me-1"></i>Simpan Status</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="pdfModal" tabindex="-1" aria-labelledby="pdfModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="pdfModalTitle">Pratinjau berkas</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0">
        <iframe id="pdfFrame" title="Pratinjau berkas" src="about:blank" style="width:100%;height:75vh;border:0;"></iframe>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var stage = document.getElementById('stage');
  var rev = document.getElementById('perluRevisi');
  var revWrap = document.getElementById('revWrap');
  var noteWrap = document.getElementById('noteWrap');
  var note = document.getElementById('note');
  var noteErr = document.getElementById('noteErr');

  function sync() {
    var tanpaRevisi = ['disetujui', 'turun_status'].indexOf(stage.value) !== -1;
    revWrap.hidden = tanpaRevisi;
    noteWrap.hidden = tanpaRevisi || !rev.checked;
    noteErr.hidden = true;
  }
  stage.addEventListener('change', sync);
  rev.addEventListener('change', sync);
  note.addEventListener('input', function () { noteErr.hidden = true; });
  document.getElementById('statusForm').addEventListener('submit', function (ev) {
        if (['disetujui', 'turun_status'].indexOf(stage.value) === -1 && rev.checked && note.value.trim() === '') {
      ev.preventDefault();
      noteErr.hidden = false;
      note.focus();
    }
  });
  sync();

  var frame = document.getElementById('pdfFrame');
  var title = document.getElementById('pdfModalTitle');
  var modalEl = document.getElementById('pdfModal');
  var modal = window.bootstrap ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
  document.querySelectorAll('.js-pdf').forEach(function (btn) {
    btn.addEventListener('click', function () {
      frame.src = btn.getAttribute('data-src');
      title.textContent = btn.getAttribute('data-name');
      if (modal) modal.show();
    });
  });
  modalEl.addEventListener('hidden.bs.modal', function () { frame.src = 'about:blank'; });

  document.querySelectorAll('.apv-sheet-wrap').forEach(function (wrap) {
    var input = wrap.querySelector('.js-sheet-search');
    if (!input) return;
    var trs = wrap.querySelectorAll('tbody tr');
    input.addEventListener('input', function () {
      var q = input.value.toLowerCase();
      trs.forEach(function (tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
    });
  });
});
</script>