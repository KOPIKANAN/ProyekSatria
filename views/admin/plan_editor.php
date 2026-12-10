<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <div class="page-title">Atur Isian Perencanaan</div>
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

<div id="pe-sections" class="mx-auto" style="max-width:860px"></div>
<form method="post" action="index.php?route=plan&action=save_template" id="pe-form" class="sticky-bottom bg-white border rounded p-2 d-flex flex-wrap gap-2 justify-content-end mx-auto mb-3" style="max-width:860px">
  <input type="hidden" name="jenis" value="<?php echo $h($jenis); ?>"><input type="hidden" name="sections" id="pe-json">
  <button type="button" class="btn btn-outline-secondary me-auto" onclick="addSection('', [])">+ Bagian</button>
  <button type="submit" name="reset" value="1" class="btn btn-outline-danger" onclick="return confirm('Kembalikan isian <?php echo $h($jenis); ?> ke bawaan?')">Kembalikan Bawaan</button>
  <button type="submit" class="btn btn-primary" onclick="document.getElementById('pe-json').value = JSON.stringify(readAll())">Simpan</button>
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
    <select class="form-select w-auto">${Object.entries(TYPES).map(([k, v]) => `<option value="${k}">${v}</option>`).join('')}</select></div>
    <div class="pe-choice"><div class="pe-opts"></div><button type="button" class="btn btn-link btn-sm p-0 pe-add">+ Tambah opsi</button></div>
    <div class="text-end border-top pt-2 mt-2">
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
function addSection(title, qs) {
  const s = mk(`<div class="pe-s card mb-3"><div class="card-header d-flex gap-2"><input class="form-control fw-bold pe-title" placeholder="Judul bagian">
    <button type="button" class="btn btn-sm btn-light" data-a="up">↑</button><button type="button" class="btn btn-sm btn-light" data-a="down">↓</button>
    <button type="button" class="btn btn-sm btn-outline-danger" data-a="del">Hapus</button></div>
    <div class="card-body pe-qs"></div><div class="card-footer"><button type="button" class="btn btn-sm btn-outline-primary">+ Pertanyaan</button></div></div>`);
  const wrap = s.querySelector('.pe-qs');
  s.querySelector('.pe-title').value = title;
  qs.forEach(q => addQuestion(wrap, q));
  s.querySelector('.card-footer button').onclick = () => addQuestion(wrap, ['', 'text', '']);
  s.querySelectorAll('.card-header [data-a]').forEach(b => b.onclick = () => b.dataset.a === 'del' ? confirm('Hapus bagian ini?') && s.remove() : move(s, b.dataset.a === 'up' ? -1 : 1));
  box.appendChild(s);
}
const readQ = q => [q.querySelector('.pe-label').value.trim(), q.querySelector('select').value, [...q.querySelectorAll('.pe-o input')].map(i => i.value.trim()).filter(Boolean)];
const readAll = () => [...box.querySelectorAll('.pe-s')].map(s => [s.querySelector('.pe-title').value.trim(), [...s.querySelectorAll('.pe-q')].map(readQ).filter(q => q[0])]);
<?php echo json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>.forEach(([t, qs]) => addSection(t, qs));
</script>
