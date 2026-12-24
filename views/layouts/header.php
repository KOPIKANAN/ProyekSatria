<?php
$isLogged = isset($_SESSION['user']);
$roleRaw = $isLogged ? $_SESSION['user']['role'] : null;
$role = $roleRaw ? strtolower(trim($roleRaw)) : null;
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
  <title><?php echo APP_NAME; ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
  <link href="assets/css/style.css?v=<?php echo @filemtime(__DIR__ . '/../../assets/css/style.css') ?: time(); ?>" rel="stylesheet">
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-light" id="mainNavbar">
    <div class="container-fluid px-lg-4">
      <a class="navbar-brand d-flex align-items-center" href="index.php">
        <?php
        $logoPath = 'assets/img/logo.png';
        $hasLogo = file_exists(__DIR__ . '/../../' . $logoPath);
        ?>
        <?php if ($hasLogo): ?>
          <img src="<?php echo $logoPath; ?>" alt="<?php echo APP_NAME; ?>" class="navbar-logo">
        <?php endif; ?>
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="nav">
        <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-1">
          <li class="nav-item"><a class="nav-link" href="index.php?route=home"><i class="bi bi-house-door me-1"></i>Home</a></li>
          <li class="nav-item"><a class="nav-link" href="index.php?route=about"><i class="bi bi-info-circle me-1"></i>Tentang</a></li>
          <li class="nav-item"><a class="nav-link" href="index.php?route=dashboard"><i class="bi bi-graph-up-arrow me-1"></i>Dashboard</a></li>
          <li class="nav-item"><a class="nav-link" href="index.php?route=catalog"><i class="bi bi-collection me-1"></i>Katalog Data</a></li>
          <li class="nav-item"><a class="nav-link" href="index.php?route=policy-brief"><i class="bi bi-journal-richtext me-1"></i>Publikasi Riset dan Inovasi</a></li>
          <li class="nav-item"><a class="nav-link" href="index.php?route=contact"><i class="bi bi-envelope me-1"></i>Kontak</a></li>
          <?php if ($isLogged && ($role === 'super_admin' || in_array($role, ['produsen_data', 'produsen']))): ?>
            <li class="nav-item"><a class="nav-link" href="index.php?route=dataset"><i class="bi bi-database me-1"></i>Manajemen Dataset</a></li>
          <?php endif; ?>
          <?php if ($isLogged && $role === 'super_admin'): ?>
            <li class="nav-item"><a class="nav-link" href="index.php?route=metadata"><i class="bi bi-file-earmark-text me-1"></i>Metadata</a></li>
          <?php endif; ?>
          <?php if ($isLogged && $role === 'super_admin'): ?>
            <li class="nav-item"><a class="nav-link" href="index.php?route=users"><i class="bi bi-people me-1"></i>Manajemen User</a></li>
            <li class="nav-item"><a class="nav-link" href="index.php?route=pesan-masuk"><i class="bi bi-envelope me-1"></i>Pesan Masuk</a></li>
            <li class="nav-item"><a class="nav-link" href="index.php?route=logs"><i class="bi bi-clipboard-check me-1"></i>Log Aktivitas</a></li>
          <?php endif; ?>
        </ul>
        <div class="d-flex align-items-center ms-lg-2 mt-2 mt-lg-0">
          <?php if ($isLogged): ?>
            <span class="navbar-text me-3 d-none d-md-inline">
              <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['user']['name']); ?>
              <span class="text-muted small">(<?php echo $role; ?>)</span>
            </span>
            <a class="btn btn-accent btn-sm" href="index.php?route=logout"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
          <?php else: ?>
            <a class="btn btn-accent btn-sm" href="index.php?route=login"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>
  <main class="container my-4 page-container">