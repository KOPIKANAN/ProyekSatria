<?php $h = function ($v) { return htmlspecialchars((string)$v); }; ?>
<div class="page-header mb-3">
  <div class="page-title">Verifikasi Perencanaan</div>
  <div class="page-subtitle">Pilih perencanaan lalu tekan Lihat untuk meninjau dan mengubah status.</div>
</div>
<?php if (!empty($_GET['ok'])): ?><div class="alert alert-success"><?php echo $h($_GET['ok']); ?></div><?php endif; ?>
<div class="btn-group mb-3">
  <?php foreach (['waiting_for_verification' => 'Menunggu', 'waiting_for_revision' => 'Perlu Revisi', 'approved' => 'Disetujui', '' => 'Semua'] as $k => $l): ?>
    <a class="btn btn-sm <?php echo $status === $k ? 'btn-primary' : 'btn-outline-primary'; ?>" href="index.php?route=plan&action=list&status=<?php echo $k; ?>"><?php echo $l; ?></a>
  <?php endforeach; ?>
</div>
<div class="table-responsive card">
  <table class="table table-hover mb-0">
    <thead><tr><th>Dataset</th><th>Lingkup</th><th>Tahun</th><th>Pengirim</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php foreach ($plans as $p): ?>
        <?php $badge = SiklusDataset::badge($p); ?>
        <tr>
          <td><?php echo $h($p['dataset_title']); ?></td><td><?php echo $h($p['category']); ?></td><td><?php echo (int)$p['tahun']; ?></td>
          <td><?php echo $h($p['user_name'] ?? '-'); ?></td>
          <td><span class="badge <?php echo $badge['class']; ?>"><?php echo $h($badge['label']); ?></span></td>
          <td class="text-nowrap"><?php echo $h($p['created_at'] ?? ''); ?></td>
          <td><a class="btn btn-sm btn-outline-dark" href="index.php?route=plan&action=show&id=<?php echo (int)$p['id']; ?>"><i class="bi bi-eye me-1"></i>Lihat</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$plans): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada perencanaan.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>