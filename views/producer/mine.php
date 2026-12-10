<?php
$h = function ($v) { return htmlspecialchars((string)$v); };
$st = [
  'waiting_for_verification' => ['Menunggu Verifikator', 'st-wait'], 'pending' => ['Menunggu Verifikator', 'st-wait'],
  'waiting_for_revision' => ['Perlu Revisi', 'st-rev'], 'approved' => ['Terverifikasi', 'st-ok'], 'published' => ['Terverifikasi', 'st-ok'],
];
?>
<style>
  .mine-head{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 24px;display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:center;margin-bottom:16px}
  .mine-head h5{font-weight:700;margin:0 0 2px}
  .btn-navy{background:#10253f!important;color:#fff!important;border:1px solid #10253f!important;border-radius:10px;font-weight:600;padding:8px 16px;white-space:nowrap}
  .btn-navy:hover{background:#1a385c!important}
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
  .pill{display:inline-block;font-size:.72rem;font-weight:600;padding:4px 10px;border-radius:999px;border:1px solid;white-space:nowrap}
  .k-plan{color:#0369a1;background:#f0f9ff;border-color:#bae6fd}.k-rep{color:#7e22ce;background:#faf5ff;border-color:#e9d5ff}
  .st-wait{color:#b45309;background:#fffbeb;border-color:#fde68a}.st-rev{color:#b91c1c;background:#fef2f2;border-color:#fecaca}.st-ok{color:#047857;background:#ecfdf5;border-color:#a7f3d0}
</style>

<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?php echo $h($_GET['ok']); ?></div><?php endif; ?>
<div class="mine-head">
  <div><h5>Data Terkirim</h5><small class="text-muted">Update data yang sudah dikirim. Data yang sudah <b>Terverifikasi</b> terkunci.</small></div>
  <a class="btn btn-navy" href="index.php?route=input"><i class="bi bi-plus-lg me-1"></i>Input Dataset Baru</a>
</div>
<div class="mine-filter d-flex flex-wrap gap-2 mb-3">
  <select id="m-tahun" class="form-select w-auto"><option value="">Semua Tahun</option><?php $ty = array_unique(array_column($items, 'tahun')); rsort($ty); foreach ($ty as $t): ?><option><?php echo (int)$t; ?></option><?php endforeach; ?></select>
  <select id="m-jenis" class="form-select w-auto"><option value="">Semua Jenis Data</option><?php foreach ($jenisList as $j): ?><option><?php echo $h($j); ?></option><?php endforeach; ?></select>
</div>
<div class="mine-card table-responsive">
  <table class="table mine-table">
    <thead><tr><th>FOLDER &amp; JUDUL FILE</th><th>KEGIATAN</th><th>TAHUN</th><th>ISI</th><th>STATUS</th><th class="text-end">AKSI</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): $s = $st[$it['status']] ?? [$it['status'], 'st-wait']; $lock = $s[1] === 'st-ok'; ?>
      <tr class="mrow" data-tahun="<?php echo $it['tahun']; ?>" data-jenis="<?php echo $h($it['f']['jenis']); ?>">
        <td>
          <div class="m-folder"><?php echo $h($it['f']['jenis'] . ' • ' . $it['f']['name']); ?></div>
          <div class="m-title"><?php echo $h($it['title']); ?></div>
          <?php if ($it['desc']): ?><p class="m-desc" title="<?php echo $h($it['desc']); ?>"><?php echo $h($it['desc']); ?></p><?php endif; ?>
        </td>
        <td><span class="pill <?php echo $it['kind'] === 'plan' ? 'k-plan' : 'k-rep'; ?>"><?php echo $it['kind'] === 'plan' ? 'Perencanaan' : 'Pelaporan Data'; ?></span></td>
        <td class="fw-semibold"><?php echo $it['tahun']; ?></td>
        <td class="text-nowrap"><?php echo $h($it['isi']); ?></td>
        <td><span class="pill <?php echo $s[1]; ?>"><?php echo $h($s[0]); ?></span></td>
        <td class="text-end"><?php echo $lock ? '<small class="text-muted fst-italic text-nowrap">Terkunci (Sudah Final)</small>' : '<a class="btn btn-navy btn-sm" href="' . $h($it['url']) . '"><i class="bi bi-pencil-square me-1"></i>Edit Data</a>'; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="6" class="text-center text-muted py-5">Belum ada data terkirim.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<script>
const mf = () => { const t = document.getElementById('m-tahun').value, j = document.getElementById('m-jenis').value;
  document.querySelectorAll('.mrow').forEach(r => r.style.display = (!t || r.dataset.tahun === t) && (!j || r.dataset.jenis === j) ? '' : 'none'); };
document.getElementById('m-tahun').onchange = mf; document.getElementById('m-jenis').onchange = mf;
</script>