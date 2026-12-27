    </main>
    </div>
    </div>
    <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const toggle = document.getElementById('sidebarToggle');
        const sidebar = document.querySelector('.sidebar');
        if (toggle && sidebar) {
          toggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
          });
        }
        document.addEventListener('click', (e) => {
          if (window.innerWidth <= 992 && sidebar.classList.contains('active')) {
            const isToggle = toggle && toggle.contains(e.target);
            const isInsideSidebar = sidebar.contains(e.target);
            if (!isToggle && !isInsideSidebar) {
              sidebar.classList.remove('active');
            }
          }
        });
        const groups = document.querySelectorAll('.menu-group');
        groups.forEach(group => {
          const btn = group.querySelector('.menu-toggle');
          if (btn) {
            btn.addEventListener('click', () => {
              group.classList.toggle('open');
            });
          }
        });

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
          Toast.fire({
            icon,
            title
          });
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

        
        document.querySelectorAll('a[href*="route=logout"]').forEach(a => {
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
            }).then(res => {
              if (res.isConfirmed) {
                window.location.href = href;
              }
            });
          });
        });

        
        const needConfirmSelectors = [
          'form[action*="action=delete"]',
          'form[action*="action=delete_file"]',
          'form[action*="action=delete_doc"]',
          'form[action*="action=reset"]',
          'form[action*="action=approve"]',
          'form[action*="action=revise"]'
        ];
        needConfirmSelectors.forEach(sel => {
          document.querySelectorAll(sel).forEach(form => {
            if (form.dataset.swalConfirmBound === '1') return;
            form.dataset.swalConfirmBound = '1';
            
            try {
              form.removeAttribute('onsubmit');
            } catch (e) {}
            form.addEventListener('submit', (e) => {
              e.preventDefault();
              const actionUrl = (form.getAttribute('action') || '');
              const isDeleteTheme = actionUrl.includes('action=delete_theme');
              const isDelete = actionUrl.includes('action=delete');
              const isApprove = actionUrl.includes('action=approve');
              const isRevise = actionUrl.includes('action=revise');
              const isReset = actionUrl.includes('action=reset');
              let title = 'Lanjutkan aksi ini?';
              let text = 'Pastikan data yang Anda masukkan sudah benar.';
              let icon = 'warning';
              let confirmText = 'Ya, Lanjutkan';
              let confirmColor = '#0a2540';
              if (isDeleteTheme) {
                const dsTitle = (form.querySelector('input[name="title"]')?.value || '').trim();
                const dsCat = (form.querySelector('input[name="category"]')?.value || '').trim();
                title = dsTitle ? `Hapus dataset "${dsTitle}"?` : 'Hapus dataset ini?';
                text = dsCat
                  ? `Seluruh data tahun dan file di "${dsTitle}" (${dsCat}) akan dihapus permanen dan tidak dapat dikembalikan.`
                  : 'Seluruh data tahun dan file dataset ini akan dihapus permanen dan tidak dapat dikembalikan.';
                icon = 'warning';
                confirmText = 'Ya, Hapus';
                confirmColor = '#d33';
              } else if (isDelete) {
                title = 'Hapus data ini?';
                text = 'Data yang dihapus tidak dapat dikembalikan.';
                icon = 'warning';
                confirmText = 'Ya, Hapus';
                confirmColor = '#d33';
              } else if (isApprove) {
                title = 'Setujui dataset ini?';
                text = 'Dataset akan berstatus Disetujui.';
                icon = 'question';
                confirmText = 'Ya, Setujui';
              } else if (isRevise) {
                title = 'Kirim permintaan revisi?';
                text = 'Produsen akan menerima notifikasi untuk memperbaiki dokumen.';
                icon = 'info';
                confirmText = 'Ya, Kirim';
              } else if (isReset) {
                title = 'Reset password user ini?';
                text = 'Password user akan direset.';
                icon = 'warning';
                confirmText = 'Ya, Reset';
              }
              Swal.fire({
                title,
                text,
                icon,
                confirmButtonColor: confirmColor,
                showCancelButton: true,
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmText,
                cancelButtonText: 'Batal'
              }).then(res => {
                if (res.isConfirmed) {
                  form.submit();
                }
              });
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
    <script src="assets/js/app.js"></script>
    </body>

    </html>