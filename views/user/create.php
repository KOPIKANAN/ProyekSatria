<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=users">Manajemen User</a></span>
    <span class="breadcrumb-item active">Tambah User</span>
  </nav>
  <div class="page-title">Tambah User</div>
  <div class="page-subtitle">Buat akun baru dan tetapkan peran akses.</div>
</div>
<div class="card">
  <div class="card-body p-4">
    <form method="post" action="index.php?route=users&action=store">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nama</label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Role</label>
          <select name="role" id="roleSelect" class="form-select" onchange="document.getElementById('divisiWrap').style.display = (this.value==='produsen') ? '' : 'none';">
            <option value="publik">Publik</option>
            <option value="produsen">Produsen Data</option>
            <option value="verifikator">Verifikator</option>
            <option value="pimpinan">Pimpinan</option>
            <option value="super_admin">Super Admin</option>
          </select>
        </div>
        <div class="col-md-6" id="divisiWrap" style="display:none;">
          <label class="form-label">Divisi <small class="text-muted">(khusus role Produsen Data)</small></label>
          <select name="divisi" class="form-select">
            <option value="">- Pilih Divisi -</option>
            <option value="sekretariat">Sekretariat</option>
            <option value="inovasi">Inovasi</option>
            <option value="litbang">Litbang</option>
          </select>
          <div class="form-text">Produsen hanya bisa membuka/mengelola file milik produsen lain dalam divisi yang sama.</div>
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Simpan</button>
        <a class="btn btn-outline-secondary" href="index.php?route=users">Kembali</a>
      </div>
    </form>
  </div>
</div>
