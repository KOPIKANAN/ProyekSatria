<div class="row justify-content-center g-0">
  <div class="col-lg-6">
    <div class="alert alert-warning d-flex align-items-center gap-2">
      <i class="bi bi-exclamation-triangle fs-5"></i>
      <div>Belum ada user terdaftar. Buat Super Admin pertama untuk mulai menggunakan sistem.</div>
    </div>
    <div class="card border-0" style="border-top:4px solid var(--brand-accent);">
      <div class="card-body p-4 p-lg-5">
        <h5 class="card-title mb-1">Setup Super Admin</h5>
        <p class="text-muted small mb-4">Akun ini akan memiliki akses penuh ke seluruh fitur sistem.</p>
        <form method="post" action="index.php?route=setup">
          <div class="mb-3">
            <label class="form-label">Nama</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" name="name" class="form-control" required>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-envelope"></i></span>
              <input type="email" name="email" class="form-control" required>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label">Password</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input type="password" name="password" class="form-control" required>
            </div>
          </div>
          <button class="btn btn-primary w-100" type="submit"><i class="bi bi-person-plus me-1"></i>Buat Super Admin</button>
        </form>
      </div>
    </div>
  </div>
</div>
