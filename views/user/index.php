<div class="page-header mb-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div>
    <nav class="breadcrumb" aria-label="breadcrumb">
      <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
      <span class="breadcrumb-item active">Manajemen User</span>
    </nav>
    <div class="page-title">Manajemen User</div>
    <div class="page-subtitle">Kelola akun pengguna dan hak akses pada sistem.</div>
  </div>
  <a class="btn btn-primary" href="index.php?route=users&action=create"><i class="bi bi-person-plus me-1"></i>Tambah User</a>
</div>
<div class="table-responsive">
  <table class="table table-striped table-hover align-middle mb-0">
    <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Divisi</th><th class="text-end">Aksi</th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
      <?php
        $roleKey = strtolower(trim($u['role']));
        $roleBadgeClass = [
          'super_admin' => 'text-bg-dark',
          'produsen_data' => 'text-bg-primary',
          'produsen' => 'text-bg-primary',
          'verifikator' => 'text-bg-warning',
          'pimpinan' => 'text-bg-success',
        ][$roleKey] ?? 'text-bg-secondary';
      ?>
      <tr>
        <td class="fw-semibold"><?php echo htmlspecialchars($u['name']); ?></td>
        <td><?php echo htmlspecialchars($u['email']); ?></td>
        <td><span class="badge <?php echo $roleBadgeClass; ?>"><?php echo htmlspecialchars($u['role']); ?></span></td>
        <td><?php echo !empty($u['divisi']) ? htmlspecialchars(ucfirst($u['divisi'])) : '<span class="text-muted">-</span>'; ?></td>
        <td class="text-end">
          <div class="d-inline-flex gap-2">
            <a class="btn btn-sm btn-outline-primary" href="index.php?route=users&action=edit&id=<?php echo $u['id']; ?>" title="Edit detail user &amp; reset password"><i class="bi bi-pencil me-1"></i>Edit</a>
            <form method="post" action="index.php?route=users&action=delete" class="d-inline">
              <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
              <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Hapus</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (empty($users)): ?>
  <div class="alert alert-info m-3">Belum ada user.</div>
  <?php endif; ?>
</div>