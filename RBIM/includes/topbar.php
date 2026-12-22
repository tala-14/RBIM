<?php
/**
 * Shared topbar + user menu.
 * Expects: $pageHeading, $pageSubheading, $user_name, $user_initials, $role_label, $user, $logout
 * Optional: $backUrl, $backLabel, $topbarMuniLogoUrl, $topbarMuniLogoAlt, $showFullscreenBtn, $showCrossGraphBtn, $topbarWithFilters, $topbarFiltersPartial
 */
$pageHeading = $pageHeading ?? 'Dashboard';
$pageSubheading = $pageSubheading ?? '';
$backUrl = $backUrl ?? null;
$backLabel = $backLabel ?? 'Back';
$topbarMuniLogoUrl = $topbarMuniLogoUrl ?? null;
$topbarMuniLogoAlt = $topbarMuniLogoAlt ?? 'Municipality official logo';
$showFullscreenBtn = $showFullscreenBtn ?? false;
$showCrossGraphBtn = $showCrossGraphBtn ?? false;
$topbarWithFilters = $topbarWithFilters ?? false;
$topbarFiltersPartial = $topbarFiltersPartial ?? null;
$topbarHeadingIcon = !empty($topbarHeadingIcon);
$topbarHeadingIconVariant = $topbarHeadingIconVariant ?? '';
$isBarangayAdminTopbar = ((string) ($user['role'] ?? '')) === 'admin';

if ($isBarangayAdminTopbar) {
    require __DIR__ . '/barangay_admin_topbar_vars.php';
}

$showTopbarBrgyLogo = !empty($showTopbarBrgyLogo);
$topbarBrgyLogoUrl = $topbarBrgyLogoUrl ?? '';
$topbarBrgyLogoAlt = $topbarBrgyLogoAlt ?? 'Barangay official logo';
$topbarBrgyName = trim((string) ($user['barangay'] ?? ''));
$topbarBrgyUserSubtitle = $topbarBrgyName !== ''
    ? 'Barangay ' . $topbarBrgyName
    : 'Barangay';
?>
<header class="topbar<?php echo $topbarWithFilters ? ' topbar--with-filters' : ''; ?><?php echo $isBarangayAdminTopbar ? ' topbar--brgy-admin' : ''; ?>">
  <div class="topbar-left">
    <?php if (!empty($backUrl)): ?>
      <a href="<?php echo htmlspecialchars($backUrl); ?>" class="topbar-back" title="<?php echo htmlspecialchars($backLabel); ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
        <span><?php echo htmlspecialchars($backLabel); ?></span>
      </a>
    <?php endif; ?>
    <?php if (!empty($topbarMuniLogoUrl)): ?>
      <div class="topbar-muni-logo" title="<?php echo htmlspecialchars($topbarMuniLogoAlt); ?>">
        <img
          src="<?php echo htmlspecialchars($topbarMuniLogoUrl); ?>"
          alt="<?php echo htmlspecialchars($topbarMuniLogoAlt); ?>"
          width="44"
          height="44"
          decoding="async"
        >
      </div>
    <?php endif; ?>
    <div class="page-heading<?php echo $topbarHeadingIcon ? ' page-heading--with-icon' : ''; ?>"<?php echo $pageHeading === '' ? ' hidden' : ''; ?>>
      <?php if ($topbarHeadingIcon): ?>
        <div class="page-heading-title-row">
          <span class="page-heading-icon" aria-hidden="true">
            <?php if ($topbarHeadingIconVariant === 'dashboard' || $topbarHeadingIconVariant === 'household'): ?>
              <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
            <?php elseif ($topbarHeadingIconVariant === 'residents'): ?>
              <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <?php else: ?>
              <svg viewBox="0 0 24 24"><path d="M4 19V5"/><path d="M8 17V9"/><path d="M12 19V3"/><path d="M16 15v4"/><path d="M20 19v-8"/></svg>
            <?php endif; ?>
          </span>
          <h1><?php echo htmlspecialchars($pageHeading); ?></h1>
        </div>
      <?php else: ?>
        <h1><?php echo htmlspecialchars($pageHeading); ?></h1>
      <?php endif; ?>
      <?php if ($pageSubheading !== ''): ?>
        <p class="page-subheading"><?php echo htmlspecialchars($pageSubheading); ?></p>
      <?php endif; ?>
      <?php if ($topbarWithFilters && $topbarFiltersPartial && is_file($topbarFiltersPartial)): ?>
        <?php require $topbarFiltersPartial; ?>
      <?php endif; ?>
    </div>
  </div>
  <div class="topbar-right">
    <?php if ($showCrossGraphBtn): ?>
      <button type="button" class="topbar-cross-graph-btn" id="cross-graph-open" aria-haspopup="dialog" title="Cross graph">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg>
        <span>Cross graph</span>
      </button>
    <?php endif; ?>
    <?php if ($showFullscreenBtn): ?>
      <button type="button" class="topbar-fullscreen-btn" id="rpt-fullscreen-toggle" aria-pressed="false" aria-label="Enter fullscreen" title="Fullscreen">
        <span class="topbar-fs-icon topbar-fs-icon-enter" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
        </span>
        <span class="topbar-fs-icon topbar-fs-icon-exit" aria-hidden="true" hidden>
          <svg viewBox="0 0 24 24"><path d="M8 3v3a2 2 0 0 1-2 2H3"/><path d="M21 8h-3a2 2 0 0 1-2-2V3"/><path d="M3 16h3a2 2 0 0 1 2 2v3"/><path d="M16 21v-3a2 2 0 0 1 2-2h3"/></svg>
        </span>
        <span class="topbar-fs-label">Fullscreen</span>
      </button>
    <?php endif; ?>
    <?php if ($isBarangayAdminTopbar): ?>
      <div class="topbar-brgy-actions">
        <div class="user-menu" id="user-menu">
          <button
            type="button"
            class="user-menu-toggle"
            id="user-menu-toggle"
            aria-expanded="false"
            aria-haspopup="true"
            aria-controls="user-menu-dropdown"
          >
            <?php if ($showTopbarBrgyLogo && $topbarBrgyLogoUrl !== ''): ?>
              <span class="user-avatar user-avatar--brgy-logo" aria-hidden="true">
                <img
                  class="topbar-brgy-logo-img"
                  id="topbar-brgy-logo-img"
                  src="<?php echo htmlspecialchars($topbarBrgyLogoUrl); ?>"
                  alt="<?php echo htmlspecialchars($topbarBrgyLogoAlt); ?>"
                  width="38"
                  height="38"
                  decoding="async"
                >
              </span>
            <?php else: ?>
              <span class="user-avatar user-avatar--profile" aria-hidden="true">
                <svg class="user-avatar-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
              </span>
            <?php endif; ?>
            <span class="user-meta">
              <strong><?php echo htmlspecialchars($role_label ?? 'Brgy. Admin'); ?></strong>
              <span><?php echo htmlspecialchars($topbarBrgyUserSubtitle); ?></span>
            </span>
          </button>
          <div class="user-menu-dropdown" id="user-menu-dropdown">
            <div class="user-menu-header">
              <strong><?php echo htmlspecialchars($user_name ?? ''); ?></strong>
              <span><?php echo htmlspecialchars($topbarBrgyUserSubtitle); ?></span>
            </div>
            <?php if ($showTopbarBrgyLogo): ?>
              <button type="button" class="user-menu-item user-menu-item--button" id="brgy-logo-change-topbar" role="menuitem">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.375 2.625a2.121 2.121 0 1 1 3 3L12 15l-4 1 1-4Z"/></svg>
                Change barangay logo
              </button>
            <?php endif; ?>
            <a class="user-menu-item user-menu-logout" href="<?php echo htmlspecialchars($logout); ?>" role="menuitem">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
              Log out
            </a>
          </div>
        </div>
      </div>
    <?php endif; ?>
    <?php if (!$isBarangayAdminTopbar): ?>
    <a class="topbar-logout-btn" href="<?php echo htmlspecialchars($logout); ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <path d="M16 17l5-5-5-5"/>
        <path d="M21 12H9"/>
      </svg>
      Log out
    </a>
    <?php endif; ?>
  </div>
</header>
