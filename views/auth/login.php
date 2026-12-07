<div class="row justify-content-center g-0">
  <div class="col-lg-10">
    <div class="card shadow-sm border-0 overflow-hidden">
      <div class="row g-0">
        <div class="col-md-5 d-none d-md-flex auth-brand-panel">
          <div>
            <?php
              $logoPath = 'assets/img/logo.png';
              $hasLogo = file_exists(__DIR__ . '/../../' . $logoPath);
            ?>
            <?php if ($hasLogo): ?>
              <img src="<?php echo $logoPath; ?>" alt="<?php echo APP_NAME; ?>" class="mb-4" style="height:44px;width:auto;object-fit:contain;filter:drop-shadow(0 2px 4px rgba(0,0,0,.2));">
            <?php endif; ?>
            <h4 class="fw-bold mb-3" style="color:var(--brand-accent, #ff6f1e);font-size:1.2rem;letter-spacing:-.01em;"><?php echo APP_NAME; ?></h4>
            <p class="mb-4" style="color:rgba(255,255,255,.8);font-size:.92rem;line-height:1.7;max-width:320px;">
              Platform terpadu untuk mengelola, memverifikasi, dan menyajikan data riset dan inovasi daerah secara transparan dan akuntabel.
            </p>
            <div class="d-flex gap-4 mt-auto align-items-center">
              <div style="text-align:center;">
                <div class="fw-bold" style="font-size:1.25rem;color:#fff;line-height:1.15;letter-spacing:-.02em;">DATA</div>
                <div style="font-size:.78rem;color:rgba(255,255,255,.65);font-weight:500;letter-spacing:.08em;text-transform:uppercase;margin-top:2px;">RISET</div>
              </div>
              <div style="width:1px;height:40px;background:rgba(255,255,255,.12);"></div>
              <div style="text-align:center;">
                <div class="fw-bold" style="font-size:1.25rem;color:#fff;line-height:1.15;letter-spacing:-.02em;">INOVASI</div>
                <div style="font-size:.78rem;color:rgba(255,255,255,.65);font-weight:500;letter-spacing:.08em;text-transform:uppercase;margin-top:2px;">DAERAH</div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-7">
          <div class="card-body p-4 p-lg-5">
            <div class="text-center text-md-start mb-4">
              <div class="d-md-none text-center mb-3">
                <?php if ($hasLogo): ?>
                  <img src="<?php echo $logoPath; ?>" alt="<?php echo APP_NAME; ?>" class="login-logo mb-2">
                <?php endif; ?>
              </div>
              <h5 class="fw-bold mb-1" style="letter-spacing:-.02em;">Masuk ke Akun Anda</h5>
              <small class="text-muted" style="font-size:.88rem;">Masuk untuk mengelola data riset dan inovasi</small>
            </div>
            <form method="post" action="index.php?route=login">
              <div class="mb-3">
                <label class="form-label">Email</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                  <input type="email" name="email" class="form-control" placeholder="nama@instansi.go.id" required autofocus>
                </div>
              </div>
              <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                  <span class="input-group-text"><i class="bi bi-lock"></i></span>
                  <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>
              </div>
              <button class="btn btn-primary w-100 py-2 fw-semibold" type="submit" style="font-size:.95rem;">
                <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
              </button>
            </form>
            <div class="text-center mt-4">
              <a href="index.php" class="text-muted" style="font-size:.82rem;text-decoration:none;">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
