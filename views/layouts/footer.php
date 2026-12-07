<?php
global $pdo;
$todayVisits = 0;
$todayDownloads = 0;

if (isset($pdo)) {
    try {
        $stmtV = $pdo->query("SELECT COUNT(*) FROM site_visits WHERE visit_date = CURDATE()");
        $todayVisits = (int) $stmtV->fetchColumn();

        $stmtD = $pdo->query("SELECT COUNT(*) FROM download_logs WHERE DATE(downloaded_at) = CURDATE()");
        $todayDownloads = (int) $stmtD->fetchColumn();
    } catch (\Throwable $e) {
        $todayVisits = 0;
        $todayDownloads = 0;
    }
}
?>
</main>
<footer class="app-footer mt-auto py-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-5 col-md-6">
        <div class="mb-3">
          <span class="fw-bold text-white" style="font-size:.95rem;"><?php echo APP_NAME; ?></span>
        </div>
        <p class="mb-3" style="font-size:.88rem;line-height:1.7;max-width:340px;">Platform satu data riset dan inovasi daerah Provinsi Jawa Timur untuk integrasi data yang mendukung pengambilan kebijakan berbasis data.</p>
        <div class="d-flex gap-2 footer-social">
          <a href="https://www.instagram.com/bridajatim" target="_blank" rel="noopener" title="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="https://www.youtube.com/@bridajatim" target="_blank" rel="noopener" title="YouTube"><i class="bi bi-youtube"></i></a>
        </div>
      </div>
      <div class="col-lg-2 col-md-6">
        <h6 class="mb-3 text-white">Navigasi</h6>
        <ul class="list-unstyled" style="font-size:.88rem;">
          <li class="mb-2"><a href="index.php">Beranda</a></li>
          <li class="mb-2"><a href="index.php?route=dashboard">Dashboard</a></li>
          <li class="mb-2"><a href="index.php?route=catalog">Katalog Data</a></li>
          <li class="mb-2"><a href="index.php?route=about">Tentang</a></li>
          <li class="mb-2"><a href="index.php?route=contact">Kontak</a></li>
        </ul>
      </div>
      <div class="col-lg-5 col-md-6">
        <h6 class="mb-3 text-white">Kontak</h6>
        <div class="mb-2 d-flex align-items-start gap-2" style="font-size:.88rem;">
          <i class="bi bi-geo-alt mt-1" style="color:var(--brand-accent);opacity:.8;"></i>
          <span>Jawa Timur, Indonesia</span>
        </div>
        <div class="mb-2 d-flex align-items-center gap-2" style="font-size:.88rem;">
          <i class="bi bi-envelope" style="color:var(--brand-accent);opacity:.8;"></i>
          <a href="mailto:info@brida.jatim.go.id">info@brida.jatim.go.id</a>
        </div>
        <div class="mb-2 d-flex align-items-center gap-2" style="font-size:.88rem;">
          <i class="bi bi-telephone" style="color:var(--brand-accent);opacity:.8;"></i>
          <span>(031) 829 0738</span>
        </div>
      </div>
    </div>
    <hr class="my-4" style="border-color:rgba(255,255,255,.08);">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
      <small style="font-size:.8rem;opacity:.65;">&copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?> | BRIDA Jawa Timur</small>
      <div class="d-flex flex-wrap justify-content-center align-items-center gap-3" style="font-size:.8rem;color:#ffffff;">
        <span><i class="bi bi-people me-1" style="color:var(--brand-accent);"></i>Kunjungan Hari Ini: <strong><?php echo number_format($todayVisits); ?></strong></span>
        <span><i class="bi bi-download me-1" style="color:var(--brand-accent);"></i>Download Hari Ini: <strong><?php echo number_format($todayDownloads); ?></strong></span>
      </div>
      <small style="font-size:.8rem;opacity:.5;">Satu Data Riset dan Inovasi</small>
    </div>
  </div>
</footer>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
  (function() {
    var navbar = document.getElementById('mainNavbar');
    if (!navbar) return;
    var scrollThreshold = 40;
    function onScroll() {
      if (window.scrollY > scrollThreshold) {
        navbar.classList.add('scrolled');
      } else {
        navbar.classList.remove('scrolled');
      }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  })();
</script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const safeDecode = (value) => {
      if (!value) return '';
      try {
        return decodeURIComponent(value);
      } catch (e) {
        return String(value);
      }
    };

    const toast = (icon, title, timer = 2500) => {
      const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer,
        timerProgressBar: true
      });
      Toast.fire({ icon, title });
    };

    const cleanQueryParams = (keys) => {
      const url = new URL(window.location.href);
      let changed = false;
      keys.forEach((k) => {
        if (url.searchParams.has(k)) {
          url.searchParams.delete(k);
          changed = true;
        }
      });
      if (changed) {
        window.history.replaceState({}, document.title, url.toString());
      }
    };

    document.querySelectorAll('a[href*="route=logout"]').forEach((a) => {
      a.addEventListener('click', (ev) => {
        ev.preventDefault();
        const href = a.getAttribute('href');
        Swal.fire({
          title: 'Keluar dari sistem?',
          text: 'Apakah Anda yakin ingin logout?',
          icon: 'question',
          showCancelButton: true,
          confirmButtonColor: '#0a2540',
          cancelButtonColor: '#6c757d',
          confirmButtonText: 'Ya, Logout',
          cancelButtonText: 'Batal'
        }).then((res) => {
          if (res.isConfirmed) {
            window.location.href = href;
          }
        });
      });
    });

    const url = new URL(window.location.href);
    const ok = url.searchParams.get('ok');
    const okMsg = url.searchParams.get('ok_msg');
    const errMsg = url.searchParams.get('error_msg');
    const fb = url.searchParams.get('fb');
    const sent = url.searchParams.get('sent');
    const errorFlag = url.searchParams.get('error');
    const route = url.searchParams.get('route') || '';

    if (ok) {
      toast('success', safeDecode(okMsg) || 'Berhasil diproses');
    }
    if (errMsg) {
      toast('error', safeDecode(errMsg) || 'Terjadi kesalahan', 3500);
    }
    if (fb === '1') {
      toast('success', 'Feedback terkirim');
    } else if (fb === '0') {
      toast('error', 'Feedback gagal. Pastikan pesan diisi.', 3500);
    }
    if (sent === '1') {
      toast('success', 'Pesan berhasil dikirim');
    }
    if (errorFlag === '1' && !errMsg) {
      if (route === 'login') {
        toast('error', 'Email atau password salah', 3500);
      } else if (route === 'contact') {
        toast('error', 'Mohon lengkapi form kontak', 3500);
      } else {
        toast('error', 'Terjadi kesalahan', 3500);
      }
    }

    cleanQueryParams(['ok', 'ok_msg', 'error_msg', 'fb', 'sent', 'error']);
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/app.js"></script>
</body>

</html>