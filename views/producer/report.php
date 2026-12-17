<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<?php if (!empty($_GET['error_msg'])): ?><div class="alert alert-danger"><?php echo $h($_GET['error_msg']); ?></div><?php endif; ?>
<div class="d-flex justify-content-between align-items-start mb-3">
  <div><h5 class="fw-bold mb-0">Pelaporan Data &ndash; <?php echo $h($f['name']); ?></h5>
    <small class="text-muted"><?php echo $h($f['jenis'] . ' • ' . $f['category']); ?> &middot; Tahun <?php echo $tahun; ?></small></div>
  
</div>
<?php if ($row): ?><div class="alert alert-<?php echo $row['status'] === 'waiting_for_revision' ? 'danger' : 'secondary'; ?> py-2">
  Data tahun ini sudah pernah dikirim (status: <?php echo $h($row['status']); ?>). <?php echo $locked ? 'Data sudah terverifikasi / diarsipkan dan terkunci.' : 'Perubahan akan menyimpan versi baru dan mengarsipkan data sebelumnya.'; ?></div><?php endif; ?>

<form method="post" action="index.php?route=input&action=save_report" enctype="multipart/form-data" id="rf">
<input type="hidden" name="folder" value="<?php echo (int)$f['id']; ?>"><input type="hidden" name="tahun" value="<?php echo $tahun; ?>"><input type="hidden" name="rows" id="rows-json">
<fieldset <?php echo $locked ? 'disabled' : ''; ?>>
<div id="step2">
  <?php
    $ra = json_decode((string)($row['report_answers'] ?? ''), true) ?: [];
    $fileUsed = false;
    $specLabels = ['Nama PIC', 'Deskripsi'];
    foreach ($rspec as $sec) {
      foreach ($sec[1] as $q) $specLabels[] = $q[0];
    }
    $extraMeta = [];
    foreach ($ra as $rk => $rv) {
      if (!in_array($rk, $specLabels, true)) $extraMeta[$rk] = $rv;
    }
  ?>
  <?php foreach ($rspec as $sec): ?>
  <div class="card shadow-sm mb-3">
    <?php if (count($rspec) > 1 || $sec[0] !== 'Informasi Pelaporan'): ?><div class="card-header fw-bold"><?php echo $h($sec[0]); ?></div><?php endif; ?>
    <div class="card-body row g-3">
    <?php foreach ($sec[1] as $q): list($label, $type, $d) = $q;
      if ($label === 'Nama PIC') { $name = 'pic'; $val = $row['researcher'] ?? ''; }
      elseif ($label === 'Deskripsi') { $name = 'description'; $val = $row['description'] ?? ''; }
      else { $name = 'ra[' . $h($label) . ']'; $val = $ra[$label] ?? ''; }
      $wide = in_array($type, ['textarea', 'radio', 'checkbox'], true); ?>
      <div class="<?php echo $wide ? 'col-12' : 'col-md-6'; ?>">
        <label class="form-label small fw-semibold"><?php echo $h($label); ?><?php echo $label === 'Nama PIC' ? ' *' : ''; ?></label>
        <?php if ($type === 'textarea'): ?>
          <textarea name="<?php echo $name; ?>" class="form-control" rows="2"><?php echo $h($val); ?></textarea>
        <?php elseif ($type === 'radio' || $type === 'checkbox'): $chosen = array_map('trim', explode(';', (string)$val)); ?>
          <div class="d-flex flex-wrap gap-3"><?php foreach ((array)$d as $o): ?>
            <label class="form-check mb-0"><input class="form-check-input" type="<?php echo $type; ?>" name="<?php echo $name . ($type === 'checkbox' ? '[]' : ''); ?>" value="<?php echo $h($o); ?>" <?php echo in_array($o, $chosen, true) ? 'checked' : ''; ?>> <?php echo $h($o); ?></label>
          <?php endforeach; ?></div>
        <?php elseif ($type === 'file'): ?>
          <?php if (!$fileUsed): $fileUsed = true; ?><input type="file" name="attachment" class="form-control" accept=".pdf,.doc,.docx">
          <?php else: ?><small class="text-muted">Hanya satu lampiran per pelaporan.</small><?php endif; ?>
        <?php else: ?>
          <input type="<?php echo $type === 'date' ? 'date' : 'text'; ?>" name="<?php echo $name; ?>" <?php echo $label === 'Nama PIC' ? 'id="pic"' : ''; ?> class="form-control" value="<?php echo $h($val); ?>">
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>

  <div class="card shadow-sm mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <div>
        <span class="fw-bold">Metadata Tambahan</span>
        <small class="text-muted d-block">Tambahkan atau ubah metadata khusus untuk isi pelaporan ini.</small>
      </div>
      <button type="button" class="btn btn-sm btn-outline-dark" onclick="addMeta()"><i class="bi bi-plus-lg me-1"></i>Tambah Metadata</button>
    </div>
    <div class="card-body" id="extra-meta-list">
      <?php if (!$extraMeta): ?>
        <div class="text-muted small" id="extra-meta-empty">Belum ada metadata tambahan. Klik <b>+ Tambah Metadata</b> jika diperlukan.</div>
      <?php else: ?>
        <?php foreach ($extraMeta as $mk => $mv): ?>
        <div class="row g-2 mb-2 meta-row align-items-center">
          <div class="col-md-4"><input type="text" name="ra_extra_k[]" class="form-control form-control-sm" placeholder="Nama Metadata (mis. Sumber Dana)" value="<?php echo $h($mk); ?>"></div>
          <div class="col-md-7"><input type="text" name="ra_extra_v[]" class="form-control form-control-sm" placeholder="Isi / Nilai Metadata" value="<?php echo $h($mv); ?>"></div>
          <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" onclick="delMeta(this)">&times;</button></div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="card shadow-sm mb-3"><div class="card-body">
    <div class="d-flex flex-wrap gap-2 mb-2">
      <button type="button" class="btn btn-sm btn-outline-dark" onclick="addRow()">+ Baris</button>
      <button type="button" class="btn btn-sm btn-outline-dark" onclick="addCol()">+ Kolom</button>
      <button type="button" class="btn btn-sm btn-outline-dark" onclick="document.getElementById('csv-file').click()"><i class="bi bi-upload me-1"></i>Upload CSV</button>
      <input type="file" id="csv-file" accept=".csv,.txt,text/csv" class="d-none">
      <button type="button" class="btn btn-sm btn-warning fw-semibold shadow-sm tpl-glow" data-bs-toggle="modal" data-bs-target="#tplModal"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Template</button>
      <small class="text-muted align-self-center ms-auto">Tips: copy sel dari Excel lalu paste ke sel pertama, atau upload file CSV.</small>
    </div>
    <div id="csv-msg" role="status"></div>
    <div class="table-responsive tbl-scroll"><table class="table table-bordered table-sm mb-0" id="tbl"></table></div>
  </div></div>
  <div class="text-end mb-4"><button type="button" class="btn btn-dark" onclick="preview()">Lanjut: Preview &rarr;</button></div>
</div>
<div id="step3" class="d-none">
  <div class="card shadow-sm mb-3"><div class="card-body">
    <h6 class="fw-bold">Konfirmasi Data</h6><p class="small mb-2" id="pv-info"></p>
    <div id="pv-meta" class="small mb-3"></div>
    <div class="table-responsive tbl-scroll"><table class="table table-sm table-striped mb-0" id="pv"></table></div>
  </div></div>
  <div class="d-flex justify-content-between mb-4">
    <button type="button" class="btn btn-outline-secondary" onclick="show(2)">&larr; Kembali Edit</button>
    <button class="btn btn-success">Kirim Data</button>
  </div>
</div>
</fieldset>
</form>
<style>
  .tpl-glow{box-shadow:0 0 0 3px rgba(255,193,7,.35)!important;animation:tplPulse 2s ease-in-out infinite}
  @keyframes tplPulse{50%{box-shadow:0 0 0 6px rgba(255,193,7,.15)!important}}
  .tbl-scroll{max-height:540px;overflow:auto}
  .tbl-scroll thead th{position:sticky;top:0;z-index:2;background:#f8fafc;box-shadow:inset 0 -1px 0 #dee2e6}
</style>
<div class="modal fade" id="tplModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h6 class="modal-title fw-bold">Preview Template CSV &ndash; <?php echo $h($f['jenis']); ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <p class="small text-muted">Isi data sesuai kolom berikut di Excel, simpan sebagai CSV, lalu gunakan tombol <b>Upload CSV</b>.</p>
      <div class="table-responsive"><table class="table table-bordered table-sm mb-0">
        <thead class="table-light"><tr><?php foreach ($tpl['cols'] as $c): ?><th><?php echo $h($c); ?></th><?php endforeach; ?></tr></thead>
        <tbody><?php foreach ($tpl['rows'] as $r): ?><tr><?php foreach ($tpl['cols'] as $i => $c): ?><td class="text-muted"><?php echo $h($r[$i] ?? ''); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
        <?php if (!$tpl['rows']): ?><tr><td colspan="<?php echo count($tpl['cols']); ?>" class="text-center text-muted small py-3">Belum ada baris contoh &mdash; isi mulai baris kedua.</td></tr><?php endif; ?></tbody>
      </table></div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
      <a class="btn btn-primary text-white" href="index.php?route=plan&action=csv&jenis=<?php echo urlencode($f['jenis']); ?>&cols=<?php echo urlencode(implode(',', $tpl['cols'])); ?>"><i class="bi bi-download me-1"></i>Download Template</a>
    </div>
  </div></div>
</div>
<script>
let cols = <?php echo json_encode(array_values($cols), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
let rows = <?php echo json_encode($rows ?: [[], [], []], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
const tbl = document.getElementById('tbl'), esc = t => String(t ?? '').replace(/[&<>"]/g, c => `&#${c.charCodeAt(0)};`);

function addMeta() {
  const list = document.getElementById('extra-meta-list');
  const empty = document.getElementById('extra-meta-empty');
  if (empty) empty.remove();
  const row = document.createElement('div');
  row.className = 'row g-2 mb-2 meta-row align-items-center';
  row.innerHTML = `<div class="col-md-4"><input type="text" name="ra_extra_k[]" class="form-control form-control-sm" placeholder="Nama Metadata (mis. Sumber Dana)"></div>
    <div class="col-md-7"><input type="text" name="ra_extra_v[]" class="form-control form-control-sm" placeholder="Isi / Nilai Metadata"></div>
    <div class="col-md-1 text-end"><button type="button" class="btn btn-sm btn-outline-danger" onclick="delMeta(this)">&times;</button></div>`;
  list.appendChild(row);
  row.querySelector('input').focus();
}
function delMeta(btn) {
  btn.closest('.meta-row').remove();
  const list = document.getElementById('extra-meta-list');
  if (!list.querySelector('.meta-row')) {
    list.innerHTML = '<div class="text-muted small" id="extra-meta-empty">Belum ada metadata tambahan. Klik <b>+ Tambah Metadata</b> jika diperlukan.</div>';
  }
}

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
// ---- Upload CSV -> isi tabel manual (kolom menyesuaikan header CSV) ----
const CSV_MAX_ROWS = 5000, CSV_MAX_COLS = 50, csvMsg = document.getElementById('csv-msg');
function csvDecode(buf) {
  const b = new Uint8Array(buf);
  if (b[0] === 0xFF && b[1] === 0xFE) return new TextDecoder('utf-16le').decode(b);
  if (b[0] === 0xFE && b[1] === 0xFF) return new TextDecoder('utf-16be').decode(b);
  try { return new TextDecoder('utf-8', { fatal: true }).decode(b); }
  catch (e) { return new TextDecoder('windows-1252').decode(b); }
}
function csvParse(text) {
  text = text.replace(/^\uFEFF/, '');
  let d = null;
  const sep = text.match(/^sep=(.)\r?\n/i);
  if (sep) { d = sep[1]; text = text.slice(sep[0].length); }
  if (!d) {
    const n = { ';': 0, ',': 0, '\t': 0 }; let q = false;
    for (const c of text) {
      if (c === '"') q = !q;
      else if (!q && (c === '\n' || c === '\r')) break;
      else if (!q && c in n) n[c]++;
    }
    d = Object.keys(n).reduce((a, b) => n[b] > n[a] ? b : a);
    if (!n[d]) d = ',';
  }
  const out = []; let row = [], f = '', q = false;
  for (let i = 0; i < text.length; i++) {
    const c = text[i];
    if (q) {
      if (c === '"') { if (text[i + 1] === '"') { f += '"'; i++; } else q = false; }
      else f += c;
    } else if (c === '"' && f === '') q = true;
    else if (c === d) { row.push(f); f = ''; }
    else if (c === '\n' || c === '\r') { if (c === '\r' && text[i + 1] === '\n') i++; row.push(f); out.push(row); row = []; f = ''; }
    else f += c;
  }
  if (f !== '' || row.length) { row.push(f); out.push(row); }
  const clean = out.map(r => r.map(v => v.replace(/\s*[\r\n]+\s*/g, ' ').trim())).filter(r => r.some(v => v !== ''));
  if (!clean.length) throw new Error('File CSV kosong.');
  const last = r => { let i = r.length - 1; while (i >= 0 && r[i] === '') i--; return i; };
  const body = clean.slice(1);
  let width = last(clean[0]) + 1;
  body.forEach(r => { width = Math.max(width, last(r) + 1); });
  if (width > CSV_MAX_COLS) throw new Error(`CSV punya ${width} kolom, maksimal ${CSV_MAX_COLS} kolom.`);
  if (body.length > CSV_MAX_ROWS) throw new Error(`CSV punya ${body.length} baris, maksimal ${CSV_MAX_ROWS} baris. Bagi file menjadi beberapa bagian.`);
  const cols = Array.from({ length: width }, (_, i) => clean[0][i] || 'Kolom ' + (i + 1));
  const rows = body.map(r => Array.from({ length: width }, (_, i) => r[i] || ''));
  return { cols, rows: rows.length ? rows : [[], [], []], count: rows.length };
}
document.getElementById('csv-file').addEventListener('change', e => {
  const file = e.target.files[0]; e.target.value = '';
  if (!file) return;
  const msg = (t, type) => { csvMsg.className = 'alert alert-' + type + ' py-2 small mb-2'; csvMsg.textContent = t; };
  if (/\.xlsx?$/i.test(file.name)) return msg('File Excel (.xlsx/.xls) belum bisa dibaca. Di Excel pilih File > Simpan Sebagai > CSV, lalu upload file CSV-nya.', 'warning');
  if (!/\.(csv|txt)$/i.test(file.name)) return msg('Pilih file berformat .csv', 'warning');
  if (file.size > 10 * 1024 * 1024) return msg('Ukuran file CSV maksimal 10MB.', 'warning');
  const fr = new FileReader();
  fr.onerror = () => msg('File tidak bisa dibaca.', 'danger');
  fr.onload = () => {
    let r;
    try { r = csvParse(csvDecode(fr.result)); } catch (err) { return msg(err.message, 'danger'); }
    sync();
    if (rows.some(row => row.some(v => (v || '').trim())) && !confirm('Isi tabel saat ini akan diganti dengan isi file CSV. Lanjutkan?')) return;
    cols = r.cols; rows = r.rows; draw();
    msg(r.count ? `Berhasil memuat ${r.count} baris dan ${r.cols.length} kolom dari "${file.name}". Kolom dan isi masih bisa diedit.`
      : `File "${file.name}" hanya berisi judul kolom (${r.cols.length} kolom), belum ada baris data. Silakan isi baris secara manual.`, r.count ? 'success' : 'info');
  };
  fr.readAsArrayBuffer(file);
});
function show(n) { document.getElementById('step2').classList.toggle('d-none', n !== 2); document.getElementById('step3').classList.toggle('d-none', n !== 3); window.scrollTo(0, 0); }
function preview() {
  sync();
  const filled = rows.filter(r => r.some(v => (v || '').trim()));
  const picEl = document.getElementById('pic');
  if (picEl && !picEl.value.trim()) return alert('Isi Nama PIC terlebih dahulu.');
  if (!filled.length) return alert('Isi minimal satu baris data.');
  document.getElementById('rows-json').value = JSON.stringify(filled);
  document.getElementById('pv-info').textContent = `Tahun <?php echo $tahun; ?> · ${picEl ? 'PIC: ' + picEl.value + ' · ' : ''}${filled.length} baris`;
  const metas = [...document.querySelectorAll('.meta-row')].map(r => {
    const inp = r.querySelectorAll('input');
    return [inp[0].value.trim(), inp[1].value.trim()];
  }).filter(([k, v]) => k && v);
  document.getElementById('pv-meta').innerHTML = metas.length
    ? '<b>Metadata Tambahan:</b><ul class="mb-0 mt-1">' + metas.map(([k, v]) => `<li><b>${esc(k)}:</b> ${esc(v)}</li>`).join('') + '</ul>'
    : '';
  document.getElementById('pv').innerHTML = '<thead><tr>' + cols.map(c => `<th>${esc(c)}</th>`).join('') + '</tr></thead><tbody>' + filled.map(r => '<tr>' + cols.map((_, i) => `<td>${esc(r[i])}</td>`).join('') + '</tr>').join('') + '</tbody>';
  show(3);
}
draw();
</script>