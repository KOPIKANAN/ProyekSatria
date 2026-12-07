<?php
class MetadataController extends BaseController
{
    
    public function importForm()
    {
        return $this->render('metadata/import');
    }
    
    public function importProcess()
    {
        if (!isset($_FILES['excel']) || $_FILES['excel']['error'] !== UPLOAD_ERR_OK) {
            header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('File tidak valid'));
            exit;
        }
        $ext = strtolower(pathinfo($_FILES['excel']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
            header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('Format harus .xlsx, .xls, atau .csv'));
            exit;
        }
        $tmpPath = $_FILES['excel']['tmp_name'];
        $sheets = [];
        if ($ext === 'csv') {
            $fh = fopen($tmpPath, 'r');
            if ($fh === false) {
                header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('Gagal membaca file CSV'));
                exit;
            }
            $header = fgetcsv($fh);
            if (!$header) {
                fclose($fh);
                header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('Header CSV kosong'));
                exit;
            }
            $header = array_map(function ($h) {
                return trim((string)$h);
            }, $header);
            $rows = [];
            while (($row = fgetcsv($fh)) !== false) {
                $rows[] = $row;
            }
            fclose($fh);
            $sheetName = trim(pathinfo($_FILES['excel']['name'], PATHINFO_FILENAME));
            if ($sheetName === '') $sheetName = 'Metadata CSV';
            $sheets[] = ['name' => $sheetName, 'header' => $header, 'rows' => $rows];
        } else {
            if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
                header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('Library PhpSpreadsheet belum terpasang. Jalankan: composer require phpoffice/phpspreadsheet'));
                exit;
            }
            require_once __DIR__ . '/../vendor/autoload.php';
            try {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($tmpPath);
                $reader->setReadDataOnly(true);
                $spreadsheet = $reader->load($tmpPath);
                foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
                    $data = $sheet->toArray(null, true, true, false);
                    if (!$data || count($data) === 0) continue;
                    $header = array_map(function ($h) {
                        return trim((string)$h);
                    }, $data[0]);
                    if (!$header) continue;
                    $rows = [];
                    for ($i = 1; $i < count($data); $i++) {
                        $rows[] = $data[$i];
                    }
                    $sheetName = trim((string)$sheet->getTitle());
                    if ($sheetName === '') $sheetName = 'Sheet';
                    $sheets[] = ['name' => $sheetName, 'header' => $header, 'rows' => $rows];
                }
            } catch (Throwable $e) {
                header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('Gagal membaca Excel'));
                exit;
            }
        }
        if (!$sheets) {
            header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('Header tidak ditemukan'));
            exit;
        }
        $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if (!$conn) {
            header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('Koneksi database gagal'));
            exit;
        }
        mysqli_set_charset($conn, 'utf8mb4');
        $insertDataset = mysqli_prepare($conn, "INSERT INTO datasets (title, category, description, year, agency, researcher, location, user_id, status, jenis_data, tahun_data, instansi, deskripsi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insertMeta = mysqli_prepare($conn, "INSERT INTO dataset_metadata (dataset_id, nama_field, nilai_field) VALUES (?, ?, ?)");
        $selectKategori = mysqli_prepare($conn, "SELECT id FROM kategori_dataset WHERE nama_kategori = ? LIMIT 1");
        $insertKategori = mysqli_prepare($conn, "INSERT INTO kategori_dataset (nama_kategori, deskripsi) VALUES (?, ?)");
        $selectSchema = mysqli_prepare($conn, "SELECT nama_field FROM metadata_schema WHERE kategori_id = ?");
        $insertSchema = mysqli_prepare($conn, "INSERT INTO metadata_schema (kategori_id, nama_field, tipe_field) VALUES (?, ?, ?)");
        
        
        
        
        $datasetModelImport = new Dataset($this->pdo);
        $updateDataset = mysqli_prepare($conn, "UPDATE datasets SET description = ?, year = ?, agency = ?, researcher = ?, location = ?, status = ?, jenis_data = ?, tahun_data = ?, instansi = ?, deskripsi = ?, updated_at = NOW() WHERE id = ?");
        $selectMetaField = mysqli_prepare($conn, "SELECT id FROM dataset_metadata WHERE dataset_id = ? AND nama_field = ? LIMIT 1");
        $updateMetaField = mysqli_prepare($conn, "UPDATE dataset_metadata SET nilai_field = ? WHERE id = ?");
        if (!$insertDataset || !$insertMeta || !$selectKategori || !$insertKategori || !$selectSchema || !$insertSchema || !$updateDataset || !$selectMetaField || !$updateMetaField) {
            mysqli_close($conn);
            header('Location: index.php?route=metadata&action=import&error_msg=' . rawurlencode('Gagal menyiapkan query'));
            exit;
        }
        $userId = $_SESSION['user']['id'] ?? null;
        $userDivisiImport = $_SESSION['user']['divisi'] ?? null;
        $updatedCount = 0;
        $inserted = 0;
        foreach ($sheets as $sheetData) {
            $header = $sheetData['header'];
            $rows = $sheetData['rows'];
            $sheetName = $sheetData['name'];
            $headerLower = array_map('strtolower', $header);
            $isDatasetFile = in_array('judul_dataset', $headerLower) || in_array('deskripsi_dataset', $headerLower) || in_array('kategori', $headerLower) || in_array('title', $headerLower) || in_array('category', $headerLower);
            $indexMap = [];
            foreach ($header as $i => $col) {
                $key = strtolower(trim((string)$col));
                if ($key !== '') $indexMap[$key] = $i;
            }
            $categoriesFound = [];
            if ($isDatasetFile) {
                foreach ($rows as $row) {
                    if (!is_array($row)) continue;
                    $assoc = [];
                    foreach ($header as $i => $col) {
                        $colName = trim((string)$col);
                        if ($colName === '') continue;
                        $assoc[$colName] = isset($row[$i]) ? trim((string)$row[$i]) : '';
                    }
                    if (!$assoc) continue;
                    $title = isset($indexMap['judul_dataset']) ? trim((string)($row[$indexMap['judul_dataset']] ?? '')) : '';
                    if ($title === '' && isset($indexMap['title'])) $title = trim((string)($row[$indexMap['title']] ?? ''));
                    $description = isset($indexMap['deskripsi_dataset']) ? trim((string)($row[$indexMap['deskripsi_dataset']] ?? '')) : '';
                    if ($description === '' && isset($indexMap['description'])) $description = trim((string)($row[$indexMap['description']] ?? ''));
                    $category = isset($indexMap['kategori']) ? trim((string)($row[$indexMap['kategori']] ?? '')) : '';
                    if ($category === '' && isset($indexMap['category'])) $category = trim((string)($row[$indexMap['category']] ?? ''));
                    $agency = isset($indexMap['instansi']) ? trim((string)($row[$indexMap['instansi']] ?? '')) : '';
                    if ($agency === '' && isset($indexMap['agency'])) $agency = trim((string)($row[$indexMap['agency']] ?? ''));
                    $researcher = isset($indexMap['peneliti']) ? trim((string)($row[$indexMap['peneliti']] ?? '')) : '';
                    if ($researcher === '' && isset($indexMap['researcher'])) $researcher = trim((string)($row[$indexMap['researcher']] ?? ''));
                    $location = isset($indexMap['lokasi']) ? trim((string)($row[$indexMap['lokasi']] ?? '')) : '';
                    if ($location === '' && isset($indexMap['location'])) $location = trim((string)($row[$indexMap['location']] ?? ''));
                    $jenisData = isset($indexMap['jenis_data']) ? trim((string)($row[$indexMap['jenis_data']] ?? '')) : '';
                    $tahunDataRaw = isset($indexMap['tahun_data']) ? trim((string)($row[$indexMap['tahun_data']] ?? '')) : '';
                    if ($tahunDataRaw === '' && isset($indexMap['year'])) $tahunDataRaw = trim((string)($row[$indexMap['year']] ?? ''));
                    $tahunData = $tahunDataRaw !== '' ? intval($tahunDataRaw) : null;
                    $year = $tahunData ?: null;
                    $status = isset($indexMap['status_publikasi']) ? trim((string)($row[$indexMap['status_publikasi']] ?? '')) : '';
                    if ($status === '' && isset($indexMap['status'])) $status = trim((string)($row[$indexMap['status']] ?? ''));
                    if ($status === '') $status = 'pending';
                    $instansi = $agency;
                    $deskripsi = $description;
                    if ($category !== '') {
                        $categoriesFound[$category] = true;
                    }
                    
                    
                    $existingRow = null;
                    if ($title !== '' && $tahunData) {
                        $existingRow = $datasetModelImport->findDuplicateByLingkup($title, $category, $userDivisiImport, $tahunData);
                    }
                    if ($existingRow) {
                        
                        
                        $mDescription = $description !== '' ? $description : $existingRow['description'];
                        $mAgency = $agency !== '' ? $agency : $existingRow['agency'];
                        $mResearcher = $researcher !== '' ? $researcher : $existingRow['researcher'];
                        $mLocation = $location !== '' ? $location : $existingRow['location'];
                        $mStatus = $status !== '' && $status !== 'pending' ? $status : $existingRow['status'];
                        $mJenisData = $jenisData !== '' ? $jenisData : $existingRow['jenis_data'];
                        $mInstansi = $instansi !== '' ? $instansi : $existingRow['instansi'];
                        $mDeskripsi = $deskripsi !== '' ? $deskripsi : $existingRow['deskripsi'];
                        $mYear = $year ?: $existingRow['year'];
                        $mTahunData = $tahunData ?: $existingRow['tahun_data'];
                        $datasetId = intval($existingRow['id']);
                        mysqli_stmt_bind_param(
                            $updateDataset,
                            'sisssssissi',
                            $mDescription,
                            $mYear,
                            $mAgency,
                            $mResearcher,
                            $mLocation,
                            $mStatus,
                            $mJenisData,
                            $mTahunData,
                            $mInstansi,
                            $mDeskripsi,
                            $datasetId
                        );
                        mysqli_stmt_execute($updateDataset);
                        $updatedCount++;
                    } else {
                        mysqli_stmt_bind_param(
                            $insertDataset,
                            'sssisssississ',
                            $title,
                            $category,
                            $description,
                            $year,
                            $agency,
                            $researcher,
                            $location,
                            $userId,
                            $status,
                            $jenisData,
                            $tahunData,
                            $instansi,
                            $deskripsi
                        );
                        if (!mysqli_stmt_execute($insertDataset)) {
                            continue;
                        }
                        $datasetId = mysqli_insert_id($conn);
                        if (!$datasetId) {
                            continue;
                        }
                        $inserted++;
                    }
                    
                    
                    foreach ($assoc as $namaField => $nilaiField) {
                        if ($namaField === '') continue;
                        mysqli_stmt_bind_param($selectMetaField, 'is', $datasetId, $namaField);
                        mysqli_stmt_execute($selectMetaField);
                        $resMetaField = mysqli_stmt_get_result($selectMetaField);
                        $existingMeta = $resMetaField ? mysqli_fetch_assoc($resMetaField) : null;
                        if ($existingMeta) {
                            $metaId = intval($existingMeta['id']);
                            mysqli_stmt_bind_param($updateMetaField, 'si', $nilaiField, $metaId);
                            mysqli_stmt_execute($updateMetaField);
                        } else {
                            mysqli_stmt_bind_param($insertMeta, 'iss', $datasetId, $namaField, $nilaiField);
                            mysqli_stmt_execute($insertMeta);
                        }
                    }
                }
            }
            if (!$categoriesFound && $sheetName !== '') {
                $categoriesFound[$sheetName] = true;
            }
            foreach (array_keys($categoriesFound) as $kategoriName) {
                $kategoriId = null;
                mysqli_stmt_bind_param($selectKategori, 's', $kategoriName);
                mysqli_stmt_execute($selectKategori);
                $resKategori = mysqli_stmt_get_result($selectKategori);
                if ($resKategori && ($rowKategori = mysqli_fetch_assoc($resKategori))) {
                    $kategoriId = intval($rowKategori['id']);
                } else {
                    $desc = 'Import metadata';
                    mysqli_stmt_bind_param($insertKategori, 'ss', $kategoriName, $desc);
                    if (mysqli_stmt_execute($insertKategori)) {
                        $kategoriId = mysqli_insert_id($conn);
                    }
                }
                if (!$kategoriId) continue;
                $existingFields = [];
                mysqli_stmt_bind_param($selectSchema, 'i', $kategoriId);
                mysqli_stmt_execute($selectSchema);
                $resSchema = mysqli_stmt_get_result($selectSchema);
                if ($resSchema) {
                    while ($r = mysqli_fetch_assoc($resSchema)) {
                        $existingFields[$r['nama_field']] = true;
                    }
                }
                foreach ($header as $fieldName) {
                    if ($fieldName === '' || isset($existingFields[$fieldName])) continue;
                    $type = 'text';
                    mysqli_stmt_bind_param($insertSchema, 'iss', $kategoriId, $fieldName, $type);
                    mysqli_stmt_execute($insertSchema);
                }
            }
        }
        mysqli_stmt_close($insertMeta);
        mysqli_stmt_close($insertDataset);
        mysqli_stmt_close($selectKategori);
        mysqli_stmt_close($insertKategori);
        mysqli_stmt_close($selectSchema);
        mysqli_stmt_close($insertSchema);
        mysqli_stmt_close($updateDataset);
        mysqli_stmt_close($selectMetaField);
        mysqli_stmt_close($updateMetaField);
        mysqli_close($conn);
        $okMsg = 'Berhasil impor metadata: ' . $inserted . ' dataset baru ditambahkan';
        if ($updatedCount > 0) {
            $okMsg .= ', ' . $updatedCount . ' dataset diperbarui (tahun yang sama tidak digandakan)';
        }
        header('Location: index.php?route=metadata&action=import&ok=1&ok_msg=' . rawurlencode($okMsg));
        exit;
    }
}