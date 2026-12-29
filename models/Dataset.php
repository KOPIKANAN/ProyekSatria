<?php
class Dataset
{
    private $pdo;
    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }
    public function all($search = '', $category = '', $year = '', $ownerId = null)
    {
        $sql = 'SELECT datasets.*, COALESCE(datasets.target_divisi, u.divisi) AS owner_divisi FROM datasets LEFT JOIN users u ON u.id = datasets.user_id';
        $params = [];
        $clauses = [];
        if ($search !== '') {
            $clauses[] = '(datasets.title LIKE ? OR datasets.description LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($category !== '') {
            $clauses[] = 'datasets.category = ?';
            $params[] = $category;
        }
        if ($year !== '') {
            $clauses[] = 'datasets.year = ?';
            $params[] = intval($year);
        }
        if (is_array($ownerId)) {
            if (count($ownerId) === 0) {
                
                $clauses[] = '1 = 0';
            } else {
                $placeholders = implode(',', array_fill(0, count($ownerId), '?'));
                $clauses[] = "datasets.user_id IN ($placeholders)";
                foreach ($ownerId as $oid) $params[] = $oid;
            }
        } elseif (!is_null($ownerId)) {
            $clauses[] = 'datasets.user_id = ?';
            $params[] = $ownerId;
        }
        if ($clauses) $sql .= ' WHERE ' . implode(' AND ', $clauses);
        $sql .= ' ORDER BY datasets.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    
    
    
    
    
    
    public function findDuplicateByLingkup($title, $category, $ownerDivisi, $tahun, $excludeId = null)
    {
        $title = trim((string)$title);
        $tahun = intval($tahun);
        if ($title === '' || $tahun <= 0) return null;
        $targetLingkup = $this->resolveLingkup($title, $category, $ownerDivisi);
        $sql = 'SELECT datasets.*, COALESCE(datasets.target_divisi, u.divisi) AS owner_divisi FROM datasets LEFT JOIN users u ON u.id = datasets.user_id '
             . 'WHERE datasets.title = ? AND (datasets.tahun_data = ? OR (datasets.tahun_data IS NULL AND datasets.year = ?))';
        $params = [$title, $tahun, $tahun];
        if ($excludeId) {
            $sql .= ' AND datasets.id != ?';
            $params[] = intval($excludeId);
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        foreach ($stmt->fetchAll() as $row) {
            $rowLingkup = $this->resolveLingkup($row['title'] ?? '', $row['category'] ?? '', $row['owner_divisi'] ?? null);
            if ($rowLingkup === $targetLingkup) return $row;
        }
        return null;
    }
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    
    private static function titleLingkupMap()
    {
        return [
            'publikasi jurnal' => 'Invensi Inovasi',
            'hak kekayaan intelektual' => 'Invensi Inovasi',
            'indeks inovasi daerah' => 'Invensi Inovasi',
            'perangkat lunak' => 'Invensi Inovasi',
            'publikasi dan repositori ilmiah' => 'Invensi Inovasi',
            'inovasi yang dikirim dalam innovative government award' => 'Invensi Inovasi',
            'sosialisasi dan diseminasi' => 'Invensi Inovasi',
            'inovasi daerah' => 'Invensi Inovasi',
            'anggaran riset' => 'Sekretariat',           
            'data kerjasama' => 'Sekretariat',            
            'jumlah peneliti berdasarkan jenis kelamin' => 'Sekretariat', 
            'jumlah peneliti berdasarkan pangkat golongan' => 'Sekretariat', 
            'jumlah peneliti berdasarkan pangkat/golongan' => 'Sekretariat', 
            'daftar hasil riset yang dilakukan' => 'Litbangjirap',
            'naskah kebijakan' => 'Litbangjirap',
            'riset kebijakan' => 'Litbangjirap',
        ];
    }
    public function resolveLingkup($title, $category, $ownerDivisi = null)
    {
        $titleKey = strtolower(trim((string)$title));
        $titleMap = self::titleLingkupMap();
        if (isset($titleMap[$titleKey])) return $titleMap[$titleKey];

        static $lingkupMap = null;
        if ($lingkupMap === null) {
            $lingkupMap = [
                'sekretariat' => 'Sekretariat',
                'invensi inovasi' => 'Invensi Inovasi',
                'invensi dan inovasi' => 'Invensi Inovasi',
                'invensi & inovasi' => 'Invensi Inovasi',
                'litbangjirap' => 'Litbangjirap',
            ];
        }
        $cat = strtolower(trim((string)$category));
        if (isset($lingkupMap[$cat])) return $lingkupMap[$cat];
        
        
        
        
        
        static $divisiMap = ['sekretariat' => 'Sekretariat', 'inovasi' => 'Invensi Inovasi', 'litbang' => 'Litbangjirap'];
        $divisi = strtolower(trim((string)$ownerDivisi));
        if (isset($divisiMap[$divisi])) return $divisiMap[$divisi];
        return 'Lainnya';
    }
    public function resolveDivisiKey($title, $category, $ownerDivisi = null)
    {
        $lingkup = $this->resolveLingkup($title, $category, $ownerDivisi);
        static $reverseMap = ['Sekretariat' => 'sekretariat', 'Invensi Inovasi' => 'inovasi', 'Litbangjirap' => 'litbang'];
        return $reverseMap[$lingkup] ?? null;
    }
    public function groupByLingkupTitle($datasets)
    {
        $lingkupOrder = ['Sekretariat', 'Invensi Inovasi', 'Litbangjirap'];
        $groups = [];
        foreach ($datasets as $d) {
            $title = trim((string)($d['title'] ?? ''));
            if ($title === '') $title = 'Tanpa Judul';
            $lingkup = $this->resolveLingkup($title, $d['category'] ?? '', $d['owner_divisi'] ?? null);
            if (!isset($groups[$lingkup])) $groups[$lingkup] = [];
            if (!isset($groups[$lingkup][$title])) $groups[$lingkup][$title] = [];
            $groups[$lingkup][$title][] = $d;
        }
        foreach ($groups as $lingkup => $titles) {
            ksort($groups[$lingkup], SORT_NATURAL | SORT_FLAG_CASE);
        }
        
        $ordered = [];
        foreach ($lingkupOrder as $l) {
            if (isset($groups[$l])) { $ordered[$l] = $groups[$l]; unset($groups[$l]); }
        }
        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($groups as $l => $titles) $ordered[$l] = $titles;
        return $ordered;
    }
    
    
    
    public function groupByCategoryTitle($datasets)
    {
        $groups = [];
        foreach ($datasets as $d) {
            $cat = trim((string)($d['category'] ?? ''));
            if ($cat === '') $cat = 'Tanpa Kategori';
            $title = trim((string)($d['title'] ?? ''));
            if ($title === '') $title = 'Tanpa Judul';
            if (!isset($groups[$cat])) $groups[$cat] = [];
            if (!isset($groups[$cat][$title])) $groups[$cat][$title] = [];
            $groups[$cat][$title][] = $d;
        }
        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($groups as $cat => $titles) {
            ksort($groups[$cat], SORT_NATURAL | SORT_FLAG_CASE);
        }
        return $groups;
    }

    
    
    
    
    public function groupByCategoryYear($datasets)
    {
        $groups = [];
        foreach ($datasets as $d) {
            $cat = trim((string)($d['category'] ?? ''));
            if ($cat === '') $cat = 'Tanpa Kategori';
            $year = trim((string)($d['year'] ?? ''));
            if ($year === '') $year = 'Tanpa Tahun';
            if (!isset($groups[$cat])) $groups[$cat] = [];
            if (!isset($groups[$cat][$year])) $groups[$cat][$year] = [];
            $groups[$cat][$year][] = $d;
        }
        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($groups as $cat => $years) {
            ksort($groups[$cat], SORT_NATURAL);
        }
        return $groups;
    }
    
    
    
    
    public function countByBidang()
    {
        $all = $this->all();
        $counts = ['Invensi Inovasi' => 0, 'Litbangjirap' => 0, 'Sekretariat' => 0];
        foreach ($all as $d) {
            $lingkup = $this->resolveLingkup($d['title'] ?? '', $d['category'] ?? '', $d['owner_divisi'] ?? null);
            if (array_key_exists($lingkup, $counts)) {
                $counts[$lingkup]++;
            }
        }
        return ['labels' => array_keys($counts), 'data' => array_values($counts)];
    }

    
    
    
    // Daftar bawaan (default) jenis "Data Cepat" di dashboard. Selain daftar
    // ini, admin bisa menambah jenis baru sendiri lewat halaman Kelola Data
    // Cepat (route=dataset&action=metric_types) tanpa perlu edit kode.
    // Jenis custom disimpan di uploads/settings.json lewat model Setting,
    // key 'dashboard_metric_types_custom', supaya tidak perlu migrasi DB.
    public static function dashboardMetricOptions()
    {
        $out = [];
        foreach (self::dashboardMetricMeta() as $key => $meta) {
            $out[$key] = $meta['label'];
        }
        return $out;
    }

    // Sama seperti dashboardMetricOptions() tapi mengembalikan array custom
    // saja dalam bentuk [key => ['label' => ..., 'icon' => ...]], dipakai
    // saat butuh ikon (bukan cuma label) misalnya untuk render kartu KPI.
    //
    // CATATAN PENTING: label/ikon jenis custom idealnya tersimpan di
    // uploads/settings.json (lewat addCustomMetricType()). Tapi kalau
    // penulisan ke file itu gagal (mis. folder uploads/ tidak writable oleh
    // proses web server), key metrik custom BISA SUDAH TERLANJUR tersimpan
    // di tabel dataset_metrics (lewat parseMetricPairs() -> saveForDataset())
    // padahal metadata label/ikon-nya gagal disimpan. Supaya angka yang
    // sudah kadung tersimpan itu tidak "hilang" dari dashboard, method ini
    // juga membaca metric_type unik langsung dari tabel dataset_metrics dan
    // menambahkannya dengan label tebakan (dari key) kalau belum dikenal.
    public static function dashboardMetricMeta()
    {
        $builtIn = [
            'riset' => ['label' => 'Riset', 'icon' => 'bi-file-earmark-bar-graph', 'icon_type' => 'bootstrap'],
            'inovasi' => ['label' => 'Inovasi', 'icon' => 'bi-lightbulb', 'icon_type' => 'bootstrap'],
            'peneliti' => ['label' => 'Peneliti', 'icon' => 'bi-person-badge', 'icon_type' => 'bootstrap'],
            'publikasi' => ['label' => 'Publikasi', 'icon' => 'bi-journal-text', 'icon_type' => 'bootstrap'],
            'hki' => ['label' => 'HKI (Kekayaan Intelektual)', 'icon' => 'bi-shield-lock', 'icon_type' => 'bootstrap'],
            'kebijakan' => ['label' => 'Kebijakan', 'icon' => 'bi-clipboard-check', 'icon_type' => 'bootstrap'],
            'perangkat_lunak' => ['label' => 'Perangkat Lunak', 'icon' => 'bi-cpu', 'icon_type' => 'bootstrap'],
        ];
        $setting = new Setting();
        $custom = $setting->get('dashboard_metric_types_custom', []);
        if (!is_array($custom)) $custom = [];
        foreach ($custom as $key => $row) {
            // 'icon_type' membedakan asal ikon: 'bootstrap' = dipilih dari daftar
            // ikon bawaan program (class Bootstrap Icons), 'upload' = file gambar
            // yang diunggah sendiri oleh admin (path relatif disimpan di 'icon').
            // Data lama (sebelum fitur ini ada) belum punya 'icon_type' sama sekali,
            // jadi default-nya 'bootstrap' supaya tetap dianggap ikon Bootstrap Icons.
            $builtIn[$key] = [
                'label' => $row['label'] ?? $key,
                'icon' => $row['icon'] ?? 'bi-graph-up',
                'icon_type' => ($row['icon_type'] ?? 'bootstrap') === 'upload' ? 'upload' : 'bootstrap',
            ];
        }
        // Fallback: jenis yang sudah punya baris di dataset_metrics tapi
        // belum dikenal (tidak ada di $builtIn maupun $custom).
        $pdo = $GLOBALS['pdo'] ?? null;
        if ($pdo instanceof PDO) {
            try {
                $stmt = $pdo->query('SELECT DISTINCT metric_type FROM dataset_metrics');
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $mt) {
                    $mt = trim((string)$mt);
                    if ($mt === '' || isset($builtIn[$mt])) continue;
                    $builtIn[$mt] = [
                        'label' => self::labelFromKey($mt),
                        'icon' => 'bi-graph-up',
                        'icon_type' => 'bootstrap',
                    ];
                }
            } catch (\Throwable $e) {
                // Kalau query gagal (mis. tabel belum ada), abaikan saja;
                // tidak fatal, hanya berarti fallback ini tidak aktif.
            }
        }
        return $builtIn;
    }

    // Daftar ikon Bootstrap Icons yang ditawarkan ke admin saat menambah jenis
    // Data Cepat baru lewat halaman Kelola Data Cepat (pilihan "ikon bawaan
    // program"), supaya admin tidak harus tahu/menghafal nama class ikon.
    // Semua nama di bawah ini sudah tersedia di assets/vendor/bootstrap-icons.
    public static function builtinMetricIconChoices()
    {
        return [
            'bi-graph-up' => 'Grafik Naik',
            'bi-graph-up-arrow' => 'Grafik Panah',
            'bi-bar-chart' => 'Diagram Batang',
            'bi-pie-chart' => 'Diagram Lingkaran',
            'bi-file-earmark-bar-graph' => 'Dokumen Grafik',
            'bi-lightbulb' => 'Lampu Ide',
            'bi-person-badge' => 'Kartu Identitas',
            'bi-people' => 'Kelompok Orang',
            'bi-journal-text' => 'Jurnal/Tulisan',
            'bi-book' => 'Buku',
            'bi-mortarboard' => 'Topi Wisuda',
            'bi-shield-lock' => 'Perlindungan/HKI',
            'bi-clipboard-check' => 'Papan Klip Centang',
            'bi-clipboard-data' => 'Papan Klip Data',
            'bi-cpu' => 'Perangkat/CPU',
            'bi-flask' => 'Laboratorium',
            'bi-gear' => 'Pengaturan',
            'bi-award' => 'Penghargaan',
            'bi-trophy' => 'Piala',
            'bi-star' => 'Bintang',
            'bi-folder2-open' => 'Folder',
            'bi-database' => 'Basis Data',
            'bi-calendar-check' => 'Kalender Centang',
            'bi-globe' => 'Global',
            'bi-building' => 'Instansi/Gedung',
            'bi-briefcase' => 'Kegiatan/Kerja',
            'bi-map' => 'Peta',
            'bi-tags' => 'Label/Tag',
            'bi-diagram-3' => 'Struktur/Diagram',
            'bi-megaphone' => 'Publikasi/Pengumuman',
        ];
    }

    // Merender HTML ikon satu jenis Data Cepat, baik yang berasal dari ikon
    // bawaan program (Bootstrap Icons, class CSS) maupun dari file gambar
    // yang diunggah sendiri oleh admin. Dipakai di semua tempat yang
    // menampilkan kartu KPI supaya cara render ikonnya konsisten & tidak
    // terduplikasi di setiap file view.
    public static function metricIconHtml(array $meta)
    {
        $iconType = ($meta['icon_type'] ?? 'bootstrap') === 'upload' ? 'upload' : 'bootstrap';
        $icon = (string)($meta['icon'] ?? 'bi-graph-up');
        if ($iconType === 'upload' && $icon !== '') {
            // Path relatif (mis. "uploads/metric_icons/xxx.png"), sama seperti
            // logo/guidebook lain di aplikasi ini — tidak perlu prefix APP_BASE
            // karena index.php selalu diakses dari root aplikasi.
            $src = htmlspecialchars(ltrim($icon, '/'));
            $label = htmlspecialchars($meta['label'] ?? '');
            return '<img src="' . $src . '" alt="' . $label . '" class="kpi-icon-img">';
        }
        if ($icon === '') $icon = 'bi-graph-up';
        return '<i class="bi ' . htmlspecialchars($icon) . '"></i>';
    }

    // Mengubah key metrik (mis. 'anak_magang') jadi label yang enak dibaca
    // (mis. 'Anak Magang') untuk fallback ketika label asli tidak tersimpan.
    private static function labelFromKey($key)
    {
        return ucwords(str_replace('_', ' ', $key));
    }

    // Jenis Data Cepat mana saja yang admin pilih untuk DITAMPILKAN sebagai
    // kartu KPI di dashboard (publik, admin, produsen), dan dalam urutan apa.
    // Disimpan sebagai daftar key terurut di uploads/settings.json, key
    // 'dashboard_metric_visible_keys'. Kalau belum pernah diatur (null),
    // defaultnya SEMUA jenis tampil (perilaku lama, supaya tidak ada yang
    // tiba-tiba hilang dari dashboard yang sudah berjalan).
    //
    // PENTING: jenis yang BELUM ADA di daftar tersimpan (misalnya jenis
    // custom yang baru saja dibuat setelah pengaturan terakhir disimpan)
    // tetap DITAMPILKAN secara default. Tanpa ini, begitu admin menyimpan
    // pengaturan sekali saja, setiap jenis Data Cepat lama/baru yang belum
    // sempat dicentang akan langsung hilang dari dashboard walau isinya
    // (angka metrik) sama sekali tidak berubah/tidak hilang dari database.
    public static function dashboardMetricMetaVisible()
    {
        $all = self::dashboardMetricMeta();
        $setting = new Setting();
        $visibleKeys = $setting->get('dashboard_metric_visible_keys', null);
        if (!is_array($visibleKeys)) {
            // Belum pernah diatur -> tampilkan semua, urutan bawaan.
            return $all;
        }
        $result = [];
        foreach ($visibleKeys as $key) {
            if (isset($all[$key])) {
                $result[$key] = $all[$key];
            }
        }
        // 'dashboard_metric_known_keys' = daftar SEMUA jenis yang sudah
        // dikenal sistem pada saat pengaturan terakhir kali disimpan (baik
        // yang dicentang maupun yang sengaja disembunyikan/di-uncheck).
        // Dipakai untuk membedakan:
        //  - jenis BENAR-BENAR BARU (tidak ada di knownKeys) -> auto tampil,
        //    supaya tidak tiba-tiba hilang begitu jenis itu baru dibuat.
        //  - jenis LAMA yang sengaja di-uncheck admin (ada di knownKeys,
        //    tapi tidak ada di visibleKeys) -> TETAP disembunyikan, tidak
        //    boleh ditambahkan balik ke $result.
        // Sebelum ada field ini, kedua kasus di atas tidak bisa dibedakan
        // sehingga jenis yang sudah dimatikan admin selalu muncul lagi
        // setiap kali halaman/dashboard di-load (bug: switch "kembali ke
        // semula").
        $knownKeys = $setting->get('dashboard_metric_known_keys', null);
        foreach ($all as $key => $meta) {
            if (isset($result[$key])) {
                continue;
            }
            $wasKnownBefore = is_array($knownKeys) && in_array($key, $knownKeys, true);
            if (!$wasKnownBefore) {
                // Jenis baru yang belum pernah ada saat pengaturan terakhir
                // disimpan -> tampilkan secara default.
                $result[$key] = $meta;
            }
            // Kalau $wasKnownBefore true, berarti admin sudah pernah melihat
            // jenis ini dan memilih untuk tidak mencentangnya -> tetap
            // disembunyikan, jangan ditambahkan ke $result.
        }
        return $result;
    }

    // Mengembalikan pengaturan visibility mentah (persis seperti tersimpan,
    // TANPA auto-include jenis baru) untuk ditampilkan di halaman
    // Kelola Data Cepat, supaya centang yang ditampilkan ke admin sesuai
    // dengan yang benar-benar tersimpan terakhir kali disimpan.
    public static function dashboardMetricVisibleKeysRaw()
    {
        $setting = new Setting();
        $visibleKeys = $setting->get('dashboard_metric_visible_keys', null);
        return is_array($visibleKeys) ? $visibleKeys : null;
    }

    // Mengembalikan pengaturan visibility ke kondisi awal (semua jenis
    // tampil, tidak ada pembatasan tersimpan). Dipakai oleh tombol
    // "Tampilkan Semua" di halaman Kelola Data Cepat.
    public static function resetDashboardMetricVisibility()
    {
        $setting = new Setting();
        $setting->set('dashboard_metric_visible_keys', null);
        // Reset juga daftar "known keys" supaya kembali ke perilaku awal:
        // semua jenis (lama maupun baru) dianggap belum pernah diatur.
        $setting->set('dashboard_metric_known_keys', null);
    }

    // Menyimpan pilihan admin: jenis mana yang tampil dan urutannya.
    // $orderedKeys = array key metrik terurut sesuai yang dipilih admin.
    public static function saveDashboardMetricVisibility(array $orderedKeys)
    {
        $all = array_keys(self::dashboardMetricMeta());
        $clean = [];
        foreach ($orderedKeys as $k) {
            $k = trim((string)$k);
            if ($k !== '' && in_array($k, $all, true) && !in_array($k, $clean, true)) {
                $clean[] = $k;
            }
        }
        $setting = new Setting();
        $setting->set('dashboard_metric_visible_keys', $clean);
        // Catat SEMUA jenis yang ada saat penyimpanan ini (bukan cuma yang
        // dicentang) sebagai "known keys". Ini yang dipakai
        // dashboardMetricMetaVisible() untuk membedakan jenis baru (auto
        // tampil) vs jenis lama yang sengaja di-uncheck (tetap disembunyikan).
        $setting->set('dashboard_metric_known_keys', $all);
        return $clean;
    }

    // Mengolah pilihan "Sumber Ikon" (builtin/upload) jadi pasangan
    // icon+icon_type yang siap dipakai addCustomMetricType(). Dipakai
    // BERSAMA oleh halaman Kelola Data Cepat (dashboard_metrics) maupun form
    // Tambah/Ubah Dataset saat mengetik jenis Data Cepat baru langsung dari
    // sana, supaya perilaku & validasinya sama persis di kedua tempat.
    // $uploadedFile = satu elemen mentah dari $_FILES (array dengan
    // name/tmp_name/error/size) atau null kalau tidak ada file dipilih.
    // Return: ['icon' => string, 'icon_type' => 'bootstrap'|'upload', 'error' => string|null]
    public static function resolveMetricIconInput($iconSource, $builtinChoice, $uploadedFile)
    {
        $iconSource = ($iconSource === 'upload') ? 'upload' : 'builtin';
        $iconValue = 'bi-graph-up';
        $iconType = 'bootstrap';

        if ($iconSource !== 'upload') {
            $chosen = trim((string)$builtinChoice);
            $choices = self::builtinMetricIconChoices();
            if ($chosen !== '' && array_key_exists($chosen, $choices)) {
                $iconValue = $chosen;
            }
            return ['icon' => $iconValue, 'icon_type' => 'bootstrap', 'error' => null];
        }

        if (!$uploadedFile || !isset($uploadedFile['error']) || $uploadedFile['error'] === UPLOAD_ERR_NO_FILE) {
            return ['icon' => $iconValue, 'icon_type' => $iconType, 'error' => 'Pilih file gambar ikon terlebih dahulu, atau gunakan ikon bawaan program'];
        }
        if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
            return ['icon' => $iconValue, 'icon_type' => $iconType, 'error' => 'Upload ikon gagal, silakan coba lagi'];
        }
        // Ikon dashboard cukup gambar kecil; batasi jauh lebih ketat
        // daripada MAX_UPLOAD_SIZE (10MB) supaya folder ikon tidak boros.
        $maxIconSize = 1 * 1024 * 1024; // 1MB
        if ($uploadedFile['size'] > $maxIconSize) {
            return ['icon' => $iconValue, 'icon_type' => $iconType, 'error' => 'Ukuran file ikon melebihi batas 1MB'];
        }
        $ext = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
        $allowedExt = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $uploadedFile['tmp_name']);
        finfo_close($finfo);
        $allowedMime = ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'];
        if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
            return ['icon' => $iconValue, 'icon_type' => $iconType, 'error' => 'Format ikon harus PNG, JPG, WEBP, atau SVG'];
        }
        $filename = 'metricicon_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = UPLOAD_METRIC_ICONS_PATH . '/' . $filename;
        if (!move_uploaded_file($uploadedFile['tmp_name'], $target)) {
            return ['icon' => $iconValue, 'icon_type' => $iconType, 'error' => 'Gagal menyimpan file ikon'];
        }
        return ['icon' => 'uploads/metric_icons/' . $filename, 'icon_type' => 'upload', 'error' => null];
    }

    // Menambah jenis Data Cepat baru secara custom. $key otomatis dibuat dari
    // slug label kalau tidak diisi. Mengembalikan key final, atau null kalau
    // gagal (mis. label kosong).
    public static function addCustomMetricType($label, $icon = 'bi-graph-up', $key = null, $iconType = 'bootstrap')
    {
        $label = trim((string)$label);
        if ($label === '') return null;
        if (!$key) {
            $key = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $label));
            $key = trim($key, '_');
        }
        if ($key === '') return null;
        $setting = new Setting();
        $custom = $setting->get('dashboard_metric_types_custom', []);
        if (!is_array($custom)) $custom = [];
        // Jangan timpa jenis bawaan atau custom yang sudah ada dengan key sama.
        $existingKeys = array_keys(self::dashboardMetricOptions());
        if (in_array($key, $existingKeys, true) && !isset($custom[$key])) {
            return $key; // sudah ada (bawaan), anggap sukses tanpa duplikasi
        }
        $iconType = ($iconType === 'upload') ? 'upload' : 'bootstrap';
        $custom[$key] = ['label' => $label, 'icon' => $icon, 'icon_type' => $iconType];
        $setting->set('dashboard_metric_types_custom', $custom);
        return $key;
    }

    // Mengubah nama (label) jenis Data Cepat (bawaan maupun custom).
    public static function renameMetricType($key, $newLabel)
    {
        $key = trim((string)$key);
        $newLabel = trim((string)$newLabel);
        if ($key === '' || $newLabel === '') return false;

        $all = self::dashboardMetricMeta();
        if (!isset($all[$key])) return false;

        $setting = new Setting();
        $custom = $setting->get('dashboard_metric_types_custom', []);
        if (!is_array($custom)) $custom = [];

        $custom[$key] = [
            'label'     => $newLabel,
            'icon'      => $all[$key]['icon'] ?? 'bi-graph-up',
            'icon_type' => $all[$key]['icon_type'] ?? 'bootstrap',
        ];
        $setting->set('dashboard_metric_types_custom', $custom);
        return true;
    }

    // Menghapus jenis Data Cepat beserta data angkanya di dataset_metrics.
    public static function deleteMetricType($key)
    {
        $key = trim((string)$key);
        if ($key === '') return false;

        $setting = new Setting();
        $custom = $setting->get('dashboard_metric_types_custom', []);
        if (is_array($custom) && isset($custom[$key])) {
            unset($custom[$key]);
            $setting->set('dashboard_metric_types_custom', $custom);
        }

        // Bersihkan dari daftar visible & known keys
        $visible = $setting->get('dashboard_metric_visible_keys', null);
        if (is_array($visible)) {
            $visible = array_values(array_diff($visible, [$key]));
            $setting->set('dashboard_metric_visible_keys', $visible);
        }
        $known = $setting->get('dashboard_metric_known_keys', null);
        if (is_array($known)) {
            $known = array_values(array_diff($known, [$key]));
            $setting->set('dashboard_metric_known_keys', $known);
        }

        // Hapus nilai metriknya dari database agar tidak muncul lagi via fallback
        $pdo = $GLOBALS['pdo'] ?? null;
        if ($pdo instanceof PDO) {
            $stmt = $pdo->prepare('DELETE FROM dataset_metrics WHERE metric_type = ?');
            $stmt->execute([$key]);
        }
        return true;
    }
    
    public function findByTheme($title, $lingkup, $excludeId = null)
    {
        $title = trim((string)$title);
        $result = [];
        foreach ($this->all() as $row) {
            if ($excludeId !== null && intval($row['id']) === intval($excludeId)) continue;
            if (trim((string)($row['title'] ?? '')) !== $title) continue;
            if ($this->resolveLingkup($row['title'] ?? '', $row['category'] ?? '', $row['owner_divisi'] ?? null) !== $lingkup) continue;
            $result[] = $row;
        }
        return $result;
    }

    
    
    
    
    
    public function maxYearForTheme($title, $lingkup)
    {
        $max = 0;
        foreach ($this->findByTheme($title, $lingkup) as $row) {
            $y = intval($row['tahun_data'] ?? $row['year'] ?? 0);
            if ($y > $max) $max = $y;
        }
        return $max;
    }

    
    
    
    
    
    
    public static function activeStatusTag($datasetYear, $maxYear)
    {
        $datasetYear = intval($datasetYear);
        $maxYear = intval($maxYear);
        if ($datasetYear <= 0 || $maxYear <= 0) {
            return ['key' => 'tidak_diketahui', 'label' => 'Tahun Tidak Diketahui', 'class' => 'secondary'];
        }
        if ($datasetYear >= $maxYear) {
            return ['key' => 'aktif', 'label' => 'Aktif', 'class' => 'success'];
        }
        return ['key' => 'diarsipkan', 'label' => 'Diarsipkan', 'class' => 'info'];
    }

    public function find($id)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM datasets WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    public function create($data)
    {
        $stmt = $this->pdo->prepare('INSERT INTO datasets (title, category, description, year, agency, researcher, location, file_path, metadata_path, pdf_path, user_id, target_divisi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        return $stmt->execute([
            $data['title'],
            $data['category'],
            $data['description'],
            $data['year'],
            $data['agency'],
            $data['researcher'],
            $data['location'],
            $data['file_path'],
            $data['metadata_path'],
            $data['pdf_path'] ?? '',
            $data['user_id'],
            $data['target_divisi'] ?? null
        ]);
    }
    public function update($id, $data)
    {
        $stmt = $this->pdo->prepare('UPDATE datasets SET title = ?, category = ?, description = ?, year = ?, agency = ?, researcher = ?, location = ?, file_path = ?, metadata_path = ?, pdf_path = ?, target_divisi = ? WHERE id = ?');
        return $stmt->execute([
            $data['title'],
            $data['category'],
            $data['description'],
            $data['year'],
            $data['agency'],
            $data['researcher'],
            $data['location'],
            $data['file_path'],
            $data['metadata_path'],
            $data['pdf_path'] ?? '',
            $data['target_divisi'] ?? null,
            $id
        ]);
    }
    public function delete($id)
    {
        $stmt = $this->pdo->prepare('DELETE FROM datasets WHERE id = ?');
        return $stmt->execute([$id]);
    }
    
    
    
    public function statusNotificationsForUser($userId)
    {
        if (!$userId) return [];
        $sql = "SELECT d.id, d.title, d.status, d.updated_at
                FROM datasets d
                LEFT JOIN dataset_notification_reads r ON r.dataset_id = d.id AND r.user_id = ?
                WHERE d.user_id = ?
                  AND d.status IN ('approved', 'revised', 'waiting_for_revision')
                  AND d.updated_at IS NOT NULL
                  AND (r.seen_updated_at IS NULL OR r.seen_updated_at < d.updated_at)
                ORDER BY d.updated_at DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId, $userId]);
        return $stmt->fetchAll();
    }
    
    public function markStatusNotificationsSeen($userId, $items)
    {
        if (!$userId || empty($items)) return;
        $stmt = $this->pdo->prepare('INSERT INTO dataset_notification_reads (dataset_id, user_id, seen_updated_at)
                                      VALUES (?, ?, ?)
                                      ON DUPLICATE KEY UPDATE seen_updated_at = VALUES(seen_updated_at)');
        foreach ($items as $item) {
            $stmt->execute([intval($item['id']), $userId, $item['updated_at']]);
        }
    }
}