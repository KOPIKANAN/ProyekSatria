<?php
$isLogged = isset($_SESSION['user']);
$roleRaw = $isLogged ? ($_SESSION['user']['role'] ?? '') : '';
$role = strtolower(trim($roleRaw));
$name = $isLogged ? htmlspecialchars($_SESSION['user']['name']) : '';
$currentRoute = isset($_GET['route']) ? $_GET['route'] : 'dashboard';
$currentAction = isset($_GET['action']) ? $_GET['action'] : null;
$feedbackUnread = 0;
$feedbackItems = [];
$deadlineItems = [];
$statusItems = [];
if ($isLogged && isset($this) && isset($this->pdo)) {
  if (in_array($role, ['super_admin', 'verifikator', 'produsen_data', 'produsen'])) {
    $feedbackModel = new Feedback($this->pdo);
    $feedbackAllowedLingkup = DatasetPermission::allowedLingkupForSession($_SESSION['user']);
    $feedbackUserDivisi = $_SESSION['user']['divisi'] ?? null;
    $feedbackUnread = $feedbackModel->unreadCount($role, $_SESSION['user']['id'] ?? null, $feedbackAllowedLingkup, $feedbackUserDivisi);
    $feedbackItems = array_slice($feedbackModel->receivedByRole($role, $_SESSION['user']['id'] ?? null, '', $feedbackAllowedLingkup, $feedbackUserDivisi), 0, 6);
  }
  if ($role === 'pimpinan') {
    $feedbackModelP = new Feedback($this->pdo);
    $pimpinanResponseUnread = $feedbackModelP->unreadResponseCount($_SESSION['user']['id'] ?? 0);
  }
  if (in_array($role, ['verifikator', 'produsen_data', 'produsen', 'pimpinan'])) {
    $deadlineModel = new Deadline($this->pdo);
    $deadlineItems = array_slice($deadlineModel->notificationItems($role, $_SESSION['user']['id'] ?? null), 0, 6);
  }
  
  
  
  if (in_array($role, ['produsen_data', 'produsen'])) {
    $statusModel = new Dataset($this->pdo);
    $logModelHdr = new Log($this->pdo);
    $rawStatusItems = $statusModel->statusNotificationsForUser($_SESSION['user']['id'] ?? null);
    foreach ($rawStatusItems as $row) {
      $st = strtolower(trim((string)($row['status'] ?? '')));
      if ($st === 'approved' || $st === 'published') {
        $action = 'dataset_approve';
      } else {
        $action = 'dataset_revise';
      }
      $statusItems[] = [
        'dataset_id' => intval($row['id']),
        'title' => $row['title'],
        'status' => $st,
        'note' => $logModelHdr->latestNoteForDataset($row['id'], [$action]),
        'created_at' => $row['updated_at'],
      ];
    }
    
    $statusModel->markStatusNotificationsSeen($_SESSION['user']['id'] ?? null, $rawStatusItems);
  }
}



$bellCount = $feedbackUnread + count($statusItems) + ($pimpinanResponseUnread ?? 0);
function linkActive($route, $actions = [])
{
  $cr = isset($_GET['route']) ? $_GET['route'] : 'dashboard';
  $ca = isset($_GET['action']) ? $_GET['action'] : null;
  if ($cr !== $route) return '';
  if (!$actions) return ' active';
  return in_array($ca, $actions) ? ' active' : '';
}
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php
    $faviconPath = 'assets/img/logo.png';
    $hasFavicon = file_exists(__DIR__ . '/../../' . $faviconPath);
  ?>
  <?php if ($hasFavicon): ?>
    <link rel="icon" type="image/png" href="<?php echo $faviconPath; ?>">
    <link rel="apple-touch-icon" href="<?php echo $faviconPath; ?>">
  <?php endif; ?>
  <title><?php echo APP_NAME; ?> - Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/style.css?v=<?php echo @filemtime(__DIR__ . '/../../assets/css/style.css') ?: time(); ?>" rel="stylesheet">
</head>

<body>
  <div class="admin-layout">
    <aside class="sidebar" id="adminSidebar">
      <div class="sidebar-brand d-flex align-items-center px-3 py-3">
        <?php
        $logoPath = 'assets/img/logo.png';
        $hasLogo = file_exists(__DIR__ . '/../../' . $logoPath);
        ?>
        <?php if ($hasLogo): ?>
          <img src="<?php echo $logoPath; ?>" alt="<?php echo APP_NAME; ?>" class="brand-logo me-2">
        <?php endif; ?>
        <span class="fw-bold" style="font-size:.92rem;"><?php echo APP_NAME; ?></span>
      </div>
      <div class="px-3 mb-3 pt-1">
        <div class="d-flex align-items-center gap-2 mb-1">
          <div style="width:28px;height:28px;border-radius:50%;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="bi bi-person-fill" style="font-size:.8rem;color:rgba(255,255,255,.7);"></i>
          </div>
          <div>
            <div class="text-white small fw-semibold" style="font-size:.82rem;line-height:1.2;"><?php echo $name; ?></div>
            <div class="small" style="font-size:.72rem;opacity:.6;"><?php echo ucfirst($role); ?></div>
          </div>
        </div>
        <?php
          $divisiRaw = strtolower(trim((string)($_SESSION['user']['divisi'] ?? '')));
          $divisiLabels = ['sekretariat' => 'Sekretariat', 'inovasi' => 'Invensi Inovasi', 'litbang' => 'Litbangjirap'];
          if (in_array($role, ['produsen', 'produsen_data'])):
        ?>
          <div class="mt-1">
            <?php if (isset($divisiLabels[$divisiRaw])): ?>
              <span class="badge" style="background:rgba(255,255,255,.1);color:rgba(255,255,255,.8);font-size:.7rem;font-weight:500;border:1px solid rgba(255,255,255,.1);"><?php echo $divisiLabels[$divisiRaw]; ?></span>
            <?php else: ?>
              <span class="badge" style="background:rgba(220,38,38,.25);color:#fca5a5;font-size:.7rem;font-weight:500;border:1px solid rgba(220,38,38,.3);" title="Akun produsen ini belum/salah diberi divisi, hubungi admin">Divisi belum diatur</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <nav class="nav flex-column">
        <div class="nav-section">Menu</div>
        <?php if (in_array($role, ['produsen', 'produsen_data'])): ?>
          <a class="nav-link<?php echo linkActive('dashboard'); ?>" href="index.php?route=dashboard"><i class="bi bi-speedometer2"></i>Dashboard</a>
          <a class="nav-link<?php echo linkActive('catalog'); ?>" href="index.php?route=catalog"><i class="bi bi-collection"></i>Katalog Data</a>
          <!-- TAMBAHAN POLICY BRIEF (Produsen/Litbang) -->
          <a class="nav-link<?php echo linkActive('policy-brief'); ?>" href="index.php?route=policy-brief"><i class="bi bi-journal-richtext"></i>Publikasi Riset dan Inovasi</a>
          <a class="nav-link<?php echo linkActive('input', ['', 'report']); ?>" href="index.php?route=input"><i class="bi bi-plus-square"></i>Input Dataset</a>
          <a class="nav-link<?php echo linkActive('input', ['mine']); ?>" href="index.php?route=input&action=mine"><i class="bi bi-send-check"></i>Data Terkirim</a>
          <a class="nav-link<?php echo linkActive('revisions'); ?>" href="index.php?route=revisions"><i class="bi bi-arrow-repeat"></i>Revisi</a>
          <a class="nav-link<?php echo linkActive('feedbacks'); ?>" href="index.php?route=feedbacks"><i class="bi bi-chat-left-text"></i>Feedback</a>
        <?php elseif ($role === 'pimpinan'): ?>
          <a class="nav-link<?php echo linkActive('dashboard'); ?>" href="index.php?route=dashboard"><i class="bi bi-speedometer2"></i>Dashboard</a>
          <a class="nav-link<?php echo linkActive('catalog'); ?>" href="index.php?route=catalog"><i class="bi bi-collection"></i>Katalog Data</a>
          <!-- TAMBAHAN POLICY BRIEF (Pimpinan) -->
          <a class="nav-link<?php echo linkActive('policy-brief'); ?>" href="index.php?route=policy-brief"><i class="bi bi-journal-richtext"></i>Publikasi Riset dan Inovasi</a>
          <a class="nav-link<?php echo linkActive('feedbacks'); ?>" href="index.php?route=feedbacks"><i class="bi bi-chat-left-text"></i>Feedback</a>
          <a class="nav-link<?php echo linkActive('si-cakab-evaluasi'); ?>" href="index.php?route=si-cakab-evaluasi"><i class="bi bi-clipboard-data"></i>Evaluasi SI-CAKAB</a>
        <?php elseif ($role === 'verifikator'): ?>
          <a class="nav-link<?php echo linkActive('dashboard'); ?>" href="index.php?route=dashboard"><i class="bi bi-speedometer2"></i>Dashboard</a>
          <a class="nav-link<?php echo linkActive('catalog'); ?>" href="index.php?route=catalog"><i class="bi bi-collection"></i>Katalog Data</a>
          <!-- TAMBAHAN POLICY BRIEF (Verifikator) -->
          <a class="nav-link<?php echo linkActive('policy-brief'); ?>" href="index.php?route=policy-brief"><i class="bi bi-journal-richtext"></i>Publikasi Riset dan Inovasi</a>
          <a class="nav-link<?php echo linkActive('approvals'); ?>" href="index.php?route=approvals"><i class="bi bi-check2-circle"></i>Verifikasi Dataset</a>
          <a class="nav-link<?php echo linkActive('plan'); ?>" href="index.php?route=plan&action=list"><i class="bi bi-journal-check"></i>Verifikasi Perencanaan</a>
          <a class="nav-link<?php echo linkActive('feedbacks'); ?>" href="index.php?route=feedbacks"><i class="bi bi-chat-left-text"></i>Feedback</a>
          <a class="nav-link<?php echo linkActive('si-cakab-evaluasi'); ?>" href="index.php?route=si-cakab-evaluasi"><i class="bi bi-clipboard-data"></i>Evaluasi SI-CAKAB</a>
        <?php elseif ($role === 'super_admin'): ?>
          <a class="nav-link<?php echo linkActive('dashboard'); ?>" href="index.php?route=dashboard"><i class="bi bi-speedometer2"></i>Dashboard</a>
          <a class="nav-link<?php echo linkActive('dataset'); ?>" href="index.php?route=dataset"><i class="bi bi-database"></i>Manajemen Dataset</a>
          <a class="nav-link<?php echo linkActive('plan', ['editor']); ?>" href="index.php?route=plan&action=editor"><i class="bi bi-ui-checks"></i>Edit Alur Input Data</a>
          
          <a class="nav-link<?php echo linkActive('feedbacks'); ?>" href="index.php?route=feedbacks"><i class="bi bi-chat-left-text"></i>Feedback</a>
          <a class="nav-link<?php echo linkActive('deadlines'); ?>" href="index.php?route=deadlines"><i class="bi bi-calendar-event"></i>Set Tenggat Waktu</a>
          <a class="nav-link<?php echo linkActive('dashboard_metrics'); ?>" href="index.php?route=dashboard_metrics"><i class="bi bi-sliders"></i>Kelola Data Cepat</a>
          <a class="nav-link<?php echo linkActive('catalog'); ?>" href="index.php?route=catalog"><i class="bi bi-collection"></i>Katalog Data</a>
          <a class="nav-link<?php echo linkActive('users'); ?>" href="index.php?route=users"><i class="bi bi-people"></i>Manajemen User</a>
          <a class="nav-link<?php echo linkActive('guidebook'); ?>" href="index.php?route=guidebook"><i class="bi bi-file-earmark-pdf"></i>Guide Book</a>
          <!-- TAMBAHAN KELOLA PUBLIKASI RISET DAN INOVASI (Khusus Admin) -->
          <a class="nav-link<?php echo linkActive('policy-brief-admin'); ?>" href="index.php?route=policy-brief-admin"><i class="bi bi-journal-richtext"></i>Kelola Publikasi Riset dan Inovasi</a>
          <a class="nav-link<?php echo linkActive('tanda-tangan'); ?>" href="index.php?route=tanda-tangan"><i class="bi bi-pen"></i>Tanda Tangan</a>
          <a class="nav-link<?php echo linkActive('pesan-masuk'); ?>" href="index.php?route=pesan-masuk"><i class="bi bi-envelope"></i>Pesan Masuk</a>
          <a class="nav-link<?php echo linkActive('logs'); ?>" href="index.php?route=logs"><i class="bi bi-clipboard-check"></i>Log Aktivitas</a>
          <a class="nav-link<?php echo linkActive('si-cakab-evaluasi'); ?>" href="index.php?route=si-cakab-evaluasi"><i class="bi bi-clipboard-data"></i>Evaluasi SI-CAKAB</a>
        <?php endif; ?>
        <a class="nav-link<?php echo linkActive('si-cakab'); ?>" href="index.php?route=si-cakab"><i class="bi bi-diagram-3"></i>SI-CAKAB</a>
        <a class="nav-link<?php echo linkActive('logout'); ?>" href="index.php?route=logout"><i class="bi bi-box-arrow-right"></i>Logout</a>
      </nav>
    </aside>
    <div class="content">
      <div class="topbar glass d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
        <div class="d-flex align-items-center gap-2">
          <button class="btn btn-outline-light d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
        <?php if (!empty($topbarBackUrl)): ?>
  <a class="btn btn-outline-light" href="<?php echo htmlspecialchars($topbarBackUrl); ?>" title="Kembali ke daftar" aria-label="Kembali ke daftar">
    <i class="bi bi-arrow-left"></i>
  </a>
<?php else: ?>
  <button class="btn btn-outline-light" onclick="history.back()" title="Kembali ke halaman sebelumnya">
    <i class="bi bi-arrow-left"></i>
  </button>
<?php endif; ?> 
        </div>
        <div class="d-flex align-items-center gap-2">
          <div class="dropdown">
            <button class="btn btn-outline-secondary position-relative" type="button" id="notifBellBtn" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
              <i class="bi bi-bell"></i>
              <?php if ($bellCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo intval($bellCount); ?></span>
              <?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end notif-dropdown p-0" aria-labelledby="notifBellBtn">
              <div class="px-4 py-3 border-bottom fw-semibold text-uppercase text-muted">Notifikasi</div>
              <div class="notif-list">
                <?php 
                  $hasPimpinanResponse = $role === 'pimpinan' && ($pimpinanResponseUnread ?? 0) > 0;
                ?>
                <?php if (empty($feedbackItems) && empty($statusItems) && !$hasPimpinanResponse): ?>
                  <div class="px-4 py-4 text-center text-muted">Tidak ada notifikasi</div>
                <?php else: ?>
                  <?php foreach ($statusItems as $s): ?>
                    <?php
                      $sSt = strtolower(trim((string)($s['status'] ?? '')));
                      $sApproved = in_array($sSt, ['approved', 'published'], true);
                      $sRevision = in_array($sSt, ['revised', 'waiting_for_revision'], true);
                      $sIcon = $sApproved ? 'bi-check-circle-fill text-success' : ($sRevision ? 'bi-pencil-square text-warning' : 'bi-info-circle text-info');
                      $sLabel = $sApproved ? 'Disetujui' : ($sRevision ? 'Perlu Revisi' : 'Update Status');
                      $sHref = $sRevision ? 'index.php?route=revisions' : 'index.php?route=dataset&action=show&id=' . intval($s['dataset_id']);
                    ?>
                    <a href="<?php echo $sHref; ?>" class="notif-item px-4 py-3 border-bottom d-flex gap-3 align-items-start text-decoration-none notif-unread">
                      <i class="bi <?php echo $sIcon; ?> mt-1 fs-5"></i>
                      <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold">Dataset "<?php echo htmlspecialchars($s['title']); ?>" <?php echo $sLabel; ?></div>
                        <?php if (!empty($s['note'])): ?>
                          <div class="notif-message">Catatan: <?php echo htmlspecialchars($s['note']); ?></div>
                        <?php endif; ?>
                        <div class="notif-time"><?php echo htmlspecialchars($s['created_at'] ?? ''); ?></div>
                      </div>
                    </a>
                  <?php endforeach; ?>
                  <?php foreach ($feedbackItems as $fb): ?>
                    <?php
                      $fbUnread = strtolower(trim((string)($fb['status'] ?? ''))) !== 'sudah_dibaca';
                      $fbDatasetId = intval($fb['dataset_id'] ?? 0);
                      $fbHref = $fbDatasetId > 0 ? ('index.php?route=dataset&action=show&id=' . $fbDatasetId) : 'index.php?route=feedbacks';
                    ?>
                    <a href="<?php echo $fbHref; ?>" class="notif-item px-4 py-3 border-bottom d-flex gap-3 align-items-start text-decoration-none<?php echo $fbUnread ? ' notif-unread' : ''; ?>">
                      <i class="bi bi-chat-left-text text-primary mt-1 fs-5"></i>
                      <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold"><?php echo htmlspecialchars($fb['sender_name'] ?? 'Pimpinan'); ?></div>
                        <div class="notif-message"><?php echo htmlspecialchars($fb['message'] ?? ''); ?></div>
                        <div class="notif-time"><?php echo htmlspecialchars($fb['created_at'] ?? ''); ?></div>
                      </div>
                    </a>
                  <?php endforeach; ?>
                  <?php if ($hasPimpinanResponse): ?>
                    <a href="index.php?route=feedbacks" class="notif-item px-4 py-3 border-bottom d-flex gap-3 align-items-start text-decoration-none notif-unread">
                      <i class="bi bi-chat-dots text-info mt-1 fs-5"></i>
                      <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold">Respon feedback baru</div>
                        <div class="notif-message">Terdapat <?php echo intval($pimpinanResponseUnread); ?> respon baru pada feedback yang Anda kirim.</div>
                      </div>
                    </a>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
              <div class="px-4 py-3 text-center border-top">
                <a href="index.php?route=feedbacks">Lihat semua feedback</a>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
        
        
        
        
        $deadlineBannerShown = array_slice($deadlineItems, 0, 3);
        $deadlineBannerMore = count($deadlineItems) - count($deadlineBannerShown);
      ?>
      <?php if (!empty($deadlineBannerShown)): ?>
        <div class="deadline-banner-wrap">
          <?php foreach ($deadlineBannerShown as $n): ?>
            <?php
              $phase = $n['phase'] ?? 'ongoing';
              $bIcon = 'bi-exclamation-triangle-fill';
              if ($phase === 'ended') $bIcon = 'bi-x-octagon-fill';
              elseif ($phase === 'upcoming') $bIcon = 'bi-calendar-event';
            ?>
            <div class="deadline-banner animate-in">
              <i class="bi <?php echo $bIcon; ?> deadline-banner-icon"></i>
              <div class="deadline-banner-body">
                <div class="deadline-banner-title"><?php echo htmlspecialchars($n['nama_event'] ?? 'Tenggat Dokumen'); ?></div>
                <div class="deadline-banner-msg"><?php echo htmlspecialchars($n['message']); ?></div>
                <div class="deadline-banner-range"><i class="bi bi-clock-history me-1"></i><?php echo htmlspecialchars($n['range_label'] ?? $n['deadline_at']); ?></div>
              </div>
              <button type="button" class="btn-close btn-close-white deadline-banner-close" aria-label="Tutup pemberitahuan tenggat ini" title="Tutup" onclick="this.closest('.deadline-banner').remove()"></button>
            </div>
          <?php endforeach; ?>
          <?php if ($deadlineBannerMore > 0): ?>
            <div class="deadline-banner-more">+<?php echo intval($deadlineBannerMore); ?> tenggat lain</div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <main class="container my-4">