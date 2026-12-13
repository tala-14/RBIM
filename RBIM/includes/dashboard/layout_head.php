<?php
/**
 * Dashboard HTML shell start (through opening <main class="content">).
 */
$dashboardMainId = $dashboardMainId ?? 'dashboard-main';
$dashboardIncludeMap = !empty($dashboardIncludeMap);
$showFullscreenBtn = !empty($showFullscreenBtn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($page_title); ?> — RBIM</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo htmlspecialchars($css); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/admin-forms.css')); ?>">
  <?php if ($dashboardIncludeMap): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapLeafletCss); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapCss); ?>">
  <?php endif; ?>
</head>
<body>
  <div class="overlay" id="sidebar-overlay"></div>

  <div class="app">
    <?php require __DIR__ . '/../sidebar.php'; ?>

    <div class="main" id="<?php echo htmlspecialchars($dashboardMainId); ?>">
      <?php require __DIR__ . '/../topbar.php'; ?>

      <main class="content">