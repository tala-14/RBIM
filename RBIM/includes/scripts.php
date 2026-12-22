<script>
  (function () {
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebar-overlay');
    var menuBtns = document.querySelectorAll('.menu-btn.sidebar-toggle');
    var main = document.querySelector('.main');
    var mobileNav = window.matchMedia('(max-width: 900px)');

    sidebar.querySelectorAll('.nav-link').forEach(function (link) {
      link.setAttribute('title', link.textContent.trim());
    });

    function setMenuState(expanded, label) {
      menuBtns.forEach(function (menuBtn) {
        menuBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        menuBtn.setAttribute('aria-label', label);
      });
    }

    function setSidebarAvailability(expanded) {
      sidebar.setAttribute('aria-hidden', expanded ? 'false' : 'true');
      if (expanded) sidebar.removeAttribute('inert');
      else sidebar.setAttribute('inert', '');
    }

    function closeMobileSidebar() {
      sidebar.classList.remove('open');
      overlay.classList.remove('show');
      setSidebarAvailability(false);
      setMenuState(false, 'Open navigation');
    }

    function openMobileSidebar() {
      sidebar.classList.add('open');
      overlay.classList.add('show');
      setSidebarAvailability(true);
      setMenuState(true, 'Close navigation');
    }

    function syncNavigationLayout() {
      sidebar.classList.remove('open', 'collapsed');
      overlay.classList.remove('show');
      if (main) main.classList.remove('sidebar-collapsed');

      if (mobileNav.matches) {
        setSidebarAvailability(false);
        setMenuState(false, 'Open navigation');
      } else {
        setSidebarAvailability(true);
        setMenuState(true, 'Collapse navigation');
      }
    }

    if (menuBtns.length) {
      menuBtns.forEach(function (menuBtn) {
        menuBtn.addEventListener('click', function () {
          if (mobileNav.matches) {
            if (sidebar.classList.contains('open')) closeMobileSidebar();
            else openMobileSidebar();
            return;
          }

          var collapsed = sidebar.classList.toggle('collapsed');
          if (main) main.classList.toggle('sidebar-collapsed', collapsed);
          setMenuState(!collapsed, collapsed ? 'Expand navigation' : 'Collapse navigation');
        });
      });
    }
    if (overlay) overlay.addEventListener('click', closeMobileSidebar);

    syncNavigationLayout();
    if (mobileNav.addEventListener) mobileNav.addEventListener('change', syncNavigationLayout);
    else mobileNav.addListener(syncNavigationLayout);

    var userMenu = document.getElementById('user-menu');
    var userMenuToggle = document.getElementById('user-menu-toggle');

    function closeUserMenu() {
      if (!userMenu || !userMenuToggle) return;
      userMenu.classList.remove('open');
      userMenuToggle.setAttribute('aria-expanded', 'false');
    }

    function openUserMenu() {
      if (!userMenu || !userMenuToggle) return;
      userMenu.classList.add('open');
      userMenuToggle.setAttribute('aria-expanded', 'true');
    }

    if (userMenuToggle) {
      userMenuToggle.addEventListener('click', function (e) {
        e.stopPropagation();
        if (userMenu.classList.contains('open')) closeUserMenu();
        else openUserMenu();
      });
    }

    document.addEventListener('click', function (e) {
      if (userMenu && !userMenu.contains(e.target)) closeUserMenu();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        if (mobileNav.matches && sidebar.classList.contains('open')) closeMobileSidebar();
        closeUserMenu();
      }
    });
  })();
</script>

<?php require __DIR__ . '/barangay_sidebar_logo_bind.php'; ?>
