  </div>
</div>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    const url = new URL(window.location.href);
    const ok = url.searchParams.get('ok');
    const okMsg = url.searchParams.get('ok_msg');
    const errMsg = url.searchParams.get('error_msg');
    const errorFlag = url.searchParams.get('error');
    const route = url.searchParams.get('route') || '';

    if (ok) {
      toast('success', safeDecode(okMsg) || 'Berhasil diproses');
    }
    if (errMsg) {
      toast('error', safeDecode(errMsg) || 'Terjadi kesalahan', 3500);
    }
    if (errorFlag === '1' && !errMsg) {
      if (route === 'login') {
        toast('error', 'Email atau password salah', 3500);
      } else {
        toast('error', 'Terjadi kesalahan', 3500);
      }
    }

    cleanQueryParams(['ok', 'ok_msg', 'error_msg', 'error']);
  });
</script>
</body>
</html>
