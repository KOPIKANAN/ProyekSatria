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
  .mine-tabs .btn{background:#fff;color:#10253f;border:1px solid #10253f;font-weight:600;font-size:.875rem;padding:8px 18px;box-shadow:none}
  .mine-tabs .btn:hover{background:#f1f5f9;color:#10253f}
  .mine-tabs .btn.active{background:#10253f;color:#fff;border-color:#10253f}
  .mine-filter .form-select{min-width:180px;padding-right:2.5rem;border-radius:10px}
  .mine-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden}
  .mine-table{margin:0}
  .mine-table th{font-size:.72rem;letter-spacing:.04em;color:#64748b;background:#f8fafc;padding:12px 16px;white-space:nowrap;border-bottom:1px solid #e2e8f0}
  .mine-table td{padding:14px 16px;vertical-align:middle;border-bottom:1px solid #f1f5f9}
  .mine-table tr:last-child td{border-bottom:0}
  .mine-table tbody tr:hover{background:#f8fafc}
  .m-folder{font-size:.75rem;color:#94a3b8;font-weight:600}
  .m-title{font-weight:700;color:#0f172a;margin:2px 0}
  .m-desc{font-size:.8rem;line-height:1.5;color:#64748b;text-align:left;word-spacing:normal;overflow-wrap:anywhere;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;max-width:520px;margin:0}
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

<div class="btn-group mine-tabs mb-3" role="group" aria-label="Filter kegiatan">
  <button type="button" class="btn active" data-kind="">Semua</button>
  <button type="button" class="btn" data-kind="report">Pelaporan Data</button>
  <button type="button" class="btn" data-kind="plan">Perencanaan</button>
</div>

<div class="mine-filter d-flex flex-wrap gap-2 mb-3">
  <select id="m-tahun" class="form-select w-auto"><option value="">Semua Tahun</option><?php for ($t = 2020; $t <= 2030; $t++): ?><option value="<?php echo $t; ?>"><?php echo $t; ?></option><?php endfor; ?></select>
  <select id="m-jenis" class="form-select w-auto"><option value="">Semua Jenis Data</option><?php foreach ($jenisList as $j): ?><option><?php echo $h($j); ?></option><?php endforeach; ?></select>
  <select id="m-sort" class="form-select w-auto">
    <option value="newest">Terbaru</option>
    <option value="oldest">Terlama</option>
  </select>
</div>
<div class="mine-card table-responsive">
  <table class="table mine-table">
    <thead><tr><th>FOLDER &amp; JUDUL FILE</th><th>KEGIATAN</th><th>TAHUN</th><th>ISI</th><th>STATUS</th><th class="text-end">AKSI</th></tr></thead>
    <tbody id="m-tbody">
    <?php foreach ($items as $idx => $it):
      $s = $st[$it['status']] ?? [$it['status'], 'st-wait'];
      $lock = in_array($s[1], ['st-ok', 'st-old'], true);
      $rawDate = $it['created_at'] ?? $it['updated_at'] ?? $it['tanggal'] ?? $it['uploaded_at'] ?? '';
      $ts = $rawDate ? (int)strtotime((string)$rawDate) : 0;
    ?>
      <tr class="mrow" data-idx="<?php echo $idx; ?>" data-kind="<?php echo $h($it['kind']); ?>" data-tahun="<?php echo $it['tahun']; ?>" data-jenis="<?php echo $h($it['f']['jenis']); ?>" data-ts="<?php echo $ts; ?>">
        <td>
          <div class="m-folder"><?php echo $h($it['f']['jenis'] . ' • ' . $it['f']['name']); ?></div>
          <div class="m-title"><?php echo $h($it['title']); ?></div>
          <?php if ($it['desc']): ?><p class="m-desc" title="<?php echo $h($it['desc']); ?>"><?php echo $h($it['desc']); ?></p><?php endif; ?>
          <?php if ($ts > 0): ?><div class="m-date"><i class="bi bi-clock me-1"></i><?php echo date('d M Y, H:i', $ts); ?></div><?php endif; ?>
        </td>
        <td><span class="pill <?php echo $it['kind'] === 'plan' ? 'k-plan' : 'k-rep'; ?>"><?php echo $it['kind'] === 'plan' ? 'Perencanaan' : 'Pelaporan Data'; ?></span></td>
        <td class="fw-semibold"><?php echo $it['tahun']; ?></td>
        <td class="text-nowrap"><?php echo $h($it['isi']); ?></td>
        <td><span class="pill <?php echo $s[1]; ?>"><?php echo $h($s[0]); ?></span></td>
        <td class="text-end">
          <?php if ($s[1] === 'st-old'): ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?php echo $h($it['url']); ?>">Detail</a>
          <?php elseif ($lock): ?>
            <small class="text-muted fst-italic text-nowrap">Terkunci (Sudah Final)</small>
          <?php else: ?>
            <a class="btn btn-navy btn-sm" href="<?php echo $h($it['url']); ?>"><i class="bi bi-pencil-square me-1"></i>Edit Data</a>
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
const mf = () => {
  const t = document.getElementById('m-tahun').value;
  const j = document.getElementById('m-jenis').value;
  const s = document.getElementById('m-sort').value;
  const tbody = document.getElementById('m-tbody');
  const rows = Array.from(tbody.querySelectorAll('.mrow'));
  const emptyRow = document.getElementById('m-empty-filter');

  rows.sort((a, b) => {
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
    const okT = !t || r.dataset.tahun === t;
    const okJ = !j || r.dataset.jenis === j;
    const show = okK && okT && okJ;
    r.style.display = show ? '' : 'none';
    if (show) visible++;
    tbody.appendChild(r);
  });

  if (emptyRow) {
    emptyRow.style.display = visible === 0 ? '' : 'none';
    tbody.appendChild(emptyRow);
  }
};

document.querySelectorAll('.mine-tabs .btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.mine-tabs .btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    activeKind = btn.dataset.kind || '';
    mf();
  });
});

document.getElementById('m-tahun').onchange = mf;
document.getElementById('m-jenis').onchange = mf;
document.getElementById('m-sort').onchange = mf;
</script>