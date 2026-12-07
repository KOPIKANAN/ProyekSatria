<?php
$triwulanLabels = [1 => 'Triwulan I', 2 => 'Triwulan II', 3 => 'Triwulan III', 4 => 'Triwulan IV'];
// Urutan tampil Bagian di semua tabel SI-CAKAB pada halaman ini: "Tujuan,
// Sasaran, dan Program" SELALU paling atas, lalu Sekretariat, Litbangjirap,
// Invensi Inovasi. Bagian lain yang tidak dikenal (mis. "Tanpa Bagian")
// ditaruh setelahnya, diurutkan A-Z. Dipakai lewat uksort()/usort() dengan
// $bagianSorter di bawah, menggantikan ksort()/sort() alfabetis biasa.
$bagianOrder = [
    'Tujuan, Sasaran, dan Program' => 0,
    'Sekretariat' => 1,
    'Litbangjirap' => 2,
    'Invensi Inovasi' => 3,
];
$bagianSorter = function ($a, $b) use ($bagianOrder) {
    $ra = $bagianOrder[$a] ?? 99;
    $rb = $bagianOrder[$b] ?? 99;
    if ($ra !== $rb) return $ra <=> $rb;
    return strcasecmp($a, $b);
};
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">SI-CAKAB</h4>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="index.php?route=dashboard">Dashboard</a></li>
            <li class="breadcrumb-item active">SI-CAKAB</li>
        </ol>
    </nav>
</div>

<?php if (!empty($_GET['ok']) || !empty($_GET['ok_msg'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_GET['ok_msg'] ?? 'Operasi berhasil.') ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!empty($_GET['error_msg'])): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($_GET['error_msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($canEvaluasi): ?>

<div class="alert alert-info d-flex align-items-center" role="alert">
    <i class="bi bi-info-circle me-2"></i>
    Anda dapat mengevaluasi/memverifikasi laporan SI-CAKAB. <a href="index.php?route=si-cakab-evaluasi" class="alert-link ms-1">Buka Evaluasi SI-CAKAB</a>
</div>

<?php if ($canManageSicakab): ?>
<div class="d-flex justify-content-end gap-2 mb-3">
    <a href="index.php?route=si-cakab-dropdown" class="btn btn-outline-secondary">
        <i class="bi bi-sliders me-1"></i> Kelola Data Dropdown
    </a>
    <a href="index.php?route=si-cakab-target" class="btn btn-outline-secondary">
        <i class="bi bi-bullseye me-1"></i> Kelola Target
    </a>
    <a href="index.php?route=si-cakab&action=create" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i> Tambah Laporan
    </a>
</div>
<?php endif; ?>

<?php endif; ?>

<?php if (!$canEvaluasi): ?>
<div class="alert alert-secondary d-flex align-items-center" role="alert">
    <i class="bi bi-eye me-2"></i>
    Tabel di bawah menampilkan seluruh laporan SI-CAKAB dari semua Bagian dalam mode <strong class="mx-1">lihat saja</strong>. Anda hanya dapat mengubah laporan milik Bagian Anda sendiri.
</div>
<?php endif; ?>

<?php if (empty($reports)): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-inbox fs-1 text-muted"></i>
        <p class="mt-3 text-muted">Belum ada laporan SI-CAKAB.</p>
    </div>
</div>
<?php else: ?>
<?php
    // Kumpulkan opsi unik untuk filter, lalu kelompokkan laporan: Tahun (terbaru di atas) >
    // Bagian (urutan tetap: Tujuan, Sasaran, dan Program > Sekretariat > Litbangjirap > Invensi Inovasi)
    $tahunOptions = [];
    $bagianOptions = [];
    $grouped = [];
    foreach ($reports as $r) {
        $ty = $r['tahun'] ?? '-';
        $bg = ($r['bagian'] ?? '') !== '' ? $r['bagian'] : 'Tanpa Bagian';
        $tahunOptions[$ty] = true;
        $bagianOptions[$bg] = true;
        $grouped[$ty][$bg][] = $r;
    }
    krsort($grouped);
    foreach ($grouped as $ty => &$bagianGroups) {
        uksort($bagianGroups, $bagianSorter);
    }
    unset($bagianGroups);
    $tahunOptions = array_keys($tahunOptions);
    rsort($tahunOptions);
    $bagianOptions = array_keys($bagianOptions);
    usort($bagianOptions, $bagianSorter);
?>
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="siSearchInput" class="form-control" placeholder="Cari pelapor, bagian, atau program/kegiatan...">
                </div>
            </div>
            <div class="col-md-3">
                <select id="siTahunFilter" class="form-select">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($tahunOptions as $ty): ?>
                    <option value="<?= htmlspecialchars($ty) ?>"><?= htmlspecialchars($ty) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select id="siBagianFilter" class="form-select">
                    <option value="">Semua Bagian</option>
                    <?php foreach ($bagianOptions as $bg): ?>
                    <option value="<?= htmlspecialchars($bg) ?>"><?= htmlspecialchars($bg) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 text-end">
                <button type="button" id="siResetFilter" class="btn btn-outline-secondary" title="Reset Filter">
                    <i class="bi bi-x-circle"></i>
                </button>
            </div>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" id="siReportsTable">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Pelapor</th>
                        <th>Program/Kegiatan</th>
                        <th style="width:180px">Status</th>
                        <th style="width:110px">Update</th>
                        <th style="width:260px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; foreach ($grouped as $ty => $bagianGroups): ?>
                    <?php $yearCount = array_sum(array_map('count', $bagianGroups)); ?>
                    <tr class="si-year-header table-secondary" data-tahun="<?= htmlspecialchars($ty) ?>">
                        <td colspan="5" class="fw-bold">
                            <i class="bi bi-calendar3 me-1"></i> Tahun <?= htmlspecialchars($ty) ?>
                            <span class="badge bg-secondary ms-2"><?= $yearCount ?> laporan</span>
                        </td>
                        <td class="text-end">
                            <a href="index.php?route=si-cakab&action=export_all_pdf&tahun=<?= urlencode($ty) ?>" class="btn btn-sm btn-outline-danger" title="Unduh Rangkuman PDF Tahun <?= htmlspecialchars($ty) ?> (semua laporan digabung 1 file)" target="_blank">
                                <i class="bi bi-file-earmark-pdf me-1"></i>Rangkuman PDF
                            </a>
                        </td>
                    </tr>
                    <?php foreach ($bagianGroups as $bg => $rowsInBagian): ?>
                    <tr class="si-bagian-header" data-tahun="<?= htmlspecialchars($ty) ?>" data-bagian="<?= htmlspecialchars($bg) ?>">
                        <td colspan="5" class="ps-4 text-muted fw-semibold small text-uppercase">
                            <i class="bi bi-diagram-3 me-1"></i><?= htmlspecialchars($bg) ?>
                            <span class="badge bg-light text-dark border ms-2"><?= count($rowsInBagian) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="index.php?route=si-cakab&action=export_all_pdf&tahun=<?= urlencode($ty) ?>&bagian=<?= urlencode($bg) ?>" class="btn btn-sm btn-outline-danger" title="Unduh Rangkuman PDF Bagian <?= htmlspecialchars($bg) ?> Tahun <?= htmlspecialchars($ty) ?>" target="_blank">
                                <i class="bi bi-file-earmark-pdf me-1"></i>Rangkuman PDF
                            </a>
                        </td>
                    </tr>
                    <?php foreach ($rowsInBagian as $report):
                        $searchHay = strtolower(($report['user_name'] ?? '') . ' ' . $bg . ' ' . ($report['program_kegiatan'] ?? ''));
                    ?>
                    <tr class="si-row" data-tahun="<?= htmlspecialchars($ty) ?>" data-bagian="<?= htmlspecialchars($bg) ?>" data-search="<?= htmlspecialchars($searchHay) ?>">
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($report['user_name'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($report['program_kegiatan'] ?? '') ?></td>
                        <td>
                            <?php if (!empty($report['is_target_only'])): ?>
                            <span class="badge bg-warning text-dark">Menunggu Isi Laporan</span>
                            <?php else:
                                $st = $report['latest_status'] ?? '';
                                $badge = sicakabStatusInfo($st);
                            ?>
                            <span class="badge <?= $badge['class'] ?>"><?= htmlspecialchars($badge['label']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($report['is_target_only'])): ?>
                            -
                            <?php else: ?>
                            <?= date('d/m/Y', strtotime($report['updated_at'] ?? $report['created_at'] ?? 'now')) ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <?php if (!empty($report['is_target_only'])): ?>
                                <?php if (intval($report['user_id'] ?? 0) === intval($_SESSION['user']['id'] ?? 0)): ?>
                                <a href="index.php?route=si-cakab&action=create&target_id=<?= urlencode($report['target_id']) ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-pencil-square me-1"></i>Isi Laporan
                                </a>
                                <?php else: ?>
                                <span class="text-muted small">-</span>
                                <?php endif; ?>
                            <?php else: ?>
                            <div class="d-flex align-items-center flex-nowrap gap-1">
                            <div class="si-dropdown">
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="siToggleDropdown(this)" aria-haspopup="true" aria-expanded="false">
                                    Detail
                                </button>
                                <div class="si-dropdown-menu">
                                    <?php foreach (($report['existing_tws'] ?? []) as $tw): ?>
                                    <a class="si-dropdown-item" href="index.php?route=si-cakab&id=<?= urlencode($report['id']) ?>&action=detail&tw=<?= $tw ?>">
                                        <?= $triwulanLabels[$tw] ?? "Triwulan $tw" ?>
                                    </a>
                                    <?php endforeach; ?>
                                    <?php if (empty($report['existing_tws'])): ?>
                                    <span class="si-dropdown-item si-dropdown-item-muted">Belum ada data</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <a href="index.php?route=si-cakab&action=export_pdf&id=<?= urlencode($report['id']) ?>" class="btn btn-sm btn-outline-danger" title="Unduh PDF (Semua Triwulan)" target="_blank">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </a>
                            <?php if (intval($report['user_id'] ?? 0) === intval($_SESSION['user']['id'] ?? 0)): ?>
                            <a href="index.php?route=si-cakab&id=<?= urlencode($report['id']) ?>&action=edit" class="btn btn-sm btn-outline-secondary">
                                Update
                            </a>
                            <?php endif; ?>
                            <?php if ($isAdmin): ?>
                            <form method="post" action="index.php?route=si-cakab&action=delete&id=<?= urlencode($report['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus laporan ini beserta seluruh data triwulan di dalamnya? Tindakan ini tidak dapat dibatalkan.');">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Laporan">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                    <tr id="siNoResultsRow" style="display:none;">
                        <td colspan="6" class="text-center text-muted py-4">
                            <i class="bi bi-search me-1"></i>Tidak ditemukan laporan yang cocok dengan filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
(function () {
    var searchInput = document.getElementById('siSearchInput');
    var tahunFilter = document.getElementById('siTahunFilter');
    var bagianFilter = document.getElementById('siBagianFilter');
    var resetBtn = document.getElementById('siResetFilter');
    var noResultsRow = document.getElementById('siNoResultsRow');
    if (!searchInput || !tahunFilter || !bagianFilter) return;

    function applyFilter() {
        var q = searchInput.value.trim().toLowerCase();
        var tahunVal = tahunFilter.value;
        var bagianVal = bagianFilter.value;
        var rows = document.querySelectorAll('#siReportsTable .si-row');
        var anyVisible = false;

        rows.forEach(function (row) {
            var matchQ = !q || (row.dataset.search || '').indexOf(q) !== -1;
            var matchTahun = !tahunVal || row.dataset.tahun === tahunVal;
            var matchBagian = !bagianVal || row.dataset.bagian === bagianVal;
            var show = matchQ && matchTahun && matchBagian;
            row.style.display = show ? '' : 'none';
            if (show) anyVisible = true;
        });

        document.querySelectorAll('#siReportsTable .si-bagian-header').forEach(function (header) {
            var t = header.dataset.tahun, b = header.dataset.bagian;
            var sel = '#siReportsTable .si-row[data-tahun="' + CSS.escape(t) + '"][data-bagian="' + CSS.escape(b) + '"]';
            var visible = Array.from(document.querySelectorAll(sel)).some(function (r) { return r.style.display !== 'none'; });
            header.style.display = visible ? '' : 'none';
        });

        document.querySelectorAll('#siReportsTable .si-year-header').forEach(function (header) {
            var t = header.dataset.tahun;
            var sel = '#siReportsTable .si-row[data-tahun="' + CSS.escape(t) + '"]';
            var visible = Array.from(document.querySelectorAll(sel)).some(function (r) { return r.style.display !== 'none'; });
            header.style.display = visible ? '' : 'none';
        });

        if (noResultsRow) noResultsRow.style.display = anyVisible ? 'none' : '';
    }

    searchInput.addEventListener('input', applyFilter);
    tahunFilter.addEventListener('change', applyFilter);
    bagianFilter.addEventListener('change', applyFilter);
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            tahunFilter.value = '';
            bagianFilter.value = '';
            applyFilter();
        });
    }
})();
</script>
<?php endif; ?>

<?php if (isset($targets)): ?>

<?php if ($canEvaluasi): ?>
<h5 class="mt-4 mb-3">Target &amp; Laporan Bagian Saya (Tujuan, Sasaran, dan Program)</h5>
<?php else: ?>
<div class="d-flex justify-content-end gap-2 mb-3">
    <button type="button" class="btn btn-secondary" disabled style="opacity:0.65;cursor:not-allowed;">
        <i class="bi bi-hourglass-split me-1"></i>Menunggu Admin
    </button>
</div>
<?php endif; ?>

<?php if (empty($targets)): ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-inbox fs-1 text-muted"></i>
        <?php if ($canEvaluasi): ?>
        <p class="mt-3 text-muted">Belum ada target untuk Bagian Tujuan, Sasaran, dan Program.</p>
        <p class="text-muted small">Tambahkan lewat menu <a href="index.php?route=si-cakab-target">Kelola Target</a> di atas, lalu isi laporannya di sini.</p>
        <?php else: ?>
        <p class="mt-3 text-muted">Belum ada target dari Admin.</p>
        <p class="text-muted small">Target akan muncul di sini setelah Admin menetapkan target untuk bagian Anda.</p>
        <?php endif; ?>
    </div>
</div>
<?php else: ?>
<?php
    // Kumpulkan opsi unik untuk filter, lalu kelompokkan target: Tahun (terbaru di atas) >
    // Bagian (urutan tetap: Tujuan, Sasaran, dan Program > Sekretariat > Litbangjirap > Invensi Inovasi)
    $tahunOptionsU = [];
    $bagianOptionsU = [];
    $groupedTargets = [];
    foreach ($targets as $t) {
        $ty = $t['tahun'] ?? '-';
        if (($userDivisi ?? '') === 'sekretariat') {
            $bg = ($t['sub_bagian'] ?? '') !== '' ? $t['sub_bagian'] : 'Tanpa Sub Bagian';
        } else {
            $bg = ($t['bagian'] ?? '') !== '' ? $t['bagian'] : 'Tanpa Bagian';
        }
        $tahunOptionsU[$ty] = true;
        $bagianOptionsU[$bg] = true;
        $groupedTargets[$ty][$bg][] = $t;
    }
    krsort($groupedTargets);
    foreach ($groupedTargets as $ty => &$bagianGroupsU) {
        uksort($bagianGroupsU, $bagianSorter);
    }
    unset($bagianGroupsU);
    $tahunOptionsU = array_keys($tahunOptionsU);
    rsort($tahunOptionsU);
    $bagianOptionsU = array_keys($bagianOptionsU);
    usort($bagianOptionsU, $bagianSorter);
?>
<div class="card mb-3">
    <div class="card-body">
        <div class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" id="siSearchInputUser" class="form-control" placeholder="Cari program/kegiatan...">
                </div>
            </div>
            <div class="col-md-3">
                <select id="siTahunFilterUser" class="form-select">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($tahunOptionsU as $ty): ?>
                    <option value="<?= htmlspecialchars($ty) ?>"><?= htmlspecialchars($ty) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select id="siBagianFilterUser" class="form-select">
                    <option value=""><?= ($userDivisi ?? '') === 'sekretariat' ? 'Semua Sub Bagian' : 'Semua Bagian' ?></option>
                    <?php foreach ($bagianOptionsU as $bg): ?>
                    <option value="<?= htmlspecialchars($bg) ?>"><?= htmlspecialchars($bg) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 text-end">
                <button type="button" id="siResetFilterUser" class="btn btn-outline-secondary" title="Reset Filter">
                    <i class="bi bi-x-circle"></i>
                </button>
            </div>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle" id="siTargetsTable">
                <thead class="table-light">
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Program/Kegiatan</th>
                        <th style="width:90px">Target</th>
                        <th style="width:90px">Selesai</th>
                        <th style="width:180px">Progress</th>
                        <th style="width:140px">Status</th>
                        <th style="width:150px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $noU = 1; foreach ($groupedTargets as $ty => $bagianGroupsU): ?>
                    <?php $yearCountU = array_sum(array_map('count', $bagianGroupsU)); ?>
                    <tr class="si-year-header table-secondary" data-tahun="<?= htmlspecialchars($ty) ?>">
                        <td colspan="6" class="fw-bold">
                            <i class="bi bi-calendar3 me-1"></i> Tahun <?= htmlspecialchars($ty) ?>
                            <span class="badge bg-secondary ms-2"><?= $yearCountU ?> target</span>
                        </td>
                        <td class="text-end">
                            <a href="index.php?route=si-cakab&action=export_all_pdf&tahun=<?= urlencode($ty) ?>" class="btn btn-sm btn-outline-danger" title="Unduh Rangkuman PDF Tahun <?= htmlspecialchars($ty) ?> (seluruh laporan semua bagian, digabung 1 file)" target="_blank">
                                <i class="bi bi-file-earmark-pdf me-1"></i>Rangkuman PDF
                            </a>
                        </td>
                    </tr>
                    <?php foreach ($bagianGroupsU as $bg => $rowsInBagianU): $noU = 1; ?>
                    <?php
                        // Untuk user Sekretariat, $bg di sini adalah sub_bagian (lihat
                        // pengelompokan di atas), BUKAN nilai kolom 'bagian' yang
                        // sesungguhnya. Ambil nilai 'bagian' asli dari baris pertama
                        // supaya tombol Rangkuman PDF tetap memfilter Bagian yang benar.
                        $bgFilterValue = $rowsInBagianU[0]['bagian'] ?? $bg;
                    ?>
                    <tr class="si-bagian-header" data-tahun="<?= htmlspecialchars($ty) ?>" data-bagian="<?= htmlspecialchars($bg) ?>">
                        <td colspan="6" class="ps-4 text-muted fw-semibold small text-uppercase">
                            <i class="bi bi-diagram-3 me-1"></i><?= htmlspecialchars($bg) ?>
                            <span class="badge bg-light text-dark border ms-2"><?= count($rowsInBagianU) ?></span>
                        </td>
                        <td class="text-end">
                            <a href="index.php?route=si-cakab&action=export_all_pdf&tahun=<?= urlencode($ty) ?>&bagian=<?= urlencode($bgFilterValue) ?>" class="btn btn-sm btn-outline-danger" title="Unduh Rangkuman PDF Bagian Tahun <?= htmlspecialchars($ty) ?>" target="_blank">
                                <i class="bi bi-file-earmark-pdf me-1"></i>Rangkuman PDF
                            </a>
                        </td>
                    </tr>
                    <?php foreach ($rowsInBagianU as $t):
                        $searchHayU = strtolower(($t['program_kegiatan'] ?? '') . ' ' . $bg);
                    ?>
                    <tr class="si-row" data-tahun="<?= htmlspecialchars($ty) ?>" data-bagian="<?= htmlspecialchars($bg) ?>" data-search="<?= htmlspecialchars($searchHayU) ?>">
                        <td><?= $noU++ ?></td>
                        <td><?= htmlspecialchars($t['program_kegiatan'] ?: '-') ?></td>
                        <td><span class="fw-semibold"><?= intval($t['target_dokumen']) ?></span></td>
                        <td><span class="fw-semibold"><?= intval($t['total_realisasi']) ?></span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:8px;">
                                    <div class="progress-bar <?= $t['progress'] >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width:<?= $t['progress'] ?>%;"></div>
                                </div>
                                <small class="fw-semibold text-nowrap"><?= $t['progress'] ?>%</small>
                            </div>
                        </td>
                        <td>
                            <?php if ($t['report']): ?>
                                <?php
                                $st = $t['triwulan_status'] ?? 'draft';
                                $badge = sicakabStatusInfo($st);
                                ?>
                                <span class="badge <?= $badge['class'] ?>"><?= htmlspecialchars($badge['label']) ?></span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Menunggu Isi Laporan</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <?php if ($t['report']): ?>
                                <div class="d-flex align-items-center gap-1">
                                    <div class="si-dropdown">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="siToggleDropdown(this)">
                                            Detail
                                        </button>
                                        <div class="si-dropdown-menu">
                                            <?php foreach (($t['report']['existing_tws'] ?? []) as $tw): ?>
                                            <a class="si-dropdown-item" href="index.php?route=si-cakab&id=<?= urlencode($t['report']['id']) ?>&action=detail&tw=<?= $tw ?>">
                                                <?= $triwulanLabels[$tw] ?? "Triwulan $tw" ?>
                                            </a>
                                            <?php endforeach; ?>
                                            <?php if (empty($t['report']['existing_tws'])): ?>
                                            <span class="si-dropdown-item si-dropdown-item-muted">Belum ada data</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <a href="index.php?route=si-cakab&id=<?= urlencode($t['report']['id']) ?>&action=edit" class="btn btn-sm btn-outline-secondary">
                                        Update
                                    </a>
                                    <form method="post" action="index.php?route=si-cakab&action=delete&id=<?= urlencode($t['report']['id']) ?>" class="d-inline" onsubmit="return confirm('Hapus laporan ini beserta seluruh data triwulan di dalamnya? Tindakan ini tidak dapat dibatalkan.');">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Laporan">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <a href="index.php?route=si-cakab&action=create&target_id=<?= urlencode($t['id']) ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-pencil-square me-1"></i>Isi Laporan
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                    <tr id="siNoResultsRowUser" style="display:none;">
                        <td colspan="7" class="text-center text-muted py-4">
                            <i class="bi bi-search me-1"></i>Tidak ditemukan target yang cocok dengan filter.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
(function () {
    var searchInput = document.getElementById('siSearchInputUser');
    var tahunFilter = document.getElementById('siTahunFilterUser');
    var bagianFilter = document.getElementById('siBagianFilterUser');
    var resetBtn = document.getElementById('siResetFilterUser');
    var noResultsRow = document.getElementById('siNoResultsRowUser');
    if (!searchInput || !tahunFilter || !bagianFilter) return;

    function applyFilter() {
        var q = searchInput.value.trim().toLowerCase();
        var tahunVal = tahunFilter.value;
        var bagianVal = bagianFilter.value;
        var rows = document.querySelectorAll('#siTargetsTable .si-row');
        var anyVisible = false;

        rows.forEach(function (row) {
            var matchQ = !q || (row.dataset.search || '').indexOf(q) !== -1;
            var matchTahun = !tahunVal || row.dataset.tahun === tahunVal;
            var matchBagian = !bagianVal || row.dataset.bagian === bagianVal;
            var show = matchQ && matchTahun && matchBagian;
            row.style.display = show ? '' : 'none';
            if (show) anyVisible = true;
        });

        document.querySelectorAll('#siTargetsTable .si-bagian-header').forEach(function (header) {
            var t = header.dataset.tahun, b = header.dataset.bagian;
            var sel = '#siTargetsTable .si-row[data-tahun="' + CSS.escape(t) + '"][data-bagian="' + CSS.escape(b) + '"]';
            var visible = Array.from(document.querySelectorAll(sel)).some(function (r) { return r.style.display !== 'none'; });
            header.style.display = visible ? '' : 'none';
        });

        document.querySelectorAll('#siTargetsTable .si-year-header').forEach(function (header) {
            var t = header.dataset.tahun;
            var sel = '#siTargetsTable .si-row[data-tahun="' + CSS.escape(t) + '"]';
            var visible = Array.from(document.querySelectorAll(sel)).some(function (r) { return r.style.display !== 'none'; });
            header.style.display = visible ? '' : 'none';
        });

        if (noResultsRow) noResultsRow.style.display = anyVisible ? 'none' : '';
    }

    searchInput.addEventListener('input', applyFilter);
    tahunFilter.addEventListener('change', applyFilter);
    bagianFilter.addEventListener('change', applyFilter);
    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            searchInput.value = '';
            tahunFilter.value = '';
            bagianFilter.value = '';
            applyFilter();
        });
    }
})();
</script>
<?php endif; ?>

<?php endif; ?>