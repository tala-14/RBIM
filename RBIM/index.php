<?php
require_once __DIR__ . '/login.php';
rbim_start_session();

try {
    rbim_seed_municipality_admins(db());
} catch (Throwable $e) {
    // Login page should still load if seeding fails.
}

if (is_logged_in()) {
    redirect(dashboard_path_for_role(current_user()['role']));
}

$loginError = $_SESSION['login_error'] ?? null;
$loginUsername = $_SESSION['login_username'] ?? '';
unset($_SESSION['login_error'], $_SESSION['login_username']);
$showSignin = $loginError !== null || (isset($_GET['signin']) && $_GET['signin'] === '1');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>RBIM Siquijor — Registry of Barangay Inhabitants and Migrants</title>
  <meta name="description" content="Explore the Registry of Barangay Inhabitants and Migrants (RBIM) for Siquijor Province, supported by the Commission on Population and Development – Negros Island Region.">
  <link rel="stylesheet" href="maps/vendor/leaflet/leaflet.css">
  <link rel="stylesheet" href="assets/css/tabler.min.css">
  <link rel="stylesheet" href="assets/css/landing-tabler.css?v=3">
  <link rel="stylesheet" href="assets/css/landing.css?v=54">
  <link rel="stylesheet" href="assets/css/landing-map.css?v=18">
</head>
<body class="rbim-landing theme-light">
  <div class="page-shell">
    <header class="site-header rbim-landing-header navbar navbar-expand-md sticky-top">
      <div class="container-xl">
        <a class="header-brand navbar-brand" href="#home" aria-label="RBIM home">
          <img class="rbim-logo" src="assets/img/siquijor-provincial-seal.png" alt="Province of Siquijor official seal" width="58" height="58" fetchpriority="high">
          <span class="header-brand-copy">
            <span class="header-brand-name">RBIM Siquijor</span>
            <span class="header-brand-tagline">Registry of Barangay Inhabitants &amp; Migrants</span>
          </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#rbimLandingNav" aria-controls="rbimLandingNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <nav class="collapse navbar-collapse rbim-landing-nav" id="rbimLandingNav" aria-label="Main navigation">
          <ul class="navbar-nav ms-md-auto align-items-md-center gap-md-1">
            <li class="nav-item">
              <a class="nav-link header-home" href="#home">Home</a>
            </li>
            <li class="nav-item">
              <a class="nav-link header-about" href="#about">About</a>
            </li>
            <li class="nav-item">
              <a class="nav-link header-features" href="#rbim-features">Key Features</a>
            </li>
            <li class="nav-item">
              <a class="btn btn-primary header-sign-in d-inline-flex align-items-center gap-2" href="index.php?signin=1#signin">
                Sign In
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
              </a>
            </li>
          </ul>
        </nav>
      </div>
    </header>

    <div class="auth-layout is-landing">
      <main class="brand-panel rbim-landing-main" aria-label="RBIM landing page and information">
        <section class="landing-page-section landing-hero landing-hero-page" id="home" aria-label="RBIM landing page">
          <div class="landing-panel-scroll">
          <div class="container-xl">
            <div class="landing-hero-content row align-items-start g-1 g-lg-2">
              <div class="col-lg-5 brand-copy">
                <div class="landing-title">
                  <img src="assets/img/system-logo.jpg" alt="Commission on Population and Development logo" width="136" height="136" fetchpriority="high">
                  <h1>
                    <span class="landing-title-phrase">Registry of Barangay</span>
                    <span class="landing-title-line2">Inhabitants</span>
                    <span class="landing-title-line3">and Migrants (RBIM)</span>
                  </h1>
                </div>
                <p class="agency">Siquijor Province · Commission on Population and Development – Negros Island Region</p>
              </div>
              <div class="col-lg-7 landing-map-col">
                <figure class="landing-map-card landing-map-card--hero" aria-label="Map of Siquijor">
                  <p class="landing-map-tag-row">
                    <span class="landing-map-kicker">Explore Siquijor</span>
                    <span class="landing-map-count">6 municipalities</span>
                  </p>
                  <p id="landing-map-status" class="landing-map-status landing-map-status--hero" role="status" aria-live="polite">Loading the interactive map…</p>
                  <div class="landing-map-frame">
                    <div id="landing-siquijor-map" class="landing-map-canvas" data-geojson="maps/siquijor-municipalities.geojson" role="region" aria-label="Interactive map of Siquijor and its six municipalities" tabindex="0"></div>
                  </div>
                </figure>
              </div>
            </div>
            <ul class="landing-map-locations" aria-label="Municipality coordinates; select a location to focus the map">
              <li>
                <button type="button" class="landing-map-location" data-map-location data-name="Enrique Villanueva" data-lat="9.26209" data-lng="123.63508">
                  <span class="landing-map-location-marker" aria-hidden="true"></span>
                  <span class="landing-map-location-name">Enrique Villanueva</span>
                  <span class="landing-map-location-coordinates">9.26209° N, 123.63508° E</span>
                </button>
              </li>
              <li>
                <button type="button" class="landing-map-location" data-map-location data-name="Larena" data-lat="9.23290" data-lng="123.60445">
                  <span class="landing-map-location-marker" aria-hidden="true"></span>
                  <span class="landing-map-location-name">Larena</span>
                  <span class="landing-map-location-coordinates">9.23290° N, 123.60445° E</span>
                </button>
              </li>
              <li>
                <button type="button" class="landing-map-location" data-map-location data-name="Lazi" data-lat="9.13246" data-lng="123.60642">
                  <span class="landing-map-location-marker" aria-hidden="true"></span>
                  <span class="landing-map-location-name">Lazi</span>
                  <span class="landing-map-location-coordinates">9.13246° N, 123.60642° E</span>
                </button>
              </li>
              <li>
                <button type="button" class="landing-map-location" data-map-location data-name="Maria" data-lat="9.17442" data-lng="123.65496">
                  <span class="landing-map-location-marker" aria-hidden="true"></span>
                  <span class="landing-map-location-name">Maria</span>
                  <span class="landing-map-location-coordinates">9.17442° N, 123.65496° E</span>
                </button>
              </li>
              <li>
                <button type="button" class="landing-map-location" data-map-location data-name="San Juan" data-lat="9.15738" data-lng="123.51252">
                  <span class="landing-map-location-marker" aria-hidden="true"></span>
                  <span class="landing-map-location-name">San Juan</span>
                  <span class="landing-map-location-coordinates">9.15738° N, 123.51252° E</span>
                </button>
              </li>
              <li>
                <button type="button" class="landing-map-location" data-map-location data-name="Siquijor" data-lat="9.18997" data-lng="123.54096">
                  <span class="landing-map-location-marker" aria-hidden="true"></span>
                  <span class="landing-map-location-name">Siquijor</span>
                  <span class="landing-map-location-coordinates">9.18997° N, 123.54096° E</span>
                </button>
              </li>
            </ul>
          </div>
          </div>
        </section>

        <section class="landing-page-section landing-about-page landing-about" id="about" aria-labelledby="landing-about-title">
          <div class="landing-panel-scroll">
          <div class="container-xl landing-about-content">
            <div class="row g-4">
              <div class="col-12 landing-about-intro">
                <div class="landing-about-copy">
                  <p class="landing-about-eyebrow">Our purpose</p>
                  <h2 class="landing-about-title" id="landing-about-title">Accurate records.<br><span>Informed decisions.</span></h2>
                  <p class="landing-description">A secure digital registry for accurate barangay population and migrant records— supporting local planning, service delivery, and evidence-based governance across CPD-NIR.</p>
                </div>
              </div>
              <div class="col-12">
                <div class="row row-cards g-3 landing-about-focus" aria-label="How RBIM supports communities">
                  <div class="col-md-4">
                    <article class="card rbim-landing-card landing-about-card" aria-labelledby="about-population-title">
                      <div class="card-body">
                        <div class="rbim-landing-card-top">
                          <span class="rbim-landing-card-icon landing-about-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                          </span>
                          <span class="rbim-landing-card-index landing-about-card-index">01</span>
                        </div>
                        <h3 id="about-population-title">Population records</h3>
                        <p>Accurate barangay inhabitant information for clear community records.</p>
                      </div>
                    </article>
                  </div>
                  <div class="col-md-4">
                    <article class="card rbim-landing-card rbim-landing-card--red landing-about-card" aria-labelledby="about-migrant-title">
                      <div class="card-body">
                        <div class="rbim-landing-card-top">
                          <span class="rbim-landing-card-icon landing-about-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><circle cx="5" cy="12" r="2"/><path d="M8 12h11"/><path d="m15 8 4 4-4 4"/></svg>
                          </span>
                          <span class="rbim-landing-card-index landing-about-card-index">02</span>
                        </div>
                        <h3 id="about-migrant-title">Migrant records</h3>
                        <p>Migrant information represented alongside local population records.</p>
                      </div>
                    </article>
                  </div>
                  <div class="col-md-4">
                    <article class="card rbim-landing-card rbim-landing-card--gold landing-about-card" aria-labelledby="about-planning-title">
                      <div class="card-body">
                        <div class="rbim-landing-card-top">
                          <span class="rbim-landing-card-icon landing-about-card-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 3 5-6"/></svg>
                          </span>
                          <span class="rbim-landing-card-index landing-about-card-index">03</span>
                        </div>
                        <h3 id="about-planning-title">Evidence-based planning</h3>
                        <p>Information to support local planning and service delivery.</p>
                      </div>
                    </article>
                  </div>
                </div>
              </div>
            </div>
          </div>
          </div>
        </section>

        <section class="landing-page-section landing-features-page" id="rbim-features" aria-labelledby="landing-features-title" aria-describedby="landing-features-description">
          <div class="landing-panel-scroll">
          <div class="container-xl landing-features-content">
            <p class="landing-features-eyebrow">Built for local teams</p>
            <h2 class="landing-features-title" id="landing-features-title">Key <span class="landing-features-title-accent">RBIM</span> features</h2>
            <p class="landing-features-description" id="landing-features-description">
              A connected toolkit for maintaining community records, understanding local needs, and supporting evidence-based planning across Siquijor.
            </p>
            <ul class="feature-list rbim-feature-grid row g-3">
              <li class="col-md-6">
                <div class="rbim-feature-mark">
                  <span class="feature-number">01</span>
                  <span class="rbim-landing-feature-icon feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                  </span>
                </div>
                <div class="feature-copy">
                  <h3>Household &amp; Member Registry</h3>
                  <p>Keep household profiles and member details organized by barangay.</p>
                  <span class="feature-context">Households · members</span>
                </div>
              </li>
              <li class="col-md-6">
                <div class="rbim-feature-mark">
                  <span class="feature-number">02</span>
                  <span class="rbim-landing-feature-icon feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                  </span>
                </div>
                <div class="feature-copy">
                  <h3>Role-based Access</h3>
                  <p>Support provincial, municipal, and barangay teams with access suited to their role.</p>
                  <span class="feature-context">Role-aware workflows</span>
                </div>
              </li>
              <li class="col-md-6">
                <div class="rbim-feature-mark">
                  <span class="feature-number">03</span>
                  <span class="rbim-landing-feature-icon feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15M15 6v15"/></svg>
                  </span>
                </div>
                <div class="feature-copy">
                  <h3>Geographic Coverage</h3>
                  <p>Explore municipality and barangay coverage alongside household statistics.</p>
                  <span class="feature-context">Municipality · barangay</span>
                </div>
              </li>
              <li class="col-md-6">
                <div class="rbim-feature-mark">
                  <span class="feature-number">04</span>
                  <span class="rbim-landing-feature-icon feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="m7 14 4-4 4 3 5-6"/></svg>
                  </span>
                </div>
                <div class="feature-copy">
                  <h3>Demographic Statistics</h3>
                  <p>Review population profiles and key indicators with filters for local analysis.</p>
                  <span class="feature-context">Filterable insights</span>
                </div>
              </li>
              <li class="col-md-6">
                <div class="rbim-feature-mark">
                  <span class="feature-number">05</span>
                  <span class="rbim-landing-feature-icon feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                  </span>
                </div>
                <div class="feature-copy">
                  <h3>Reports &amp; Insights</h3>
                  <p>Explore community indicators to help inform planning and service delivery.</p>
                  <span class="feature-context">Evidence for planning</span>
                </div>
              </li>
              <li class="col-md-6">
                <div class="rbim-feature-mark">
                  <span class="feature-number">06</span>
                  <span class="rbim-landing-feature-icon feature-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                  </span>
                </div>
                <div class="feature-copy">
                  <h3>Question Assessment Tool</h3>
                  <p>Configure and review assessment questions for each municipality.</p>
                  <span class="feature-context">Municipality-level setup</span>
                </div>
              </li>
            </ul>
          </div>
          <footer class="site-footer landing-panel-footer">
            <p class="footer-copy">
              <span class="footer-year">&copy; <?php echo date('Y'); ?></span>
              <span class="footer-org">CPD - Negros Island Region</span>
              <span class="footer-rights">All rights reserved.</span>
            </p>
          </footer>
          </div>
        </section>
      </main>
    </div>

    <dialog class="signin-dialog" id="signin-dialog" aria-labelledby="signin-title"<?php echo $showSignin ? ' open data-open-on-load' : ''; ?>>
      <div class="auth-layout is-signin">
        <main class="login-panel" id="signin">
          <div class="login-card">
            <button type="button" class="modal-close" id="close-signin" aria-label="Close sign-in form">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
            <div class="login-logo">
              <img src="assets/img/system-logo.jpg" alt="Commission on Population and Development logo" width="72" height="72">
            </div>
            <p class="login-kicker">Siquijor RBIM Portal</p>
            <h2 id="signin-title">Welcome Back</h2>
            <p class="subtitle">Sign in to access the Siquijor Registry of Barangay Inhabitants and Migrants.</p>

            <?php if ($loginError): ?>
              <div class="alert alert-danger alert-error" role="alert"><?php echo htmlspecialchars($loginError); ?></div>
            <?php endif; ?>

            <form action="login.php" method="post" autocomplete="on">
              <div class="form-group mb-3">
                <label class="form-label" for="username">Username</label>
                <div class="input-wrap">
                  <span class="leading-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                  </span>
                  <input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required autocomplete="username" value="<?php echo htmlspecialchars($loginUsername); ?>">
                </div>
              </div>

              <div class="form-group mb-3">
                <label class="form-label" for="password">Password</label>
                <div class="input-wrap">
                  <span class="leading-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                  </span>
                  <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                  <button type="button" class="trailing-btn" id="toggle-password" aria-label="Show password">
                    <svg id="eye-icon" viewBox="0 0 24 24">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                      <circle cx="12" cy="12" r="3"/>
                    </svg>
                  </button>
                </div>
              </div>

              <div class="form-row">
                <a class="forgot-link" href="#">Forgot password?</a>
              </div>

              <button type="submit" class="btn btn-primary">
                Sign In
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
              </button>
            </form>

          </div>
        </main>
      </div>
    </dialog>
  </div>

  <script defer src="assets/js/tabler.min.js"></script>
  <script defer src="maps/vendor/leaflet/leaflet.js"></script>
  <script defer src="maps/landing-map.js?v=20"></script>
  <script>
    (function () {
      var dialog = document.getElementById('signin-dialog');
      var openButton = document.querySelector('.header-sign-in');
      var closeButton = document.getElementById('close-signin');

      if (!dialog || typeof dialog.showModal !== 'function') return;

      if (openButton) {
        openButton.addEventListener('click', function (event) {
          event.preventDefault();
          dialog.showModal();
        });
      }

      if (closeButton) {
        closeButton.addEventListener('click', function () {
          dialog.close();
        });
      }

      dialog.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
          event.preventDefault();
          dialog.close();
        }
      });

      dialog.addEventListener('click', function (event) {
        if (event.target === dialog) dialog.close();
      });

      if (dialog.hasAttribute('data-open-on-load')) {
        if (dialog.open) dialog.close();
        dialog.showModal();
      }
    })();

    (function () {
      var toggle = document.getElementById('toggle-password');
      var input = document.getElementById('password');
      var eye = document.getElementById('eye-icon');
      if (!toggle || !input || !eye) return;

      toggle.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        eye.innerHTML = show
          ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>'
          : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
      });
    })();

    (function () {
      var main = document.querySelector('.rbim-landing-main');
      var navRoot = document.getElementById('rbimLandingNav');
      if (!main) return;

      var panelLinks = document.querySelectorAll(
        '.rbim-landing-main a[href^="#"], .rbim-landing-nav a[href^="#"]'
      );
      var sectionIds = ['home', 'about', 'rbim-features'];

      function scrollToHash(hash, smooth) {
        if (!hash || hash === '#') return;
        var id = hash.charAt(0) === '#' ? hash.slice(1) : hash;
        var section = document.getElementById(id);
        if (!section) return;
        section.scrollIntoView({ behavior: smooth === false ? 'auto' : 'smooth', block: 'start' });
        if (typeof window.rbimLandingMapResize === 'function') {
          window.setTimeout(window.rbimLandingMapResize, smooth === false ? 0 : 450);
        }
      }

      panelLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
          var href = link.getAttribute('href');
          if (!href || href.charAt(0) !== '#') return;
          var id = href.slice(1);
          if (sectionIds.indexOf(id) === -1) return;
          event.preventDefault();
          var closeNav = navRoot && navRoot.classList.contains('show');
          if (closeNav && typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
            var onNavClosed = function () {
              navRoot.removeEventListener('hidden.bs.collapse', onNavClosed);
              scrollToHash(href, true);
            };
            navRoot.addEventListener('hidden.bs.collapse', onNavClosed);
            bootstrap.Collapse.getOrCreateInstance(navRoot).hide();
          } else {
            if (closeNav) {
              navRoot.classList.remove('show');
              var navToggle = document.querySelector('[data-bs-target="#rbimLandingNav"]');
              if (navToggle) navToggle.setAttribute('aria-expanded', 'false');
            }
            scrollToHash(href, true);
          }
          if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', href);
          }
        });
      });

      if (window.location.hash) {
        var hashId = window.location.hash.slice(1);
        if (sectionIds.indexOf(hashId) !== -1) {
          window.requestAnimationFrame(function () {
            scrollToHash(window.location.hash, false);
          });
        }
      }

      if ('IntersectionObserver' in window) {
        var headerElement = document.querySelector('.rbim-landing-header');
        var headerOffset = headerElement ? Math.ceil(headerElement.getBoundingClientRect().height) : 88;
        var observer = new IntersectionObserver(
          function (entries) {
            var visible = entries
              .filter(function (entry) {
                return entry.isIntersecting && entry.intersectionRatio > 0.35;
              })
              .sort(function (a, b) {
                return b.intersectionRatio - a.intersectionRatio;
              })[0];
            if (!visible) return;
            var activeId = visible.target.id;
            document.querySelectorAll('.rbim-landing-nav .nav-link[href^="#"]').forEach(function (navLink) {
              var on = navLink.getAttribute('href') === '#' + activeId;
              navLink.classList.toggle('is-active', on);
              if (on) {
                navLink.setAttribute('aria-current', 'location');
              } else {
                navLink.removeAttribute('aria-current');
              }
            });
          },
          { root: null, rootMargin: '-' + headerOffset + 'px 0px -40% 0px', threshold: [0.15, 0.35, 0.55, 0.75] }
        );
        sectionIds.forEach(function (id) {
          var section = document.getElementById(id);
          if (section) observer.observe(section);
        });

        var featuresSection = document.getElementById('rbim-features');
        if (featuresSection) {
          var footerObserver = new IntersectionObserver(
            function (entries) {
              var entry = entries[0];
              document.body.classList.toggle(
                'rbim-features-visible',
                entry.isIntersecting && entry.intersectionRatio >= 0.1
              );
            },
            { threshold: [0, 0.1] }
          );
          footerObserver.observe(featuresSection);
        }
      }

    })();
  </script>
</body>
</html>