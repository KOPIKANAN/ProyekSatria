<?php






class DatasetPermission
{
    
    
    private static function divisiCategoryMap()
    {
        return [
            'sekretariat' => 'Sekretariat',
            'inovasi'     => 'Invensi Inovasi',
            'litbang'     => 'Litbangjirap',
        ];
    }

    // Role dengan akses penuh ke seluruh data lintas divisi (bukan hanya divisinya sendiri).
    // super_admin & pimpinan: sesuai permintaan, role tertinggi bisa mengakses semua data.
    // verifikator: perlu membuka & memverifikasi berkas dari semua divisi saat proses approval
    // (lihat DatasetController::approvals(), yang memang tidak difilter per divisi).
    private static function fullAccessRoles()
    {
        return ['super_admin', 'pimpinan', 'verifikator'];
    }

    
    
    private static function allowedLingkupFor($role, $divisi)
    {
        $role = strtolower(trim((string)$role));
        if (!in_array($role, ['produsen', 'produsen_data'])) return null;
        $divisi = strtolower(trim((string)$divisi));
        $map = self::divisiCategoryMap();
        $cat = $map[$divisi] ?? null;
        return $cat ? [$cat] : null;
    }

    
    public static function canAccess($pdo, $dataset, $sessionUser)
    {
        $role = strtolower(trim((string)($sessionUser['role'] ?? '')));
        if (in_array($role, self::fullAccessRoles(), true)) return true;
        if (!in_array($role, ['produsen', 'produsen_data'])) return false;
        if (!$dataset) return false;

        $allowed = self::allowedLingkupFor($role, $sessionUser['divisi'] ?? '');
        if ($allowed === null) return true;

        $ownerDivisi = $dataset['owner_divisi'] ?? null;
        if ($ownerDivisi === null && !empty($dataset['user_id'])) {
            $userModel = new User($pdo);
            $ownerRow = $userModel->find(intval($dataset['user_id']));
            $ownerDivisi = $ownerRow['divisi'] ?? null;
        }
        $datasetModel = new Dataset($pdo);
        $lingkup = $datasetModel->resolveLingkup($dataset['title'] ?? '', $dataset['category'] ?? '', $ownerDivisi);
        return in_array($lingkup, $allowed, true);
    }

    // Menemukan dataset pemilik sebuah nama file (basename) fisik di uploads/datasets.
    // Dicek di kolom utama datasets (file_path/metadata_path/pdf_path) lalu di tabel
    // file tambahan (dataset_files/dataset_docs/dataset_pdfs).
    public static function findFileOwnerDataset($pdo, $fileBaseName)
    {
        $fileBaseName = trim((string)$fileBaseName);
        if ($fileBaseName === '') return null;

        $stmt = $pdo->prepare(
            'SELECT d.*, u.divisi AS owner_divisi FROM datasets d
             LEFT JOIN users u ON u.id = d.user_id
             WHERE d.file_path = ? OR d.metadata_path = ? OR d.pdf_path = ?
             LIMIT 1'
        );
        $stmt->execute([$fileBaseName, $fileBaseName, $fileBaseName]);
        $row = $stmt->fetch();
        if ($row) return $row;

        foreach (['dataset_files', 'dataset_docs', 'dataset_pdfs'] as $table) {
            $stmt = $pdo->prepare("SELECT dataset_id FROM $table WHERE file_path = ? LIMIT 1");
            $stmt->execute([$fileBaseName]);
            $ref = $stmt->fetch();
            if ($ref && !empty($ref['dataset_id'])) {
                $datasetModel = new Dataset($pdo);
                $ds = $datasetModel->find(intval($ref['dataset_id']));
                if ($ds) {
                    if (!empty($ds['user_id'])) {
                        $userModel = new User($pdo);
                        $owner = $userModel->find(intval($ds['user_id']));
                        $ds['owner_divisi'] = $owner['divisi'] ?? null;
                    }
                    return $ds;
                }
            }
        }
        return null;
    }

    // Otorisasi untuk mengunduh/melihat sebuah file fisik dataset berdasarkan nama filenya.
    // - Harus sudah login (sessionUser tidak boleh kosong).
    // - super_admin, pimpinan, verifikator: boleh mengunduh semua data.
    // - produsen/produsen_data: hanya boleh mengunduh data milik divisinya sendiri.
    // - role lain (mis. publik) atau file yang tidak dikenali/tidak tertaut ke dataset manapun: ditolak.
    public static function canAccessFile($pdo, $sessionUser, $fileBaseName)
    {
        $role = strtolower(trim((string)($sessionUser['role'] ?? '')));
        if ($role === '') return false;
        if (in_array($role, self::fullAccessRoles(), true)) return true;
        if (!in_array($role, ['produsen', 'produsen_data'])) return false;

        $dataset = self::findFileOwnerDataset($pdo, $fileBaseName);
        if (!$dataset) return false;

        return self::canAccess($pdo, $dataset, $sessionUser);
    }

    
    
    public static function allowedLingkupForSession($sessionUser)
    {
        $role = strtolower(trim((string)($sessionUser['role'] ?? '')));
        if ($role === 'super_admin') return null;
        return self::allowedLingkupFor($role, $sessionUser['divisi'] ?? '');
    }
}
