<?php require_once __DIR__ . '/../php_action/core.php'; ?>
<?php require_once __DIR__ . '/menu.php'; ?>
<?php require_once __DIR__ . '/branding.php'; $adminBrand = admin_brand(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="theme-color" content="#1453b8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= brand_e($adminBrand['admin_title']) ?></title>

  <!-- bootstrap -->
  <link rel="stylesheet" href="assests/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assests/bootstrap/css/bootstrap-theme.min.css">
  <!-- font awesome -->
  <link rel="stylesheet" href="assests/font-awesome/css/font-awesome.min.css">

  <!-- modern font (falls back to the system font when offline) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">

  <!-- custom css -->
  <link rel="stylesheet" href="custom/css/custom.css">
  <link rel="stylesheet" href="custom/css/sidebar.css">

  <!-- DataTables -->
  <link rel="stylesheet" href="assests/plugins/datatables/jquery.dataTables.min.css">
  <!-- file input -->
  <link rel="stylesheet" href="assests/plugins/fileinput/css/fileinput.min.css">

  <!-- jquery + jquery ui -->
  <script src="assests/jquery/jquery.min.js"></script>
  <link rel="stylesheet" href="assests/jquery-ui/jquery-ui.min.css">
  <script src="assests/jquery-ui/jquery-ui.min.js"></script>

  <script src="custom/js/theme.js?v=1"></script>

  <!-- modern admin theme (loaded last so it restyles the libraries above) -->
  <link rel="stylesheet" href="custom/css/modern.css?v=7">
  <link rel="stylesheet" href="custom/css/branding.css?v=1">
  <?= admin_brand_style() ?>

  <!-- bootstrap js -->
  <script src="assests/bootstrap/js/bootstrap.min.js"></script>
</head>
<body class="sb-body">

<div class="sb-layout">

  <!-- Mobile / tablet top bar -->
  <div class="sb-topbar">
    <button type="button" id="sbOpenBtn" class="sb-btn" aria-label="Open menu" aria-controls="sbSidebar" aria-expanded="false"><?= sb_icon('menu') ?></button>
    <span class="sb-topbar-title"><?= brand_e($adminBrand['admin_title']) ?></span>
  </div>
  <div id="sbOverlay" class="sb-overlay" hidden></div>

  <?php require __DIR__ . '/sidebar.php'; ?>

  <main class="sb-main">
    <div class="container-fluid">
