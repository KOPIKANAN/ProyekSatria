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
  <title>Login - <?php echo APP_NAME; ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/style.css?v=<?php echo @filemtime(__DIR__ . '/../../assets/css/style.css') ?: time(); ?>" rel="stylesheet">
</head>
<body>
<div class="auth-page">
  <div class="container auth-container py-5">
