<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=users">Manajemen User</a></span>
    <span class="breadcrumb-item active">Edit User</span>
  </nav>
  <div class="page-title">Edit User</div>
  <div class="page-subtitle"><?php echo htmlspecialchars($user['name']); ?></div>
</div>
<div class="card">
  <div class="card-body p-4">
    <form method="post" action="index.php?route=users&action=update">
      <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nama</label>
          <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Role</label>
          <select name="role" id="roleSelect" class="form-select" onchange="document.getElementById('divisiWrap').style.display = (this.value==='produsen') ? '' : 'none';">
            <option value="publik" <?php if($user['role']==='publik') echo 'selected'; ?>>Publik</option>
            <option value="produsen" <?php if($user['role']==='produsen') echo 'selected'; ?>>Produsen Data</option>
            <option value="verifikator" <?php if($user['role']==='verifikator') echo 'selected'; ?>>Verifikator</option>
            <option value="pimpinan" <?php if($user['role']==='pimpinan') echo 'selected'; ?>>Pimpinan</option>
            <option value="super_admin" <?php if($user['role']==='super_admin') echo 'selected'; ?>>Super Admin</option>
          </select>
        </div>
        <div class="col-md-6" id="divisiWrap" style="<?php echo ($user['role']==='produsen') ? '' : 'display:none;'; ?>">
          <label class="form-label">Divisi <small class="text-muted">(khusus role Produsen Data)</small></label>
          <select name="divisi" class="form-select">
            <option value="">- Pilih Divisi -</option>
            <option value="sekretariat" <?php if(($user['divisi'] ?? '')==='sekretariat') echo 'selected'; ?>>Sekretariat</option>
            <option value="inovasi" <?php if(($user['divisi'] ?? '')==='inovasi') echo 'selected'; ?>>Inovasi</option>
            <option value="litbang" <?php if(($user['divisi'] ?? '')==='litbang') echo 'selected'; ?>>Litbang</option>
          </select>
          <div class="form-text">Produsen hanya bisa membuka/mengelola file milik produsen lain dalam divisi yang sama.</div>
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Update</button>
        <a class="btn btn-outline-secondary" href="index.php?route=users">Kembali</a>
      </div>
    </form>
  </div>
</div>

<div class="card mt-4">
  <div class="card-body p-4">
    <h6 class="fw-semibold mb-1"><i class="bi bi-eye me-1"></i>Lihat Password Saat Ini</h6>
    <?php if ($plainPassword !== null): ?>
    <p class="text-muted small mb-3">Hanya admin yang dapat melihat password ini. Jangan bagikan tampilan layar ini ke pihak lain.</p>
    <div class="input-group" style="max-width: 360px;">
      <input type="password" class="form-control" id="currentPlainPassword" value="<?php echo htmlspecialchars($plainPassword); ?>" readonly>
      <button class="btn btn-outline-secondary" type="button" id="toggleCurrentPlainPassword"><i class="bi bi-eye"></i></button>
    </div>
    <script>
    (function () {
      var btn = document.getElementById('toggleCurrentPlainPassword');
      var input = document.getElementById('currentPlainPassword');
      btn.addEventListener('click', function () {
        var type = input.getAttribute('type') === 'password' ? 'text' : 'password';
        input.setAttribute('type', type);
        this.querySelector('i').className = type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
      });
    })();
    </script>
    <?php else: ?>
    <div class="alert alert-warning mb-0">
      <i class="bi bi-exclamation-triangle me-1"></i>
      Password user ini masih tersimpan dalam format lama dan tidak bisa ditampilkan. Gunakan form <strong>Reset Password</strong> di bawah untuk mengatur password baru.
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="card mt-4">
  <div class="card-body p-4">
    <h6 class="fw-semibold mb-1"><i class="bi bi-shield-lock me-1"></i>Reset Password</h6>
    <p class="text-muted small mb-3">Gunakan ini jika Anda ingin mengganti password user dengan yang baru (misalnya sesuai permintaan user secara langsung).</p>
    <form method="post" action="index.php?route=users&action=reset" id="resetPasswordForm">
      <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Password Baru</label>
          <div class="input-group">
            <input type="password" name="password" id="resetPasswordInput" class="form-control" minlength="6" required autocomplete="new-password">
            <button class="btn btn-outline-secondary" type="button" id="toggleResetPasswordVisibility"><i class="bi bi-eye"></i></button>
          </div>
          <div class="form-text">Minimal 6 karakter.</div>
        </div>
        <div class="col-md-6">
          <label class="form-label">Konfirmasi Password</label>
          <input type="password" name="password_confirm" id="resetPasswordConfirm" class="form-control" minlength="6" required autocomplete="new-password">
          <div class="invalid-feedback" id="resetPasswordMismatch">Password dan konfirmasi tidak sama.</div>
        </div>
      </div>
      <div class="mt-3 d-flex gap-2 align-items-center flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-primary" id="generateRandomPassword"><i class="bi bi-magic me-1"></i>Buatkan Password Acak</button>
        <button type="submit" class="btn btn-primary ms-auto"><i class="bi bi-check2 me-1"></i>Simpan Password Baru</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  var form = document.getElementById('resetPasswordForm');
  var passInput = document.getElementById('resetPasswordInput');
  var confirmInput = document.getElementById('resetPasswordConfirm');
  var mismatchMsg = document.getElementById('resetPasswordMismatch');
  var toggleBtn = document.getElementById('toggleResetPasswordVisibility');
  var genBtn = document.getElementById('generateRandomPassword');

  toggleBtn.addEventListener('click', function () {
    var type = passInput.getAttribute('type') === 'password' ? 'text' : 'password';
    passInput.setAttribute('type', type);
    confirmInput.setAttribute('type', type);
    this.querySelector('i').className = type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
  });

  genBtn.addEventListener('click', function () {
    var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    var pwd = '';
    for (var i = 0; i < 10; i++) pwd += chars.charAt(Math.floor(Math.random() * chars.length));
    passInput.setAttribute('type', 'text');
    confirmInput.setAttribute('type', 'text');
    toggleBtn.querySelector('i').className = 'bi bi-eye-slash';
    passInput.value = pwd;
    confirmInput.value = pwd;
    confirmInput.classList.remove('is-invalid');
  });

  form.addEventListener('submit', function (e) {
    if (passInput.value !== confirmInput.value) {
      e.preventDefault();
      confirmInput.classList.add('is-invalid');
      mismatchMsg.style.display = 'block';
    }
  });
})();
</script>