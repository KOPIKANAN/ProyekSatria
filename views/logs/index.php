<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
    <span class="breadcrumb-item active">Log Aktivitas</span>
  </nav>
  <div class="page-title">Log Aktivitas</div>
  <div class="page-subtitle">Riwayat aktivitas pengguna pada sistem.</div>
</div>
<div class="table-responsive">
  <table class="table table-striped table-hover mb-0">
    <thead><tr><th>ID</th><th>User</th><th>Aksi</th><th>Detail</th><th>Waktu</th></tr></thead>
    <tbody>
      <?php foreach ($logs as $l): ?>
      <tr>
        <td class="text-muted">#<?php echo $l['id']; ?></td>
        <td class="fw-semibold"><?php echo htmlspecialchars($l['user_name'] ?? '-'); ?></td>
        <td>
          <?php
          $action = $l['action'] ?? '';
          $actionBadgeClass = 'text-bg-secondary';
          if ($action === 'login') {
              $actionBadgeClass = 'text-bg-success';
          } elseif ($action === 'logout') {
              $actionBadgeClass = 'text-bg-danger';
          }
          ?>
          <span class="badge <?php echo $actionBadgeClass; ?>"><?php echo htmlspecialchars($action); ?></span>
        </td>
        <td><?php echo nl2br(htmlspecialchars($l['details'])); ?></td>
        <td class="text-muted small"><?php echo htmlspecialchars($l['created_at']); ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (empty($logs)): ?>
  <div class="alert alert-info m-3">Belum ada aktivitas.</div>
  <?php endif; ?>
</div>
