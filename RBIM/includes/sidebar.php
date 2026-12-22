<?php
/**
 * Shared sidebar navigation (super admin + barangay admin).
 * Expects: $activeNav, optional brand details, $user (optional; falls back to current_user())
 */
$activeNav = $activeNav ?? 'dashboard';
/* Unified admin shell brand on every module */
$sidebarBrandTitle = 'RBIM Siquijor';
$logo = app_url('assets/img/siquijor-provincial-seal.png');
$logoAlt = 'Province of Siquijor official seal';
$logoClass = 'sidebar-brand-logo--seal';
$navUser = $user ?? (function_exists('current_user') ? current_user() : null);
$navRole = (string) ($navUser['role'] ?? '');
$isSuperAdmin = $navRole === 'super_admin';
$isMuniAdmin = $navRole === 'muni_admin';
$isBarangayAdmin = $navRole === 'admin';
$sidebarBrgyLogoCsrf = '';
$sidebarBrgyId = 0;

if ($isBarangayAdmin) {
    if (!function_exists('rbim_barangay_logo_csrf_token')) {
        require_once __DIR__ . '/barangay_logo_upload.php';
    }
    $sidebarBrgyLogoCsrf = rbim_barangay_logo_csrf_token();
    $sidebarBrgyId = (int) ($navUser['barangay_id'] ?? 0);
}

if (!isset($sidebarPortalLabel) || $sidebarPortalLabel === '') {
    if ($isMuniAdmin) {
        $munName = trim((string) ($navUser['municipality'] ?? ''));
        $sidebarPortalLabel = $munName !== '' ? $munName . ' Admin Portal' : 'Municipality Admin Portal';
    } elseif ($isBarangayAdmin) {
        $brgyName = trim((string) ($navUser['barangay'] ?? ''));
        $sidebarPortalLabel = $brgyName !== '' ? $brgyName . ' Admin Portal' : 'Barangay Admin Portal';
    } elseif ($isSuperAdmin) {
        $sidebarPortalLabel = 'Super Admin Portal';
    } else {
        $sidebarPortalLabel = 'Admin Portal';
    }
}
?>
<aside class="sidebar<?php echo $isBarangayAdmin ? ' sidebar--brgy-admin' : ''; ?>" id="sidebar" aria-label="<?php echo $isSuperAdmin ? 'Super admin navigation' : 'Admin navigation'; ?>">
  <div class="sidebar-brand">
    <img class="sidebar-brand-logo<?php echo $logoClass !== '' ? ' ' . htmlspecialchars($logoClass) : ''; ?>" src="<?php echo htmlspecialchars($logo); ?>" alt="<?php echo htmlspecialchars($logoAlt); ?>" width="40" height="40">
    <div class="sidebar-brand-text">
      <strong><?php echo htmlspecialchars($sidebarBrandTitle); ?></strong>
      <span><?php echo htmlspecialchars((string) $sidebarPortalLabel); ?></span>
    </div>
    <button type="button" class="menu-btn sidebar-toggle" id="sidebar-menu-btn" aria-label="Collapse navigation" aria-controls="sidebar" aria-expanded="true">
      <svg class="menu-btn-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path d="M4 7h16M4 12h16M4 17h16"/>
      </svg>
    </button>
  </div>

  <nav class="sidebar-nav">
    <?php if ($isSuperAdmin): ?>
      <p class="nav-label nav-label--overview"><svg class="nav-label-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Overview</span></p>
      <a class="nav-link<?php echo $activeNav === 'dashboard' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(dashboard_path_for_role($navRole)); ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
        Dashboard
      </a>
      <a class="nav-link<?php echo $activeNav === 'statistics_reports' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/reports/statistics.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 16V9"/><path d="M12 16V5"/><path d="M17 16v-6"/></svg>
        Statistics Reports
      </a>
      <a class="nav-link<?php echo $activeNav === 'city_statistics' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/city-municipality/statistics.php')); ?>">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
        City/Municipality
      </a>

      <p class="nav-label nav-label--barangay"><svg class="nav-label-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9v12h14V9"/><path d="M9 21v-7h6v7"/></svg><span>Barangay</span></p>
      <a class="nav-link<?php echo $activeNav === 'barangay_statistics' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/barangay/statistics.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
        Barangay Statistics
      </a>
      <a class="nav-link<?php echo $activeNav === 'household_registry' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/barangay/household_registry.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/><path d="M14 2H6a2 2 0 0 0-2 2v4"/><path d="M14 2v6h6"/></svg>
        Household Registry
      </a>
      <a class="nav-link<?php echo $activeNav === 'total_residents' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/barangay/total_residents.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Total Residents
      </a>

      <p class="nav-label nav-label--tools"><svg class="nav-label-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21v-7m0-4V3m8 18v-9m0-4V3m8 18v-5m0-4V3"/><circle cx="4" cy="12" r="2"/><circle cx="12" cy="7" r="2"/><circle cx="20" cy="14" r="2"/></svg><span>Tools</span></p>
      <a class="nav-link<?php echo $activeNav === 'question_assessment' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('question_assessment_tool/question_assessment_tool.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h6"/><path d="M9 9h1"/></svg>
        Question Assessment Tool
      </a>

      <div class="sidebar-nav-bottom">
        <p class="nav-label">Administration</p>
        <a class="nav-link<?php echo $activeNav === 'user_management' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/users/index.php')); ?>">
          <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          User Management
        </a>
      </div>
    <?php elseif ($isMuniAdmin): ?>
      <p class="nav-label nav-label--overview"><svg class="nav-label-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Overview</span></p>
      <a class="nav-link<?php echo $activeNav === 'dashboard' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(dashboard_path_for_role($navRole)); ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
        Dashboard
      </a>
      <a class="nav-link<?php echo $activeNav === 'statistics_reports' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/reports/statistics.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 16V9"/><path d="M12 16V5"/><path d="M17 16v-6"/></svg>
        Statistics Reports
      </a>

      <p class="nav-label nav-label--barangay"><svg class="nav-label-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9v12h14V9"/><path d="M9 21v-7h6v7"/></svg><span>Barangay</span></p>
      <a class="nav-link<?php echo $activeNav === 'barangay_statistics' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/barangay/statistics.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
        Barangay Statistics
      </a>
      <a class="nav-link<?php echo $activeNav === 'household_registry' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/barangay/household_registry.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/><path d="M14 2H6a2 2 0 0 0-2 2v4"/><path d="M14 2v6h6"/></svg>
        Household Registry
      </a>
      <a class="nav-link<?php echo $activeNav === 'total_residents' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/barangay/total_residents.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Total Residents
      </a>

      <p class="nav-label nav-label--tools"><svg class="nav-label-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21v-7m0-4V3m8 18v-9m0-4V3m8 18v-5m0-4V3"/><circle cx="4" cy="12" r="2"/><circle cx="12" cy="7" r="2"/><circle cx="20" cy="14" r="2"/></svg><span>Tools</span></p>
      <a class="nav-link<?php echo $activeNav === 'question_assessment' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('question_assessment_tool/question_assessment_tool.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h6"/><path d="M9 9h1"/></svg>
        Question Assessment Tool
      </a>
    <?php else: ?>
      <p class="nav-label nav-label--overview"><svg class="nav-label-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Overview</span></p>
      <a class="nav-link<?php echo $activeNav === 'dashboard' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(dashboard_path_for_role($navRole)); ?>">
        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
        Dashboard
      </a>
      <a class="nav-link<?php echo $activeNav === 'statistics_reports' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/reports/statistics.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 16V9"/><path d="M12 16V5"/><path d="M17 16v-6"/></svg>
        Statistics Reports
      </a>

      <p class="nav-label nav-label--barangay"><svg class="nav-label-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"/><path d="M5 9v12h14V9"/><path d="M9 21v-7h6v7"/></svg><span>Barangay</span></p>
      <a class="nav-link<?php echo $activeNav === 'household_registry' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/barangay/household_registry.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/><path d="M14 2H6a2 2 0 0 0-2 2v4"/><path d="M14 2v6h6"/></svg>
        Household Registry
      </a>
      <a class="nav-link<?php echo $activeNav === 'total_residents' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/barangay/total_residents.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        Total Residents
      </a>

      <p class="nav-label">Households</p>
      <a class="nav-link<?php echo $activeNav === 'household_list' ? ' active' : ''; ?>" href="<?php echo htmlspecialchars(app_url('pages/household_list.php')); ?>">
        <svg viewBox="0 0 24 24"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></svg>
        Household List
      </a>

      <?php if ($isBarangayAdmin && $sidebarBrgyId > 0): ?>
        <p class="nav-label nav-label--admin"><span>Admin</span></p>
        <div class="sidebar-nav-admin sidebar-nav-bottom--brgy-logo">
          <span
            id="sidebar-brgy-logo-meta"
            hidden
            data-upload-url="<?php echo htmlspecialchars(app_url('pages/barangay/logo_upload.php')); ?>"
            data-barangay-id="<?php echo $sidebarBrgyId; ?>"
          ></span>
          <input type="hidden" id="brgy-logo-csrf" value="<?php echo htmlspecialchars($sidebarBrgyLogoCsrf); ?>">
          <input type="file" id="brgy-logo-file" accept="image/png,image/jpeg,image/webp" hidden>
          <button type="button" class="nav-link nav-link--button" id="brgy-logo-change">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.375 2.625a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4Z"/></svg>
            Edit logo
          </button>
          <p class="sidebar-brgy-logo-status" id="brgy-logo-status" role="status" aria-live="polite"></p>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </nav>
</aside>
