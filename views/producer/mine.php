<?php
$h = function ($v) { return htmlspecialchars((string)$v); };
$st = [
  'waiting_for_verification' => ['Menunggu Verifikator', 'st-wait'], 'pending' => ['Menunggu Verifikator', 'st-wait'],
  'waiting_for_revision' => ['Perlu Revisi', 'st-rev'], 'approved' => ['Terverifikasi', 'st-ok'], 'published' => ['Terverifikasi', 'st-ok'],
  'archived' => ['Diarsipkan', 'st-old'],
];
?>
<style>
  .mine-head{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 24px;display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:center;margin-bottom:16px}
  .mine-head h5{font-weight:700;margin:0 0 2px}
  .btn-navy{background:#10253f!important;color:#fff!important;border:1px solid #10253f!important;border-radius:10px;font-weight:600;padding:8px 16px;white-space:nowrap}
  .btn-navy:hover{background:#1a385c!important}

  /* Tab dengan animasi slide indikator navy */
  .mine-tabs{position:relative;display:inline-flex;background:#fff;border:1px solid #10253f;border-radius:10px;overflow:hidden;padding:0;margin-bottom:16px}
  .mine-tabs .tab-slider{position:absolute;top:0;bottom:0;left:0;background:#10253f;transition:transform .28s cubic-bezier(.4,0,.2,1),width .28s cubic-bezier(.4,0,.2,1);z-index:0}
  .mine-tabs .tab-btn{position:relative;z-index:1;background:transparent;color:#10253f;border:0;border-right:1px solid #10253f;font-weight:600;font-size:.875rem;padding:8px 18px;cursor:pointer;white-space:nowrap;transition:color .2s ease}
  .mine-tabs .tab-btn:last-of-type{border-right:0}
  .mine-tabs .tab-btn:hover:not(.active){background:rgba(16,37,63,.06)}
  .mine-tabs .tab-btn.active{color:#fff}

  .mine-filter .form-select{min-width:180px;padding-right:2.5rem;border-radius:10px}
  .yr-dd{position:relative}
  .yr-btn{min-width:180px;border-radius:10px;background:#fff;border:1px solid #ced4da;padding:.375rem .75rem;display:inline-flex;align-items:center;justify-content:space-between;gap:8px;font-size:1rem;color:#212529;cursor:pointer}
  .yr-btn:hover,.yr-btn:focus{border-color:#10253f;outline:0;box-shadow:0 0 0 .2rem rgba(16,37,63,.12)}
  .yr-btn .yr-label{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px}
  .yr-menu{display:none;position:absolute;top:calc(100% + 6px);left:0;min-width:210px;background:#fff;border:1px solid #cbd5e1;border-radius:12px;box-shadow:0 10px 25px rgba(15,23,42,.12);padding:8px;z-index:1050}
  .yr-menu.show{display:block}
  .yr-list{max-height:240px;overflow-y:auto;display:grid;grid-template-columns:1fr 1fr;gap:4px;margin-bottom:8px}
  .yr-item{display:flex;align-items:center;gap:6px;padding:6px 8px;border-radius:8px;font-size:.875rem;cursor:pointer;margin:0;user-select:none}
  .yr-item:hover{background:#f1f5f9}
  .yr-item input{cursor:pointer;accent-color:#10253f}
  .yr-actions{display:flex;justify-content:space-between;gap:6px;border-top:1px solid #e2e8f0;padding-top:8px}
  .mine-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow-x:auto}

  /* Kunci lebar & spasi kolom agar seragam di semua tab */
  .mine-table{margin:0;width:100%;min-width:860px;table-layout:fixed;border-collapse:collapse}
  .mine-table th{font-size:.72rem;letter-spacing:.04em;color:#64748b;background:#f8fafc;padding:12px 16px;white-space:nowrap;border-bottom:1px solid #e2e8f0;vertical-align:middle}
  .th-sort-btn{display:inline-flex;align-items:center;gap:6px;background:transparent;border:0;padding:0;font:inherit;letter-spacing:inherit;color:inherit;cursor:pointer;text-transform:inherit}
  .th-sort-btn:hover{color:#10253f}
  .th-sort-btn i{font-size:.82rem;color:#10253f}
  .mine-table td{padding:14px 16px;vertical-align:middle;border-bottom:1px solid #f1f5f9;overflow:hidden}
  .mine-table tr:last-child td{border-bottom:0}
  .mine-table tbody tr:hover{background:#f8fafc}

  /* Animasi slide konten tabel */
  @keyframes mineSlideFromRight{
    from{opacity:.25;transform:translateX(26px)}
    to{opacity:1;transform:translateX(0)}
  }
  @keyframes mineSlideFromLeft{
    from{opacity:.25;transform:translateX(-26px)}
    to{opacity:1;transform:translateX(0)}
  }
  .mine-table tbody.slide-right{animation:mineSlideFromRight .28s cubic-bezier(.25,.8,.25,1)}
  .mine-table tbody.slide-left{animation:mineSlideFromLeft .28s cubic-bezier(.25,.8,.25,1)}

  .m-folder{font-size:.75rem;color:#94a3b8;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .m-title{font-weight:700;color:#0f172a;margin:2px 0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .m-desc{font-size:.8rem;line-height:1.5;color:#64748b;text-align:left;word-spacing:normal;overflow-wrap:anywhere;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin:0}
  .m-date{font-size:.72rem;color:#94a3b8;margin-top:4px}
  .pill{display:inline-block;font-size:.72rem;font-weight:600;padding:4px 10px;border-radius:999px;border:1px solid;white-space:nowrap}
  .k-plan{color:#0369a1;background:#f0f9ff;border-color:#bae6fd}.k-rep{color:#7e22ce;background:#faf5ff;border-color:#e9d5ff}
  .st-wait{color:#b45309;background:#fffbeb;border-color:#fde68a}.st-rev{color:#b91c1c;background:#fef2f2;border-color:#fecaca}.st-ok{color:#047857;background:#ecfdf5;border-color:#a7f3d0}
  .st-old{color:#475569;background:#f1f5f9;border-color:#cbd5e1}
</style>

<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?php echo $h($_GET['ok']); ?></div><?php endif; ?>
<div class="mine-head">
  <div><h5>Data Terkirim</h5><small class="text-muted">Update data yang sudah dikirim. Data yang sudah <b>Terverifikasi</b> atau <b>Diarsipkan</b> terkunci.</small></div>
  <a class="btn btn-navy" href="index.php?route=input"><i class="bi bi-plus-lg me-1"></i>Input Dataset Baru</a>
</div>

<div class="mine-tabs" role="tablist" aria-label="Filter kegiatan">
  <span class="tab-slider" id="m-tab-slider" aria-hidden="true"></span>
  <button type="button" class="tab-btn active" data-kind="" data-tab-idx="0">Semua</button>
  <button type="button" class="tab-btn" data-kind="report" data-tab-idx="1">Pelaporan Data</button>
  <button type="button" class="tab-btn" data-kind="plan" data-tab-idx="2">Perencanaan</button>
</div>

<div class="mine-filter d-flex flex-wrap gap-2 mb-3">
  <div class="yr-dd" id="m-tahun-wrap">
    <button type="button" class="yr-btn" id="m-tahun-btn" aria-expanded="false">
      <span class="yr-label" id="m-tahun-label">Semua Tahun</span>
      <i class="bi bi-chevron-down small text-muted"></i>
    </button>
    <div class="yr-menu" id="m-tahun-menu">
      <div class="yr-list">
        <?php
          $availableYears = [];
          foreach ($items as $it) {
            $th = (int)($it['tahun'] ?? 0);
            if ($th > 0) $availableYears[$th] = $th;
          }
          // Jika belum ada data sama sekali, tampilkan tahun berjalan
          if (empty($availableYears)) {
            $cur = (int)date('Y');
            $availableYears[$cur] = $cur;
          }
          krsort($availableYears); // Urutkan dari tahun terbaru
          foreach ($availableYears as $t):
        ?>
          <label class="yr-item">
            <input type="checkbox" class="m-tahun-cb" value="<?php echo $t; ?>">
            <span><?php echo $t; ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <div class="yr-actions">
        <button type="button" class="btn btn-sm btn-outline-secondary px-2 text-nowrap" id="m-tahun-reset">Semua Tahun</button>
        <button type="button" class="btn btn-sm btn-navy py-1 px-3 text-nowrap" id="m-tahun-close">Tutup</button>
      </div>
    </div>
  </div>
  <select id="m-jenis" class="form-select w-auto"><option value="">Semua Jenis Data</option><?php foreach ($jenisList as $j): ?><option><?php echo $h($j); ?></option><?php endforeach; ?></select>
  <select id="m-status" class="form-select w-auto">
    <option value="">Semua Status</option>
    <option value="st-wait">Menunggu Verifikator</option>
    <option value="st-rev">Perlu Revisi</option>
    <option value="st-ok">Terverifikasi</option>
    <option value="st-old">Diarsipkan</option>
  </select>
  <select id="m-time-sort" class="form-select w-auto">
    <option value="newest" selected>Terbaru</option>
    <option value="oldest">Terlama</option>
  </select>
  
</div>

<div class="mine-card">
  <table class="table mine-table">
    <colgroup>
      <col style="width:35%;">
      <col style="width:13%;">
      <col style="width:8%;">
      <col style="width:8%;">
      <col style="width:16%;">
      <col style="width:20%;">
    </colgroup>
    <thead>
      <tr>
        <th class="text-start">FOLDER &amp; JUDUL FILE</th>
        <th class="text-center">KEGIATAN</th>
        <th class="text-center">
          <button type="button" id="m-sort-btn" class="th-sort-btn" title="Urutkan berdasarkan tahun">
            <span>TAHUN</span>
            <i id="m-sort-icon" class="bi bi-arrow-down-up text-muted"></i>
          </button>
        </th>
        <th class="text-center">ISI</th>
        <th class="text-center">
          <button type="button" id="m-status-sort-btn" class="th-sort-btn" title="Urutkan berdasarkan status">
            <span>STATUS</span>
            <i id="m-status-sort-icon" class="bi bi-arrow-down-up text-muted"></i>
          </button>
        </th>
        <th class="text-end">AKSI</th>
      </tr>
    </thead>
    <tbody id="m-tbody">
    <?php foreach ($items as $idx => $it):
      $s = $st[$it['status']] ?? [$it['status'], 'st-wait'];
      $lock = in_array($s[1], ['st-ok', 'st-old'], true);
      $rawDate = $it['created_at'] ?? $it['updated_at'] ?? $it['tanggal'] ?? $it['uploaded_at'] ?? '';
      $ts = $rawDate ? (int)strtotime((string)$rawDate) : 0;
    ?>
      <tr class="mrow" data-idx="<?php echo $idx; ?>" data-kind="<?php echo $h($it['kind']); ?>" data-tahun="<?php echo $it['tahun']; ?>" data-jenis="<?php echo $h($it['f']['jenis']); ?>" data-status="<?php echo $h($s[1]); ?>" data-ts="<?php echo $ts; ?>">
        <td class="text-start">
          <div class="m-folder"><?php echo $h($it['f']['jenis'] . ' • ' . $it['f']['name']); ?></div>
          <div class="m-title" title="<?php echo $h($it['title']); ?>"><?php echo $h($it['title']); ?></div>
          <?php if ($it['desc']): ?><p class="m-desc" title="<?php echo $h($it['desc']); ?>"><?php echo $h($it['desc']); ?></p><?php endif; ?>
          <?php if ($ts > 0): ?><div class="m-date"><i class="bi bi-clock me-1"></i><?php echo date('d M Y, H:i', $ts); ?></div><?php endif; ?>
        </td>
        <td class="text-center"><span class="pill <?php echo $it['kind'] === 'plan' ? 'k-plan' : 'k-rep'; ?>"><?php echo $it['kind'] === 'plan' ? 'Perencanaan' : 'Pelaporan Data'; ?></span></td>
        <td class="text-center fw-semibold text-nowrap"><?php echo $it['tahun']; ?></td>
        <td class="text-center text-nowrap"><?php echo $h($it['isi']); ?></td>
        <td class="text-center"><span class="pill <?php echo $s[1]; ?>"><?php echo $h($s[0]); ?></span></td>
        <td class="text-end text-nowrap">
          <?php if ($s[1] === 'st-old'): ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($it['url']); ?>">Detail</a>
          <?php elseif ($lock): ?>
            <small class="text-muted fst-italic">Terkunci (Sudah Final)</small>
          <?php else:
            $itemId = (int)($it['id'] ?? 0);
            if ($itemId <= 0 && !empty($it['url']) && preg_match('/[?&]id=(\d+)/', $it['url'], $mId)) {
              $itemId = (int)$mId[1];
            }
          ?>
            <div class="d-inline-flex gap-1 justify-content-end align-items-center">
              <a class="btn btn-navy btn-sm" href="<?php echo $h($it['url']); ?>"><i class="bi bi-pencil-square me-1"></i>Edit Data</a>
              <?php if ($itemId > 0): ?>
                <form method="post" action="index.php?route=input&amp;action=delete_year" class="d-inline m-0"
                  onsubmit="return confirm('Yakin ingin menghapus data tahun <?php echo $h($it['tahun']); ?> untuk &quot;<?php echo $h(addslashes($it['title'])); ?>&quot;? Data yang dihapus tidak bisa dikembalikan.');">
                  <input type="hidden" name="id" value="<?php echo $itemId; ?>">
                  <input type="hidden" name="kind" value="<?php echo $h($it['kind']); ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Data Tahun Ini">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?>
      <tr><td colspan="6" class="text-center text-muted py-5">Belum ada data terkirim.</td></tr>
    <?php else: ?>
      <tr id="m-empty-filter" style="display:none;"><td colspan="6" class="text-center text-muted py-5">Tidak ada data yang cocok dengan filter.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
let activeKind = '';
let activeTabIdx = 0;

const tabBtns = Array.from(document.querySelectorAll('.mine-tabs .tab-btn'));
const tabSlider = document.getElementById('m-tab-slider');
const tbodyEl = document.getElementById('m-tbody');

const moveSlider = (btn) => {
  if (!tabSlider || !btn) return;
  tabSlider.style.width = btn.offsetWidth + 'px';
  tabSlider.style.transform = 'translateX(' + btn.offsetLeft + 'px)';
};

const playSlide = (dir) => {
  if (!tbodyEl) return;
  tbodyEl.classList.remove('slide-right', 'slide-left');
  void tbodyEl.offsetWidth;
  tbodyEl.classList.add(dir === 'left' ? 'slide-left' : 'slide-right');
};

let activeSort = 'newest';
let activeSortField = 'ts';
let activeStatusSort = 'asc';
const sortBtn = document.getElementById('m-sort-btn');
const sortIcon = document.getElementById('m-sort-icon');
const statusSortBtn = document.getElementById('m-status-sort-btn');
const statusSortIcon = document.getElementById('m-status-sort-icon');
const timeSortSelect = document.getElementById('m-time-sort');
const statusOrder = { 'st-ok': 1, 'st-wait': 2, 'st-rev': 3, 'st-old': 4 };

const yrWrap = document.getElementById('m-tahun-wrap');
const yrBtn = document.getElementById('m-tahun-btn');
const yrMenu = document.getElementById('m-tahun-menu');
const yrLabel = document.getElementById('m-tahun-label');
const getSelectedYears = () => Array.from(document.querySelectorAll('.m-tahun-cb:checked')).map(cb => cb.value);

const updateYearLabel = (years) => {
  if (!yrLabel) return;
  if (!years.length) yrLabel.textContent = 'Semua Tahun';
  else if (years.length <= 2) yrLabel.textContent = years.join(', ');
  else yrLabel.textContent = years.length + ' Tahun dipilih';
};

const mf = () => {
  const selectedYears = getSelectedYears();
  updateYearLabel(selectedYears);
  const j = document.getElementById('m-jenis').value;
  const stVal = document.getElementById('m-status').value;
  const s = activeSort;
  const rows = Array.from(tbodyEl.querySelectorAll('.mrow'));
  const emptyRow = document.getElementById('m-empty-filter');

  rows.sort((a, b) => {
    if (activeSortField === 'status') {
      const oA = statusOrder[a.dataset.status] || 99;
      const oB = statusOrder[b.dataset.status] || 99;
      if (oA !== oB) return activeStatusSort === 'asc' ? oA - oB : oB - oA;
    } else if (activeSortField === 'tahun') {
      const thA = parseInt(a.dataset.tahun, 10) || 0;
      const thB = parseInt(b.dataset.tahun, 10) || 0;
      if (thA !== thB) return s === 'newest' ? thB - thA : thA - thB;
    }
    const tsA = parseInt(a.dataset.ts, 10) || 0;
    const tsB = parseInt(b.dataset.ts, 10) || 0;
    if (tsA !== tsB) return s === 'newest' ? tsB - tsA : tsA - tsB;
    const iA = parseInt(a.dataset.idx, 10) || 0;
    const iB = parseInt(b.dataset.idx, 10) || 0;
    return s === 'newest' ? iA - iB : iB - iA;
  });

  let visible = 0;
  rows.forEach(r => {
    const okK = !activeKind || r.dataset.kind === activeKind;
    const okT = !selectedYears.length || selectedYears.includes(r.dataset.tahun);
    const okJ = !j || r.dataset.jenis === j;
    const okS = !stVal || r.dataset.status === stVal;
    const show = okK && okT && okJ && okS;
    r.style.display = show ? '' : 'none';
    if (show) visible++;
    tbodyEl.appendChild(r);
  });

  if (emptyRow) {
    emptyRow.style.display = visible === 0 ? '' : 'none';
    tbodyEl.appendChild(emptyRow);
  }
};

tabBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    const nextIdx = parseInt(btn.dataset.tabIdx, 10) || 0;
    if (nextIdx === activeTabIdx) return;
    const dir = nextIdx > activeTabIdx ? 'right' : 'left';
    activeTabIdx = nextIdx;

    tabBtns.forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    activeKind = btn.dataset.kind || '';

    moveSlider(btn);
    mf();
    playSlide(dir);
  });
});

if (yrBtn && yrMenu) {
  yrBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    const open = yrMenu.classList.toggle('show');
    yrBtn.setAttribute('aria-expanded', String(open));
  });
  yrMenu.addEventListener('click', (e) => e.stopPropagation());
  document.addEventListener('click', (e) => {
    if (yrWrap && !yrWrap.contains(e.target)) {
      yrMenu.classList.remove('show');
      yrBtn.setAttribute('aria-expanded', 'false');
    }
  });
}
document.querySelectorAll('.m-tahun-cb').forEach(cb => cb.addEventListener('change', mf));
const yrReset = document.getElementById('m-tahun-reset');
if (yrReset) {
  yrReset.addEventListener('click', () => {
    document.querySelectorAll('.m-tahun-cb').forEach(cb => { cb.checked = false; });
    mf();
  });
}
const yrClose = document.getElementById('m-tahun-close');
if (yrClose && yrMenu && yrBtn) {
  yrClose.addEventListener('click', () => {
    yrMenu.classList.remove('show');
    yrBtn.setAttribute('aria-expanded', 'false');
  });
}
document.getElementById('m-jenis').onchange = mf;
document.getElementById('m-status').onchange = mf;
if (timeSortSelect) {
  timeSortSelect.addEventListener('change', () => {
    activeSortField = 'ts';
    activeSort = timeSortSelect.value === 'oldest' ? 'oldest' : 'newest';
    if (sortIcon) sortIcon.className = 'bi bi-arrow-down-up text-muted';
    if (statusSortIcon) statusSortIcon.className = 'bi bi-arrow-down-up text-muted';
    mf();
  });
}

if (sortBtn) {
  sortBtn.addEventListener('click', () => {
    activeSortField = 'tahun';
    activeSort = activeSort === 'newest' ? 'oldest' : 'newest';
    if (sortIcon) {
      sortIcon.className = activeSort === 'newest' ? 'bi bi-arrow-down' : 'bi bi-arrow-up';
    }
    if (statusSortIcon) {
      statusSortIcon.className = 'bi bi-arrow-down-up text-muted';
    }
    sortBtn.title = activeSort === 'newest' ? 'Urutan: Terbaru (klik untuk Terlama)' : 'Urutan: Terlama (klik untuk Terbaru)';
    mf();
  });
}
if (statusSortBtn) {
  statusSortBtn.addEventListener('click', () => {
    if (activeSortField === 'status') {
      activeStatusSort = activeStatusSort === 'asc' ? 'desc' : 'asc';
    } else {
      activeSortField = 'status';
      activeStatusSort = 'asc';
    }
    if (statusSortIcon) {
      statusSortIcon.className = activeStatusSort === 'asc' ? 'bi bi-arrow-down' : 'bi bi-arrow-up';
    }
    if (sortIcon) {
      sortIcon.className = 'bi bi-arrow-down-up text-muted';
    }
    statusSortBtn.title = activeStatusSort === 'asc'
      ? 'Urutan: Terverifikasi → Menunggu → Revisi → Diarsipkan'
      : 'Urutan: Diarsipkan → Revisi → Menunggu → Terverifikasi';
    mf();
  });
}

window.addEventListener('resize', () => moveSlider(document.querySelector('.mine-tabs .tab-btn.active')));
requestAnimationFrame(() => moveSlider(document.querySelector('.mine-tabs .tab-btn.active')));
mf();
</script>