<?php
/**
 * Dashboard HTML shell start (through opening <main class="content">).
 */
$dashboardMainId = $dashboardMainId ?? 'dashboard-main';
$dashboardIncludeMap = !empty($dashboardIncludeMap);
$dashboardIncludeBarangayPurokMap = !empty($dashboardIncludeBarangayPurokMap);
$dashboardIncludeBarangayPurokPanel = !empty($dashboardIncludeBarangayPurokPanel);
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
  <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/dashboard-shared.css?v=' . filemtime(__DIR__ . '/../../assets/css/dashboard-shared.css'))); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/admin-forms.css')); ?>">
  <?php if ($dashboardIncludeMap): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapLeafletCss); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapCss); ?>">
  <?php endif; ?>
  <?php if ($dashboardIncludeBarangayPurokMap): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapLeafletCss); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($barangayPurokBaseMapCss); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($barangayPurokMapCss); ?>">
  <?php endif; ?>
  <?php if ($dashboardIncludeBarangayPurokPanel): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($barangayPurokBaseMapCss); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($barangayPurokMapCss); ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/admin-sidebar.css?v=' . filemtime(__DIR__ . '/../../assets/css/admin-sidebar.css'))); ?>">
  <?php if (($dashboardBodyClass ?? '') === 'rbim-super-admin-portal'): ?>
  <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/super-admin-portal-shell.css?v=' . filemtime(__DIR__ . '/../../assets/css/super-admin-portal-shell.css'))); ?>">
  <?php endif; ?>
</head>
<body<?php echo !empty($dashboardBodyClass) ? ' class="' . htmlspecialchars((string) $dashboardBodyClass) . '"' : ''; ?>>
  <div class="overlay" id="sidebar-overlay"></div>

  <div class="app">
    <?php require __DIR__ . '/../sidebar.php'; ?>

    <div class="main" id="<?php echo htmlspecialchars($dashboardMainId); ?>">
      <?php require __DIR__ . '/../topbar.php'; ?>

      <main class="content">

