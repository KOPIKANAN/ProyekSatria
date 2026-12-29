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
$badge = SiklusDataset::badge($p);
$noteValue = $perluRevisi ? (string)($p['revision_note'] ?? '') : '';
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
</style>

<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=plan&amp;action=list">Verifikasi Perencanaan</a></span>
    <span class="breadcrumb-item active">Detail</span>
  </nav>
  <div class="page-title">Perencanaan <?php echo (int)$p['tahun']; ?> &ndash; <?php echo $e($p['dataset_title'] ?? ''); ?> <small class="text-muted fs-6">#<?php echo intval($p['id']); ?></small></div>
  <div class="page-subtitle"><?php echo $e($p['category'] ?? ''); ?> &middot; <?php echo $e($p['jenis'] ?? ''); ?> &middot; Dikirim oleh <?php echo $e($p['user_name'] ?? '-'); ?> &middot; <?php echo $e(SiklusDataset::formatTime($p['created_at'] ?? '')); ?></div>
</div>

<div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
  <a href="index.php?route=plan&amp;action=list" class="btn btn-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
  <span class="badge <?php echo $badge['class']; ?> ms-auto fs-6"><?php echo $e($badge['label']); ?></span>
</div>

<?php if (!empty($_GET['ok'])): ?>
  <div class="alert alert-success alert-dismissible fade show" role="alert">
    Status perencanaan berhasil disimpan.
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>
<?php if (!empty($_GET['err']) || !empty($_GET['error_msg'])): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo $e($_GET['err'] ?? $_GET['error_msg']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">

    <div class="text-muted small mb-2">Diisi oleh produsen data pada sesi Perencanaan. Jawaban ini menjadi acuan untuk menilai perencanaan.</div>
    <?php $cur = null; foreach ($answers as $k => $v): list($sec, $label) = array_pad(explode('|', $k, 2), 2, ''); ?>
      <?php if ($sec !== $cur): ?>
        <?php if ($cur !== null) echo '</tbody></table></div>'; $cur = $sec; ?>
        <div class="card mb-3"><div class="card-header fw-bold"><?php echo $e($sec); ?></div><table class="table table-sm mb-0"><tbody>
      <?php endif; ?>
      <tr><th class="w-25 small"><?php echo $e($label); ?></th><td class="small"><?php echo nl2br($e($v)); ?></td></tr>
    <?php endforeach; if ($cur !== null) echo '</tbody></table></div>'; ?>
    <?php if (!$answers): ?>
      <div class="card mb-3"><div class="card-body text-muted">Belum ada isian perencanaan.</div></div>
    <?php endif; ?>

    <div class="card">
      <div class="card-header">Siklus Status</div>
      <div class="card-body">
        <?php foreach ($visible as $pos => $k): ?>
          <?php
          $i = array_search($k, $keys, true);
          if ($k === 'diunggah' || $i < $curIdx) $state = 'done';
          elseif ($i > $curIdx) $state = 'pend';
          elseif ($k === 'disetujui') $state = 'done';
          elseif ($k === 'turun_status') $state = 'down';
          else $state = $perluRevisi ? 'warn' : 'act';
          $last = ($pos === count($visible) - 1);
          $time = ($state === 'pend') ? '' : SiklusDataset::formatTime(($p[$stages[$k]['col']] ?? '') ?: ($k === 'diunggah' ? ($p['created_at'] ?? '') : ''));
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
                <?php else: echo $pos + 1; endif; ?>
              </div>
              <?php if (!$last): ?><div class="sk-line <?php echo $state === 'done' ? 'done' : ''; ?>"></div><?php endif; ?>
            </div>
            <div class="sk-body">
              <div class="d-flex justify-content-between flex-wrap gap-2">
                <div class="fw-semibold <?php echo $state === 'pend' ? 'text-muted' : ''; ?>">
                  <?php echo ($pos + 1) . '. ' . $e($stages[$k]['label']); ?>
                  <?php if ($tagText !== ''): ?><span class="sk-tag <?php echo $state; ?>"><?php echo $e($tagText); ?></span><?php endif; ?>
                </div>
                <div class="text-muted small"><?php echo $e($time); ?></div>
              </div>
              <div class="small text-muted"><?php echo $e($stages[$k]['desc']); ?></div>
              <?php if ($state === 'warn' && $noteValue !== ''): ?>
                <div class="sk-note">
                  <div class="small fw-semibold" style="color:#92400e;"><i class="bi bi-journal-text me-1"></i>Catatan revisi dari Verifikator</div>
                  <div style="white-space:pre-line;"><?php echo $e($noteValue); ?></div>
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
        <form method="post" action="index.php?route=plan&amp;action=update_status" id="statusForm">
          <input type="hidden" name="id" value="<?php echo intval($p['id']); ?>">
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
          </div>
          <button type="submit" class="btn btn-accent w-100"><i class="bi bi-save me-1"></i>Simpan Status</button>
        </form>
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
});
</script>