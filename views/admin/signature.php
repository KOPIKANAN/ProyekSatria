<div class="page-header mb-3">
  <nav class="breadcrumb" aria-label="breadcrumb">
    <span class="breadcrumb-item"><a href="index.php?route=dashboard">Admin</a></span>
    <span class="breadcrumb-item active">Tanda Tangan</span>
  </nav>
  <div class="page-title">Tanda Tangan</div>
  <div class="page-subtitle">
    Atur identitas penandatangan yang tampil di laporan PDF SI-CAKAB. Pilih target di bawah:
    <strong>Pimpinan</strong> tampil saat PDF berisi gabungan <strong>seluruh Bagian</strong>,
    sedangkan tiap <strong>Bagian/Divisi</strong> tampil saat PDF yang diunduh hanya berisi laporan
    Bagian tsb saja (mis. unduh 1 laporan, atau "Rangkuman PDF" yang difilter ke satu Bagian).
    Formulirnya sama persis untuk semua target: bisa lebih dari satu penandatangan, dan tiap orang
    boleh diberi label opsional di atas kolom TTD (mis. "Mengetahui," / "Menyetujui,").
    Kosongkan seluruh nama pada tab suatu Bagian jika ingin blok tanda tangan Bagian tsb
    tetap kosong (tidak menampilkan Pimpinan maupun siapa pun) pada PDF Bagian tersebut.
  </div>
</div>
<a href="index.php?route=dashboard" class="btn btn-secondary mb-3"><i class="bi bi-arrow-left me-1"></i>Kembali</a>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header p-0 border-bottom-0">
        <ul class="nav nav-tabs card-header-tabs px-2 pt-2" id="targetTabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button type="button" class="nav-link active" data-target-key="pimpinan">Pimpinan (Seluruh Bagian)</button>
          </li>
          <?php foreach ($bagianLabels as $label): ?>
          <li class="nav-item" role="presentation">
            <button type="button" class="nav-link" data-target-key="<?php echo htmlspecialchars($label); ?>"><?php echo htmlspecialchars($label); ?></button>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="card-body">
        <div class="text-muted small mb-3" id="targetHint"></div>
        <form method="post" action="index.php?route=tanda-tangan" id="formTandaTangan" enctype="multipart/form-data">
          <input type="hidden" name="signers_state" id="signersStateInput">
          <div id="signerList"></div>
          <button type="button" id="btnAddSigner" class="btn btn-outline-primary mb-3"><i class="bi bi-plus-lg me-1"></i>Tambah Penandatangan</button>
          <div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Semua Target</button>
          </div>
          <div class="form-text mt-2">Menyimpan akan menerapkan perubahan di SEMUA tab sekaligus - berpindah tab tanpa menyimpan tidak akan menghilangkan perubahan yang sudah diketik.</div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Pratinjau Blok Tanda Tangan</div>
      <div class="card-body">
        <div class="text-muted small mb-2">Beginilah tampilannya di bagian bawah laporan PDF untuk tab yang sedang aktif (2 kolom per baris jika penandatangan lebih dari satu):</div>
        <div id="signaturePreview" style="font-family:'Times New Roman', Times, serif; text-align:center; padding:20px; border:1px dashed #ccc; border-radius:6px;"></div>
      </div>
    </div>
  </div>
</div>

<template id="signerRowTemplate">
  <div class="signer-row border rounded p-3 mb-3 position-relative">
    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-signer position-absolute top-0 end-0 m-2" title="Hapus penandatangan ini"><i class="bi bi-x-lg"></i></button>
    <div class="text-muted small mb-2 fw-bold signer-row-label">Penandatangan</div>
    <div class="mb-3">
      <label class="form-label">Nama Lengkap + Gelar <span class="text-danger">*</span></label>
      <input type="text" class="form-control signer-nama" placeholder="Contoh: Dr. Budi Santoso, S.T., M.T.">
    </div>
    <div class="mb-3">
      <label class="form-label">Jabatan / Posisi Lengkap <span class="text-danger">*</span></label>
      <input type="text" class="form-control signer-jabatan" placeholder="Contoh: Plt. Kepala Badan Riset & Inovasi Daerah">
    </div>
    <div class="mb-3">
      <label class="form-label">Label di Atas Kolom TTD (opsional)</label>
      <input type="text" class="form-control signer-label" placeholder="Contoh: Mengetahui, / Menyetujui,">
      <div class="form-text">Muncul di atas kolom tanda tangan ini. Kosongkan jika tidak perlu.</div>
    </div>
    <div class="mb-3">
      <label class="form-label">NIP</label>
      <input type="text" class="form-control signer-nip" placeholder="Contoh: 19750101 200003 1 001">
      <div class="form-text">Boleh dikosongkan jika belum ada / tidak ingin ditampilkan.</div>
    </div>
    <div class="mb-0">
      <label class="form-label">Gambar Tanda Tangan (opsional)</label>
      <input type="file" class="form-control signer-ttd-file" accept="image/png,image/jpeg,image/webp">
      <input type="hidden" class="signer-ttd-val">
      <div class="signer-ttd-preview-wrap mt-2" style="display:none;">
        <img src="" alt="Preview TTD" class="signer-ttd-thumb border rounded p-1 bg-white" style="max-height:60px;">
        <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-2 btn-clear-ttd">Hapus gambar TTD</button>
      </div>
      <div class="form-text">Disarankan format PNG transparan agar menyatu rapi dengan dokumen PDF.</div>
    </div>
  </div>
</template>

<script>
(function () {
  var PIMPINAN_KEY = 'pimpinan';
  var state = <?php echo json_encode($initialState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  var pendingFiles = {};
  var activeKey = PIMPINAN_KEY;

  var list = document.getElementById('signerList');
  var addBtn = document.getElementById('btnAddSigner');
  var tpl = document.getElementById('signerRowTemplate');
  var preview = document.getElementById('signaturePreview');
  var hint = document.getElementById('targetHint');
  var tabsWrap = document.getElementById('targetTabs');
  var form = document.getElementById('formTandaTangan');
  var stateInput = document.getElementById('signersStateInput');

  function getListForKey(key) {
    if (key === PIMPINAN_KEY) return state.pimpinan;
    return state.koordinator[key] || (state.koordinator[key] = []);
  }

  function setListForKey(key, val) {
    if (key === PIMPINAN_KEY) state.pimpinan = val;
    else state.koordinator[key] = val;
  }

  function escapeHtml(str) {
    var div = document.createElement('div');
    div.innerText = str;
    return div.innerHTML;
  }

  function renumberRows() {
    var rows = list.querySelectorAll('.signer-row');
    rows.forEach(function (row, idx) {
      var label = row.querySelector('.signer-row-label');
      if (label) label.textContent = 'Penandatangan ' + (idx + 1);
      var btn = row.querySelector('.btn-remove-signer');
      btn.style.display = rows.length > 1 ? '' : 'none';
    });
  }

  function readRowsFromDOM() {
    var rows = list.querySelectorAll('.signer-row');
    var out = [];
    rows.forEach(function (row) {
      out.push({
        nama: row.querySelector('.signer-nama').value.trim(),
        jabatan: row.querySelector('.signer-jabatan').value.trim(),
        nip: row.querySelector('.signer-nip').value.trim(),
        label: row.querySelector('.signer-label').value.trim(),
        ttd: row.querySelector('.signer-ttd-val').value.trim()
      });
    });
    return out;
  }

  function addRow(data) {
    var clone = tpl.content.cloneNode(true);
    var row = clone.querySelector('.signer-row');
    if (data) {
      row.querySelector('.signer-nama').value = data.nama || '';
      row.querySelector('.signer-jabatan').value = data.jabatan || '';
      row.querySelector('.signer-nip').value = data.nip || '';
      row.querySelector('.signer-label').value = data.label || '';
      row.querySelector('.signer-ttd-val').value = data.ttd || '';
      if (data.ttd) {
        var wrap = row.querySelector('.signer-ttd-preview-wrap');
        wrap.style.display = '';
        wrap.querySelector('.signer-ttd-thumb').src = data.ttd;
      }
    }
    list.appendChild(clone);
  }

  function renderRows(items) {
    list.innerHTML = '';
    if (!items || items.length === 0) {
      addRow(null);
    } else {
      items.forEach(function (it) { addRow(it); });
    }
    renumberRows();
    applyJabatanPlaceholder();
  }

  function applyJabatanPlaceholder() {
    var contoh = activeKey === PIMPINAN_KEY
      ? 'Contoh: Plt. Kepala Badan Riset & Inovasi Daerah'
      : 'Contoh: Koordinator ' + activeKey;
    list.querySelectorAll('.signer-jabatan').forEach(function (input) {
      input.placeholder = contoh;
    });
  }

  function renderPreview() {
    var signers = readRowsFromDOM();
    var contohTanggal = 'Surabaya, [tanggal cetak]';
    var html = '';
    if (signers.length > 1) {
      html += '<div style="display:flex; gap:16px;">';
      html += '<div style="flex:1;"></div>';
      html += '<div style="flex:1; text-align:center;">' + escapeHtml(contohTanggal) + '</div>';
      html += '</div>';
    }
    for (var i = 0; i < signers.length; i += 2) {
      html += '<div style="display:flex; gap:16px; margin-top:16px;">';
      for (var j = i; j < i + 2; j++) {
        if (j >= signers.length) {
          html += '<div style="flex:1;"></div>';
          continue;
        }
        var s = signers[j];
        html += '<div style="flex:1;">';
        if (signers.length === 1) {
          html += '<div>' + escapeHtml(contohTanggal) + '</div>';
        }
        if (s.label) {
          html += '<div>' + escapeHtml(s.label) + '</div>';
        }
        if (s.ttd) {
          html += '<div style="height:60px; display:flex; align-items:center; justify-content:center; margin:4px 0;">' +
                  '<img src="' + escapeHtml(s.ttd) + '" style="max-height:58px; max-width:160px; object-fit:contain;">' +
                  '</div>';
        } else {
          html += '<div style="height:55px;"></div>';
        }
        html += '<div style="font-weight:bold; text-decoration:underline;">' + escapeHtml(s.nama || 'Nama Lengkap, Gelar') + '</div>';
        html += '<div style="margin-top:2px;">' + escapeHtml(s.jabatan || 'Jabatan') + '</div>';
        if (s.nip) {
          html += '<div style="margin-top:2px;">NIP. ' + escapeHtml(s.nip) + '</div>';
        }
        html += '</div>';
      }
      html += '</div>';
    }
    preview.innerHTML = html || '<div class="text-muted">Belum ada data penandatangan.</div>';
  }

  function updateHint(key) {
    if (key === PIMPINAN_KEY) {
      hint.innerHTML = 'Tampil saat PDF berisi gabungan <strong>seluruh Bagian</strong> (mis. tombol "Rangkuman PDF" tahun tanpa filter Bagian).';
    } else {
      hint.innerHTML = 'Tampil saat PDF hanya berisi laporan Bagian <strong>' + escapeHtml(key) + '</strong> saja. Kosongkan seluruh nama di sini agar blok tanda tangan Bagian ini KOSONG (bukan memakai tanda tangan Pimpinan).';
    }
  }

  function switchTab(newKey) {
    if (newKey === activeKey) return;
    setListForKey(activeKey, readRowsFromDOM());
    activeKey = newKey;
    tabsWrap.querySelectorAll('.nav-link').forEach(function (btn) {
      btn.classList.toggle('active', btn.dataset.targetKey === newKey);
    });
    updateHint(newKey);
    renderRows(getListForKey(newKey));
    renderPreview();
  }

  addBtn.addEventListener('click', function () {
    addRow(null);
    renumberRows();
    applyJabatanPlaceholder();
    renderPreview();
  });

  list.addEventListener('click', function (e) {
    var clearBtn = e.target.closest('.btn-clear-ttd');
    if (clearBtn) {
      var row = clearBtn.closest('.signer-row');
      var idx = Array.prototype.indexOf.call(list.querySelectorAll('.signer-row'), row);
      delete pendingFiles[activeKey + '|' + idx];
      row.querySelector('.signer-ttd-file').value = '';
      row.querySelector('.signer-ttd-val').value = '';
      row.querySelector('.signer-ttd-preview-wrap').style.display = 'none';
      renderPreview();
      return;
    }
    var btn = e.target.closest('.btn-remove-signer');
    if (!btn) return;
    if (list.querySelectorAll('.signer-row').length > 1) {
      btn.closest('.signer-row').remove();
      renumberRows();
      renderPreview();
    }
  });

  list.addEventListener('change', function (e) {
    var input = e.target.closest('.signer-ttd-file');
    if (!input || !input.files || !input.files[0]) return;
    var row = input.closest('.signer-row');
    var idx = Array.prototype.indexOf.call(list.querySelectorAll('.signer-row'), row);
    var file = input.files[0];
    pendingFiles[activeKey + '|' + idx] = file;

    var reader = new FileReader();
    reader.onload = function (ev) {
      row.querySelector('.signer-ttd-val').value = ev.target.result;
      var wrap = row.querySelector('.signer-ttd-preview-wrap');
      wrap.style.display = '';
      wrap.querySelector('.signer-ttd-thumb').src = ev.target.result;
      renderPreview();
    };
    reader.readAsDataURL(file);
  });

  list.addEventListener('input', renderPreview);

  tabsWrap.addEventListener('click', function (e) {
    var btn = e.target.closest('.nav-link');
    if (!btn) return;
    switchTab(btn.dataset.targetKey);
  });

  form.addEventListener('submit', function () {
    setListForKey(activeKey, readRowsFromDOM());
    var cleanList = function (arr) {
      return (arr || []).map(function (item) {
        var copy = Object.assign({}, item);
        if (copy.ttd && copy.ttd.indexOf('data:') === 0) copy.ttd = '';
        return copy;
      });
    };
    state.pimpinan = cleanList(state.pimpinan);
    Object.keys(state.koordinator || {}).forEach(function (k) {
      state.koordinator[k] = cleanList(state.koordinator[k]);
    });
    stateInput.value = JSON.stringify(state);

    Object.keys(pendingFiles).forEach(function (key) {
      var dt = new DataTransfer();
      dt.items.add(pendingFiles[key]);
      var fileInput = document.createElement('input');
      fileInput.type = 'file';
      fileInput.name = 'ttd_files[' + key + ']';
      fileInput.files = dt.files;
      fileInput.style.display = 'none';
      form.appendChild(fileInput);
    });
  });

  updateHint(activeKey);
  renderRows(getListForKey(activeKey));
  renderPreview();
})();
</script>