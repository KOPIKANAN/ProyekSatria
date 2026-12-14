<?php
$h = function ($v) { return htmlspecialchars((string)$v); };
$qs = 'route=plan&title=' . urlencode($title) . '&category=' . urlencode($category);
$locked = $existing && $existing['status'] === 'approved';
?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <div class="page-title">Perencanaan Dataset</div>
    <div class="page-subtitle"><?php echo $h($title); ?> &middot; <?php echo $h($category); ?> &middot; <?php echo $h($jenis); ?></div>
  </div>
  <a class="btn btn-secondary" href="index.php?route=<?php echo in_array(strtolower($_SESSION['user']['role'] ?? ''), ['produsen', 'produsen_data'], true) ? 'input' : 'dataset'; ?>"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>
<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?php echo $h($_GET['ok']); ?></div><?php endif; ?>
<?php if (!empty($_GET['error_msg'])): ?><div class="alert alert-danger"><?php echo $h($_GET['error_msg']); ?></div><?php endif; ?>

<form method="get" class="card card-body mb-3 d-flex flex-row flex-wrap gap-2 align-items-center">
  <input type="hidden" name="route" value="plan"><input type="hidden" name="title" value="<?php echo $h($title); ?>"><input type="hidden" name="category" value="<?php echo $h($category); ?>">
  <label class="fw-semibold mb-0">Tahun Perencanaan *</label>
  <select name="tahun" class="form-select w-auto" onchange="this.form.submit()">
    <option value="">Pilih Tahun</option>
    <?php for ($y = (int)date('Y') - 1; $y <= (int)date('Y') + 4; $y++): ?>
      <option value="<?php echo $y; ?>" <?php echo $tahun === $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
    <?php endfor; ?>
  </select>
  <?php foreach ($history as $hi): ?>
    <a class="btn btn-sm btn-outline-secondary" href="index.php?<?php echo $qs; ?>&tahun=<?php echo (int)$hi['tahun']; ?>"><?php echo (int)$hi['tahun']; ?> <?php echo Plan::statusLabel($hi['status']); ?></a>
  <?php endforeach; ?>
</form>

<?php if (!$tahun): ?>
  <div class="alert alert-info">Pilih tahun dulu untuk mengisi perencanaan.</div>
<?php else: ?>
  <?php if ($existing): ?>
    <div class="alert <?php echo $existing['status'] === 'waiting_for_revision' ? 'alert-danger' : 'alert-secondary'; ?>">
      Status: <?php echo Plan::statusLabel($existing['status']); ?>
      <?php if ($existing['revision_note']): ?><div class="mt-1"><b>Catatan revisi:</b> <?php echo nl2br($h($existing['revision_note'])); ?></div><?php endif; ?>
      <?php if ($locked): ?><div class="mt-1">Perencanaan sudah disetujui dan tidak bisa diubah.</div><?php endif; ?>
    </div>
  <?php endif; ?>
  <form method="post" id="pf-form" action="index.php?route=plan&action=save" onsubmit="return confirm('Kirim perencanaan ke verifikator?')">
    <input type="hidden" name="title" value="<?php echo $h($title); ?>"><input type="hidden" name="category" value="<?php echo $h($category); ?>"><input type="hidden" name="tahun" value="<?php echo $tahun; ?>">
    <div class="d-flex justify-content-end gap-2 mb-2">
      <button type="button" class="btn btn-sm btn-outline-secondary" onclick="pfCollapseAll(true)"><i class="bi bi-chevron-bar-contract"></i> Ciutkan Semua</button>
      <button type="button" class="btn btn-sm btn-outline-secondary" onclick="pfCollapseAll(false)"><i class="bi bi-chevron-bar-expand"></i> Buka Semua</button>
    </div>
    <fieldset <?php echo $locked ? 'disabled' : ''; ?>>
    <?php foreach ($spec as $sec): ?>
      <div class="card mb-3 pf-sec">
        <div class="card-header fw-bold pf-head d-flex align-items-center gap-2" role="button" tabindex="0" aria-expanded="true" title="Ciutkan bagian">
          <i class="bi bi-chevron-down"></i><span><?php echo $h($sec[0]); ?></span>
          <span class="badge text-bg-light border pf-count ms-auto fw-medium"><?php echo count($sec[1]); ?> isian</span>
        </div>
        <div class="card-body row g-3">
          <?php foreach ($sec[1] as $q):
            list($label, $type, $d) = $q;
            $key = $sec[0] . '|' . $label;
            $name = 'answers[' . $h($key) . ']';
            $isTahun = $label === 'Tahun Perencanaan';
            $val = $isTahun ? $tahun : ($answers !== null ? ($answers[$key] ?? '') : (is_array($d) ? '' : $d));
          ?>
            <div class="col-12 <?php echo in_array($type, ['radio', 'checkbox'], true) ? '' : 'col-md-6'; ?>">
              <label class="form-label fw-semibold small mb-1"><?php echo $h($label); ?><?php echo $label === 'Nama PIC' ? ' *' : ''; ?></label>
              <?php if ($type === 'radio' || $type === 'checkbox'):
                $chosen = array_map('trim', explode(';', (string)$val)); ?>
                <div class="d-flex flex-wrap gap-3">
                  <?php foreach ((array)$d as $o): ?>
                    <label class="form-check mb-0"><input class="form-check-input" type="<?php echo $type; ?>" name="<?php echo $name . ($type === 'checkbox' ? '[]' : ''); ?>" value="<?php echo $h($o); ?>" <?php echo in_array($o, $chosen, true) ? 'checked' : ''; ?>> <?php echo $h($o); ?></label>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <input class="form-control <?php echo $isTahun ? 'bg-light' : ''; ?>" type="<?php echo $type === 'date' ? 'date' : 'text'; ?>" name="<?php echo $name; ?>" value="<?php echo $h($val); ?>" <?php echo $isTahun ? 'readonly' : ''; ?> <?php echo $label === 'Nama PIC' ? 'required' : ''; ?>>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$locked): ?>
      <div class="text-end mb-4"><button class="btn btn-primary"><i class="bi bi-send me-1"></i><?php echo $existing ? 'Perbarui Perencanaan' : 'Kirim Perencanaan'; ?></button></div>
    <?php endif; ?>
    </fieldset>
  </form>
  <style>
    .pf-head { cursor: pointer; user-select: none; }
    .pf-head i { display: inline-block; transition: transform .15s; }
    .pf-sec.pf-collapsed .pf-head i { transform: rotate(-90deg); }
    .pf-sec.pf-collapsed .pf-head { border-bottom: 0; }
    .pf-count { display: none; white-space: nowrap; }
    .pf-sec.pf-collapsed .pf-count { display: inline-block; }
    .pf-sec.pf-collapsed .card-body { display: none !important; }
  </style>
  <script>
    (function () {
      const setCollapsed = (s, on) => {
        s.classList.toggle('pf-collapsed', on);
        const h = s.querySelector('.pf-head');
        h.setAttribute('aria-expanded', String(!on));
        h.title = on ? 'Buka bagian' : 'Ciutkan bagian';
      };
      document.querySelectorAll('.pf-head').forEach(h => {
        const s = h.closest('.pf-sec');
        const toggle = () => setCollapsed(s, !s.classList.contains('pf-collapsed'));
        h.addEventListener('click', toggle);
        h.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); } });
      });
      window.pfCollapseAll = on => document.querySelectorAll('.pf-sec').forEach(s => setCollapsed(s, on));
      // Isian wajib yang tersembunyi di bagian terciut: buka bagiannya supaya pesan validasi bisa tampil
      document.getElementById('pf-form').addEventListener('invalid', e => {
        const s = e.target.closest('.pf-sec');
        if (s) setCollapsed(s, false);
      }, true);
    })();
  </script>
<?php endif; ?>