<?php $meta = $meta ?? []; ?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=catalog">Katalog Data</a></span>
    <span class="breadcrumb-item active">Detail Dataset</span>
  </nav>
  <div class="page-title">Detail Dataset</div>
  <div class="page-subtitle"><?php echo htmlspecialchars($dataset['title'] ?? ''); ?></div>
</div>
<div class="row g-3">
  <div class="col-md-8">
    <div class="card">
      <div class="card-header">Informasi Utama</div>
      <div class="card-body">
        <?php
        $canManageFiles = !empty($canManage);
        $canDownloadFiles = !empty($canDownload);
        $renderFileLink = function ($route, $file, $label, $icon, $btnClass = 'btn-primary', $size = 'btn-sm') use ($canDownloadFiles) {
            if ($canDownloadFiles) {
                echo '<a class="btn ' . $size . ' ' . $btnClass . '" href="index.php?route=' . $route . '&file=' . urlencode($file) . '"' . ($route === 'preview' ? ' target="_blank" rel="noopener"' : '') . '>';
                echo '<i class="bi ' . $icon . ' me-1"></i>' . htmlspecialchars($label);
                echo '</a>';
            } else {
                echo '<span class="badge bg-light text-muted border" title="Data ini hanya bisa diunduh oleh pihak terkait (divisi terkait, admin, atau pimpinan)"><i class="bi bi-lock me-1"></i>Tidak Berwenang</span>';
            }
        };
        ?>
        <div><strong>Judul:</strong> <?php echo htmlspecialchars($dataset['title']); ?></div>
        <div><strong>Kategori:</strong> <?php echo htmlspecialchars($dataset['category'] ?: ($dataset['category_id'] ?? '')); ?></div>
        <div><strong>Jenis Data:</strong> <?php echo htmlspecialchars($dataset['jenis_data'] ?? ''); ?></div>
        <div><strong>Tahun Data:</strong> <?php echo htmlspecialchars($dataset['tahun_data'] ?? $dataset['year'] ?? ''); ?></div>
        <div><strong>Instansi:</strong> <?php echo htmlspecialchars($dataset['instansi'] ?? $dataset['agency'] ?? ''); ?></div>
        <div><strong>Frekuensi Pembaharuan:</strong> <?php echo htmlspecialchars($dataset['frekuensi_update'] ?? ''); ?></div>
        <div><strong>Tanggal Pembaharuan:</strong> <?php echo htmlspecialchars($dataset['tanggal_update'] ?? ''); ?></div>
        <?php $tag = $statusTag ?? ['label' => 'Aktif', 'class' => 'success']; ?>
        <div><strong>Status Data:</strong>
          <span class="badge bg-<?php echo $tag['class']; ?>"><?php echo htmlspecialchars($tag['label']); ?></span>
        </div>
        <div><strong>Deskripsi:</strong> <?php echo nl2br(htmlspecialchars($dataset['deskripsi'] ?? $dataset['description'] ?? '')); ?></div>
        <?php if (!empty($datasetFiles ?? [])): ?>
          <div class="mt-3">
            <div class="fw-semibold mb-2">File Dataset</div>
            <div class="list-group">
              <?php foreach ($datasetFiles as $df): ?>
                <?php
                $f = (string)($df['file_path'] ?? '');
                if ($f === '') continue;
                $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                $isPdf = ($ext === 'pdf');
                $badge = ($ext === 'csv') ? 'CSV' : ($isPdf ? 'PDF' : (in_array($ext, ['xls', 'xlsx']) ? 'Excel' : (in_array($ext, ['doc', 'docx']) ? strtoupper($ext) : 'File')));
                ?>
                <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                  <div class="text-truncate">
                    <span class="badge bg-secondary me-2"><?php echo htmlspecialchars($badge); ?></span>
                    <span class="text-muted"><?php echo htmlspecialchars($f); ?></span>
                  </div>
                  <div class="d-flex gap-2 flex-shrink-0">
                    <?php if ($isPdf): ?>
                      <?php $renderFileLink('preview', $f, 'Lihat', 'bi-eye'); ?>
                    <?php else: ?>
                      <?php $renderFileLink('download', $f, 'Unduh', 'bi-download'); ?>
                    <?php endif; ?>
                    <?php if ($canManageFiles && !empty($df['id'])): ?>
                      <form method="post" action="index.php?route=dataset&action=delete_file" class="d-inline">
                        <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
                        <input type="hidden" name="file_id" value="<?php echo intval($df['id']); ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php elseif (!empty($dataset['file_path'])):
          $f = $dataset['file_path'];
          $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
          $isPdf = ($ext === 'pdf');
          $label = ($ext === 'csv') ? 'Download Dataset (CSV)' : (in_array($ext, ['xls', 'xlsx']) ? 'Download Excel' : (in_array($ext, ['doc', 'docx']) ? 'Download Data Word' : 'Download File'));
        ?>
          <div class="mt-2 d-flex gap-2">
            <?php if ($isPdf): ?>
              <?php $renderFileLink('preview', $f, 'Lihat PDF', 'bi-eye', 'btn-primary', 'btn'); ?>
            <?php else: ?>
              <?php $renderFileLink('download', $f, $label, 'bi-download', 'btn-primary', 'btn'); ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($datasetDocs ?? [])): ?>
          <div class="mt-3">
            <div class="fw-semibold mb-2">Dokumen Word</div>
            <div class="list-group">
              <?php foreach ($datasetDocs as $dd): ?>
                <?php $m = (string)($dd['file_path'] ?? '');
                if ($m === '') continue; ?>
                <?php $mext = strtolower(pathinfo($m, PATHINFO_EXTENSION)); ?>
                <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                  <div class="text-truncate">
                    <span class="badge bg-secondary me-2"><?php echo htmlspecialchars($mext === 'docx' ? 'DOCX' : 'DOC'); ?></span>
                    <span class="text-muted"><?php echo htmlspecialchars($m); ?></span>
                  </div>
                  <div class="d-flex gap-2 flex-shrink-0">
                    <?php $renderFileLink('download', $m, 'Unduh', 'bi-download', 'btn-outline-secondary'); ?>
                    <?php if ($canManageFiles && !empty($dd['id'])): ?>
                      <form method="post" action="index.php?route=dataset&action=delete_doc" class="d-inline">
                        <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
                        <input type="hidden" name="doc_id" value="<?php echo intval($dd['id']); ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php elseif (!empty($dataset['metadata_path'])):
          $m = $dataset['metadata_path'];
          $mext = strtolower(pathinfo($m, PATHINFO_EXTENSION));
          $mlabel = in_array($mext, ['doc', 'docx']) ? 'Download Data Word' : 'Download Dokumen';
        ?>
          <div class="mt-2 d-flex gap-2">
            <?php $renderFileLink('download', $m, $mlabel, 'bi-file-earmark-text', 'btn-outline-secondary', 'btn'); ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($datasetPdfs ?? [])): ?>
          <div class="mt-3">
            <div class="fw-semibold mb-2">File PDF</div>
            <div class="list-group">
              <?php foreach ($datasetPdfs as $dpf): ?>
                <?php $p = (string)($dpf['file_path'] ?? '');
                if ($p === '') continue; ?>
                <div class="list-group-item d-flex justify-content-between align-items-center gap-2">
                  <div class="text-truncate">
                    <span class="badge bg-secondary me-2">PDF</span>
                    <span class="text-muted"><?php echo htmlspecialchars($p); ?></span>
                  </div>
                  <div class="d-flex gap-2 flex-shrink-0">
                    <?php $renderFileLink('preview', $p, 'Lihat', 'bi-eye'); ?>
                    <?php if ($canManageFiles && !empty($dpf['id'])): ?>
                      <form method="post" action="index.php?route=dataset&action=delete_pdf" class="d-inline">
                        <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
                        <input type="hidden" name="pdf_id" value="<?php echo intval($dpf['id']); ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php elseif (!empty($dataset['pdf_path'])): ?>
          <div class="mt-2 d-flex gap-2">
            <?php $renderFileLink('preview', $dataset['pdf_path'], 'Lihat PDF', 'bi-eye', 'btn-primary', 'btn'); ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="card mt-3">
      <div class="card-header">Metadata Lengkap</div>
      <div class="card-body">
        <?php if (!empty($meta)): ?>
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Nama Field</th>
                  <th>Nilai</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($meta as $m): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($m['nama_field']); ?></td>
                    <td><?php echo htmlspecialchars($m['nilai_field']); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <div class="text-muted">Belum ada metadata.</div>
        <?php endif; ?>
        <?php if (!empty($datasetTables ?? [])): ?>
          <div class="mt-4">
            <h6 class="mb-2">Tabel Dataset</h6>
            <div class="accordion" id="datasetTablesAccordion">
              <?php foreach (($datasetTables ?? []) as $i => $t): ?>
                <?php $accId = 'dsTable' . intval($i); ?>
                <div class="accordion-item">
                  <h2 class="accordion-header" id="<?php echo $accId; ?>Head">
                    <button class="accordion-button <?php echo $i === 0 ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $accId; ?>Body" aria-expanded="<?php echo $i === 0 ? 'true' : 'false'; ?>" aria-controls="<?php echo $accId; ?>Body">
                      <?php echo htmlspecialchars($t['file'] ?? ''); ?>
                    </button>
                  </h2>
                  <div id="<?php echo $accId; ?>Body" class="accordion-collapse collapse <?php echo $i === 0 ? 'show' : ''; ?>" aria-labelledby="<?php echo $accId; ?>Head" data-bs-parent="#datasetTablesAccordion">
                    <div class="accordion-body">
                      <?php if (!empty($t['error'])): ?>
                        <div class="alert alert-warning mb-0"><?php echo htmlspecialchars($t['error']); ?></div>
                      <?php else: ?>
                        <div class="table-responsive">
                          <table class="table table-striped">
                            <thead>
                              <tr>
                                <?php foreach (($t['header'] ?? []) as $h): ?>
                                  <th><?php echo htmlspecialchars($h); ?></th>
                                <?php endforeach; ?>
                              </tr>
                            </thead>
                            <tbody>
                              <?php foreach (($t['rows'] ?? []) as $row): ?>
                                <tr>
                                  <?php foreach ($row as $cell): ?>
                                    <td><?php echo htmlspecialchars($cell); ?></td>
                                  <?php endforeach; ?>
                                </tr>
                              <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['user']['role']) && in_array(strtolower(trim($_SESSION['user']['role'])), ['pimpinan', 'super_admin'], true)): ?>
          <div class="card mt-3" id="feedbackCard">
            <div class="card-header d-flex align-items-center justify-content-between">
              <span>Feedback / Evaluasi</span>
              <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#feedbackForm">
                <i class="bi bi-chat-left-text me-1"></i>Berikan Feedback
              </button>
            </div>
            <div class="collapse" id="feedbackForm">
            <div class="card-body">
              <form method="post" action="index.php?route=dataset&action=feedback">
                <input type="hidden" name="dataset_id" value="<?php echo intval($dataset['id']); ?>">
                <input type="hidden" name="redirect_url" value="index.php?route=dataset&action=show&id=<?php echo intval($dataset['id']); ?>">
                <div class="mb-3">
                  <label class="form-label">Tujuan Feedback</label>
                  <select name="recipient_role" class="form-select" required>
                    <option value="">Pilih tujuan</option>
                    <option value="produsen_data:sekretariat">Produsen Data - Sekretariat</option>
                    <option value="produsen_data:inovasi">Produsen Data - Inovasi</option>
                    <option value="produsen_data:litbang">Produsen Data - Litbang</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label class="form-label">Isi Feedback</label>
                  <textarea name="message" class="form-control" rows="3" required placeholder="Tulis tanggapan Anda..."></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Kirim Feedback</button>
              </form>
            </div>
            </div>
          </div>
          <?php if (!empty($_GET['open_feedback'])): ?>
          <script>
            document.addEventListener('DOMContentLoaded', function () {
              var el = document.getElementById('feedbackForm');
              var card = document.getElementById('feedbackCard');
              if (el && window.bootstrap) {
                new bootstrap.Collapse(el, { show: true });
              }
              if (card) card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
          </script>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card">
      <div class="card-header">Ringkasan</div>
      <div class="card-body">
        <div class="mb-2"><strong>Diupload oleh:</strong> <?php echo htmlspecialchars($uploader['name'] ?? ''); ?></div>
        <div class="mb-2">
          <strong>Status:</strong>
          <?php
            $st = strtolower(trim((string)($dataset['status'] ?? 'pending')));
            $stLabel = htmlspecialchars($dataset['status'] ?? '');
            $stClass = 'bg-secondary';
            if ($st === 'approved') { $stClass = 'bg-success'; }
            elseif ($st === 'revised') { $stClass = 'bg-warning text-dark'; }
          ?>
          <span class="badge <?php echo $stClass; ?>"><?php echo $stLabel; ?></span>
        </div>
        <div><strong>Dibuat:</strong> <?php echo htmlspecialchars($dataset['created_at'] ?? ''); ?></div>
      </div>
    </div>
  </div>
</div>