<?php
$romanNumerals = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
$isEdit = !empty($report);
$isFromTarget = !empty($targetData);
$pageTitle = $isEdit ? 'Edit Laporan SI-CAKAB' : ($isFromTarget ? 'Isi Laporan SI-CAKAB' : 'Tambah Laporan SI-CAKAB');
$pageSubtitle = $isEdit ? 'Perbarui data laporan capaian kinerja triwulanan.' : ($isFromTarget ? 'Formulir pelaporan berdasarkan target yang ditetapkan Admin.' : 'Formulir pelaporan capaian kinerja triwulanan.');
$reportId = $isEdit ? intval($report['id']) : 0;
$tahunValue = $isEdit ? intval($report['tahun']) : ($isFromTarget ? intval($targetData['tahun']) : intval(date('Y')));
$targetValue = $isEdit ? htmlspecialchars($report['target'] ?? '') : ($isFromTarget ? intval($targetData['target_dokumen']) : '');
$satuanTargetValue = ($isEdit && !empty($report['satuan_target'])) ? $report['satuan_target'] : (($isFromTarget && !empty($targetData['satuan_target'])) ? $targetData['satuan_target'] : 'dokumen');
$satuanKeys = array_column($satuanOptions ?? [], 'item_key');
if (!in_array($satuanTargetValue, $satuanKeys, true)) $satuanTargetValue = (in_array('dokumen', $satuanKeys, true) ? 'dokumen' : ($satuanKeys[0] ?? 'dokumen'));
$satuanIsPersenValue = false;
$satuanLabelCurrent = 'Dokumen';
foreach (($satuanOptions ?? []) as $so) {
    if ($so['item_key'] === $satuanTargetValue) {
        $satuanIsPersenValue = intval($so['is_percen']) === 1;
        $satuanLabelCurrent = $so['label'];
        break;
    }
}
$lv1Text = $isEdit ? ($report['bagian'] ?? '') : ($isFromTarget ? ($targetData['bagian'] ?? '') : '');
$lv2Text = $isEdit ? ($report['sub_bagian'] ?? '') : ($isFromTarget ? ($targetData['sub_bagian'] ?? '') : '');
$lv3Text = $isEdit ? ($report['program_kegiatan'] ?? '') : ($isFromTarget ? ($targetData['program_kegiatan'] ?? '') : '');
$lv4Text = $isEdit ? ($report['indikator_kinerja'] ?? '') : ($isFromTarget ? ($targetData['indikator_kinerja'] ?? '') : '');
$bagianKeyVal = $bagianKey;
$lockedFromTarget = $isFromTarget ? 1 : 0;

$formAction = $isEdit ? 'index.php?route=si-cakab&action=update' : 'index.php?route=si-cakab&action=submit';
$submitLabel = $isEdit ? 'Simpan Perubahan' : 'Kirim Laporan';
?>

<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item"><a href="index.php?route=si-cakab">SI-CAKAB</a></span>
    <span class="breadcrumb-item active"><?php echo $isEdit ? 'Edit' : 'Tambah'; ?></span>
  </nav>
  <div class="page-title"><?php echo $pageTitle; ?></div>
  <div class="page-subtitle"><?php echo $pageSubtitle; ?></div>
</div>

<?php if (isset($_GET['error_msg'])): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($_GET['error_msg']); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<form method="post" action="<?php echo $formAction; ?>" enctype="multipart/form-data" id="sicakabMainForm">
  <input type="hidden" name="report_id" value="<?php echo $reportId; ?>">
  <input type="hidden" name="sicakabLv1_text" id="sicakabLv1_text" value="<?php echo htmlspecialchars($lv1Text); ?>">
  <input type="hidden" name="sicakabLv2_text" id="sicakabLv2_text" value="<?php echo htmlspecialchars($lv2Text); ?>">
  <input type="hidden" name="sicakabLv3_text" id="sicakabLv3_text" value="<?php echo htmlspecialchars($lv3Text); ?>">
  <input type="hidden" name="sicakabLv4_text" id="sicakabLv4_text" value="<?php echo htmlspecialchars($lv4Text); ?>">
  <input type="hidden" name="sicakabLockedBagian" id="sicakabLockedBagian" value="<?php echo htmlspecialchars($bagianKeyVal); ?>">
  <input type="hidden" name="sicakabTargetId" id="sicakabTargetId" value="<?php echo $isFromTarget ? intval($targetData['id']) : 0; ?>">
  <input type="hidden" name="sicakabLockedFromTarget" id="sicakabLockedFromTarget" value="<?php echo $lockedFromTarget; ?>">

  <div class="card mb-3">
    <div class="card-header fw-semibold">Identitas Laporan</div>
    <div class="card-body">
      <div class="mb-3">
        <label for="sicakabLv1" class="form-label fw-semibold">Bagian <span class="text-danger">*</span></label>
        <select id="sicakabLv1" name="sicakabLv1" class="form-select" style="max-width:480px;" required></select>
      </div>
      <div class="mb-3">
        <label for="sicakabLv2" class="form-label fw-semibold">Sub Bagian</label>
        <select id="sicakabLv2" name="sicakabLv2" class="form-select" style="max-width:480px;" disabled></select>
      </div>
      <div class="mb-3">
        <label for="sicakabLv3" class="form-label fw-semibold">Program / Kegiatan / Sub Kegiatan <span class="text-danger">*</span></label>
        <select id="sicakabLv3" name="sicakabLv3" class="form-select" style="max-width:480px;" disabled required></select>
      </div>
      <div class="mb-0">
        <label for="sicakabLv4" class="form-label fw-semibold">Indikator Kinerja <span class="text-danger">*</span></label>
        <select id="sicakabLv4" name="sicakabLv4" class="form-select" style="max-width:480px;" disabled required></select>
      </div>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header fw-semibold">Target &amp; Realisasi</div>
    <div class="card-body">
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label for="sicakabTahun" class="form-label fw-semibold">Tahun <span class="text-danger">*</span></label>
          <input type="number" id="sicakabTahun" name="sicakabTahun" class="form-control" style="max-width:140px;" min="2000" max="2100" required value="<?php echo $tahunValue; ?>" <?php echo $isEdit ? 'readonly' : ''; ?>>
        </div>
        <div class="col-md-8">
          <label for="sicakabSatuanTarget" class="form-label fw-semibold">Jenis Target</label>
          <select id="sicakabSatuanTarget" name="sicakabSatuanTarget" class="form-select mb-2" style="max-width:280px;" <?php echo $lockedFromTarget ? 'disabled' : ''; ?>>
            <?php foreach (($satuanOptions ?? []) as $so): $soPersen = intval($so['is_percen']) === 1; ?>
            <option value="<?php echo htmlspecialchars($so['item_key']); ?>" data-percent="<?php echo $soPersen ? '1' : '0'; ?>" data-suffix="<?php echo $soPersen ? '%' : htmlspecialchars(strtolower($so['label'])); ?>" <?php echo $satuanTargetValue === $so['item_key'] ? 'selected' : ''; ?>><?php echo $soPersen ? htmlspecialchars($so['label']) : ('Jumlah ' . htmlspecialchars($so['label'])); ?></option>
            <?php endforeach; ?>
          </select>
          <?php if ($lockedFromTarget): ?>
            <input type="hidden" name="sicakabSatuanTarget" value="<?php echo htmlspecialchars($satuanTargetValue); ?>">
          <?php endif; ?>
          <label for="sicakabTarget" class="form-label fw-semibold" id="sicakabTargetLabel">Target Capaian Tahun <?php echo $tahunValue; ?></label>
          <input type="number" id="sicakabTarget" name="sicakabTarget" class="form-control" value="<?php echo $targetValue; ?>" min="0" step="<?php echo $satuanIsPersenValue ? '0.01' : '1'; ?>" <?php echo $satuanIsPersenValue ? 'max="100"' : ''; ?> placeholder="0">
        </div>
      </div>

      <div class="mt-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <small class="text-muted" id="sicakabProgressLabel">Total dokumen selesai / target tahunan</small>
          <small class="fw-semibold text-primary" id="sicakabProgressPercentText">0 / 0 dokumen (0%)</small>
        </div>
        <div class="progress" style="height:8px;">
          <div class="progress-bar bg-primary" id="sicakabProgressBar" role="progressbar" style="width:0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
      </div>
    </div>
  </div>

  <h6 class="fw-semibold mt-3 mb-2">Realisasi &amp; Narasi Capaian per Triwulan</h6>
  <?php for ($i = 1; $i <= 4; $i++):
    $exists = isset($existingTriwulanMap[$i]);
    $twData = $exists ? $existingTriwulanMap[$i] : [];
    $existingRealisasi = $exists ? rtrim(rtrim(number_format(floatval($twData['realisasi']), 2, '.', ''), '0'), '.') : '';
    $existingKeterangan = $twData['keterangan'] ?? '';
    $existingFaktor = $twData['faktor_pendukung'] ?? '';
    $existingPeluang = $twData['peluang_hambatan'] ?? '';
    $existingLink = $twData['link_dokumen'] ?? '';
    $existingFile = $twData['file_dokumen'] ?? '';
    $hasDok = !empty($existingLink) || !empty($existingFile);
  ?>
  <div class="card mb-3">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 sicakab-tw-header" id="twHeader<?php echo $i; ?>" style="cursor:pointer;" onclick="sicakabHeaderClick(event, <?php echo $i; ?>)">
      <div class="form-check mb-0">
        <input class="form-check-input sicakab-tw-check" type="checkbox" name="sicakabTriCheck[]" value="<?php echo $i; ?>" id="twCheck<?php echo $i; ?>" <?php echo $exists ? 'checked' : ''; ?> onchange="sicakabToggleTwBlock(<?php echo $i; ?>, this.checked)" onclick="event.stopPropagation()">
        <label class="form-check-label fw-semibold" for="twCheck<?php echo $i; ?>" onclick="event.stopPropagation()">Triwulan <?php echo $romanNumerals[$i]; ?></label>
      </div>
      <div class="d-flex align-items-center gap-2">
        <?php if ($exists): ?>
          <small class="text-success fw-semibold"><i class="bi bi-check-circle me-1"></i>Sudah terisi</small>
        <?php else: ?>
          <small class="text-muted">Belum diisi, klik untuk membuka</small>
        <?php endif; ?>
        <i class="bi <?php echo $exists ? 'bi-chevron-up' : 'bi-chevron-down'; ?>" id="twChevron<?php echo $i; ?>"></i>
      </div>
    </div>
    <div class="card-body sicakab-tw-body" id="twBody<?php echo $i; ?>" style="<?php echo $exists ? '' : 'display:none;'; ?>">
      <div class="mb-3" style="max-width:260px;">
        <label class="form-label fw-semibold" id="sicakabRealisasiLabel<?php echo $i; ?>" for="sicakabRealisasi<?php echo $i; ?>"><?php echo $satuanIsPersenValue ? 'Capaian (%) Triwulan ' . $romanNumerals[$i] : 'Jumlah ' . htmlspecialchars($satuanLabelCurrent) . ' Triwulan ' . $romanNumerals[$i]; ?></label>
        <input type="number" id="sicakabRealisasi<?php echo $i; ?>" name="sicakabRealisasi[<?php echo $i; ?>]" class="form-control sicakab-realisasi" min="0" step="<?php echo $satuanIsPersenValue ? '0.01' : '1'; ?>" <?php echo $satuanIsPersenValue ? 'max="100"' : ''; ?> placeholder="0" style="height:48px;font-size:1rem;" value="<?php echo $existingRealisasi; ?>">
      </div>
      <div class="mb-3">
        <label for="sicakabKeterangan<?php echo $i; ?>" class="form-label fw-semibold">Keterangan Perkembangan Pelaksanaan Kegiatan <span class="text-danger">*</span></label>
        <textarea id="sicakabKeterangan<?php echo $i; ?>" name="sicakabKeterangan[<?php echo $i; ?>]" class="form-control" rows="3"><?php echo htmlspecialchars($existingKeterangan); ?></textarea>
      </div>
      <div class="mb-3">
        <label for="sicakabFaktor<?php echo $i; ?>" class="form-label fw-semibold">Faktor Pendukung <span class="text-danger">*</span></label>
        <textarea id="sicakabFaktor<?php echo $i; ?>" name="sicakabFaktor[<?php echo $i; ?>]" class="form-control" rows="3"><?php echo htmlspecialchars($existingFaktor); ?></textarea>
      </div>
      <div class="mb-3">
        <label for="sicakabPeluang<?php echo $i; ?>" class="form-label fw-semibold">Permasalahan <span class="text-danger">*</span></label>
        <textarea id="sicakabPeluang<?php echo $i; ?>" name="sicakabPeluang[<?php echo $i; ?>]" class="form-control" rows="3"><?php echo htmlspecialchars($existingPeluang); ?></textarea>
      </div>

      <div class="form-check form-switch mb-2">
        <input class="form-check-input" type="checkbox" id="twDokTogl<?php echo $i; ?>" <?php echo $hasDok ? 'checked' : ''; ?> onchange="document.getElementById('twDokWrap<?php echo $i; ?>').classList.toggle('show', this.checked); document.getElementById('twUseDokHidden<?php echo $i; ?>').value = this.checked ? '1' : '0';">
        <label class="form-check-label fw-semibold" for="twDokTogl<?php echo $i; ?>">Tambahkan Dokumen Pendukung</label>
      </div>
      <div class="sicakab-collapse <?php echo $hasDok ? 'show' : ''; ?>" id="twDokWrap<?php echo $i; ?>">
        <div class="card">
          <div class="card-body">
            <?php if (!empty($existingLink)): ?>
            <div class="mb-3">
              <small class="text-muted d-block mb-1">Dokumen saat ini</small>
              <a href="<?php echo htmlspecialchars($existingLink); ?>" target="_blank" class="text-primary"><?php echo htmlspecialchars($existingLink); ?></a>
            </div>
            <?php endif; ?>
            <?php if (!empty($existingFile)): ?>
            <div class="mb-3">
              <small class="text-muted d-block mb-1">File saat ini</small>
              <a href="uploads/sicakab/<?php echo htmlspecialchars($existingFile); ?>" target="_blank" class="text-primary"><i class="bi bi-file-earmark me-1"></i><?php echo htmlspecialchars($existingFile); ?></a>
            </div>
            <?php endif; ?>
            <div class="mb-3">
              <label for="sicakabLinkDokumen<?php echo $i; ?>" class="form-label fw-semibold">Link Dokumen Pendukung</label>
              <input type="url" id="sicakabLinkDokumen<?php echo $i; ?>" name="sicakabLinkDokumen[<?php echo $i; ?>]" class="form-control" placeholder="https://..." value="<?php echo htmlspecialchars($existingLink); ?>">
            </div>
            <div class="mb-0">
              <label class="form-label fw-semibold">Upload Dokumen Baru</label>
              <input type="file" name="sicakabUploadDokumen<?php echo $i; ?>" class="form-control">
              <input type="hidden" name="sicakabExistingFile[<?php echo $i; ?>]" value="<?php echo htmlspecialchars($existingFile); ?>">
              <input type="hidden" name="sicakabUseDokumen[<?php echo $i; ?>]" value="<?php echo $hasDok ? '1' : '0'; ?>" id="twUseDokHidden<?php echo $i; ?>">
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endfor; ?>

  <div class="d-flex justify-content-end gap-2 mb-3">
    <a href="index.php?route=si-cakab" class="btn btn-secondary px-4">Batal</a>
    <button type="button" class="btn btn-primary px-4" onclick="sicakabConfirmKirim()">
      <i class="bi bi-send me-1"></i><?php echo $submitLabel; ?>
    </button>
  </div>
</form>

<script>



var SICAKAB_TREE = <?php echo $sicakabTreeJson; ?>;

function sicakabFillSelect(selectEl, items, placeholder) {
  selectEl.innerHTML = '';
  var optPlaceholder = document.createElement('option');
  optPlaceholder.value = '';
  optPlaceholder.textContent = placeholder;
  selectEl.appendChild(optPlaceholder);
  if (items) {
    Object.keys(items).forEach(function (key) {
      var item = items[key];
      var opt = document.createElement('option');
      opt.value = key;
      opt.textContent = (typeof item === 'string') ? item : item.label;
      selectEl.appendChild(opt);
    });
  }
}

function sicakabResetLevel(selectEl, placeholder) {
  sicakabFillSelect(selectEl, null, placeholder);
  selectEl.disabled = true;
}

function sicakabDisableWithPlaceholder(selectEl, placeholder) {
  selectEl.innerHTML = '';
  var opt = document.createElement('option');
  opt.value = '';
  opt.textContent = placeholder;
  selectEl.appendChild(opt);
  selectEl.disabled = true;
}





function sicakabFillLv4(selectEl, items) {
  sicakabFillSelect(selectEl, items, '-- Pilih Indikator Kinerja --');
  var keys = items ? Object.keys(items) : [];
  if (keys.length === 1) {
    selectEl.selectedIndex = 1; 
    selectEl.disabled = true;
    sicakabUpdateHiddenText(selectEl, 'sicakabLv4_text');
  } else {
    selectEl.disabled = false;
  }
}

function sicakabUpdateHiddenText(selectEl, hiddenId) {
  var hidden = document.getElementById(hiddenId);
  if (!hidden) return;
  if (selectEl.selectedIndex >= 0) {
    hidden.value = selectEl.options[selectEl.selectedIndex].text;
  }
}

function sicakabOnLv1Change() {
  var lv1 = document.getElementById('sicakabLv1');
  var lv2 = document.getElementById('sicakabLv2');
  var lv3 = document.getElementById('sicakabLv3');
  var lv4 = document.getElementById('sicakabLv4');
  var selected = SICAKAB_TREE[lv1.value];

  sicakabUpdateHiddenText(lv1, 'sicakabLv1_text');
  document.getElementById('sicakabLv2_text').value = '';
  document.getElementById('sicakabLv3_text').value = '';
  document.getElementById('sicakabLv4_text').value = '';

  sicakabResetLevel(lv3, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
  sicakabResetLevel(lv4, '-- Pilih Indikator Kinerja --');

  if (selected && selected.hasSubBagian) {
    sicakabFillSelect(lv2, selected.children, '-- Pilih Sub Bagian --');
    lv2.disabled = false;
  } else if (selected && !selected.hasSubBagian) {
    sicakabDisableWithPlaceholder(lv2, 'Tidak tersedia untuk bagian ini');
    sicakabFillSelect(lv3, selected.children, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
    lv3.disabled = false;
  } else {
    sicakabDisableWithPlaceholder(lv2, '-- Pilih Sub Bagian --');
  }
}

function sicakabOnLv2Change() {
  var lv1 = document.getElementById('sicakabLv1');
  var lv2 = document.getElementById('sicakabLv2');
  var lv3 = document.getElementById('sicakabLv3');
  var lv4 = document.getElementById('sicakabLv4');
  var parent = SICAKAB_TREE[lv1.value];
  var selected = parent && parent.children ? parent.children[lv2.value] : null;

  sicakabUpdateHiddenText(lv2, 'sicakabLv2_text');
  document.getElementById('sicakabLv3_text').value = '';
  document.getElementById('sicakabLv4_text').value = '';

  sicakabResetLevel(lv4, '-- Pilih Indikator Kinerja --');
  if (selected) {
    sicakabFillSelect(lv3, selected.children, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
    lv3.disabled = false;
  } else {
    sicakabResetLevel(lv3, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
  }
}

function sicakabOnLv3Change() {
  var lv1 = document.getElementById('sicakabLv1');
  var lv2 = document.getElementById('sicakabLv2');
  var lv3 = document.getElementById('sicakabLv3');
  var lv4 = document.getElementById('sicakabLv4');
  var bagian = SICAKAB_TREE[lv1.value];
  var selected = null;

  sicakabUpdateHiddenText(lv3, 'sicakabLv3_text');
  document.getElementById('sicakabLv4_text').value = '';

  if (bagian) {
    if (bagian.hasSubBagian) {
      var subBagian = bagian.children[lv2.value];
      if (subBagian && subBagian.children) {
        selected = subBagian.children[lv3.value];
      }
    } else {
      selected = bagian.children[lv3.value];
    }
  }

  if (selected && selected.children && Object.keys(selected.children).length > 0) {
    sicakabFillLv4(lv4, selected.children);
  } else {
    sicakabResetLevel(lv4, '-- Pilih Indikator Kinerja --');
  }
}

function sicakabClampValue(el, min, max) {
  var val = parseFloat(el.value);
  if (isNaN(val)) return;
  if (val < min) el.value = min;
  if (val > max) el.value = max;
}

function sicakabSelectedSatuanOption() {
  var satuanEl = document.getElementById('sicakabSatuanTarget');
  if (!satuanEl || satuanEl.selectedIndex < 0) return null;
  return satuanEl.options[satuanEl.selectedIndex];
}

function sicakabIsPersenMode() {
  var opt = sicakabSelectedSatuanOption();
  return !!opt && opt.dataset.percent === '1';
}

function sicakabSatuanSuffix() {
  var opt = sicakabSelectedSatuanOption();
  return (opt && opt.dataset.suffix) ? opt.dataset.suffix : 'dokumen';
}

function sicakabUpdateTargetLabel() {
  var tahunEl = document.getElementById('sicakabTahun');
  var labelEl = document.getElementById('sicakabTargetLabel');
  if (!tahunEl || !labelEl) return;
  var tahun = parseInt(tahunEl.value, 10);
  var suffix = sicakabIsPersenMode() ? ' (%)' : '';
  labelEl.textContent = (tahun ? ('Target Capaian Tahun ' + tahun) : 'Target Capaian Tahunan') + suffix;
}

function sicakabUpdateSatuanUI() {
  var isPersen = sicakabIsPersenMode();
  var targetEl = document.getElementById('sicakabTarget');
  if (targetEl) {
    if (isPersen) {
      targetEl.setAttribute('max', '100');
      targetEl.step = '0.01';
    } else {
      targetEl.removeAttribute('max');
      targetEl.step = '1';
    }
  }
  var romanNumerals = { 1: 'I', 2: 'II', 3: 'III', 4: 'IV' };
  for (var i = 1; i <= 4; i++) {
    var realisasiEl = document.getElementById('sicakabRealisasi' + i);
    var realisasiLabel = document.getElementById('sicakabRealisasiLabel' + i);
    if (realisasiEl) {
      if (isPersen) {
        realisasiEl.setAttribute('max', '100');
        realisasiEl.step = '0.01';
      } else {
        realisasiEl.removeAttribute('max');
        realisasiEl.step = '1';
      }
    }
    if (realisasiLabel) {
      var suffix = sicakabSatuanSuffix();
      realisasiLabel.textContent = isPersen
        ? ('Capaian (%) Triwulan ' + romanNumerals[i])
        : ('Jumlah ' + suffix.charAt(0).toUpperCase() + suffix.slice(1) + ' Triwulan ' + romanNumerals[i]);
    }
  }
  var progressLabel = document.getElementById('sicakabProgressLabel');
  if (progressLabel) {
    progressLabel.textContent = isPersen ? 'Capaian (%) tertinggi / target tahunan' : ('Total ' + sicakabSatuanSuffix() + ' selesai / target tahunan');
  }
}

function sicakabToggleTwBlock(tw, checked) {
  var body = document.getElementById('twBody' + tw);
  if (body) body.style.display = checked ? '' : 'none';
  var chevron = document.getElementById('twChevron' + tw);
  if (chevron) {
    chevron.classList.toggle('bi-chevron-up', checked);
    chevron.classList.toggle('bi-chevron-down', !checked);
  }
}

function sicakabHeaderClick(evt, tw) {
  var checkbox = document.getElementById('twCheck' + tw);
  if (!checkbox) return;
  checkbox.checked = !checkbox.checked;
  sicakabToggleTwBlock(tw, checkbox.checked);
}

function sicakabUpdateProgress() {
  var bar = document.getElementById('sicakabProgressBar');
  var text = document.getElementById('sicakabProgressPercentText');
  if (!bar || !text) return;

  var isPersen = sicakabIsPersenMode();
  var total = 0;
  document.querySelectorAll('.sicakab-realisasi').forEach(function (twInput) {
    var val = parseFloat(twInput.value);
    if (isNaN(val)) return;
    if (isPersen) {
      if (val > total) total = val;
    } else {
      total += val;
    }
  });

  var targetEl = document.getElementById('sicakabTarget');
  var target = targetEl ? parseFloat(targetEl.value) : 0;
  var pct = (target > 0) ? Math.round((total / target) * 100) : 0;
  pct = Math.max(0, Math.min(100, pct));

  if (isPersen) {
    text.textContent = total + '% / ' + (target > 0 ? target + '%' : '?') + ' (' + pct + '%)';
  } else {
    text.textContent = total + ' / ' + (target > 0 ? target : '?') + ' ' + sicakabSatuanSuffix() + ' (' + pct + '%)';
  }
  bar.style.width = pct + '%';
  bar.setAttribute('aria-valuenow', pct);
  bar.classList.toggle('bg-success', pct >= 100);
  bar.classList.toggle('bg-primary', pct < 100);
}

function sicakabSelectOptionByText(selectEl, text) {
  if (!text) return false;
  var normalized = text.trim().toLowerCase();
  for (var i = 0; i < selectEl.options.length; i++) {
    if (selectEl.options[i].text.trim().toLowerCase() === normalized) {
      selectEl.selectedIndex = i;
      return true;
    }
  }
  return false;
}

function sicakabConfirmKirim() {
  var lv4 = document.getElementById('sicakabLv4');
  if (!lv4 || lv4.value === '') {
    Swal.fire({ title: 'Lengkapi Data', text: 'Mohon lengkapi semua field identitas laporan.', icon: 'warning', confirmButtonColor: '#0a2540', confirmButtonText: 'OK' });
    return;
  }

  var checks = document.querySelectorAll('.sicakab-tw-check:checked');
  if (checks.length === 0) {
    Swal.fire({ title: 'Pilih Triwulan', text: 'Mohon centang minimal satu triwulan yang akan dikirim.', icon: 'warning', confirmButtonColor: '#0a2540', confirmButtonText: 'OK' });
    return;
  }

  var twLabels = ['', 'I', 'II', 'III', 'IV'];
  var selectedLabels = [];
  var missingNarasi = [];
  checks.forEach(function(c) {
    selectedLabels.push('TW ' + twLabels[c.value]);
    var ket = document.getElementById('sicakabKeterangan' + c.value);
    var fak = document.getElementById('sicakabFaktor' + c.value);
    var pel = document.getElementById('sicakabPeluang' + c.value);
    if ((ket && ket.value.trim() === '') || (fak && fak.value.trim() === '') || (pel && pel.value.trim() === '')) {
      missingNarasi.push('TW ' + twLabels[c.value]);
    }
  });
  if (missingNarasi.length > 0) {
    Swal.fire({ title: 'Lengkapi Narasi', text: 'Mohon lengkapi Keterangan, Faktor Pendukung, dan Permasalahan untuk: ' + missingNarasi.join(', '), icon: 'warning', confirmButtonColor: '#0a2540', confirmButtonText: 'OK' });
    return;
  }

  var isEdit = document.querySelector('input[name="report_id"]').value > 0;
  Swal.fire({
    title: isEdit ? 'Simpan Perubahan?' : 'Kirim Laporan?',
    text: isEdit
      ? 'Menyimpan data untuk: ' + selectedLabels.join(', ')
      : 'Mengirim data untuk: ' + selectedLabels.join(', '),
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#0a2540',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Ya, Kirim',
    cancelButtonText: 'Batal'
  }).then(function(res) {
    if (res.isConfirmed) {
      var btn = document.querySelector('button[onclick="sicakabConfirmKirim()"]');
      if (btn) { btn.disabled = true; }
      document.getElementById('sicakabMainForm').submit();
    }
  });
}

document.addEventListener('DOMContentLoaded', function () {
  var lv1 = document.getElementById('sicakabLv1');
  if (!lv1) return;

  var lv2 = document.getElementById('sicakabLv2');
  var lv3 = document.getElementById('sicakabLv3');
  var lv4 = document.getElementById('sicakabLv4');
  var lockedBagian = document.getElementById('sicakabLockedBagian').value;
  var lockedFromTarget = document.getElementById('sicakabLockedFromTarget').value === '1';

  sicakabFillSelect(lv1, SICAKAB_TREE, '-- Pilih Bagian --');
  sicakabDisableWithPlaceholder(lv2, '-- Pilih Sub Bagian --');
  sicakabResetLevel(lv3, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
  sicakabResetLevel(lv4, '-- Pilih Indikator Kinerja --');

  lv1.addEventListener('change', sicakabOnLv1Change);
  lv2.addEventListener('change', sicakabOnLv2Change);
  lv3.addEventListener('change', sicakabOnLv3Change);
  lv4.addEventListener('change', function () { sicakabUpdateHiddenText(lv4, 'sicakabLv4_text'); });

  document.querySelectorAll('.sicakab-realisasi').forEach(function(twInput) {
    twInput.addEventListener('input', function () { sicakabUpdateProgress(); });
    twInput.addEventListener('blur', function () { sicakabUpdateProgress(); });
  });

  var sicakabTahunEl = document.getElementById('sicakabTahun');
  if (sicakabTahunEl) {
    sicakabTahunEl.addEventListener('input', sicakabUpdateTargetLabel);
  }
  var sicakabTargetEl = document.getElementById('sicakabTarget');
  if (sicakabTargetEl) {
    sicakabTargetEl.addEventListener('input', sicakabUpdateProgress);
  }
  var sicakabSatuanEl = document.getElementById('sicakabSatuanTarget');
  if (sicakabSatuanEl) {
    sicakabSatuanEl.addEventListener('change', function () {
      sicakabUpdateSatuanUI();
      sicakabUpdateTargetLabel();
      sicakabUpdateProgress();
    });
  }
  sicakabUpdateSatuanUI();
  sicakabUpdateTargetLabel();
  sicakabUpdateProgress();

  if (lockedBagian) {
    lv1.value = lockedBagian;
    if (lv1.value === lockedBagian) {
      lv1.disabled = true;

      var savedLv2Text = document.getElementById('sicakabLv2_text').value;
      var savedLv3Text = document.getElementById('sicakabLv3_text').value;
      var savedLv4Text = document.getElementById('sicakabLv4_text').value;

      sicakabOnLv1Change();

      if (savedLv2Text) {
        setTimeout(function() {
          if (sicakabSelectOptionByText(lv2, savedLv2Text)) {
            sicakabOnLv2Change();
          }
          if (savedLv3Text) {
            setTimeout(function() {
              if (sicakabSelectOptionByText(lv3, savedLv3Text)) {
                sicakabOnLv3Change();
              }
              if (savedLv4Text) {
                setTimeout(function() {
                  sicakabSelectOptionByText(lv4, savedLv4Text);
                  if (lockedFromTarget) {
                    lv2.disabled = true;
                    lv3.disabled = true;
                    lv4.disabled = true;
                  }
                }, 100);
              } else if (lockedFromTarget) {
                lv2.disabled = true;
                lv3.disabled = true;
              }
            }, 100);
          } else if (lockedFromTarget) {
            lv2.disabled = true;
          }
        }, 100);
      } else {
        if (lockedFromTarget) {
          lv2.disabled = true;
        }
        if (savedLv3Text) {
          setTimeout(function() {
            if (sicakabSelectOptionByText(lv3, savedLv3Text)) {
              sicakabOnLv3Change();
            }
            if (savedLv4Text) {
              setTimeout(function() {
                sicakabSelectOptionByText(lv4, savedLv4Text);
                if (lockedFromTarget) {
                  lv3.disabled = true;
                  lv4.disabled = true;
                }
              }, 100);
            } else if (lockedFromTarget) {
              lv3.disabled = true;
            }
          }, 100);
        }
      }
    }
  }

  if (lockedFromTarget) {
    var tahunEl = document.getElementById('sicakabTahun');
    var targetEl = document.getElementById('sicakabTarget');
    if (tahunEl) tahunEl.readOnly = true;
    if (targetEl) targetEl.readOnly = true;
  }
});
</script>

<style>
  .sicakab-collapse { max-height: 0; overflow: hidden; transition: max-height .35s ease, opacity .3s ease; opacity: 0; }
  .sicakab-collapse.show { max-height: 600px; opacity: 1; }
</style>