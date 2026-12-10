<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<?php if (!empty($_GET['error_msg'])): ?><div class="alert alert-danger"><?php echo $h($_GET['error_msg']); ?></div><?php endif; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div><h5 class="fw-bold mb-0">Pelaporan Data &ndash; <?php echo $h($f['name']); ?></h5>
    <small class="text-muted"><?php echo $h($f['jenis'] . ' • ' . $f['category']); ?> &middot; Tahun <?php echo $tahun; ?></small></div>
  <a class="btn btn-secondary" href="index.php?route=input">&larr; Kembali</a>
</div>
<?php if ($row): ?><div class="alert alert-<?php echo $row['status'] === 'waiting_for_revision' ? 'danger' : 'secondary'; ?> py-2">
  Data tahun ini sudah pernah dikirim (status: <?php echo $h($row['status']); ?>). <?php echo $locked ? 'Data sudah terverifikasi dan terkunci.' : 'Perubahan akan menimpa data sebelumnya.'; ?></div><?php endif; ?>

<form method="post" action="index.php?route=input&action=save_report" enctype="multipart/form-data" id="rf">
<input type="hidden" name="folder" value="<?php echo (int)$f['id']; ?>"><input type="hidden" name="tahun" value="<?php echo $tahun; ?>"><input type="hidden" name="rows" id="rows-json">
<fieldset <?php echo $locked ? 'disabled' : ''; ?>>
<div id="step2">
  <div class="card shadow-sm mb-3"><div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label small fw-semibold">Nama PIC *</label><input name="pic" id="pic" class="form-control" value="<?php echo $h($row['researcher'] ?? ''); ?>"></div>
    <div class="col-md-6"><label class="form-label small fw-semibold">Lampiran (PDF/DOC, opsional)</label><input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx"></div>
    <div class="col-12"><label class="form-label small fw-semibold">Deskripsi</label><textarea name="description" id="desc" class="form-control" rows="2"><?php echo $h($row['description'] ?? ''); ?></textarea></div>
  </div></div>
  <div class="card shadow-sm mb-3"><div class="card-body">
    <div class="d-flex flex-wrap gap-2 mb-2">
      <button type="button" class="btn btn-sm btn-outline-dark" onclick="addRow()">+ Baris</button>
      <button type="button" class="btn btn-sm btn-outline-dark" onclick="addCol()">+ Kolom</button>
      <small class="text-muted align-self-center ms-auto">Tips: copy sel dari Excel lalu paste ke sel pertama.</small>
    </div>
    <div class="table-responsive"><table class="table table-bordered table-sm mb-0" id="tbl"></table></div>
  </div></div>
  <div class="text-end mb-4"><button type="button" class="btn btn-dark" onclick="preview()">Lanjut: Preview &rarr;</button></div>
</div>
<div id="step3" class="d-none">
  <div class="card shadow-sm mb-3"><div class="card-body">
    <h6 class="fw-bold">Konfirmasi Data</h6><p class="small mb-2" id="pv-info"></p>
    <div class="table-responsive"><table class="table table-sm table-striped mb-0" id="pv"></table></div>
  </div></div>
  <div class="d-flex justify-content-between mb-4">
    <button type="button" class="btn btn-outline-secondary" onclick="show(2)">&larr; Kembali Edit</button>
    <button class="btn btn-success">Kirim Data</button>
  </div>
</div>
</fieldset>
</form>
<script>
let cols = <?php echo json_encode(array_values($cols), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
let rows = <?php echo json_encode($rows ?: [[], [], []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
const tbl = document.getElementById('tbl'), esc = t => String(t ?? '').replace(/[&<>"]/g, c => `&#${c.charCodeAt(0)};`);
function sync() {
  cols = [...tbl.querySelectorAll('thead input')].map(i => i.value);
  rows = [...tbl.querySelectorAll('tbody tr')].map(tr => [...tr.querySelectorAll('input')].map(i => i.value));
}
function draw() {
  tbl.innerHTML = '<thead><tr>' + cols.map((c, i) => `<th><div class="input-group input-group-sm"><input name="cols[]" class="form-control fw-bold" value="${esc(c)}"><button type="button" class="btn btn-outline-danger" onclick="delCol(${i})">×</button></div></th>`).join('') + '<th></th></tr></thead><tbody>'
    + rows.map((r, ri) => '<tr>' + cols.map((_, ci) => `<td><input class="form-control form-control-sm border-0" value="${esc(r[ci])}" data-r="${ri}" data-c="${ci}"></td>`).join('') + `<td><button type="button" class="btn btn-sm btn-link text-danger" onclick="delRow(${ri})">×</button></td></tr>`).join('') + '</tbody>';
}
const addRow = () => { sync(); rows.push([]); draw(); };
const delRow = i => { sync(); rows.splice(i, 1); draw(); };
const addCol = () => { sync(); cols.push('Kolom ' + (cols.length + 1)); draw(); };
const delCol = i => { sync(); if (cols.length < 2) return; cols.splice(i, 1); rows.forEach(r => r.splice(i, 1)); draw(); };
tbl.addEventListener('paste', e => {
  const t = e.target; if (!t.dataset.r) return;
  const data = e.clipboardData.getData('text').replace(/\r/g, '').replace(/\n$/, '').split('\n').map(l => l.split('\t'));
  if (data.length < 2 && data[0].length < 2) return;
  e.preventDefault(); sync();
  const r0 = +t.dataset.r, c0 = +t.dataset.c;
  data.forEach((line, i) => { rows[r0 + i] = rows[r0 + i] || []; line.forEach((v, j) => { if (c0 + j < cols.length) rows[r0 + i][c0 + j] = v.trim(); }); });
  draw();
});
function show(n) { document.getElementById('step2').classList.toggle('d-none', n !== 2); document.getElementById('step3').classList.toggle('d-none', n !== 3); window.scrollTo(0, 0); }
function preview() {
  sync();
  const filled = rows.filter(r => r.some(v => (v || '').trim()));
  if (!document.getElementById('pic').value.trim()) return alert('Isi Nama PIC terlebih dahulu.');
  if (!filled.length) return alert('Isi minimal satu baris data.');
  document.getElementById('rows-json').value = JSON.stringify(filled);
  document.getElementById('pv-info').textContent = `Tahun <?php echo $tahun; ?> · PIC: ${document.getElementById('pic').value} · ${filled.length} baris`;
  document.getElementById('pv').innerHTML = '<thead><tr>' + cols.map(c => `<th>${esc(c)}</th>`).join('') + '</tr></thead><tbody>' + filled.map(r => '<tr>' + cols.map((_, i) => `<td>${esc(r[i])}</td>`).join('') + '</tr>').join('') + '</tbody>';
  show(3);
}
draw();
</script>
