<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <div class="page-title">Edit Alur Input Data</div>
    <div class="page-subtitle">Edit pertanyaan seperti di Google Form, lalu tekan Simpan. <?php echo $isCustom ? '(Template khusus)' : '(Bawaan)'; ?></div>
  </div>
  <form method="get"><input type="hidden" name="route" value="plan"><input type="hidden" name="action" value="editor">
    <select name="jenis" class="form-select" onchange="this.form.submit()">
      <?php foreach ($jenisList as $j): ?><option <?php echo $j === $jenis ? 'selected' : ''; ?>><?php echo $h($j); ?></option><?php endforeach; ?>
    </select>
  </form>
</div>
<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?php echo $h($_GET['ok']); ?></div><?php endif; ?>
<?php if (!empty($_GET['error_msg'])): ?><div class="alert alert-danger"><?php echo $h($_GET['error_msg']); ?></div><?php endif; ?>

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
</style>
<div class="pe-wrap d-flex justify-content-end gap-2 mb-2">
  <button type="button" class="btn btn-sm btn-outline-secondary" onclick="collapseAll(true)"><i class="bi bi-chevron-bar-contract"></i> Ciutkan Semua</button>
  <button type="button" class="btn btn-sm btn-outline-secondary" onclick="collapseAll(false)"><i class="bi bi-chevron-bar-expand"></i> Buka Semua</button>
</div>
<div id="pe-sections" class="pe-wrap"></div>
<form method="post" action="index.php?route=plan&action=save_template" id="pe-form" class="sticky-bottom bg-white border rounded p-2 d-flex flex-wrap gap-2 justify-content-end mb-3 pe-wrap">
  <input type="hidden" name="jenis" value="<?php echo $h($jenis); ?>"><input type="hidden" name="sections" id="pe-json">
  <button type="button" class="btn btn-outline-secondary me-auto" onclick="newSection()">+ Bagian Baru</button>
  <button type="submit" name="reset" value="1" class="btn btn-outline-danger" onclick="return confirm('Kembalikan isian <?php echo $h($jenis); ?> ke bawaan?')">Kembalikan Bawaan</button>
  <button type="submit" class="btn btn-primary" onclick="return prepareSave()">Simpan</button>
</form>

<script>
const TYPES = { text: 'Jawaban singkat', radio: 'Pilihan ganda', checkbox: 'Kotak centang', date: 'Tanggal' };
const box = document.getElementById('pe-sections');
const mk = html => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstChild; };
function move(el, dir) { const s = dir < 0 ? el.previousElementSibling : el.nextElementSibling; if (s) dir < 0 ? s.before(el) : s.after(el); }
function addOpt(list, v) {
  const o = mk('<div class="pe-o input-group input-group-sm mb-1"><span class="input-group-text">○</span><input class="form-control"><button type="button" class="btn btn-outline-danger">×</button></div>');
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
  s.querySelector('.pe-toggle').onclick = () => setCollapsed(s, !s.classList.contains('pe-collapsed'));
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
function collapseAll(on) { box.querySelectorAll('.pe-s').forEach(s => setCollapsed(s, on)); }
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