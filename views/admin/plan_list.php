<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<div class="page-header mb-3">
  <div class="page-title">Verifikasi Perencanaan</div>
  <div class="page-subtitle">Periksa, setujui, atau minta revisi perencanaan dataset dari produsen.</div>
</div>
<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?php echo $h($_GET['ok']); ?></div><?php endif; ?>
<div class="btn-group mb-3">
  <?php foreach (['waiting_for_verification' => 'Menunggu', 'waiting_for_revision' => 'Perlu Revisi', 'approved' => 'Disetujui', '' => 'Semua'] as $k => $l): ?>
    <a class="btn btn-sm <?php echo $status === $k ? 'btn-primary' : 'btn-outline-primary'; ?>" href="index.php?route=plan&action=list&status=<?php echo $k; ?>"><?php echo $l; ?></a>
  <?php endforeach; ?>
</div>
<div class="table-responsive card">
  <table class="table table-hover mb-0">
    <thead><tr><th>Dataset</th><th>Lingkup</th><th>Tahun</th><th>Pengirim</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($plans as $p): ?>
        <tr>
          <td><?php echo $h($p['dataset_title']); ?></td><td><?php echo $h($p['category']); ?></td><td><?php echo (int)$p['tahun']; ?></td>
          <td><?php echo $h($p['user_name'] ?? '-'); ?></td><td><?php echo Plan::statusLabel($p['status']); ?></td>
          <td><a class="btn btn-sm btn-outline-dark" href="index.php?route=plan&action=show&id=<?php echo (int)$p['id']; ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$plans): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada perencanaan.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
