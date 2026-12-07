<?php
$treeJson = $sicakabTreeJson;
$tahunValue = intval(date('Y'));
?>
<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></span>
    <span class="breadcrumb-item active">Set Target SI-CAKAB</span>
  </nav>
  <div class="page-title">Set Target SI-CAKAB</div>
  <div class="page-subtitle">Tetapkan target capaian untuk unit pelaksana.</div>
</div>

<?php if (!empty($_GET['ok_msg'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_GET['ok_msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!empty($_GET['error_msg'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_GET['error_msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-5">
    <?php
    $isEdit = !empty($_GET['edit_id']);
    $editTarget = null;
    if ($isEdit) {
        $editId = intval($_GET['edit_id']);
        foreach ($targets as $t) {
            if (intval($t['id']) === $editId) {
                $editTarget = $t;
                break;
            }
        }
        if (!$editTarget) $isEdit = false;
    }
    ?>
    <div class="card mb-3">
      <div class="card-header fw-semibold"><?= $isEdit ? 'Edit Target' : 'Set Target Baru' ?></div>
      <div class="card-body">
        <form method="post" action="index.php?route=si-cakab-target&action=<?= $isEdit ? 'update' : 'store' ?>" id="setTargetForm">
          <input type="hidden" name="sicakabLv1_text" id="stLv1_text">
          <input type="hidden" name="sicakabLv2_text" id="stLv2_text">
          <input type="hidden" name="sicakabLv3_text" id="stLv3_text">
          <input type="hidden" name="sicakabLv4_text" id="stLv4_text">
          <?php if ($isEdit): ?>
          <input type="hidden" name="target_id" id="stEditId" value="<?= $editTarget['id'] ?>">
          <input type="hidden" id="stEditBagian" value="<?= intval($editTarget['bagian_key'] ?? 0) ?>">
          <input type="hidden" id="stEditSubBagian" value="<?= htmlspecialchars($editTarget['sub_bagian'] ?? '') ?>">
          <input type="hidden" id="stEditProgram" value="<?= htmlspecialchars($editTarget['program_kegiatan'] ?? '') ?>">
          <input type="hidden" id="stEditIndikator" value="<?= htmlspecialchars($editTarget['indikator_kinerja'] ?? '') ?>">
          <input type="hidden" id="stEditTahun" value="<?= intval($editTarget['tahun']) ?>">
          <input type="hidden" id="stEditTargetDokumen" value="<?= intval($editTarget['target_dokumen']) ?>">
          <input type="hidden" id="stEditSatuanTarget" value="<?= htmlspecialchars($editTarget['satuan_target'] ?? 'dokumen') ?>">
          <?php else: ?>
          <input type="hidden" id="stEditId" value="0">
          <?php endif; ?>

          <div class="mb-3">
            <label for="stLv1" class="form-label fw-semibold">Bagian <span class="text-danger">*</span></label>
            <select id="stLv1" name="sicakabLv1" class="form-select" style="max-width:480px;" required></select>
          </div>
          <div class="mb-3">
            <label for="stLv2" class="form-label fw-semibold">Sub Bagian</label>
            <select id="stLv2" name="sicakabLv2" class="form-select" style="max-width:480px;" disabled></select>
          </div>
          <div class="mb-3">
            <label for="stLv3" class="form-label fw-semibold">Program / Kegiatan / Sub Kegiatan <span class="text-danger">*</span></label>
            <select id="stLv3" name="sicakabLv3" class="form-select" style="max-width:480px;" disabled required></select>
          </div>
          <div class="mb-3">
            <label for="stLv4" class="form-label fw-semibold">Indikator Kinerja <span class="text-danger">*</span></label>
            <select id="stLv4" name="sicakabLv4" class="form-select" style="max-width:480px;" disabled required></select>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-5">
              <label for="stTahun" class="form-label fw-semibold">Tahun <span class="text-danger">*</span></label>
              <input type="number" id="stTahun" name="sicakabTahun" class="form-control" style="max-width:140px;" min="2000" max="2100" required value="<?php echo $tahunValue; ?>">
            </div>
            <div class="col-md-7">
              <label for="stSatuanTarget" class="form-label fw-semibold">Jenis Target</label>
              <select id="stSatuanTarget" name="sicakabSatuanTarget" class="form-select mb-2" style="max-width:280px;">
                <?php foreach (($satuanOptions ?? []) as $so): $soPersen = intval($so['is_percen']) === 1; ?>
                <option value="<?php echo htmlspecialchars($so['item_key']); ?>" data-percent="<?php echo $soPersen ? '1' : '0'; ?>" data-suffix="<?php echo $soPersen ? '%' : htmlspecialchars(strtolower($so['label'])); ?>"><?php echo $soPersen ? htmlspecialchars($so['label']) : ('Jumlah ' . htmlspecialchars($so['label'])); ?></option>
                <?php endforeach; ?>
              </select>
              <label for="stTargetDokumen" class="form-label fw-semibold" id="stTargetLabel">Target Capaian Tahun <?php echo $tahunValue; ?></label>
              <input type="number" id="stTargetDokumen" name="sicakabTargetDokumen" class="form-control" min="1" step="1" required placeholder="Jumlah dokumen">
            </div>
          </div>

          <div class="text-end">
            <a href="index.php?route=si-cakab-target" class="btn btn-secondary me-2" style="display:<?= $isEdit ? 'inline-block' : 'none' ?>">Batal</a>
            <button type="button" class="btn btn-primary px-4" onclick="confirmSetTarget()">
              <i class="bi bi-save me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Target' ?>
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card">
      <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
        <span>Daftar Target</span>
        <span class="badge bg-primary"><?= count($targets) ?> Target</span>
      </div>
      <div class="card-body p-0">
        <?php if (empty($targets)): ?>
        <div class="text-center py-5">
          <i class="bi bi-inbox fs-1 text-muted"></i>
          <p class="mt-3 text-muted">Belum ada target yang ditetapkan.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
              <tr>
                <th style="width:40px">No</th>
                <th>Tahun</th>
                <th>Bagian</th>
                <th>Program/Kegiatan</th>
                <th style="width:100px">Target</th>
                <th style="width:80px">Laporan</th>
                <th style="width:100px">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($targets as $idx => $t): ?>
              <tr>
                <td><?= $idx + 1 ?></td>
                <td><?= htmlspecialchars($t['tahun']) ?></td>
                <td><?= htmlspecialchars($t['bagian']) ?></td>
                <td><?= htmlspecialchars($t['program_kegiatan'] ?: '-') ?></td>
                <?php $tSatuanItem = isset($satuanModel) ? $satuanModel->findByKey($t['satuan_target'] ?? 'dokumen') : null; ?>
                <td><span class="fw-semibold"><?= intval($t['target_dokumen']) ?><?= htmlspecialchars($satuanModel->displaySuffix($tSatuanItem)) ?></span></td>
                <td><span class="badge bg-secondary"><?= intval($t['report_count']) ?> laporan</span></td>
                <td>
                  <div class="btn-group btn-group-sm">
                    <a href="index.php?route=si-cakab-target&edit_id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Edit">
                      <i class="bi bi-pencil"></i> Edit
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus"
                            onclick="confirmDeleteTarget(<?= intval($t['id']) ?>)">
                      <i class="bi bi-trash"></i> Hapus
                    </button>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
var ST_TREE = <?= $treeJson ?>;

function stFillSelect(selectEl, items, placeholder) {
  selectEl.innerHTML = '';
  var opt = document.createElement('option');
  opt.value = '';
  opt.textContent = placeholder;
  selectEl.appendChild(opt);
  if (items) {
    Object.keys(items).forEach(function (key) {
      var item = items[key];
      var o = document.createElement('option');
      o.value = key;
      o.textContent = (typeof item === 'string') ? item : item.label;
      selectEl.appendChild(o);
    });
  }
}

function stResetLevel(selectEl, placeholder) {
  stFillSelect(selectEl, null, placeholder);
  selectEl.disabled = true;
}

function stDisableWithPlaceholder(selectEl, placeholder) {
  selectEl.innerHTML = '';
  var o = document.createElement('option');
  o.value = '';
  o.textContent = placeholder;
  selectEl.appendChild(o);
  selectEl.disabled = true;
}

function stUpdateHiddenText(selectEl, hiddenId) {
  var h = document.getElementById(hiddenId);
  if (h && selectEl.selectedIndex >= 0) h.value = selectEl.options[selectEl.selectedIndex].text;
}

function stOnLv1Change() {
  var lv1 = document.getElementById('stLv1');
  var lv2 = document.getElementById('stLv2');
  var lv3 = document.getElementById('stLv3');
  var lv4 = document.getElementById('stLv4');
  var sel = ST_TREE[lv1.value];
  stUpdateHiddenText(lv1, 'stLv1_text');
  document.getElementById('stLv2_text').value = '';
  document.getElementById('stLv3_text').value = '';
  document.getElementById('stLv4_text').value = '';
  stResetLevel(lv3, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
  stResetLevel(lv4, '-- Pilih Indikator Kinerja --');
  if (sel && sel.hasSubBagian) {
    stFillSelect(lv2, sel.children, '-- Pilih Sub Bagian --');
    lv2.disabled = false;
  } else if (sel && !sel.hasSubBagian) {
    stDisableWithPlaceholder(lv2, 'Tidak tersedia untuk bagian ini');
    stFillSelect(lv3, sel.children, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
    lv3.disabled = false;
  } else {
    stDisableWithPlaceholder(lv2, '-- Pilih Sub Bagian --');
  }
}

function stOnLv2Change() {
  var lv1 = document.getElementById('stLv1');
  var lv2 = document.getElementById('stLv2');
  var lv3 = document.getElementById('stLv3');
  var lv4 = document.getElementById('stLv4');
  var parent = ST_TREE[lv1.value];
  var sel = parent && parent.children ? parent.children[lv2.value] : null;
  stUpdateHiddenText(lv2, 'stLv2_text');
  document.getElementById('stLv3_text').value = '';
  document.getElementById('stLv4_text').value = '';
  stResetLevel(lv4, '-- Pilih Indikator Kinerja --');
  if (sel) {
    stFillSelect(lv3, sel.children, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
    lv3.disabled = false;
  } else {
    stResetLevel(lv3, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
  }
}

function stOnLv3Change() {
  var lv1 = document.getElementById('stLv1');
  var lv2 = document.getElementById('stLv2');
  var lv3 = document.getElementById('stLv3');
  var lv4 = document.getElementById('stLv4');
  var bagian = ST_TREE[lv1.value];
  var sel = null;
  stUpdateHiddenText(lv3, 'stLv3_text');
  document.getElementById('stLv4_text').value = '';
  if (bagian) {
    if (bagian.hasSubBagian) {
      var sub = bagian.children[lv2.value];
      if (sub && sub.children) sel = sub.children[lv3.value];
    } else {
      sel = bagian.children[lv3.value];
    }
  }
  if (sel && sel.children && Object.keys(sel.children).length > 0) {
    stFillSelect(lv4, sel.children, '-- Pilih Indikator Kinerja --');
    lv4.disabled = false;
  } else {
    stResetLevel(lv4, '-- Pilih Indikator Kinerja --');
  }
}

function stSelectedSatuanOption() {
  var satuanEl = document.getElementById('stSatuanTarget');
  if (!satuanEl || satuanEl.selectedIndex < 0) return null;
  return satuanEl.options[satuanEl.selectedIndex];
}

function stIsPersenMode() {
  var opt = stSelectedSatuanOption();
  return !!opt && opt.dataset.percent === '1';
}

function stSatuanSuffix() {
  var opt = stSelectedSatuanOption();
  return (opt && opt.dataset.suffix) ? opt.dataset.suffix : 'dokumen';
}

function stUpdateTargetLabel() {
  var tahunEl = document.getElementById('stTahun');
  var labelEl = document.getElementById('stTargetLabel');
  if (!tahunEl || !labelEl) return;
  var t = parseInt(tahunEl.value, 10);
  var suffix = stIsPersenMode() ? ' (%)' : '';
  labelEl.textContent = (t ? ('Target Capaian Tahun ' + t) : 'Target Capaian Tahunan') + suffix;
}

function stUpdateSatuanUI() {
  var isPersen = stIsPersenMode();
  var targetEl = document.getElementById('stTargetDokumen');
  if (targetEl) {
    if (isPersen) {
      targetEl.setAttribute('max', '100');
      targetEl.placeholder = 'Persentase target';
    } else {
      targetEl.removeAttribute('max');
      targetEl.placeholder = 'Jumlah ' + stSatuanSuffix();
    }
  }
}

function confirmSetTarget() {
  var lv4 = document.getElementById('stLv4');
  if (!lv4 || lv4.value === '') {
    Swal.fire({ title: 'Lengkapi Data', text: 'Mohon lengkapi semua field identitas target.', icon: 'warning', confirmButtonColor: '#0a2540', confirmButtonText: 'OK' });
    return;
  }
  var target = document.getElementById('stTargetDokumen');
  if (!target || !target.value || parseInt(target.value) <= 0) {
    Swal.fire({ title: 'Target Kosong', text: 'Mohon isi jumlah target dokumen.', icon: 'warning', confirmButtonColor: '#0a2540', confirmButtonText: 'OK' });
    return;
  }
  if (stIsPersenMode() && parseInt(target.value) > 100) {
    Swal.fire({ title: 'Nilai Tidak Valid', text: 'Target dengan jenis Persen (%) maksimal 100.', icon: 'warning', confirmButtonColor: '#0a2540', confirmButtonText: 'OK' });
    return;
  }
  var editId = document.getElementById('stEditId');
  var isEdit = editId && editId.value > 0;
  Swal.fire({
    title: isEdit ? 'Simpan Perubahan?' : 'Simpan Target?',
    text: isEdit ? 'Target akan diperbarui.' : 'Target akan disimpan dan dapat dilihat oleh unit pelaksana terkait.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#0a2540',
    cancelButtonColor: '#6c757d',
    confirmButtonText: isEdit ? 'Ya, Perbarui' : 'Ya, Simpan',
    cancelButtonText: 'Batal'
  }).then(function(res) {
    if (res.isConfirmed) document.getElementById('setTargetForm').submit();
  });
}

function confirmDeleteTarget(id) {
  Swal.fire({
    title: 'Hapus target ini?',
    text: 'Target akan dihapus secara permanen. Laporan yang sudah terkait tidak akan dihapus.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc3545',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Ya, Hapus',
    cancelButtonText: 'Batal'
  }).then(function(result) {
    if (result.isConfirmed) {
      var form = document.createElement('form');
      form.method = 'POST';
      form.action = 'index.php?route=si-cakab-target&action=delete';
      var input = document.createElement('input');
      input.type = 'hidden';
      input.name = 'id';
      input.value = id;
      form.appendChild(input);
      document.body.appendChild(form);
      form.submit();
    }
  });
}

document.addEventListener('DOMContentLoaded', function () {
  var lv1 = document.getElementById('stLv1');
  if (!lv1) return;
  var lv2 = document.getElementById('stLv2');
  var lv3 = document.getElementById('stLv3');
  var lv4 = document.getElementById('stLv4');

  stFillSelect(lv1, ST_TREE, '-- Pilih Bagian --');
  stDisableWithPlaceholder(lv2, '-- Pilih Sub Bagian --');
  stResetLevel(lv3, '-- Pilih Program/Kegiatan/Sub Kegiatan --');
  stResetLevel(lv4, '-- Pilih Indikator Kinerja --');

  lv1.addEventListener('change', stOnLv1Change);
  lv2.addEventListener('change', stOnLv2Change);
  lv3.addEventListener('change', stOnLv3Change);
  lv4.addEventListener('change', function () { stUpdateHiddenText(lv4, 'stLv4_text'); });

  var tahunEl = document.getElementById('stTahun');
  if (tahunEl) tahunEl.addEventListener('input', stUpdateTargetLabel);

  var satuanEl = document.getElementById('stSatuanTarget');
  if (satuanEl) {
    satuanEl.addEventListener('change', function () {
      stUpdateSatuanUI();
      stUpdateTargetLabel();
    });
  }
  stUpdateSatuanUI();
  stUpdateTargetLabel();

  var editId = document.getElementById('stEditId');
  if (editId && editId.value > 0) {
    var editBagian = document.getElementById('stEditBagian').value;
    var editSubBagian = document.getElementById('stEditSubBagian').value;
    var editProgram = document.getElementById('stEditProgram').value;
    var editIndikator = document.getElementById('stEditIndikator').value;
    var editTahun = document.getElementById('stEditTahun').value;
    var editTarget = document.getElementById('stEditTargetDokumen').value;
    var editSatuan = document.getElementById('stEditSatuanTarget').value;

    if (editBagian) {
      lv1.value = editBagian;
      if (lv1.value === editBagian) {
        lv1.disabled = true;
        stOnLv1Change();

        if (editSubBagian) {
          setTimeout(function() {
            if (stSelectOptionByText(lv2, editSubBagian)) {
              stOnLv2Change();
            }
            if (editProgram) {
              setTimeout(function() {
                if (stSelectOptionByText(lv3, editProgram)) {
                  stOnLv3Change();
                }
                if (editIndikator) {
                  setTimeout(function() {
                    stSelectOptionByText(lv4, editIndikator);
                    stUpdateHiddenText(lv4, 'stLv4_text');
                  }, 100);
                }
              }, 100);
            }
          }, 100);
        } else if (editProgram) {
          setTimeout(function() {
            if (stSelectOptionByText(lv3, editProgram)) {
              stOnLv3Change();
            }
            if (editIndikator) {
              setTimeout(function() {
                stSelectOptionByText(lv4, editIndikator);
                stUpdateHiddenText(lv4, 'stLv4_text');
              }, 100);
            }
          }, 100);
        }
      }
    }
    if (editTahun) {
      tahunEl.value = editTahun;
      stUpdateTargetLabel();
    }
    if (editTarget) {
      document.getElementById('stTargetDokumen').value = editTarget;
    }
    if (editSatuan && satuanEl) {
      satuanEl.value = editSatuan;
      stUpdateSatuanUI();
      stUpdateTargetLabel();
    }
  }
});

function stSelectOptionByText(selectEl, text) {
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
</script>
