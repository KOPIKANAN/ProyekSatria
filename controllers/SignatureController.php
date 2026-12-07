<?php
// Mengelola identitas penandatangan yang tampil di PDF SI-CAKAB.
// Ada beberapa TARGET independen yang disimpan terpisah, tapi semuanya
// memakai bentuk data & form yang PERSIS SAMA (daftar penandatangan yang
// bisa ditambah/dihapus, tiap orang punya nama, jabatan, NIP, dan label
// opsional di atas kolom TTD):
//   - 'pimpinan'  -> tampil saat PDF berisi gabungan SELURUH Bagian.
//   - satu target per Bagian/Divisi (lihat SiCakabController::divisiLabelMap())
//     -> tampil saat PDF hanya berisi laporan Bagian tsb saja. Kalau target
//        Bagian dikosongkan, blok tanda tangan pada PDF Bagian tsb dibiarkan
//        KOSONG (tidak dirender sama sekali) - TIDAK jatuh ke tanda tangan
//        Pimpinan (lihat SiCakabController::buildEvaluasiTableHtml()).
// Halaman admin (views/admin/signature.php) menampilkan SATU form yang
// sama, dengan tab untuk berpindah target; submit tunggal mengirim seluruh
// target sekaligus (lihat 'signers_state' di bawah) supaya berpindah tab
// tidak menghilangkan perubahan yang belum disimpan.
class SignatureController extends BaseController
{
    // Baris kosong (semua field kosong) dibuang; baris yang cuma sebagian
    // terisi tetap disimpan apa adanya (validasi wajib nama+jabatan
    // dilakukan terpisah per target di save()).
    private function normalizeSignerList($list)
    {
        $out = [];
        if (!is_array($list)) return $out;
        foreach ($list as $s) {
            if (!is_array($s)) continue;
            $nama    = trim((string) ($s['nama'] ?? ''));
            $jabatan = trim((string) ($s['jabatan'] ?? ''));
            $nip     = trim((string) ($s['nip'] ?? ''));
            $label   = trim((string) ($s['label'] ?? ''));
            $ttd     = trim((string) ($s['ttd'] ?? ''));
            if ($nama === '' && $jabatan === '' && $nip === '' && $label === '' && $ttd === '') {
                continue;
            }
            $out[] = ['nama' => $nama, 'jabatan' => $jabatan, 'nip' => $nip, 'label' => $label, 'ttd' => $ttd];
        }
        return $out;
    }

    private function processSignatureUploads(&$state)
{
    if (empty($_FILES['ttd_files']['name']) || !is_array($_FILES['ttd_files']['name'])) {
        return;
    }
    $uploadDir = __DIR__ . '/../uploads/signatures/';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }
    $allowedMime = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

    foreach ($_FILES['ttd_files']['name'] as $fieldKey => $origName) {
        if (($_FILES['ttd_files']['error'][$fieldKey] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            continue;
        }
        $tmpPath = $_FILES['ttd_files']['tmp_name'][$fieldKey];
        $mime = mime_content_type($tmpPath);
        if (!isset($allowedMime[$mime])) {
            continue;
        }
        // Format fieldKey dari JS: "pimpinan|0" atau "Nama Bagian|1"
        $pos = strrpos($fieldKey, '|');
        if ($pos === false) continue;
        $targetKey = substr($fieldKey, 0, $pos);
        $idx = (int) substr($fieldKey, $pos + 1);

        $newName = 'ttd_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowedMime[$mime];
        if (move_uploaded_file($tmpPath, $uploadDir . $newName)) {
            $relPath = 'uploads/signatures/' . $newName;
            if ($targetKey === 'pimpinan' && isset($state['pimpinan'][$idx])) {
                $state['pimpinan'][$idx]['ttd'] = $relPath;
            } elseif (isset($state['koordinator'][$targetKey][$idx])) {
                $state['koordinator'][$targetKey][$idx]['ttd'] = $relPath;
            }
        }
    }
}

    public function form()
    {
        checkAdmin();
        $model = new Setting($this->pdo);

        $signers = $model->get('pimpinan_signers', null);
        if (!is_array($signers) || empty($signers)) {
            // Migrasi otomatis dari data lama (single signer) supaya tidak hilang
            $legacyNama = trim((string) $model->get('pimpinan_nama', ''));
            $signers = $legacyNama !== '' ? [[
                'nama'    => $legacyNama,
                'jabatan' => (string) $model->get('pimpinan_jabatan', 'Plt. Kepala Badan Riset & Inovasi Daerah'),
                'nip'     => (string) $model->get('pimpinan_nip', ''),
                'label'   => '',
            ]] : [];
        }
        if (empty($signers)) {
            $signers = [[
                'nama' => '', 'jabatan' => 'Plt. Kepala Badan Riset & Inovasi Daerah', 'nip' => '', 'label' => '',
            ]];
        }
        foreach ($signers as &$s) {
            $s += ['nama' => '', 'jabatan' => '', 'nip' => '', 'label' => ''];
        }
        unset($s);

        // -- Target per Bagian/Divisi (koordinator) --
        // Dipakai sebagai isi awal tab masing-masing Bagian. Kalau belum
        // pernah diisi, disediakan satu baris kosong (jabatan diprakiraan
        // dari nama Bagian) supaya form tidak tampil kosong melompong.
        // Diambil LIVE dari tabel dropdown (koordinatorBagianLabels), BUKAN
        // dari divisiLabelMap() yang hardcode, supaya tab di sini selalu
        // sinkron dengan label Bagian yang sebenarnya dipakai di laporan -
        // lihat komentar di SiCakabController::koordinatorBagianLabels().
        $bagianLabels = SiCakabController::koordinatorBagianLabels($this->pdo);
        $koordinatorAll = $model->get('koordinator_signers', []);
        if (!is_array($koordinatorAll)) $koordinatorAll = [];

        $koordinatorState = [];
        foreach ($bagianLabels as $label) {
            $list = $koordinatorAll[$label] ?? [];
            if (!is_array($list)) $list = [];
            $list = array_values($list);
            foreach ($list as &$s) {
                $s += ['nama' => '', 'jabatan' => '', 'nip' => '', 'label' => ''];
            }
            unset($s);
            // Sengaja TIDAK pre-fill 'jabatan' dengan nilai asli (mis. "Koordinator
            // {$label}") di sini - itu bikin tab kelihatan "sudah diisi" padahal
            // 'nama' masih kosong, sehingga admin bisa terkecoh dan langsung
            // Simpan tanpa sadar 'nama' belum diketik. Baris tetap kosong total;
            // contoh jabatan cukup ditampilkan sebagai placeholder abu-abu di
            // input (lihat views/admin/signature.php), bukan nilai sungguhan.
            if (empty($list)) {
                $list = [[ 'nama' => '', 'jabatan' => '', 'nip' => '', 'label' => '' ]];
            }
            $koordinatorState[$label] = $list;
        }

        return $this->render('admin/signature', [
            'bagianLabels' => $bagianLabels,
            'initialState' => [
                'pimpinan'    => array_values($signers),
                'koordinator' => $koordinatorState,
            ],
        ]);
    }

    public function save()
    {
        checkAdmin();
        $redirect = 'index.php?route=tanda-tangan';

        // Seluruh target (Pimpinan + tiap Bagian) dikirim sekaligus sebagai
        // satu JSON di field 'signers_state' (diisi oleh JS di
        // views/admin/signature.php sebelum submit), bukan lewat banyak
        // field array terpisah - supaya menambah/mengurangi target di masa
        // depan tidak perlu ubah format POST.
        $state = json_decode((string) ($_POST['signers_state'] ?? ''), true);
        if (!is_array($state)) {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Data yang dikirim tidak valid, silakan coba lagi.'));
            exit;
        }
        $this->processSignatureUploads($state);

        $pimpinanSigners = $this->normalizeSignerList($state['pimpinan'] ?? []);
        if (empty($pimpinanSigners)) {
            header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Minimal harus ada satu penandatangan Pimpinan yang diisi'));
            exit;
        }
        foreach ($pimpinanSigners as $idx => $s) {
            if ($s['nama'] === '') {
                header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Nama lengkap Pimpinan wajib diisi (penandatangan ke-' . ($idx + 1) . ')'));
                exit;
            }
            if ($s['jabatan'] === '') {
                header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Jabatan Pimpinan wajib diisi (penandatangan ke-' . ($idx + 1) . ')'));
                exit;
            }
        }

        // Target per Bagian bersifat OPSIONAL - kalau dikosongkan seluruhnya,
        // blok tanda tangan pada PDF Bagian tsb dibiarkan KOSONG, bukan
        // otomatis memakai tanda tangan Pimpinan (lihat
        // SiCakabController::buildEvaluasiTableHtml()). Tapi kalau nama
        // sudah diisi, jabatan tetap wajib supaya tanda tangan tidak
        // tampil janggal (nama tanpa jabatan).
        // Sama seperti di form(): ambil label Bagian LIVE dari dropdown,
        // supaya key yang dipakai untuk menyimpan koordinator_signers
        // persis sama dengan label yang akan dicocokkan nanti di
        // SiCakabController::buildEvaluasiTableHtml().
        $bagianLabels = SiCakabController::koordinatorBagianLabels($this->pdo);
        $koordinatorAll = [];
        foreach ($bagianLabels as $label) {
            $list = $this->normalizeSignerList($state['koordinator'][$label] ?? []);
            foreach ($list as $idx => $s) {
                if ($s['nama'] !== '' && $s['jabatan'] === '') {
                    header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Jabatan wajib diisi untuk koordinator "' . $label . '" (penandatangan ke-' . ($idx + 1) . ')'));
                    exit;
                }
                // Validasi arah sebaliknya juga: baris dengan jabatan terisi tapi
                // nama kosong dulu lolos tersimpan diam-diam (lihat riwayat bug
                // "PDF Litbangjirap selalu pakai TTD Pimpinan" - nama kosong
                // menyebabkan baris ini difilter/diabaikan di
                // SiCakabController::buildEvaluasiTableHtml(), otomatis fallback
                // ke Pimpinan tanpa pesan error apa pun ke admin).
                if ($s['jabatan'] !== '' && $s['nama'] === '') {
                    header('Location: ' . $redirect . '&error_msg=' . rawurlencode('Nama lengkap wajib diisi untuk koordinator "' . $label . '" (penandatangan ke-' . ($idx + 1) . '), atau kosongkan jabatannya juga jika Bagian ini memang ingin blok tanda tangannya tetap kosong.'));
                    exit;
                }
            }
            if (!empty($list)) {
                $koordinatorAll[$label] = $list;
            }
        }

        $model = new Setting($this->pdo);
        $model->set('pimpinan_signers', $pimpinanSigners);
        $model->set('koordinator_signers', $koordinatorAll);

        // Tetap simpan field lama (diisi dari penandatangan pertama) supaya kompatibel
        // dengan bagian kode lain yang mungkin masih membaca key single-signer ini.
        $model->set('pimpinan_nama', $pimpinanSigners[0]['nama']);
        $model->set('pimpinan_jabatan', $pimpinanSigners[0]['jabatan']);
        $model->set('pimpinan_nip', $pimpinanSigners[0]['nip']);

        if (isset($_SESSION['user']['id'])) {
            $log = new Log($this->pdo);
            $ringkasan = implode(', ', array_column($pimpinanSigners, 'nama'));
            foreach ($koordinatorAll as $label => $list) {
                $ringkasan .= '; ' . $label . ': ' . implode(', ', array_column($list, 'nama'));
            }
            $log->create($_SESSION['user']['id'], 'signature_update', $ringkasan);
        }

        header('Location: ' . $redirect . '&ok=1&ok_msg=' . rawurlencode('Identitas penandatangan berhasil disimpan'));
        exit;
    }
}
