<?php
$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };

$planJenisList = $planJenisList ?? ['Data Statistik'];
$laporJenis = $laporJenis ?? ($dataset['lapor_jenis'] ?? $planJenisList[0]);

// Ambil template CSV tersimpan (bisa dari variabel controller $laporCsv atau kolom JSON di $dataset)
$defaultCsv = ['cols' => ['No', 'Uraian', 'Jumlah', 'Satuan', 'Keterangan'], 'rows' => []];
if (!isset($laporCsv) && !empty($dataset['lapor_csv'])) {
    $decodedCsv = is_string($dataset['lapor_csv']) ? json_decode($dataset['lapor_csv'], true) : $dataset['lapor_csv'];
    if (is_array($decodedCsv) && !empty($decodedCsv['cols'])) {
        $laporCsv = $decodedCsv;
    }
}
$laporCsv = $laporCsv ?? $defaultCsv;

// Ambil sections formulir pelaporan tersimpan (bisa dari $laporSections atau kolom JSON di $dataset)
if (!isset($laporSections) && !empty($dataset['lapor_sections'])) {
    $decodedSec = is_string($dataset['lapor_sections']) ? json_decode($dataset['lapor_sections'], true) : $dataset['lapor_sections'];
    if (is_array($decodedSec)) {
        $laporSections = $decodedSec;
    }
}
$laporSections = $laporSections ?? [];

// Helper nilai lama dari $dataset (antisipasi beda nama kolom DB antara create & edit)
$valTitle       = $dataset['title'] ?? '';
$valCategory    = $dataset['category'] ?? ($selectedCategoryName ?? '');
$valCategoryId  = $categoryId ?? ($dataset['category_id'] ?? 0);
$valDivisi      = strtolower(trim((string)($dataset['target_divisi'] ?? '')));
$valJenisData   = $dataset['jenis_data'] ?? '';
$valTahunData   = $dataset['tahun_data'] ?? ($dataset['year'] ?? '');
$valInstansi    = $dataset['instansi'] ?? ($dataset['agency'] ?? '');
$valFrekUpdate  = $dataset['frekuensi_update'] ?? '';
$valTglUpdate   = $dataset['tanggal_update'] ?? '';
$valDeskripsi   = $dataset['deskripsi'] ?? ($dataset['description'] ?? '');
$isSuperAdmin   = strtolower(trim($_SESSION['user']['role'] ?? '')) === 'super_admin';
?>

<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dataset">Manajemen Dataset</a></span>
    <span class="breadcrumb-item active">Edit Dataset</span>
  </nav>
  <div class="page-title">Edit Dataset - <?php echo $h($valTitle); ?></div>
  <div class="page-subtitle">Perbarui informasi dataset sekaligus atur alur pelaporan data.</div>
</div>

<form class="mb-3" method="get" action="index.php">
  <input type="hidden" name="route" value="dataset">
  <input type="hidden" name="action" value="edit">
  <input type="hidden" name="id" value="<?php echo intval($dataset['id']); ?>">
  <div class="row g-2 align-items-end">
    <div class="col-md-6">
      <label class="form-label">Kategori Dataset</label>
      <select name="category_id" id="topCategorySelect" class="form-select" onchange="applyCategoryDirect(this)">
        <option value="">-- Pilih Kategori --</option>
        <?php foreach (($categories ?? []) as $c): ?>
          <?php
            $isSelectedCat = ($valCategoryId && $valCategoryId == $c['id']) || (!$valCategoryId && $valCategory === ($c['nama_kategori'] ?? ''));
          ?>
          <option value="<?php echo $c['id']; ?>" <?php echo $isSelectedCat ? 'selected' : ''; ?>>
            <?php echo $h($c['nama_kategori']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Jenis Data Alur Pelaporan</label>
      <select name="lapor_jenis" id="topLaporJenisSelect" class="form-select" onchange="this.form.submit()">
        <?php foreach ($planJenisList as $j): ?>
          <option value="<?php echo $h($j); ?>" <?php echo $j === $laporJenis ? 'selected' : ''; ?>><?php echo $h($j); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</form>

<style>
  .pe-wrap .btn { white-space: nowrap; flex-shrink: 0; }
  .pe-wrap .pe-label, .pe-wrap .pe-title { flex: 1 1 auto; min-width: 0; }
  .pe-wrap .pe-type { flex: 0 0 220px; width: 220px; }
  .pe-s .pe-toggle i { display: inline-block; transition: transform .15s; }
  .pe-s.pe-collapsed .pe-toggle i { transform: rotate(-90deg); }
  .pe-s .pe-count { display: none; align-self: center; flex-shrink: 0; white-space: nowrap; font-weight: 500; }
  .pe-s.pe-collapsed .pe-count { display: inline-block; }
  .pe-s.pe-collapsed .pe-qs, .pe-s.pe-collapsed .card-footer { display: none !important; }
  .pe-s.pe-collapsed .card-header { border-bottom: 0; }
  .sec-title{display:inline-flex;align-items:center;gap:8px}
  .sec-num{display:inline-grid;place-items:center;width:24px;height:24px;border-radius:50%;background:var(--brand-primary,#0a2540);color:#fff;font-size:.75rem;font-weight:700}

  .csv-preview-toolbar { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; padding:10px 16px; background:#f8fafc; border-bottom:1px solid #e2e8f0; }
  .csv-preview-scroll { flex:1 1 auto; min-height:0; overflow:auto; background:#fff; }
  .csv-preview-table { width:max-content; min-width:100%; border-collapse:collapse; font-size:0.84rem; }
  .csv-preview-table th { position:sticky; top:0; z-index:2; background:#10253f; color:#fff; padding:10px 14px; text-align:left; font-weight:600; white-space:nowrap; border-bottom:2px solid #0b1a2d; }
  .csv-preview-table td { padding:8px 14px; border-bottom:1px solid #f1f5f9; color:#1e293b; max-width:340px; white-space:normal; word-break:break-word; vertical-align:top; }
  .csv-preview-table tbody tr:nth-child(even) { background:#f8fafc; }
  .csv-preview-table tbody tr:hover { background:#eff6ff; }
  .csv-preview-table .csv-no { width:48px; text-align:center; color:#64748b; background:#f8fafc; position:sticky; left:0; z-index:1; border-right:1px solid #e2e8f0; }
  .csv-preview-table thead .csv-no { background:#10253f; color:#fff; z-index:3; border-right-color:#1e3a5f; }
  .edit-inline-csv-target .csv-preview-table th { background:#f8fafc; color:#1e293b; border-bottom:1px solid #cbd5e1; border-right:1px solid #e2e8f0; }
  .edit-inline-csv-target .csv-preview-table td { border-right:1px solid #f1f5f9; }
  .edit-inline-csv-target .csv-preview-table thead .csv-no { background:#f8fafc; color:#64748b; border-right-color:#e2e8f0; }
</style>

<form method="post" action="index.php?route=dataset&action=update" enctype="multipart/form-data" onsubmit="return prepareEditAll()">
  <input type="hidden" name="id" value="<?php echo intval($dataset['id']); ?>">
  <input type="hidden" name="category_id" value="<?php echo intval($valCategoryId); ?>">
  <input type="hidden" name="lapor_jenis" value="<?php echo $h($laporJenis); ?>">
  <input type="hidden" name="lapor_rows" id="csv-rows">
  <input type="hidden" name="lapor_sections" id="pe-json">

  <div class="row g-3">
    <!-- Bagian 0: Informasi Dataset -->
    <div class="col-12">
      <div class="card">
        <div class="card-header" style="color: #F97316;">Informasi Dataset</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Judul Dataset</label>
              <input type="text" name="title" class="form-control" value="<?php echo $h($valTitle); ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Kategori Dataset</label>
              <?php if (!empty($categories)): ?>
                <input type="text" name="category" class="form-control" value="<?php echo $h($valCategory); ?>" placeholder="Pilih kategori di atas" readonly required>
              <?php else: ?>
                <select name="category" class="form-select" required>
                  <?php
                  $allOpts = ['Invensi Inovasi', 'Litbangjirap', 'Sekretariat'];
                  $filtered = is_array($allowedCategories ?? null) ? $allowedCategories : $allOpts;
                  foreach ($filtered as $o) {
                    $sel = ($valCategory === $o) ? 'selected' : '';
                    echo '<option value="' . $h($o) . '" ' . $sel . '>' . $h($o) . '</option>';
                  }
                  ?>
                </select>
              <?php endif; ?>
            </div>

            <?php if ($isSuperAdmin): ?>
            <div class="col-md-6">
              <label class="form-label">Divisi Pemilik Data</label>
              <select name="target_divisi" class="form-select" required>
                <option value="">-- Pilih Divisi --</option>
                <option value="sekretariat" <?php echo $valDivisi === 'sekretariat' ? 'selected' : ''; ?>>Sekretariat</option>
                <option value="inovasi" <?php echo $valDivisi === 'inovasi' ? 'selected' : ''; ?>>Invensi Inovasi</option>
                <option value="litbang" <?php echo $valDivisi === 'litbang' ? 'selected' : ''; ?>>Litbangjirap</option>
              </select>
              <div class="form-text">Karena admin bisa mengisi data lintas divisi, pilih divisi pemilik sebenarnya supaya dataset ini muncul di katalog divisi yang benar.</div>
            </div>
            <?php endif; ?>

            <div class="col-md-6">
              <label class="form-label">Jenis Data</label>
              <select name="jenis_data" class="form-select" required>
                <option value="">-- Pilih Jenis --</option>
                <?php foreach (['Tahunan', 'Semester', 'Triwulan', 'Bulanan', 'Harian', 'Insidental'] as $jd): ?>
                  <option value="<?php echo $jd; ?>" <?php echo $valJenisData === $jd ? 'selected' : ''; ?>><?php echo $jd; ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Tahun Data</label>
              <input type="number" name="tahun_data" class="form-control" min="1900" max="2100" value="<?php echo $h($valTahunData); ?>">
            </div>

            <div class="col-md-6">
              <label class="form-label">Instansi / Produsen Data</label>
              <input type="text" name="instansi" class="form-control" value="<?php echo $h($valInstansi); ?>">
            </div>

            <div class="col-md-6">
              <label class="form-label">Frekuensi Pembaharuan Data</label>
              <select name="frekuensi_update" class="form-select">
                <option value="">-- Pilih Frekuensi --</option>
                <?php foreach (['Tahunan', 'Semester', 'Triwulan', 'Bulanan', 'Tidak Berkala'] as $fu): ?>
                  <option value="<?php echo $fu; ?>" <?php echo $valFrekUpdate === $fu ? 'selected' : ''; ?>><?php echo $fu; ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label class="form-label">Tanggal Pembaharuan Data</label>
              <input type="date" name="tanggal_update" class="form-control" value="<?php echo $h($valTglUpdate); ?>">
            </div>

            <div class="col-md-12">
              <label class="form-label">Deskripsi Dataset</label>
              <textarea name="deskripsi" rows="4" class="form-control"><?php echo $h($valDeskripsi); ?></textarea>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bagian 1: Template CSV -->
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
          <b class="me-auto sec-title"><span class="sec-num">1</span>Template CSV &ndash; <?php echo $h($laporJenis); ?></b>
          <button type="button" class="btn btn-sm btn-outline-dark" onclick="csvAdd('row')">+ Baris Contoh</button>
          <button type="button" class="btn btn-sm btn-outline-dark" onclick="csvAdd('col')">+ Kolom</button>
          <button type="button" class="btn btn-sm btn-outline-dark" onclick="document.getElementById('tpl-file').click()"><i class="bi bi-upload me-1"></i>Upload CSV</button>
          <input type="file" id="tpl-file" accept=".csv,.txt,text/csv" class="d-none">
          <a class="btn btn-sm btn-outline-primary" href="index.php?route=plan&action=csv&jenis=<?php echo urlencode($laporJenis); ?>"><i class="bi bi-download me-1"></i>Unduh</a>
        </div>
        <div class="card-body">
          <p class="small text-muted mb-2">Baris pertama = nama kolom. Baris contoh (opsional) ikut terunduh sebagai panduan pengisian. Template ini muncul di tombol <b>Template</b> pada halaman Pelaporan Data produsen untuk jenis <?php echo $h($laporJenis); ?>.</p>
          <div id="tpl-msg" role="status"></div>
          <div class="table-responsive"><table class="table table-bordered table-sm mb-0" id="csv-tbl"></table></div>
        </div>
      </div>
    </div>

    <!-- Bagian 2: Isian Formulir Pelaporan Data -->
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="pe-wrap card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h6 class="fw-bold mb-0 sec-title"><span class="sec-num">2</span>Isian Formulir Pelaporan Data</h6>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary pe-all" data-on="1" onclick="collapseAll(true, this)"><i class="bi bi-chevron-bar-contract"></i> Ciutkan Semua</button>
            <button type="button" class="btn btn-sm btn-outline-secondary pe-all" data-on="0" onclick="collapseAll(false, this)"><i class="bi bi-chevron-bar-expand"></i> Buka Semua</button>
          </div>
        </div>
        <div class="card-body">
          <div id="pe-sections" class="pe-wrap"></div>
          <button type="button" class="btn btn-sm btn-outline-secondary" onclick="newSection()">+ Bagian Baru</button>
        </div>
      </div>
    </div>

    <!-- Bagian 3: File Tersimpan & Lampiran Dataset -->
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-header fw-bold">File Lampiran Dataset</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label"><?php echo $isSuperAdmin ? 'File Dataset' : 'File Dataset (boleh lebih dari satu)'; ?></label>
              <?php if (!$isSuperAdmin): ?>
                <input type="file" name="file[]" class="form-control" accept=".xls,.xlsx,.csv,.zip,.doc,.docx" multiple>
              <?php endif; ?>
              <?php if (!empty($datasetFiles ?? [])): ?>
                <div class="mt-2">
                  <div class="text-muted small mb-1">File tersimpan</div>
                  <div class="list-group">
                    <?php foreach ($datasetFiles as $df): ?>
                      <?php $fp = (string)($df['file_path'] ?? ''); ?>
                      <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div class="text-truncate" title="<?php echo $h($fp); ?>"><?php echo $h($fp); ?></div>
                        <div class="d-flex gap-1 flex-shrink-0">
                          <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_file_<?php echo intval($df['id'] ?? 0); ?>">Hapus</button>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php elseif (!empty($dataset['file_path'])): ?>
                <div class="list-group mt-2">
                  <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                    <div class="text-truncate" title="<?php echo $h($dataset['file_path']); ?>"><?php echo $h($dataset['file_path']); ?></div>
                  </div>
                </div>
              <?php elseif ($isSuperAdmin): ?>
                <div class="text-muted small">Belum ada file dataset.</div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label class="form-label">File Data Word</label>
              <?php if (!$isSuperAdmin): ?>
                <input type="file" name="metadata[]" class="form-control" accept=".doc,.docx" multiple>
              <?php endif; ?>
              <?php if (!empty($datasetDocs ?? [])): ?>
                <div class="mt-2">
                  <div class="text-muted small mb-1">Dokumen tersimpan</div>
                  <div class="list-group">
                    <?php foreach ($datasetDocs as $dd): ?>
                      <?php $fp = (string)($dd['file_path'] ?? ''); ?>
                      <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div class="text-truncate" title="<?php echo $h($fp); ?>"><?php echo $h($fp); ?></div>
                        <div class="d-flex gap-1 flex-shrink-0">
                          <button class="btn btn-sm btn-outline-primary" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($fp), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
                          <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_doc_<?php echo intval($dd['id'] ?? 0); ?>">Hapus</button>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php elseif (!empty($dataset['metadata_path'])): ?>
                <div class="list-group mt-2">
                  <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                    <div class="text-truncate" title="<?php echo $h($dataset['metadata_path']); ?>"><?php echo $h($dataset['metadata_path']); ?></div>
                    <button class="btn btn-sm btn-outline-primary flex-shrink-0" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($dataset['metadata_path']), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
                  </div>
                </div>
              <?php elseif ($isSuperAdmin): ?>
                <div class="text-muted small">Belum ada dokumen Word.</div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label class="form-label"><?php echo $isSuperAdmin ? 'File PDF' : 'Upload File PDF (boleh lebih dari satu)'; ?></label>
              <?php if (!$isSuperAdmin): ?>
                <input type="file" name="pdf[]" class="form-control" accept=".pdf" multiple>
              <?php endif; ?>
              <?php if (!empty($datasetPdfs ?? [])): ?>
                <div class="mt-2">
                  <div class="text-muted small mb-1">File PDF tersimpan</div>
                  <div class="list-group">
                    <?php foreach ($datasetPdfs as $dpf): ?>
                      <?php $fp = (string)($dpf['file_path'] ?? ''); ?>
                      <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div class="text-truncate" title="<?php echo $h($fp); ?>"><?php echo $h($fp); ?></div>
                        <div class="d-flex gap-1 flex-shrink-0">
                          <button class="btn btn-sm btn-outline-primary" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($fp), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
                          <button class="btn btn-sm btn-outline-danger" type="submit" form="delete_pdf_<?php echo intval($dpf['id'] ?? 0); ?>">Hapus</button>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php elseif (!empty($dataset['pdf_path'])): ?>
                <div class="list-group mt-2">
                  <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                    <div class="text-truncate" title="<?php echo $h($dataset['pdf_path']); ?>"><?php echo $h($dataset['pdf_path']); ?></div>
                    <button class="btn btn-sm btn-outline-primary flex-shrink-0" type="button" onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($dataset['pdf_path']), ENT_QUOTES, 'UTF-8'); ?>)">Preview</button>
                  </div>
                </div>
              <?php elseif ($isSuperAdmin): ?>
                <div class="text-muted small">Belum ada file PDF.</div>
              <?php endif; ?>
            </div>

            <?php
            $inlineCsvFiles = [];
            if (!empty($datasetFiles ?? [])) {
                foreach ($datasetFiles as $df) {
                    $fp = (string)($df['file_path'] ?? '');
                    if ($fp !== '' && strtolower(pathinfo($fp, PATHINFO_EXTENSION)) === 'csv') {
                        $inlineCsvFiles[] = $fp;
                    }
                }
            } elseif (!empty($dataset['file_path'] ?? '') && strtolower(pathinfo((string)$dataset['file_path'], PATHINFO_EXTENSION)) === 'csv') {
                $inlineCsvFiles[] = (string)$dataset['file_path'];
            }
            ?>
            <?php if (!empty($inlineCsvFiles)): ?>
              <div class="col-12">
                <?php foreach ($inlineCsvFiles as $idx => $csvFile): ?>
                  <div class="card shadow-sm border <?php echo $idx > 0 ? 'mt-3' : ''; ?>" style="border-radius:12px; overflow:hidden;">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                      <div class="fw-semibold text-truncate" title="<?php echo $h($csvFile); ?>">
                        <span class="badge bg-secondary me-2">CSV</span>
                        <?php echo $h($csvFile); ?>
                      </div>
                      <button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0"
                        onclick="openEditPreview(<?php echo intval($dataset['id']); ?>, <?php echo htmlspecialchars(json_encode($csvFile), ENT_QUOTES, 'UTF-8'); ?>)">
                        Perbesar
                      </button>
                    </div>
                    <div class="card-body p-0">
                      <div class="edit-inline-csv-target d-flex flex-column"
                           style="max-height:420px; overflow:hidden;"
                           data-dataset-id="<?php echo intval($dataset['id']); ?>"
                           data-file="<?php echo $h($csvFile); ?>">
                        <div class="p-3 text-muted small">Memuat tabel CSV...</div>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="mt-3 d-flex gap-2">
    <button class="btn btn-primary" type="submit">Update</button>
    <a class="btn btn-secondary" href="index.php?route=dataset">Kembali</a>
  </div>
</form>

<?php if (!empty($datasetFiles ?? [])): ?>
  <?php foreach ($datasetFiles as $df): ?>
    <form id="delete_file_<?php echo intval($df['id'] ?? 0); ?>" method="post" action="index.php?route=dataset&action=delete_file" class="d-none">
      <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
      <input type="hidden" name="file_id" value="<?php echo intval($df['id'] ?? 0); ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($datasetDocs ?? [])): ?>
  <?php foreach ($datasetDocs as $dd): ?>
    <form id="delete_doc_<?php echo intval($dd['id'] ?? 0); ?>" method="post" action="index.php?route=dataset&action=delete_doc" class="d-none">
      <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
      <input type="hidden" name="doc_id" value="<?php echo intval($dd['id'] ?? 0); ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($datasetPdfs ?? [])): ?>
  <?php foreach ($datasetPdfs as $dpf): ?>
    <form id="delete_pdf_<?php echo intval($dpf['id'] ?? 0); ?>" method="post" action="index.php?route=dataset&action=delete_pdf" class="d-none">
      <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
      <input type="hidden" name="pdf_id" value="<?php echo intval($dpf['id'] ?? 0); ?>">
    </form>
  <?php endforeach; ?>
<?php endif; ?>

<div class="modal fade" id="editPreviewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: min(96vw, 1240px);">
    <div class="modal-content" style="border-radius:14px; overflow:hidden;">
      <div class="modal-header">
        <div>
          <h5 class="modal-title fw-bold" id="editPreviewTitle">Pratinjau Dokumen</h5>
          <small class="text-muted">Isi dokumen ditampilkan langsung di dalam popup.</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0 d-flex flex-column" style="height:75vh; overflow:hidden;">
        <div id="editPreviewLoading" class="d-flex align-items-center justify-content-center flex-grow-1 text-muted">
          Memuat pratinjau...
        </div>
        <div id="editPreviewContent" class="d-none flex-column flex-grow-1" style="min-height:0; overflow:hidden;"></div>
        <iframe id="editPreviewFrame" title="Pratinjau file dataset"
          class="d-none flex-grow-1"
          style="width:100%;height:100%;border:0;background:#fff;"
          referrerpolicy="same-origin"></iframe>
      </div>
    </div>
  </div>
</div>

<script>
function applyCategoryDirect(select) {
  var catInput = document.querySelector('input[name="category"]');
  var catIdInput = document.querySelector('form[action*="action=update"] input[name="category_id"]');
  var selectedText = select.selectedIndex > 0 ? select.options[select.selectedIndex].text.trim() : '';
  if (catInput) catInput.value = selectedText;
  if (catIdInput) catIdInput.value = select.value || '0';
}

function applyLaporJenisDirect(select) {
  var val = select.value;
  var hiddenInput = document.querySelector('form[action*="action=update"] input[name="lapor_jenis"]');
  if (hiddenInput) hiddenInput.value = val;

  var csvTitle = document.querySelector('.sec-title');
  if (csvTitle) csvTitle.innerHTML = '<span class="sec-num">1</span>Template CSV &ndash; ' + val;

  var dlLink = document.querySelector('a[href*="route=plan&action=csv"]');
  if (dlLink) dlLink.href = 'index.php?route=plan&action=csv&jenis=' + encodeURIComponent(val);
}

// === Template CSV ===
let cCols = <?php echo json_encode(array_values($laporCsv['cols']), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>,
    cRows = <?php echo json_encode($laporCsv['rows'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>;
const cT = document.getElementById('csv-tbl'),
      cEsc = t => String(t ?? '').replace(/[&<>"]/g, c => `&#${c.charCodeAt(0)};`);

function csvSync() {
  cCols = [...cT.querySelectorAll('thead input')].map(i => i.value);
  cRows = [...cT.querySelectorAll('tbody tr')].map(tr => [...tr.querySelectorAll('input')].map(i => i.value));
}
function csvDraw() {
  cT.innerHTML = '<thead><tr>' + cCols.map((c, i) => `<th><div class="input-group input-group-sm"><input name="lapor_cols[]" class="form-control fw-bold" value="${cEsc(c)}"><button type="button" class="btn btn-outline-danger" onclick="csvDel('col',${i})">×</button></div></th>`).join('') + '<th></th></tr></thead><tbody>'
    + cRows.map((r, ri) => '<tr>' + cCols.map((_, ci) => `<td><input class="form-control form-control-sm border-0" value="${cEsc(r[ci])}"></td>`).join('') + `<td><button type="button" class="btn btn-sm btn-link text-danger" onclick="csvDel('row',${ri})">×</button></td></tr>`).join('') + '</tbody>';
}
function csvAdd(k) { csvSync(); k === 'row' ? cRows.push([]) : cCols.push('Kolom ' + (cCols.length + 1)); csvDraw(); }
function csvDel(k, i) { csvSync(); if (k === 'row') cRows.splice(i, 1); else if (cCols.length > 1) { cCols.splice(i, 1); cRows.forEach(r => r.splice(i, 1)); } csvDraw(); }

function tplParse(buf) {
  const b = new Uint8Array(buf);
  let t;
  if (b[0] === 0xFF && b[1] === 0xFE) t = new TextDecoder('utf-16le').decode(b);
  else { try { t = new TextDecoder('utf-8', { fatal: true }).decode(b); } catch (e) { t = new TextDecoder('windows-1252').decode(b); } }
  t = t.replace(/^\uFEFF/, '').replace(/^sep=.\r?\n/i, '');
  const first = t.split(/\r?\n/)[0], cnt = c => first.split(c).length;
  const d = [';', ',', '\t'].reduce((a, c) => cnt(c) > cnt(a) ? c : a);
  const out = []; let row = [], f = '', q = false;
  for (let i = 0; i < t.length; i++) {
    const c = t[i];
    if (q) { if (c === '"') { if (t[i + 1] === '"') { f += '"'; i++; } else q = false; } else f += c; }
    else if (c === '"' && f === '') q = true;
    else if (c === d) { row.push(f); f = ''; }
    else if (c === '\n' || c === '\r') { if (c === '\r' && t[i + 1] === '\n') i++; row.push(f); out.push(row); row = []; f = ''; }
    else f += c;
  }
  if (f !== '' || row.length) { row.push(f); out.push(row); }
  const rows = out.map(r => r.map(v => v.trim())).filter(r => r.some(v => v));
  if (!rows.length) throw new Error('File CSV kosong.');
  const w = Math.max(...rows.map(r => r.length));
  if (w > 50) throw new Error('Maksimal 50 kolom.');
  return { cols: Array.from({ length: w }, (_, i) => rows[0][i] || 'Kolom ' + (i + 1)), rows: rows.slice(1, 101).map(r => Array.from({ length: w }, (_, i) => r[i] || '')) };
}

document.getElementById('tpl-file').addEventListener('change', e => {
  const file = e.target.files[0]; e.target.value = '';
  if (!file) return;
  const boxMsg = document.getElementById('tpl-msg'), msg = (t, k) => { boxMsg.className = 'alert alert-' + k + ' py-2 small mb-2'; boxMsg.textContent = t; };
  if (!/\.(csv|txt)$/i.test(file.name)) return msg('Pilih file .csv (dari Excel: File > Simpan Sebagai > CSV).', 'warning');
  const fr = new FileReader();
  fr.onload = () => {
    let r; try { r = tplParse(fr.result); } catch (err) { return msg(err.message, 'danger'); }
    if (!confirm('Kolom dan baris contoh saat ini akan diganti dengan isi file CSV. Lanjutkan?')) return;
    cCols = r.cols; cRows = r.rows; csvDraw();
    msg(`Berhasil memuat ${r.cols.length} kolom dan ${r.rows.length} baris contoh dari "${file.name}".`, 'success');
  };
  fr.readAsArrayBuffer(file);
});
csvDraw();

// === Isian Formulir Pelaporan ===
const TYPES = { text: 'Jawaban singkat', textarea: 'Paragraf', radio: 'Pilihan ganda', checkbox: 'Kotak centang', date: 'Tanggal', file: 'Upload file (PDF/DOC)' };
const box = document.getElementById('pe-sections');
const mk = html => { const t = document.createElement('template'); t.innerHTML = html.trim(); return t.content.firstChild; };

function move(el, dir) { const s = dir < 0 ? el.previousElementSibling : el.nextElementSibling; if (s) dir < 0 ? s.before(el) : s.after(el); }
function addOpt(list, v) {
  const o = mk('<div class="pe-o d-flex align-items-center gap-2 mb-1"><div class="input-group input-group-sm flex-grow-1"><span class="input-group-text">○</span><input class="form-control"></div><button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0" title="Hapus opsi">×</button></div>');
  o.querySelector('input').value = v; o.querySelector('button').onclick = () => o.remove(); list.appendChild(o);
}
function addQuestion(wrap, [label, type, d], after) {
  const q = mk(`<div class="pe-q border rounded p-3 mb-2 bg-white">
    <div class="d-flex gap-2 mb-2"><input class="form-control fw-semibold pe-label" placeholder="Pertanyaan">
    <select class="form-select pe-type">${Object.entries(TYPES).map(([k, v]) => `<option value="${k}">${v}</option>`).join('')}</select></div>
    <div class="pe-choice"><div class="pe-opts"></div><button type="button" class="btn btn-link btn-sm p-0 pe-add">+ Tambah opsi</button></div>
    <div class="d-flex justify-content-end gap-1 border-top pt-2 mt-2">
      <button type="button" class="btn btn-sm btn-light" data-a="up">↑</button><button type="button" class="btn btn-sm btn-light" data-a="down">↓</button>
      <button type="button" class="btn btn-sm btn-light" data-a="dup">Duplikat</button><button type="button" class="btn btn-sm btn-outline-danger" data-a="del">Hapus</button></div></div>`);
  const sel = q.querySelector('select'), opts = q.querySelector('.pe-opts'), choice = q.querySelector('.pe-choice');
  q.querySelector('.pe-label').value = label; sel.value = type;
  (Array.isArray(d) ? d : []).forEach(v => addOpt(opts, v));
  const sync = () => { choice.style.display = ['radio', 'checkbox'].includes(sel.value) ? '' : 'none'; if (!choice.style.display && !opts.children.length) addOpt(opts, 'Opsi 1'); };
  sel.onchange = sync; sync();
  q.querySelector('.pe-add').onclick = () => addOpt(opts, '');
  q.querySelectorAll('[data-a]').forEach(b => b.onclick = () => ({ up: () => move(q, -1), down: () => move(q, 1), del: () => q.remove(), dup: () => addQuestion(wrap, readQ(q), q) })[b.dataset.a]());
  after ? after.after(q) : wrap.appendChild(q);
}
function addSection(title, qs, after) {
  const s = mk(`<div class="pe-s card mb-3"><div class="card-header d-flex gap-2"><button type="button" class="btn btn-sm btn-light pe-toggle" aria-expanded="true" title="Ciutkan blok"><i class="bi bi-chevron-down"></i></button>
    <input class="form-control fw-bold pe-title" placeholder="Judul bagian"><span class="badge text-bg-light border pe-count"></span>
    <button type="button" class="btn btn-sm btn-light" data-a="up">↑</button><button type="button" class="btn btn-sm btn-light" data-a="down">↓</button>
    <button type="button" class="btn btn-sm btn-outline-danger" data-a="del">Hapus</button></div>
    <div class="card-body pe-qs"></div><div class="card-footer d-flex flex-wrap gap-2"><button type="button" class="btn btn-sm btn-outline-primary" data-f="q">+ Pertanyaan</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" data-f="s">+ Bagian Baru di Bawah Ini</button></div></div>`);
  const wrap = s.querySelector('.pe-qs');
  s.querySelector('.pe-title').value = title;
  qs.forEach(q => addQuestion(wrap, q));
  s.querySelector('.pe-toggle').onclick = () => { setCollapsed(s, !s.classList.contains('pe-collapsed')); peMark(null); };
  s.querySelector('[data-f="q"]').onclick = () => addQuestion(wrap, ['', 'text', '']);
  s.querySelector('[data-f="s"]').onclick = () => newSection(s);
  s.querySelectorAll('.card-header [data-a]').forEach(b => b.onclick = () => b.dataset.a === 'del' ? confirm('Hapus bagian ini?') && s.remove() : move(s, b.dataset.a === 'up' ? -1 : 1));
  after ? after.after(s) : box.appendChild(s);
  return s;
}
function setCollapsed(s, on) {
  s.classList.toggle('pe-collapsed', on);
  s.querySelector('.pe-count').textContent = s.querySelectorAll('.pe-q').length + ' pertanyaan';
  const t = s.querySelector('.pe-toggle');
  t.setAttribute('aria-expanded', String(!on));
  t.title = on ? 'Buka blok' : 'Ciutkan blok';
}
let peAllBtn = null, peSnap = null;
function collapseAll(on, btn) {
  const secs = [...box.querySelectorAll('.pe-s')];
  if (peAllBtn === btn) {
    secs.forEach((s, i) => setCollapsed(s, peSnap[i] ?? false));
    peMark(null); return;
  }
  if (!peAllBtn) peSnap = secs.map(s => s.classList.contains('pe-collapsed'));
  secs.forEach(s => setCollapsed(s, on));
  peMark(btn);
}
function peMark(btn) {
  peAllBtn = btn;
  document.querySelectorAll('.pe-all').forEach(b => {
    const act = b === btn;
    b.classList.toggle('btn-secondary', act); b.classList.toggle('text-white', act); b.classList.toggle('btn-outline-secondary', !act);
    b.setAttribute('aria-pressed', act);
    b.title = act ? 'Klik lagi untuk membatalkan' : '';
    b.querySelector('i').className = act ? 'bi bi-check2' : (b.dataset.on === '1' ? 'bi bi-chevron-bar-contract' : 'bi bi-chevron-bar-expand');
  });
}
function newSection(after) {
  const s = addSection('', [['', 'text', '']], after);
  s.scrollIntoView({ behavior: 'smooth', block: 'center' });
  s.querySelector('.pe-title').focus({ preventScroll: true });
}
const readQ = q => [q.querySelector('.pe-label').value.trim(), q.querySelector('select').value, [...q.querySelectorAll('.pe-o input')].map(i => i.value.trim()).filter(Boolean)];
const readAll = () => [...box.querySelectorAll('.pe-s')].map(s => [s.querySelector('.pe-title').value.trim(), [...s.querySelectorAll('.pe-q')].map(readQ).filter(q => q[0])]);

function prepareEditAll() {
  csvSync();
  document.getElementById('csv-rows').value = JSON.stringify(cRows);
  document.getElementById('pe-json').value = JSON.stringify(readAll());
  return true;
}
<?php echo json_encode($laporSections, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG); ?>.forEach(([t, qs]) => setCollapsed(addSection(t, qs), true));

// === Pratinjau Dokumen & CSV Inline ===
function parseEditCsvRows(text) {
  var clean = String(text || '').replace(/^\uFEFF/, '');
  var firstLine = clean.split(/\r?\n/, 1)[0] || '';
  var delim = (firstLine.split(';').length > firstLine.split(',').length) ? ';' : ',';
  var rows = [], row = [], cell = '', inQuotes = false;
  for (var i = 0; i < clean.length; i++) {
    var ch = clean[i], next = clean[i + 1];
    if (inQuotes) {
      if (ch === '"' && next === '"') { cell += '"'; i++; }
      else if (ch === '"') inQuotes = false;
      else cell += ch;
    } else {
      if (ch === '"') inQuotes = true;
      else if (ch === delim) { row.push(cell.trim()); cell = ''; }
      else if (ch === '\r' && next === '\n') { row.push(cell.trim()); if (row.some(function(v){ return v !== ''; })) rows.push(row); row = []; cell = ''; i++; }
      else if (ch === '\n' || ch === '\r') { row.push(cell.trim()); if (row.some(function(v){ return v !== ''; })) rows.push(row); row = []; cell = ''; }
      else cell += ch;
    }
  }
  if (cell !== '' || row.length) {
    row.push(cell.trim());
    if (row.some(function(v){ return v !== ''; })) rows.push(row);
  }
  return rows;
}

function escapeEditPreviewHtml(str) {
  return String(str == null ? '' : str)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function renderEditCsvTable(container, csvText) {
  var rows = parseEditCsvRows(csvText);
  if (!rows.length) {
    container.innerHTML = '<div class="d-flex align-items-center justify-content-center h-100 text-muted p-4">File CSV kosong atau tidak memiliki data.</div>';
    return;
  }
  var header = rows[0], bodyRows = rows.slice(1), shownRows = bodyRows.slice(0, 300);
  var html = '<div class="csv-preview-toolbar">';
  html += '<span class="small text-muted fw-semibold">Menampilkan ' + shownRows.length + ' dari ' + bodyRows.length + ' baris</span>';
  html += '<input type="search" class="form-control form-control-sm" id="editCsvSearch" placeholder="Cari isi tabel..." style="max-width:240px;">';
  html += '</div><div class="csv-preview-scroll"><table class="csv-preview-table"><thead><tr><th class="csv-no">#</th>';
  header.forEach(function(col){ html += '<th>' + escapeEditPreviewHtml(col || '-') + '</th>'; });
  html += '</tr></thead><tbody id="editCsvTbody">';
  shownRows.forEach(function(r, idx){
    html += '<tr><td class="csv-no">' + (idx + 1) + '</td>';
    for (var c = 0; c < header.length; c++) html += '<td>' + escapeEditPreviewHtml(r[c] || '') + '</td>';
    html += '</tr>';
  });
  html += '</tbody></table></div>';
  container.innerHTML = html;

  var searchInput = document.getElementById('editCsvSearch');
  if (searchInput) {
    searchInput.addEventListener('input', function() {
      var q = searchInput.value.toLowerCase();
      container.querySelectorAll('#editCsvTbody tr').forEach(function(tr) {
        tr.style.display = tr.textContent.toLowerCase().indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }
}

function openEditPreview(datasetId, fileName) {
  var modalEl = document.getElementById('editPreviewModal');
  var frame = document.getElementById('editPreviewFrame');
  var content = document.getElementById('editPreviewContent');
  var loading = document.getElementById('editPreviewLoading');
  var title = document.getElementById('editPreviewTitle');

  var ext = String(fileName).split('.').pop().toLowerCase();
  title.textContent = 'Pratinjau ' + ext.toUpperCase() + ' - ' + String(fileName).split(/[\\/]/).pop();

  frame.classList.add('d-none');
  frame.onload = null;
  frame.onerror = null;
  frame.src = 'about:blank';

  content.classList.add('d-none');
  content.classList.remove('d-flex');
  content.innerHTML = '';

  loading.classList.remove('d-none');
  loading.textContent = 'Memuat pratinjau...';

  var previewUrl = 'index.php?route=catalog_preview&dataset_id=' +
    encodeURIComponent(datasetId) + '&file=' + encodeURIComponent(fileName);

  bootstrap.Modal.getOrCreateInstance(modalEl).show();

  if (ext === 'csv') {
    fetch(previewUrl, { credentials: 'same-origin' })
      .then(function(r){ if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
      .then(function(text){
        loading.classList.add('d-none');
        content.classList.remove('d-none');
        content.classList.add('d-flex');
        if (/^\s*(<!doctype|<html|<table|<div)/i.test(text)) {
          var doc = new DOMParser().parseFromString(text, 'text/html');
          content.innerHTML = doc.body ? doc.body.innerHTML : text;
        } else {
          renderEditCsvTable(content, text);
        }
      })
      .catch(function(){
        loading.textContent = 'Pratinjau CSV gagal dimuat. Pastikan file tersedia di server.';
      });
    return;
  }

  if (ext === 'pdf') previewUrl += '#toolbar=0&navpanes=0';

  frame.onload = function() {
    if (frame.src === 'about:blank') return;
    loading.classList.add('d-none');
    frame.classList.remove('d-none');
  };
  frame.onerror = function() {
    loading.textContent = 'Pratinjau gagal dimuat. Silakan coba lagi.';
  };
  frame.src = previewUrl;
}

document.getElementById('editPreviewModal')?.addEventListener('hidden.bs.modal', function() {
  var frame = document.getElementById('editPreviewFrame');
  var content = document.getElementById('editPreviewContent');
  var loading = document.getElementById('editPreviewLoading');
  frame.src = 'about:blank';
  frame.classList.add('d-none');
  content.innerHTML = '';
  content.classList.add('d-none');
  content.classList.remove('d-flex');
  loading.classList.remove('d-none');
  loading.textContent = 'Memuat pratinjau...';
});

document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('.edit-inline-csv-target').forEach(function(container) {
    var dsId = container.getAttribute('data-dataset-id');
    var fileName = container.getAttribute('data-file');
    var url = 'index.php?route=catalog_preview&dataset_id=' +
      encodeURIComponent(dsId) + '&file=' + encodeURIComponent(fileName);

    fetch(url, { credentials: 'same-origin' })
      .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
      .then(function(text) {
        if (/^\s*(<!doctype|<html|<table|<div)/i.test(text)) {
          var doc = new DOMParser().parseFromString(text, 'text/html');
          container.innerHTML = doc.body ? doc.body.innerHTML : text;
        } else {
          renderEditCsvTable(container, text);
        }
      })
      .catch(function() {
        container.innerHTML = '<div class="p-3 text-danger small">Tabel CSV gagal dimuat. Pastikan file tersedia di server.</div>';
      });
  });
});
</script>
