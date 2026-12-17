<style>
  /* Menyembunyikan tampilan scrollbar tapi halaman tetap bisa di-scroll & tidak bergeser */
  html, body {
    overflow-y: auto;
    scrollbar-width: none; /* Firefox */
    -ms-overflow-style: none; /* IE & Edge lama */
  }
  html::-webkit-scrollbar,
  body::-webkit-scrollbar {
    display: none; /* Chrome, Safari, Opera, Edge baru */
  }

  /* Transisi & efek interaktif kartu folder */
  .folder-box {
    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.22s ease,
                border-color 0.22s ease,
                background-color 0.22s ease;
  }
  .folder-box:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(10, 37, 64, 0.08);
    border-color: #cbd5e1 !important;
  }
  .folder-box:active {
    transform: scale(0.985);
  }
  .folder-box.border-dark {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(10, 37, 64, 0.14);
    border-color: #0a2540 !important;
  }

  /* Animasi muncul halus untuk tombol Perencanaan / Pelaporan & pesan */
  @keyframes actSlideIn {
    from {
      opacity: 0;
      transform: translateY(-8px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }
  .act-anim {
    animation: actSlideIn 0.26s cubic-bezier(0.22, 1, 0.36, 1) forwards;
  }
  .act-anim .btn-zoom:nth-child(2) {
    opacity: 0;
    animation: actSlideIn 0.26s cubic-bezier(0.22, 1, 0.36, 1) 0.06s forwards;
  }

  .btn-zoom {
    transition: transform 0.2s ease !important;
  }
  .btn-zoom:hover,
  .btn-zoom:active,
  .btn-zoom:focus {
    transform: scale(1.03) !important;
    box-shadow: none !important;
  }
</style>

<?php $h = function ($v) { return htmlspecialchars((string)$v); }; $y = (int)date('Y'); ?>
<?php if (!empty($_GET['error_msg'])): ?><div class="alert alert-danger"><?php echo $h($_GET['error_msg']); ?></div><?php endif; ?>
<div class="card shadow-sm mb-3"><div class="card-body">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h5 class="fw-bold mb-0">Pilih Folder Dataset</h5><small class="text-muted">Pilih tahun, lalu pilih folder dataset tujuan Anda.</small></div>
    <a class="btn btn-outline-dark" href="index.php?route=input&action=mine">Data Terkirim</a>
  </div>
  <div class="row g-2 mb-3">
    <div class="col-md-6">
      <div class="position-relative">
        <input id="f-q" class="form-control" placeholder="Cari nama data..." style="padding-right:2.5rem">
        <i class="bi bi-search position-absolute top-50 translate-middle-y" style="right:14px;opacity:.7;pointer-events:none"></i>
      </div>
    </div>
    <div class="col-md-3"><select id="f-jenis" class="form-select"><option value="">Semua Jenis Data</option>
      <?php foreach ($jenisList as $j): ?><option><?php echo $h($j); ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><select id="f-tahun" class="form-select border-warning fw-semibold"><option value="">Pilih Tahun *</option>
      <?php for ($t = $y - 2; $t <= $y + 4; $t++): ?><option><?php echo $t; ?></option><?php endfor; ?></select></div>
  </div>
  <div class="row g-3" id="cards">
    <?php foreach ($folders as $f): ?>
      <div class="col-md-6 col-lg-4 fcard" data-name="<?php echo $h(strtolower($f['name'])); ?>" data-jenis="<?php echo $h($f['jenis']); ?>">
        <div class="border border-2 rounded-3 p-3 h-100 folder-box" role="button" onclick="pick(this, <?php echo (int)$f['id']; ?>, <?php echo $h(json_encode([$f['name'], $f['category']])); ?>)">
          <span class="badge bg-light text-dark border"><?php echo $h($f['jenis'] . ' • ' . $f['category']); ?></span>
          <div class="fw-bold mt-2"><?php echo $h($f['name']); ?></div>
          <small class="text-muted">Kolom: <?php echo $h(implode(', ', $f['cols'])); ?></small>
          <div class="act mt-3"></div>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$folders): ?><p class="text-muted">Belum ada folder dataset untuk divisi Anda.</p><?php endif; ?>
  </div>
</div></div>
<script>
const $ = id => document.getElementById(id);
function filt() {
  const q = $('f-q').value.toLowerCase(), j = $('f-jenis').value;
  document.querySelectorAll('.fcard').forEach(c => c.style.display = c.dataset.name.includes(q) && (!j || c.dataset.jenis === j) ? '' : 'none');
}
['f-q', 'f-jenis'].forEach(id => $(id).oninput = filt);
let cur = null;
function pick(el, id, [name, cat], force = false) {
  if (cur === el && !force) {
    el.classList.remove('border-dark');
    el.querySelector('.act').innerHTML = '';
    cur = null;
    return;
  }
  if (cur) { cur.classList.remove('border-dark'); cur.querySelector('.act').innerHTML = ''; }
  cur = el; el.classList.add('border-dark');
  const t = $('f-tahun').value, act = el.querySelector('.act');
  if (!t) { act.innerHTML = '<div class="act-anim"><small class="text-danger fw-semibold">Pilih tahun dulu di kolom Tahun di atas.</small></div>'; $('f-tahun').focus(); return; }
  const e = encodeURIComponent;
  act.innerHTML = `<div class="d-grid gap-2 act-anim">
    <a class="btn btn-sm btn-primary text-white fw-semibold btn-zoom" href="index.php?route=plan&title=${e(name)}&category=${e(cat)}&tahun=${t}" onclick="event.stopPropagation()">Perencanaan</a>
    <a class="btn btn-sm btn-outline-primary fw-semibold btn-zoom" href="index.php?route=input&action=report&folder=${id}&tahun=${t}" onclick="event.stopPropagation()">Pelaporan Data</a>
  </div>`;
  act.querySelectorAll('.btn-zoom').forEach(b => {
    const s = getComputedStyle(b);
    b.style.setProperty('background-color', s.backgroundColor, 'important');
    b.style.setProperty('border-color', s.borderColor, 'important');
    b.style.setProperty('color', s.color, 'important');
  });
}
$('f-tahun').onchange = () => {
  if (!cur) return;
  const fn = cur.getAttribute('onclick').replace(/\)$/, ', true)');
  new Function('el', fn).call(cur, cur);
};
</script>