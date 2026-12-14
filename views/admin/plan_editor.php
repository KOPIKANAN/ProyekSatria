<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <div class="page-title">Edit Alur Input Data</div>
    <div class="page-subtitle">Edit pertanyaan seperti di Google Form, lalu tekan Simpan. <?php echo $isCustom ? '(Template khusus)' : '(Bawaan)'; ?></div>
  </div>
  <form method="get"><input type="hidden" name="route" value="plan"><input type="hidden" name="action" value="editor"><input type="hidden" name="tab" value="<?php echo $tab; ?>">
    <label class="d-block small fw-semibold text-muted mb-1"><i class="bi bi-funnel me-1"></i>Atur untuk jenis data:</label>
    <select name="jenis" class="form-select jenis-hl" onchange="this.form.submit()">
      <?php foreach ($jenisList as $j): ?><option <?php echo $j === $jenis ? 'selected' : ''; ?>><?php echo $h($j); ?></option><?php endforeach; ?>
    </select>
  </form>
</div>
<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?php echo $h($_GET['ok']); ?></div><?php endif; ?>
<?php if (!empty($_GET['error_msg'])): ?><div class="alert alert-danger"><?php echo $h($_GET['error_msg']); ?></div><?php endif; ?>
<?php $tu = 'index.php?route=plan&action=editor&jenis=' . urlencode($jenis); ?>
<div class="row g-2 mb-3">
  <?php foreach (['plan' => ['bi-journal-text', 'Edit Perencanaan', 'Pertanyaan formulir perencanaan produsen'], 'lapor' => ['bi-table', 'Edit Pelaporan Data', 'Isian formulir & template tabel/CSV pelaporan']] as $k => $m): ?>
    <div class="col-md-6"><a href="<?php echo $tu . '&tab=' . $k; ?>" class="d-flex gap-3 align-items-center p-3 rounded-3 border text-decoration-none <?php echo $tab === $k ? 'mode-on' : 'bg-white'; ?>" style="<?php echo $tab === $k ? 'border:2px solid var(--brand-accent,#ff6f1e)!important;background:rgba(var(--brand-accent-rgb,255,111,30),.08)' : ''; ?>">
      <i class="bi <?php echo $m[0]; ?> fs-3" style="color:var(--brand-accent,#ff6f1e)"></i><span><b class="d-block text-dark"><?php echo $m[1]; ?></b><small class="text-muted"><?php echo $m[2]; ?></small></span></a></div>
  <?php endforeach; ?>
</div>
<?php if ($tab === 'lapor'): ?>
<form method="post" action="index.php?route=plan&action=save_csv" class="card shadow-sm mb-3" onsubmit="csvSync(); document.getElementById('csv-rows').value = JSON.stringify(cRows)">
  <input type="hidden" name="jenis" value="<?php echo $h($jenis); ?>"><input type="hidden" name="rows" id="csv-rows">
  <div class="card-header d-flex flex-wrap gap-2 align-items-center">
    <b class="me-auto sec-title"><span class="sec-num">1</span>Template CSV &ndash; <?php echo $h($jenis); ?></b>
    <button type="button" class="btn btn-sm btn-outline-dark" onclick="csvAdd('row')">+ Baris Contoh</button>
    <button type="button" class="btn btn-sm btn-outline-dark" onclick="csvAdd('col')">+ Kolom</button>
    <button type="button" class="btn btn-sm btn-outline-dark" onclick="document.getElementById('tpl-file').click()"><i class="bi bi-upload me-1"></i>Upload CSV</button>
    <input type="file" id="tpl-file" accept=".csv,.txt,text/csv" class="d-none">
    <a class="btn btn-sm btn-outline-primary" href="index.php?route=plan&action=csv&jenis=<?php echo urlencode($jenis); ?>"><i class="bi bi-download me-1"></i>Unduh</a>
    <button class="btn btn-sm btn-primary text-white">Simpan Template</button>
  </div>
  <div class="card-body">
    <p class="small text-muted mb-2">Baris pertama = nama kolom. Baris contoh (opsional) ikut terunduh sebagai panduan pengisian. Template ini muncul di tombol <b>Template</b> pada halaman Pelaporan Data produsen untuk jenis <?php echo $h($jenis); ?>.</p>
    <div id="tpl-msg" role="status"></div>
    <div class="table-responsive"><table class="table table-bordered table-sm mb-0" id="csv-tbl"></table></div>
  </div>
</form>
<script>
let cCols = <?php echo json_encode(array_values($csv['cols']), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>, cRows = <?php echo json_encode($csv['rows'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
const cT = document.getElementById('csv-tbl'), cEsc = t => String(t ?? '').replace(/[&<>"]/g, c => `&#${c.charCodeAt(0)};`);
function csvSync() { cCols = [...cT.querySelectorAll('thead input')].map(i => i.value); cRows = [...cT.querySelectorAll('tbody tr')].map(tr => [...tr.querySelectorAll('input')].map(i => i.value)); }
function csvDraw() {
  cT.innerHTML = '<thead><tr>' + cCols.map((c, i) => `<th><div class="input-group input-group-sm"><input name="cols[]" class="form-control fw-bold" value="${cEsc(c)}"><button type="button" class="btn btn-outline-danger" onclick="csvDel('col',${i})">×</button></div></th>`).join('') + '<th></th></tr></thead><tbody>'
    + cRows.map((r, ri) => '<tr>' + cCols.map((_, ci) => `<td><input class="form-control form-control-sm border-0" value="${cEsc(r[ci])}"></td>`).join('') + `<td><button type="button" class="btn btn-sm btn-link text-danger" onclick="csvDel('row',${ri})">×</button></td></tr>`).join('') + '</tbody>';
}
function csvAdd(k) { csvSync(); k === 'row' ? cRows.push([]) : cCols.push('Kolom ' + (cCols.length + 1)); csvDraw(); }
function csvDel(k, i) { csvSync(); if (k === 'row') cRows.splice(i, 1); else if (cCols.length > 1) { cCols.splice(i, 1); cRows.forEach(r => r.splice(i, 1)); } csvDraw(); }
// Upload CSV -> baris 1 jadi kolom, sisanya jadi baris contoh (pemisah ; , atau tab terdeteksi otomatis)
function tplParse(buf) {
  const b = new Uint8Array(buf);
  let t;
  if (b[0] === 0xFF && b[1] === 0xFE) t = new TextDecoder('utf-16le').decode(b);
  else { try { t = new TextDecoder('utf-8', { fatal: true }).decode(b); } catch (e) { t = new TextDecoder('windows-1252').decode(b); } }
  t = t.replace(/^\uFEFF/, '').replace(/^sep=.\r?\n/i, '');
  const first = t.split(/\r?\n/)[0], cnt = c => first.split(c).length;
  const d = [';', ',', '\t'].reduce((a, c) => cnt(c) > cnt(a) ? c : a);
  const out = []; let row = [], f = '', q = false;
  for (let i = 0; i < t.length; i++) {
    const c = t[i];
    if (q) { if (c === '"') { if (t[i + 1] === '"') { f += '"'; i++; } else q = false; } else f += c; }
    else if (c === '"' && f === '') q = true;
    else if (c === d) { row.push(f); f = ''; }
    else if (c === '\n' || c === '\r') { if (c === '\r' && t[i + 1] === '\n') i++; row.push(f); out.push(row); row = []; f = ''; }
    else f += c;
  }
  if (f !== '' || row.length) { row.push(f); out.push(row); }
  const rows = out.map(r => r.map(v => v.trim())).filter(r => r.some(v => v));
  if (!rows.length) throw new Error('File CSV kosong.');
  const w = Math.max(...rows.map(r => r.length));
  if (w > 50) throw new Error('Maksimal 50 kolom.');
  return { cols: Array.from({ length: w }, (_, i) => rows[0][i] || 'Kolom ' + (i + 1)), rows: rows.slice(1, 101).map(r => Array.from({ length: w }, (_, i) => r[i] || '')) };
}
document.getElementById('tpl-file').addEventListener('change', e => {
  const file = e.target.files[0]; e.target.value = '';
  if (!file) return;
  const box = document.getElementById('tpl-msg'), msg = (t, k) => { box.className = 'alert alert-' + k + ' py-2 small mb-2'; box.textContent = t; };
  if (!/\.(csv|txt)$/i.test(file.name)) return msg('Pilih file .csv (dari Excel: File > Simpan Sebagai > CSV).', 'warning');
  const fr = new FileReader();
  fr.onload = () => {
    let r; try { r = tplParse(fr.result); } catch (err) { return msg(err.message, 'danger'); }
    if (!confirm('Kolom dan baris contoh saat ini akan diganti dengan isi file CSV. Lanjutkan?')) return;
    cCols = r.cols; cRows = r.rows; csvDraw();
    msg(`Berhasil memuat ${r.cols.length} kolom dan ${r.rows.length} baris contoh dari "${file.name}". Periksa lalu klik Simpan Template.`, 'success');
  };
  fr.readAsArrayBuffer(file);
});
csvDraw();
</script>
<?php endif; ?>

<style>
  .pe-wrap .btn { white-space: nowrap; flex-shrink: 0; }
  .pe-wrap .pe-label, .pe-wrap .pe-title { flex: 1 1 auto; min-width: 0; }
  .pe-wrap .pe-type { flex: 0 0 220px; width: 220px; }
  .pe-s .pe-toggle i { display: inline-block; transition: transform .15s; }
  .pe-s.pe-collapsed .pe-toggle i { transform: rotate(-90deg); }
  .pe-s .pe-count { display: none; align-self: center; flex-shrink: 0; white-space: nowrap; font-weight: 500; }
  .pe-s.pe-collapsed .pe-count { display: inline-block; }
  .pe-s.pe-collapsed .pe-qs, .pe-s.pe-collapsed .card-footer { display: none !important; }
  .pe-s.pe-collapsed .card-header { border-bottom: 0; }
  .jenis-hl{min-width:200px;font-weight:600;border:2px solid #ffc107!important;background-color:#fffbeb!important;box-shadow:0 0 0 4px rgba(255,193,7,.25)!important;animation:jenisPulse 2s ease-in-out infinite}
  .jenis-hl:focus{animation:none}
  @keyframes jenisPulse{50%{box-shadow:0 0 0 7px rgba(255,193,7,.1)!important}}
  .sec-title{display:inline-flex;align-items:center;gap:8px}
  .sec-num{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:50%;background:var(--brand-primary,#0a2540);color:#fff;font-size:.75rem;font-weight:700}
</style>
<?php $lp = $tab === 'lapor'; ?>
<?php if ($lp): ?><div class="card shadow-sm mb-3"><?php endif; ?>
<div class="pe-wrap d-flex flex-wrap justify-content-between align-items-center gap-2 <?php echo $lp ? 'card-header' : 'mb-2'; ?>">
  <h6 class="fw-bold mb-0 sec-title"><?php if ($tab === 'lapor'): ?><span class="sec-num">2</span><?php endif; ?><?php echo $tab === 'lapor' ? 'Isian Formulir Pelaporan Data' : 'Isian Formulir Perencanaan'; ?></h6>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-sm btn-outline-secondary pe-all" data-on="1" onclick="collapseAll(true, this)"><i class="bi bi-chevron-bar-contract"></i> Ciutkan Semua</button>
    <button type="button" class="btn btn-sm btn-outline-secondary pe-all" data-on="0" onclick="collapseAll(false, this)"><i class="bi bi-chevron-bar-expand"></i> Buka Semua</button>
  </div>
</div>
<?php if ($lp): ?><div class="card-body"><?php endif; ?>
<div id="pe-sections" class="pe-wrap"></div>
<?php if ($lp): ?></div></div><?php endif; ?>
<form method="post" action="index.php?route=plan&action=save_template" id="pe-form" class="sticky-bottom bg-white border rounded p-2 d-flex flex-wrap gap-2 justify-content-end mb-3 pe-wrap">
  <input type="hidden" name="jenis" value="<?php echo $h($jenis); ?>"><input type="hidden" name="tab" value="<?php echo $tab; ?>"><input type="hidden" name="sections" id="pe-json">
  <button type="button" class="btn btn-outline-secondary me-auto" onclick="newSection()">+ Bagian Baru</button>
  <button type="submit" name="reset" value="1" class="btn btn-outline-danger" onclick="return confirm('Kembalikan isian <?php echo $h($jenis); ?> ke bawaan?')">Kembalikan Bawaan</button>
  <button type="submit" class="btn btn-primary" onclick="return prepareSave()">Simpan</button>
</form>

<script>
const TYPES = { text: 'Jawaban singkat', textarea: 'Paragraf', radio: 'Pilihan ganda', checkbox: 'Kotak centang', date: 'Tanggal', file: 'Upload file (PDF/DOC)' };
const box = document.getElementById('pe-sections');
const mk = html => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstChild; };
function move(el, dir) { const s = dir < 0 ? el.previousElementSibling : el.nextElementSibling; if (s) dir < 0 ? s.before(el) : s.after(el); }
function addOpt(list, v) {
  const o = mk('<div class="pe-o d-flex align-items-center gap-2 mb-1"><div class="input-group input-group-sm flex-grow-1"><span class="input-group-text">○</span><input class="form-control"></div><button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" title="Hapus opsi">×</button></div>');
  o.querySelector('input').value = v; o.querySelector('button').onclick = () => o.remove(); list.appendChild(o);
}
function addQuestion(wrap, [label, type, d], after) {
  const q = mk(`<div class="pe-q border rounded p-3 mb-2 bg-white">
    <div class="d-flex gap-2 mb-2"><input class="form-control fw-semibold pe-label" placeholder="Pertanyaan">
    <select class="form-select pe-type">${Object.entries(TYPES).map(([k, v]) => `<option value="${k}">${v}</option>`).join('')}</select></div>
    <div class="pe-choice"><div class="pe-opts"></div><button type="button" class="btn btn-link btn-sm p-0 pe-add">+ Tambah opsi</button></div>
    <div class="d-flex justify-content-end gap-1 border-top pt-2 mt-2">
      <button type="button" class="btn btn-sm btn-light" data-a="up">↑</button><button type="button" class="btn btn-sm btn-light" data-a="down">↓</button>
      <button type="button" class="btn btn-sm btn-light" data-a="dup">Duplikat</button><button type="button" class="btn btn-sm btn-outline-danger" data-a="del">Hapus</button></div></div>`);
  const sel = q.querySelector('select'), opts = q.querySelector('.pe-opts'), choice = q.querySelector('.pe-choice');
  q.querySelector('.pe-label').value = label; sel.value = type;
  (Array.isArray(d) ? d : []).forEach(v => addOpt(opts, v));
  const sync = () => { choice.style.display = ['radio', 'checkbox'].includes(sel.value) ? '' : 'none'; if (!choice.style.display && !opts.children.length) addOpt(opts, 'Opsi 1'); };
  sel.onchange = sync; sync();
  q.querySelector('.pe-add').onclick = () => addOpt(opts, '');
  q.querySelectorAll('[data-a]').forEach(b => b.onclick = () => ({ up: () => move(q, -1), down: () => move(q, 1), del: () => q.remove(), dup: () => addQuestion(wrap, readQ(q), q) })[b.dataset.a]());
  after ? after.after(q) : wrap.appendChild(q);
}
function addSection(title, qs, after) {
  const s = mk(`<div class="pe-s card mb-3"><div class="card-header d-flex gap-2"><button type="button" class="btn btn-sm btn-light pe-toggle" aria-expanded="true" title="Ciutkan blok"><i class="bi bi-chevron-down"></i></button>
    <input class="form-control fw-bold pe-title" placeholder="Judul bagian"><span class="badge text-bg-light border pe-count"></span>
    <button type="button" class="btn btn-sm btn-light" data-a="up">↑</button><button type="button" class="btn btn-sm btn-light" data-a="down">↓</button>
    <button type="button" class="btn btn-sm btn-outline-danger" data-a="del">Hapus</button></div>
    <div class="card-body pe-qs"></div><div class="card-footer d-flex flex-wrap gap-2"><button type="button" class="btn btn-sm btn-outline-primary" data-f="q">+ Pertanyaan</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-f="s">+ Bagian Baru di Bawah Ini</button></div></div>`);
  const wrap = s.querySelector('.pe-qs');
  s.querySelector('.pe-title').value = title;
  qs.forEach(q => addQuestion(wrap, q));
  s.querySelector('.pe-toggle').onclick = () => { setCollapsed(s, !s.classList.contains('pe-collapsed')); peMark(null); };
  s.querySelector('[data-f="q"]').onclick = () => addQuestion(wrap, ['', 'text', '']);
  s.querySelector('[data-f="s"]').onclick = () => newSection(s);
  s.querySelectorAll('.card-header [data-a]').forEach(b => b.onclick = () => b.dataset.a === 'del' ? confirm('Hapus bagian ini?') && s.remove() : move(s, b.dataset.a === 'up' ? -1 : 1));
  after ? after.after(s) : box.appendChild(s);
  return s;
}
function setCollapsed(s, on) {
  s.classList.toggle('pe-collapsed', on);
  s.querySelector('.pe-count').textContent = s.querySelectorAll('.pe-q').length + ' pertanyaan';
  const t = s.querySelector('.pe-toggle');
  t.setAttribute('aria-expanded', String(!on));
  t.title = on ? 'Buka blok' : 'Ciutkan blok';
}
// Tombol aktif (ditandai ✓). Klik lagi = batal, kembali ke keadaan sebelum ditekan.
let peAllBtn = null, peSnap = null;
function collapseAll(on, btn) {
  const secs = [...box.querySelectorAll('.pe-s')];
  if (peAllBtn === btn) {
    secs.forEach((s, i) => setCollapsed(s, peSnap[i] ?? false));
    peMark(null); return;
  }
  if (!peAllBtn) peSnap = secs.map(s => s.classList.contains('pe-collapsed'));
  secs.forEach(s => setCollapsed(s, on));
  peMark(btn);
}
function peMark(btn) {
  peAllBtn = btn;
  document.querySelectorAll('.pe-all').forEach(b => {
    const act = b === btn;
    b.classList.toggle('btn-secondary', act); b.classList.toggle('text-white', act); b.classList.toggle('btn-outline-secondary', !act);
    b.setAttribute('aria-pressed', act);
    b.title = act ? 'Klik lagi untuk membatalkan' : '';
    b.querySelector('i').className = act ? 'bi bi-check2' : (b.dataset.on === '1' ? 'bi bi-chevron-bar-contract' : 'bi bi-chevron-bar-expand');
  });
}
function newSection(after) {
  const s = addSection('', [['', 'text', '']], after);
  s.scrollIntoView({ behavior: 'smooth', block: 'center' });
  s.querySelector('.pe-title').focus({ preventScroll: true });
}
function prepareSave() {
  const bad = [...box.querySelectorAll('.pe-s')].filter(s => !s.querySelector('.pe-title').value.trim() || ![...s.querySelectorAll('.pe-label')].some(i => i.value.trim()));
  bad.forEach(s => setCollapsed(s, false));
  if (bad.length && !confirm('Ada ' + bad.length + ' bagian yang judul atau pertanyaannya masih kosong dan tidak akan disimpan. Lanjutkan?')) return false;
  document.getElementById('pe-json').value = JSON.stringify(readAll());
  return true;
}
const readQ = q => [q.querySelector('.pe-label').value.trim(), q.querySelector('select').value, [...q.querySelectorAll('.pe-o input')].map(i => i.value.trim()).filter(Boolean)];
const readAll = () => [...box.querySelectorAll('.pe-s')].map(s => [s.querySelector('.pe-title').value.trim(), [...s.querySelectorAll('.pe-q')].map(readQ).filter(q => q[0])]);
<?php echo json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>.forEach(([t, qs]) => addSection(t, qs));
</script>