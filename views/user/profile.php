<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item active">Profil Saya</span>
  </nav>
  <div class="page-title">Profil Saya</div>
  <div class="page-subtitle">Kelola informasi akun dan password Anda.</div>
</div>

<div class="card mb-4">
  <div class="card-body p-4">
    <h6 class="fw-semibold mb-3"><i class="bi bi-person-circle me-1"></i>Informasi Akun</h6>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Nama</label>
        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" disabled>
      </div>
      <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
      </div>
      <div class="col-md-6">
        <label class="form-label">Role</label>
        <input type="text" class="form-control" value="<?php echo htmlspecialchars(ucfirst($user['role'])); ?>" disabled>
      </div>
    </div>
    <div class="form-text mt-2">Catatan: Nama, email, role, dan <strong>password</strong> hanya dapat diubah oleh admin lewat menu Manajemen User.</div>
    <?php if (strtolower(trim($user['role'])) === 'super_admin'): ?>
    <a href="index.php?route=users&action=edit&id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary mt-2"><i class="bi bi-pencil me-1"></i>Ubah Nama/Email Akun Ini (lewat Manajemen User)</a>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-body p-4">
    <h6 class="fw-semibold mb-1"><i class="bi bi-shield-lock me-1"></i>Password</h6>
    <div class="alert alert-info mb-0">
      <i class="bi bi-info-circle me-1"></i>
      Untuk alasan keamanan, password tidak dapat dilihat atau diubah sendiri dari halaman ini.
      Jika Anda lupa password atau ingin menggantinya, silakan hubungi <strong>Admin</strong> secara langsung.
    </div>
  </div>
</div>