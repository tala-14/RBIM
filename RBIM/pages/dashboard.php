<?php
require_once __DIR__ . '/../login.php';

$user = require_login();
$role = (string) ($user['role'] ?? '');

if ($role !== 'super_admin' && $role !== 'muni_admin' && $role !== 'admin') {
    redirect(app_url('index.php'));
}

$isSuperAdmin = $role === 'super_admin';
$isMuniAdmin = $role === 'muni_admin';
$user_name = user_display_name($user);
$user_initials = user_initials($user);
$logo = app_url('assets/img/system-logo.jpg');
$css = app_url('assets/css/dashboard.css');
$logout = app_url('logout.php');
$activeNav = 'dashboard';

if ($isSuperAdmin) {
    $page_title = 'Super Admin Dashboard';
    $role_label = 'Super Administrator';
    $pageHeading = 'Dashboard';
    $pageSubheading = 'Province of Siquijor · CPD – Negros Island Region';
    $mapCss = app_url('maps/siquijor-map.css');
    $mapJs = app_url('maps/siquijor-map.js');
    $mapLeafletCss = app_url('maps/vendor/leaflet/leaflet.css');
    $mapLeafletJs = app_url('maps/vendor/leaflet/leaflet.js');
    $mapGeo = app_url('maps/siquijor-municipalities.geojson');
    $mapBarangayGeo = app_url('maps/siquijor-barangays.geojson');
    $mapGeoJsonInline = '{}';
    $mapBarangayGeoJsonInline = '{}';
    $geoFile = __DIR__ . '/../maps/siquijor-municipalities.geojson';
    $brgyGeoFile = __DIR__ . '/../maps/siquijor-barangays.geojson';
    if (is_file($geoFile)) {
        $raw = file_get_contents($geoFile);
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['features'])) {
                $mapGeoJsonInline = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
    }
    if (is_file($brgyGeoFile)) {
        $raw = file_get_contents($brgyGeoFile);
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['features'])) {
                $mapBarangayGeoJsonInline = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
    }
    if ($mapGeoJsonInline === false || $mapGeoJsonInline === null || $mapGeoJsonInline === '') {
        $mapGeoJsonInline = '{}';
    }
    if ($mapBarangayGeoJsonInline === false || $mapBarangayGeoJsonInline === null || $mapBarangayGeoJsonInline === '') {
        $mapBarangayGeoJsonInline = '{}';
    }
    $municipalityMapStats = [];
    $municipalityBarangayLists = [];

    try {
        $pdo = db();
        $totalCities = (int) $pdo->query('SELECT COUNT(*) FROM city_municipality')->fetchColumn();
        $totalBarangays = (int) $pdo->query('SELECT COUNT(*) FROM barangay')->fetchColumn();
        $totalHouseholds = (int) $pdo->query('SELECT COUNT(*) FROM households')->fetchColumn();
        $totalResidents = (int) $pdo->query('SELECT COUNT(*) FROM register_members')->fetchColumn();

        $munStatsStmt = $pdo->query(
            "SELECT
                cm.name AS municipality,
                COUNT(DISTINCT b.barangay_id) AS barangays,
                COUNT(DISTINCT h.id) AS households,
                (
                    SELECT COUNT(*)
                    FROM register_members rm
                    INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                    INNER JOIN barangay b2 ON b2.barangay_id = ss.barangay_id
                    WHERE b2.city_municipality_id = cm.city_municipality_id
                ) AS residents
             FROM city_municipality cm
             LEFT JOIN barangay b ON b.city_municipality_id = cm.city_municipality_id
             LEFT JOIN households h ON h.barangay_id = b.barangay_id
             GROUP BY cm.city_municipality_id, cm.name
             ORDER BY cm.name ASC"
        );
        foreach ($munStatsStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $municipalityMapStats[(string) $row['municipality']] = [
                'barangays' => (int) $row['barangays'],
                'households' => (int) $row['households'],
                'residents' => (int) $row['residents'],
            ];
        }

        $brgyListStmt = $pdo->query(
            "SELECT
                cm.name AS municipality,
                b.barangay AS barangay,
                COUNT(DISTINCT h.id) AS households,
                (
                    SELECT COUNT(*)
                    FROM register_members rm
                    INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                    WHERE ss.barangay_id = b.barangay_id
                ) AS residents
             FROM barangay b
             INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
             LEFT JOIN households h ON h.barangay_id = b.barangay_id
             GROUP BY b.barangay_id, b.barangay, cm.name
             ORDER BY cm.name ASC, b.barangay ASC"
        );
        foreach ($brgyListStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $munName = (string) $row['municipality'];
            if (!isset($municipalityBarangayLists[$munName])) {
                $municipalityBarangayLists[$munName] = [];
            }
            $municipalityBarangayLists[$munName][] = [
                'name' => (string) $row['barangay'],
                'households' => (int) $row['households'],
                'residents' => (int) $row['residents'],
            ];
        }
    } catch (Throwable $e) {
        $totalCities = 0;
        $totalBarangays = 0;
        $totalHouseholds = 0;
        $totalResidents = 0;
        $municipalityMapStats = [];
        $municipalityBarangayLists = [];
    }
} elseif ($isMuniAdmin) {
    $page_title = 'Municipality Admin Dashboard';
    $role_label = role_label('muni_admin');
    $municipality = (string) ($user['municipality'] ?? 'Unassigned municipality');
    $pageHeading = 'Dashboard';
    $pageSubheading = '';
    $muniId = (int) ($user['city_municipality_id'] ?? 0);
    $totalBarangays = 0;
    $totalHouseholds = 0;
    $totalResidents = 0;
    $mapCss = app_url('maps/siquijor-map.css');
    $mapJs = app_url('maps/siquijor-map.js');
    $mapLeafletCss = app_url('maps/vendor/leaflet/leaflet.css');
    $mapLeafletJs = app_url('maps/vendor/leaflet/leaflet.js');
    $mapGeo = app_url('maps/siquijor-municipalities.geojson');
    $mapBarangayGeo = app_url('maps/siquijor-barangays.geojson');
    $mapGeoJsonInline = '{}';
    $mapBarangayGeoJsonInline = '{}';
    $municipalityMapStats = [];
    $municipalityBarangayLists = [];
    $geoFile = __DIR__ . '/../maps/siquijor-municipalities.geojson';
    $brgyGeoFile = __DIR__ . '/../maps/siquijor-barangays.geojson';
    if (is_file($geoFile)) {
        $raw = file_get_contents($geoFile);
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['features'])) {
                $mapGeoJsonInline = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
    }
    if (is_file($brgyGeoFile)) {
        $raw = file_get_contents($brgyGeoFile);
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['features'])) {
                $mapBarangayGeoJsonInline = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
    }
    if ($mapGeoJsonInline === false || $mapGeoJsonInline === null || $mapGeoJsonInline === '') {
        $mapGeoJsonInline = '{}';
    }
    if ($mapBarangayGeoJsonInline === false || $mapBarangayGeoJsonInline === null || $mapBarangayGeoJsonInline === '') {
        $mapBarangayGeoJsonInline = '{}';
    }

    $filterGeoForMunicipality = static function (string $json, string $municipalityName, string $property = 'name'): string {
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || empty($decoded['features'])) {
            return '{}';
        }

        $decoded['features'] = array_values(array_filter(
            $decoded['features'],
            static function (array $feature) use ($municipalityName, $property): bool {
                $value = (string) ($feature['properties'][$property] ?? '');
                return strcasecmp($value, $municipalityName) === 0;
            }
        ));

        $encoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $encoded === false ? '{}' : $encoded;
    };

    try {
        $pdo = db();
        if ($muniId > 0) {
            $muniNameStmt = $pdo->prepare('SELECT name FROM city_municipality WHERE city_municipality_id = :id LIMIT 1');
            $muniNameStmt->execute([':id' => $muniId]);
            $dbMunicipality = $muniNameStmt->fetchColumn();
            if (is_string($dbMunicipality) && $dbMunicipality !== '') {
                $municipality = $dbMunicipality;
            }

            $mapBarangayGeoJsonInline = $filterGeoForMunicipality($mapBarangayGeoJsonInline, $municipality, 'municipality');
            $bc = $pdo->prepare('SELECT COUNT(*) FROM barangay WHERE city_municipality_id = :id');
            $bc->execute([':id' => $muniId]);
            $totalBarangays = (int) $bc->fetchColumn();

            $hh = $pdo->prepare(
                'SELECT COUNT(*) FROM households h
                 INNER JOIN barangay b ON b.barangay_id = h.barangay_id
                 WHERE b.city_municipality_id = :id'
            );
            $hh->execute([':id' => $muniId]);
            $totalHouseholds = (int) $hh->fetchColumn();

            $res = $pdo->prepare(
                'SELECT COUNT(*) FROM register_members rm
                 INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                 INNER JOIN barangay b ON b.barangay_id = ss.barangay_id
                 WHERE b.city_municipality_id = :id'
            );
            $res->execute([':id' => $muniId]);
            $totalResidents = (int) $res->fetchColumn();

            $municipalityMapStats[$municipality] = [
                'barangays' => $totalBarangays,
                'households' => $totalHouseholds,
                'residents' => $totalResidents,
            ];

            $brgyListStmt = $pdo->prepare(
                "SELECT
                    b.barangay AS barangay,
                    COUNT(DISTINCT h.id) AS households,
                    (
                        SELECT COUNT(*)
                        FROM register_members rm
                        INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                        WHERE ss.barangay_id = b.barangay_id
                    ) AS residents
                 FROM barangay b
                 INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
                 LEFT JOIN households h ON h.barangay_id = b.barangay_id
                 WHERE cm.city_municipality_id = :muni_id
                 GROUP BY b.barangay_id, b.barangay
                 ORDER BY b.barangay ASC"
            );
            $brgyListStmt->execute([':muni_id' => $muniId]);
            $municipalityBarangayLists[$municipality] = [];
            foreach ($brgyListStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $municipalityBarangayLists[$municipality][] = [
                    'name' => (string) $row['barangay'],
                    'households' => (int) $row['households'],
                    'residents' => (int) $row['residents'],
                ];
            }
        }
    } catch (Throwable $e) {
        $totalBarangays = 0;
        $totalHouseholds = 0;
        $totalResidents = 0;
        $municipalityMapStats = [];
        $municipalityBarangayLists = [];
    }
} else {
    $page_title = 'Admin Dashboard';
    $role_label = role_label('admin');
    $barangay = $user['barangay'] ?: 'Unassigned barangay';
    $pageHeading = 'Dashboard';
    $pageSubheading = $barangay;
}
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
  <?php if ($isSuperAdmin || $isMuniAdmin): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapLeafletCss); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapCss); ?>">
  <?php endif; ?>
</head>
<body>
  <div class="overlay" id="sidebar-overlay" hidden></div>

  <div class="app">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="main">
      <?php require __DIR__ . '/../includes/topbar.php'; ?>

      <main class="content">
        <?php if ($isSuperAdmin): ?>
          <section class="stats-grid kpi-4" aria-label="Key performance indicators">
            <article class="stat-card kpi-blue">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total City / Municipality</p>
                  <p class="stat-value"><?php echo number_format($totalCities); ?></p>
                </div>
                <div class="stat-icon blue" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link js-open-muni-modal">Municipalities · Province of Siquijor</button></p>
            </article>

            <article class="stat-card kpi-red">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Barangays</p>
                  <p class="stat-value"><?php echo number_format($totalBarangays); ?></p>
                </div>
                <div class="stat-icon red" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link js-open-brgy-modal">Barangays · Province of Siquijor</button></p>
            </article>

            <article class="stat-card kpi-gold">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Households</p>
                  <p class="stat-value"><?php echo number_format($totalHouseholds); ?></p>
                </div>
                <div class="stat-icon gold" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link js-open-hh-modal">Registered household profiles</button></p>
            </article>

            <article class="stat-card kpi-navy">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Residents</p>
                  <p class="stat-value"><?php echo number_format($totalResidents); ?></p>
                </div>
                <div class="stat-icon navy" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link js-open-residents-modal">Inhabitants and migrants on record</button></p>
            </article>
          </section>

          <section class="rbim-map-panel" aria-label="Siquijor municipality map">
            <div class="rbim-map-head">
              <div class="rbim-map-head-main">
                <span class="rbim-map-head-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                  <p class="rbim-map-kicker">Geographic overview</p>
                  <h2>Province of Siquijor</h2>
                  <p>CyclOSM map of Siquijor — click a municipality for coverage stats.</p>
                </div>
              </div>
              <div class="rbim-map-head-meta">
                <button type="button" class="rbim-map-reset" id="rbim-map-reset" title="Reset map view">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                  Reset view
                </button>
              </div>
            </div>
            <div class="rbim-map-layout">
              <div class="rbim-map-stage">
                <div
                  id="rbim-siquijor-map"
                  class="rbim-map-canvas is-loading"
                  data-geojson="<?php echo htmlspecialchars($mapGeo); ?>"
                  data-barangay-geojson="<?php echo htmlspecialchars($mapBarangayGeo); ?>"
                  data-stats="<?php echo htmlspecialchars(json_encode($municipalityMapStats, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                  data-barangays="<?php echo htmlspecialchars(json_encode($municipalityBarangayLists, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                ></div>
                <div class="rbim-map-loading" id="rbim-map-loading" aria-live="polite">Loading map…</div>
                <div class="rbim-map-hint" id="rbim-map-hint">CyclOSM · click a municipality</div>
                <div class="rbim-map-float" id="rbim-map-float" hidden>
                  <div class="rbim-map-float-head" id="rbim-map-float-drag">
                    <div>
                      <p class="rbim-map-float-kicker">Municipality · drag / resize</p>
                      <h3 id="rbim-map-float-title">—</h3>
                    </div>
                    <button type="button" class="rbim-map-float-close" id="rbim-map-float-close" aria-label="Close municipality details">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                  </div>
                  <div class="rbim-map-float-metrics" id="rbim-map-float-metrics"></div>
                  <div class="rbim-map-float-list-wrap">
                    <p class="rbim-map-float-list-title">Barangay list</p>
                    <ul class="rbim-map-float-list" id="rbim-map-float-list"></ul>
                  </div>
                  <div class="rbim-map-float-resize" id="rbim-map-float-resize" title="Drag to resize" aria-hidden="true"></div>
                </div>
              </div>
              <aside class="rbim-map-side">
                <div class="rbim-map-selected" id="rbim-map-selected">
                  <p class="rbim-map-selected-label">Selected area</p>
                  <h3 id="rbim-map-selected-name">Province overview</h3>
                  <p id="rbim-map-selected-sub">CyclOSM view · click a municipality</p>
                  <div class="rbim-map-selected-grid" id="rbim-map-selected-grid">
                    <div><span>Barangays</span><strong><?php echo number_format($totalBarangays); ?></strong></div>
                    <div><span>Households</span><strong><?php echo number_format($totalHouseholds); ?></strong></div>
                    <div><span>Residents</span><strong><?php echo number_format($totalResidents); ?></strong></div>
                  </div>
                </div>
                <h3 class="rbim-map-side-title">Municipalities</h3>
                <div class="rbim-map-legend" id="rbim-map-legend"></div>
              </aside>
            </div>
          </section>
        <?php elseif ($isMuniAdmin): ?>
          <section class="stats-grid kpi-3" aria-label="Municipality key performance indicators">
            <article class="stat-card kpi-red">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Barangays</p>
                  <p class="stat-value"><?php echo number_format($totalBarangays); ?></p>
                </div>
                <div class="stat-icon red" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
                </div>
              </div>
              <p class="stat-foot">Barangays · <?php echo htmlspecialchars($municipality); ?></p>
            </article>

            <article class="stat-card kpi-gold">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Households</p>
                  <p class="stat-value"><?php echo number_format($totalHouseholds); ?></p>
                </div>
                <div class="stat-icon gold" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link js-open-hh-modal">Registered household profiles</button></p>
            </article>

            <article class="stat-card kpi-navy">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Residents</p>
                  <p class="stat-value"><?php echo number_format($totalResidents); ?></p>
                </div>
                <div class="stat-icon navy" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link js-open-residents-modal">Inhabitants and migrants on record</button></p>
            </article>
          </section>

          <section class="rbim-map-panel rbim-map-panel--muni" aria-label="Municipality geographic overview">
            <div class="rbim-map-head">
              <div class="rbim-map-head-main">
                <span class="rbim-map-head-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                  <p class="rbim-map-kicker">Geographic overview</p>
                  <h2><?php echo htmlspecialchars($municipality); ?></h2>
                  <p>CyclOSM map of your municipality — click a barangay for coverage stats.</p>
                </div>
              </div>
              <div class="rbim-map-head-meta">
                <button type="button" class="rbim-map-reset" id="rbim-map-reset" title="Reset map view">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                  Reset view
                </button>
              </div>
            </div>
            <div class="rbim-map-layout rbim-map-layout--muni">
              <div class="rbim-map-stage">
                <div
                  id="rbim-siquijor-map"
                  class="rbim-map-canvas is-loading"
                  data-geojson="<?php echo htmlspecialchars($mapGeo); ?>"
                  data-barangay-geojson="<?php echo htmlspecialchars($mapBarangayGeo); ?>"
                  data-focus-municipality="<?php echo htmlspecialchars($municipality); ?>"
                  data-municipality="<?php echo htmlspecialchars($municipality); ?>"
                  data-stats="<?php echo htmlspecialchars(json_encode($municipalityMapStats, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                  data-barangays="<?php echo htmlspecialchars(json_encode($municipalityBarangayLists, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                ></div>
                <div class="rbim-map-loading" id="rbim-map-loading" aria-live="polite">Loading map…</div>
                <div class="rbim-map-hint" id="rbim-map-hint">CyclOSM · click a barangay</div>
                <div class="rbim-map-float rbim-map-float--muni" id="rbim-map-float" hidden>
                  <div class="rbim-map-float-head" id="rbim-map-float-drag">
                    <div>
                      <p class="rbim-map-float-kicker">Municipality · drag / resize</p>
                      <h3 id="rbim-map-float-title">—</h3>
                    </div>
                    <button type="button" class="rbim-map-float-close" id="rbim-map-float-close" aria-label="Close municipality details" hidden>
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                  </div>
                  <div class="rbim-map-float-metrics" id="rbim-map-float-metrics"></div>
                  <div class="rbim-map-float-list-wrap">
                    <p class="rbim-map-float-list-title">Barangay list</p>
                    <ul class="rbim-map-float-list" id="rbim-map-float-list"></ul>
                  </div>
                  <div class="rbim-map-float-resize" id="rbim-map-float-resize" title="Drag to resize" aria-hidden="true"></div>
                </div>
              </div>
            </div>
          </section>
        <?php endif; ?>
      </main>
    </div>
  </div>

  <?php require __DIR__ . '/../includes/scripts.php'; ?>
  <?php if ($isSuperAdmin || $isMuniAdmin): ?>
    <script>
      window.RBIM_SIQUIJOR_GEOJSON = <?php echo $mapGeoJsonInline; ?>;
      window.RBIM_SIQUIJOR_BARANGAY_GEOJSON = <?php echo $mapBarangayGeoJsonInline; ?>;
    </script>
    <script src="<?php echo htmlspecialchars($mapLeafletJs); ?>"></script>
    <script src="<?php echo htmlspecialchars($mapJs); ?>"></script>
  <?php endif; ?>

  <!-- Residents Modal -->
  <div class="admin-modal-backdrop" id="residents-modal" hidden style="z-index:9999;">
    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="residents-modal-title" style="width:min(960px,100%);max-height:88vh;display:flex;flex-direction:column;">
      <div class="admin-modal-head">
        <div>
          <p class="admin-modal-kicker">Province of Siquijor</p>
          <h3 id="residents-modal-title">Total Residents</h3>
          <p class="admin-modal-sub">Inhabitants and migrants on record</p>
        </div>
        <button type="button" class="admin-modal-close" id="residents-modal-close" aria-label="Close" style="flex-shrink:0;align-self:flex-start;margin-left:auto;background:#f1f5f9;border:1.5px solid #cbd5e1;color:#1e293b;transition:background 0.15s,color 0.15s,border-color 0.15s;" onmouseover="this.style.background='#fee2e2';this.style.color='#c0392b';this.style.borderColor='#fca5a5';" onmouseout="this.style.background='#f1f5f9';this.style.color='#1e293b';this.style.borderColor='#cbd5e1';">
          <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- Modal toolbar -->
      <div style="display:flex;gap:0.65rem;flex-wrap:wrap;align-items:center;padding:0.85rem 1.25rem;border-bottom:1px solid var(--line);background:var(--surface);">
        <div style="position:relative;flex:1;min-width:200px;">
          <svg style="position:absolute;left:0.6rem;top:50%;transform:translateY(-50%);width:15px;height:15px;stroke:var(--muted);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;pointer-events:none;" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
          <input type="search" id="rm-search" placeholder="Search name, barangay..." autocomplete="off" style="width:100%;padding:0.5rem 0.65rem 0.5rem 2rem;border:1px solid var(--line);border-radius:8px;font-size:0.85rem;font-family:inherit;outline:none;">
        </div>
        <select id="rm-filter-type" style="padding:0.5rem 0.65rem;border:1px solid var(--line);border-radius:8px;font-size:0.85rem;font-family:inherit;outline:none;background:var(--white);">
          <option value="">All Types</option>
          <option value="inhabitant">Inhabitants</option>
          <option value="migrant">Migrants</option>
        </select>
        <select id="rm-filter-sex" style="padding:0.5rem 0.65rem;border:1px solid var(--line);border-radius:8px;font-size:0.85rem;font-family:inherit;outline:none;background:var(--white);">
          <option value="">All Sexes</option>
          <option value="1">Male</option>
          <option value="2">Female</option>
        </select>
      </div>

      <!-- KPI summary row -->
      <div id="rm-kpi-row" style="display:flex;gap:1rem;padding:0.85rem 1.25rem;border-bottom:1px solid var(--line);flex-wrap:wrap;"></div>

      <!-- Table -->
      <div class="admin-modal-body" style="padding:0;overflow-y:auto;flex:1;">
        <div id="rm-table-wrap" style="overflow-x:auto;">
          <table style="width:100%;border-collapse:collapse;font-size:0.84rem;">
            <thead id="rm-thead">
              <tr>
                <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;">#</th>
                <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;">Full Name</th>
                <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;">Sex</th>
                <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;">Age</th>
                <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;">Type</th>
                <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;">Barangay</th>
                <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;">Municipality</th>
              </tr>
            </thead>
            <tbody id="rm-tbody">
              <tr><td colspan="7" style="padding:2rem;text-align:center;color:var(--muted);">Loading…</td></tr>
            </tbody>
          </table>
        </div>
        <div id="rm-pagination" style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;padding:0.75rem 1.25rem;border-top:1px solid var(--line);font-size:0.82rem;color:var(--muted);"></div>
        <div style="padding:0.75rem 1.25rem;border-top:1px solid var(--line);display:flex;justify-content:flex-end;">
          <a href="<?php echo htmlspecialchars(app_url('pages/residents/index.php')); ?>" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.5rem 1rem;background:var(--bp-blue);color:#fff;font-size:0.85rem;font-weight:600;border-radius:8px;text-decoration:none;transition:background 0.15s;" onmouseover="this.style.background='var(--bp-blue-deep)'" onmouseout="this.style.background='var(--bp-blue)'">
            View full page
            <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:#fff;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5l7 7-7 7"/></svg>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Municipality Modal -->
  <div class="admin-modal-backdrop" id="muni-modal" hidden style="z-index:9999;">
    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="muni-modal-title" style="width:min(960px,100%);max-height:88vh;display:flex;flex-direction:column;">
      <div class="admin-modal-head">
        <div>
          <p class="admin-modal-kicker">Province of Siquijor</p>
          <h3 id="muni-modal-title">Total City / Municipality</h3>
          <p class="admin-modal-sub">Municipalities on record</p>
        </div>
        <button type="button" class="admin-modal-close" id="muni-modal-close" aria-label="Close" style="flex-shrink:0;align-self:flex-start;margin-left:auto;background:#f1f5f9;border:1.5px solid #cbd5e1;color:#1e293b;transition:background 0.15s,color 0.15s;" onmouseover="this.style.background='#fee2e2';this.style.color='#c0392b';" onmouseout="this.style.background='#f1f5f9';this.style.color='#1e293b';">
          <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
        </button>
      </div>
      <div class="admin-modal-body" style="padding:0;overflow-y:auto;flex:1;">
        <div style="overflow-x:auto;">
          <table style="width:100%;border-collapse:collapse;font-size:0.85rem;">
            <thead>
              <tr>
                <?php foreach (['#','Municipality','Barangays','Households','Residents'] as $h): ?>
                  <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;"><?php echo $h; ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody id="muni-modal-tbody">
              <tr><td colspan="5" style="padding:2rem;text-align:center;color:var(--muted);">Loading…</td></tr>
            </tbody>
          </table>
        </div>
        <div style="padding:0.75rem 1.25rem;border-top:1px solid var(--line);display:flex;justify-content:flex-end;">
          <a href="<?php echo htmlspecialchars(app_url('pages/city-municipality/statistics.php')); ?>" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.5rem 1rem;background:var(--bp-blue);color:#fff;font-size:0.85rem;font-weight:600;border-radius:8px;text-decoration:none;" onmouseover="this.style.background='var(--bp-blue-deep)'" onmouseout="this.style.background='var(--bp-blue)'">View full page <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:#fff;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;"><path d="M5 12h14"/><path d="M12 5l7 7-7 7"/></svg></a>
        </div>
      </div>
    </div>
  </div>

  <!-- Barangay Modal -->
  <div class="admin-modal-backdrop" id="brgy-modal" hidden style="z-index:9999;">
    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="brgy-modal-title" style="width:min(960px,100%);max-height:88vh;display:flex;flex-direction:column;">
      <div class="admin-modal-head">
        <div>
          <p class="admin-modal-kicker">Province of Siquijor</p>
          <h3 id="brgy-modal-title">Total Barangays</h3>
          <p class="admin-modal-sub">Barangays on record</p>
        </div>
        <button type="button" class="admin-modal-close" id="brgy-modal-close" aria-label="Close" style="flex-shrink:0;align-self:flex-start;margin-left:auto;background:#f1f5f9;border:1.5px solid #cbd5e1;color:#1e293b;transition:background 0.15s,color 0.15s;" onmouseover="this.style.background='#fee2e2';this.style.color='#c0392b';" onmouseout="this.style.background='#f1f5f9';this.style.color='#1e293b';">
          <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
        </button>
      </div>
      <div style="display:flex;gap:0.65rem;flex-wrap:wrap;align-items:center;padding:0.85rem 1.25rem;border-bottom:1px solid var(--line);background:var(--surface);">
        <div style="position:relative;flex:1;min-width:200px;">
          <svg style="position:absolute;left:0.6rem;top:50%;transform:translateY(-50%);width:15px;height:15px;stroke:var(--muted);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;pointer-events:none;" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
          <input type="search" id="brgy-search" placeholder="Search barangay or municipality..." autocomplete="off" style="width:100%;padding:0.5rem 0.65rem 0.5rem 2rem;border:1px solid var(--line);border-radius:8px;font-size:0.85rem;font-family:inherit;outline:none;">
        </div>
        <select id="brgy-filter-muni" style="padding:0.5rem 0.65rem;border:1px solid var(--line);border-radius:8px;font-size:0.85rem;font-family:inherit;outline:none;background:var(--white);" id="brgy-filter-muni">
          <option value="0">All Municipalities</option>
        </select>
      </div>
      <div class="admin-modal-body" style="padding:0;overflow-y:auto;flex:1;">
        <div style="overflow-x:auto;">
          <table style="width:100%;border-collapse:collapse;font-size:0.85rem;">
            <thead>
              <tr>
                <?php foreach (['#','Barangay','Municipality','Households','Residents'] as $h): ?>
                  <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;"><?php echo $h; ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody id="brgy-modal-tbody">
              <tr><td colspan="5" style="padding:2rem;text-align:center;color:var(--muted);">Loading…</td></tr>
            </tbody>
          </table>
        </div>
        <div id="brgy-pagination" style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;padding:0.75rem 1.25rem;border-top:1px solid var(--line);font-size:0.82rem;color:var(--muted);"></div>
        <div style="padding:0.75rem 1.25rem;border-top:1px solid var(--line);display:flex;justify-content:flex-end;">
          <a href="<?php echo htmlspecialchars(app_url('pages/barangay/statistics.php')); ?>" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.5rem 1rem;background:var(--bp-blue);color:#fff;font-size:0.85rem;font-weight:600;border-radius:8px;text-decoration:none;" onmouseover="this.style.background='var(--bp-blue-deep)'" onmouseout="this.style.background='var(--bp-blue)'">View full page <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:#fff;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;"><path d="M5 12h14"/><path d="M12 5l7 7-7 7"/></svg></a>
        </div>
      </div>
    </div>
  </div>

  <!-- Household Modal -->
  <div class="admin-modal-backdrop" id="hh-modal" hidden style="z-index:9999;">
    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="hh-modal-title" style="width:min(960px,100%);max-height:88vh;display:flex;flex-direction:column;">
      <div class="admin-modal-head">
        <div>
          <p class="admin-modal-kicker">Province of Siquijor</p>
          <h3 id="hh-modal-title">Total Households</h3>
          <p class="admin-modal-sub">Registered household profiles</p>
        </div>
        <button type="button" class="admin-modal-close" id="hh-modal-close" aria-label="Close" style="flex-shrink:0;align-self:flex-start;margin-left:auto;background:#f1f5f9;border:1.5px solid #cbd5e1;color:#1e293b;transition:background 0.15s,color 0.15s;" onmouseover="this.style.background='#fee2e2';this.style.color='#c0392b';" onmouseout="this.style.background='#f1f5f9';this.style.color='#1e293b';">
          <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;"><path d="M18 6L6 18"/><path d="M6 6l12 12"/></svg>
        </button>
      </div>
      <div style="display:flex;gap:0.65rem;flex-wrap:wrap;align-items:center;padding:0.85rem 1.25rem;border-bottom:1px solid var(--line);background:var(--surface);">
        <div style="position:relative;flex:1;min-width:200px;">
          <svg style="position:absolute;left:0.6rem;top:50%;transform:translateY(-50%);width:15px;height:15px;stroke:var(--muted);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;pointer-events:none;" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
          <input type="search" id="hh-search" placeholder="Search household head, barangay..." autocomplete="off" style="width:100%;padding:0.5rem 0.65rem 0.5rem 2rem;border:1px solid var(--line);border-radius:8px;font-size:0.85rem;font-family:inherit;outline:none;">
        </div>
        <select id="hh-filter-muni" style="padding:0.5rem 0.65rem;border:1px solid var(--line);border-radius:8px;font-size:0.85rem;font-family:inherit;outline:none;background:var(--white);">
          <option value="0">All Municipalities</option>
        </select>
      </div>
      <!-- KPI row -->
      <div id="hh-kpi-row" style="display:flex;gap:1rem;padding:0.85rem 1.25rem;border-bottom:1px solid var(--line);flex-wrap:wrap;"></div>
      <div class="admin-modal-body" style="padding:0;overflow-y:auto;flex:1;">
        <div style="overflow-x:auto;">
          <table style="width:100%;border-collapse:collapse;font-size:0.84rem;">
            <thead>
              <tr>
                <?php foreach (['#','Household ID','Barangay','Members','Status','Date Created'] as $h): ?>
                  <th style="padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;"><?php echo $h; ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody id="hh-modal-tbody">
              <tr><td colspan="8" style="padding:2rem;text-align:center;color:var(--muted);">Loading…</td></tr>
            </tbody>
          </table>
        </div>
        <div id="hh-pagination" style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;padding:0.75rem 1.25rem;border-top:1px solid var(--line);font-size:0.82rem;color:var(--muted);"></div>
        <div style="padding:0.75rem 1.25rem;border-top:1px solid var(--line);display:flex;justify-content:flex-end;">
          <a href="<?php echo htmlspecialchars(app_url('pages/households/index.php')); ?>" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.5rem 1rem;background:var(--bp-blue);color:#fff;font-size:0.85rem;font-weight:600;border-radius:8px;text-decoration:none;" onmouseover="this.style.background='var(--bp-blue-deep)'" onmouseout="this.style.background='var(--bp-blue)'">View full page <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:#fff;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;"><path d="M5 12h14"/><path d="M12 5l7 7-7 7"/></svg></a>
        </div>
      </div>
    </div>
  </div>

  <script>
  (function () {
    var modal      = document.getElementById('residents-modal');
    var closeBtn   = document.getElementById('residents-modal-close');
    var tbody      = document.getElementById('rm-tbody');
    var kpiRow     = document.getElementById('rm-kpi-row');
    var pagination = document.getElementById('rm-pagination');
    var searchEl   = document.getElementById('rm-search');
    var typeEl     = document.getElementById('rm-filter-type');
    var sexEl      = document.getElementById('rm-filter-sex');

    var apiUrl = <?php echo json_encode(app_url('pages/residents/api.php')); ?>;
    var state  = { q: '', type: '', sex: '', page: 1 };
    var debounceTimer = null;

    function esc(s) {
      return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function sexLabel(v) {
      if (v == '1' || String(v).toLowerCase() === 'male')   return 'Male';
      if (v == '2' || String(v).toLowerCase() === 'female') return 'Female';
      return v || '—';
    }

    function typeBadge(v) {
      var s = String(v || '');
      if (s.toLowerCase().indexOf('non-migrant') !== -1 || s.toLowerCase().indexOf('inhabitant') !== -1)
        return '<span style="display:inline-flex;padding:0.15rem 0.55rem;border-radius:20px;font-size:0.7rem;font-weight:700;background:#e8f5e9;color:#2e7d32;">Inhabitant</span>';
      if (s.toLowerCase().indexOf('migrant') !== -1)
        return '<span style="display:inline-flex;padding:0.15rem 0.55rem;border-radius:20px;font-size:0.7rem;font-weight:700;background:#e3f2fd;color:#1a56c4;">Migrant</span>';
      return '<span style="color:var(--muted)">—</span>';
    }

    function kpiCard(label, value, color) {
      return '<div style="background:var(--white);border:1px solid var(--line);border-radius:10px;padding:0.6rem 1rem;min-width:110px;">'
        + '<p style="font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);margin:0 0 0.2rem;">' + esc(label) + '</p>'
        + '<p style="font-size:1.3rem;font-weight:800;margin:0;color:' + color + ';">' + esc(String(value)) + '</p>'
        + '</div>';
    }

    function pageBtn(label, page, active, disabled) {
      if (disabled) return '<span style="display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 0.4rem;border-radius:6px;border:1px solid var(--line);font-size:0.8rem;font-weight:600;opacity:0.4;cursor:default;">' + label + '</span>';
      if (active)   return '<span style="display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 0.4rem;border-radius:6px;background:var(--bp-blue);color:#fff;font-size:0.8rem;font-weight:600;">' + label + '</span>';
      return '<a href="#" data-page="' + page + '" style="display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 0.4rem;border-radius:6px;border:1px solid var(--line);font-size:0.8rem;font-weight:600;text-decoration:none;color:var(--text);">' + label + '</a>';
    }

    function load() {
      tbody.innerHTML = '<tr><td colspan="7" style="padding:2rem;text-align:center;color:var(--muted);">Loading…</td></tr>';
      var params = new URLSearchParams({ page: state.page });
      if (state.q)    params.set('q',    state.q);
      if (state.type) params.set('type', state.type);
      if (state.sex)  params.set('sex',  state.sex);

      fetch(apiUrl + '?' + params.toString())
        .then(function (r) { return r.json(); })
        .then(function (data) {
          // KPI row
          kpiRow.innerHTML =
            kpiCard('Total', data.total, 'var(--bp-blue)') +
            kpiCard('Male', data.male, '#1a56c4') +
            kpiCard('Female', data.female, '#c0392b') +
            kpiCard('Inhabitants', data.inhabitants, '#2e7d32') +
            kpiCard('Migrants', data.migrants, '#1a56c4');

          // Table rows
          if (!data.rows || data.rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" style="padding:2rem;text-align:center;color:var(--muted);">No records found.</td></tr>';
            pagination.innerHTML = '';
            return;
          }

          var html = '';
          data.rows.forEach(function (r, i) {
            var sexVal = String(r.sex || '');
            var sexColor = (sexVal === '1' || sexVal.toLowerCase() === 'male') ? '#1a56c4' : ((sexVal === '2' || sexVal.toLowerCase() === 'female') ? '#c0392b' : 'inherit');
            html += '<tr>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);color:var(--muted);">' + (data.offset + i + 1) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:600;">' + esc(r.name) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:600;color:' + sexColor + ';">' + esc(sexLabel(r.sex)) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);">' + esc(r.age || '—') + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);">' + typeBadge(r.q36_type_of_resident) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);">' + esc(r.barangay || '—') + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);">' + esc(r.city_municipality || '—') + '</td>'
              + '</tr>';
          });
          tbody.innerHTML = html;

          // Pagination
          var cur  = data.page;
          var total = data.total_pages;
          var pgHtml = '<span>Showing ' + (data.offset + 1) + '–' + Math.min(data.offset + data.rows.length, data.total) + ' of ' + data.total + '</span>';
          pagination.innerHTML = pgHtml;
        })
        .catch(function () {
          tbody.innerHTML = '<tr><td colspan="7" style="padding:2rem;text-align:center;color:var(--muted);">Failed to load data.</td></tr>';
        });
    }

    function openModal() {
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      state = { q: '', type: '', sex: '', page: 1 };
      if (searchEl) searchEl.value = '';
      if (typeEl)   typeEl.value   = '';
      if (sexEl)    sexEl.value    = '';
      load();
    }

    function closeModal() {
      modal.hidden = true;
      document.body.style.overflow = '';
    }

    document.querySelectorAll('.js-open-residents-modal').forEach(function (btn) {
      btn.addEventListener('click', openModal);
    });
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (modal)    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal && !modal.hidden) closeModal(); });

    if (searchEl) searchEl.addEventListener('input', function () {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(function () { state.q = searchEl.value.trim(); state.page = 1; load(); }, 350);
    });
    if (typeEl) typeEl.addEventListener('change', function () { state.type = typeEl.value; state.page = 1; load(); });
    if (sexEl)  sexEl.addEventListener('change',  function () { state.sex  = sexEl.value;  state.page = 1; load(); });

    if (pagination) pagination.addEventListener('click', function (e) {
      var a = e.target.closest('[data-page]');
      if (!a) return;
      e.preventDefault();
      state.page = parseInt(a.getAttribute('data-page'), 10);
      load();
    });
  })();
  </script>

  <script>
  // ── Municipality Modal ──────────────────────────────────────────
  (function () {
    var modal   = document.getElementById('muni-modal');
    var closeBtn = document.getElementById('muni-modal-close');
    var tbody   = document.getElementById('muni-modal-tbody');
    var apiUrl  = <?php echo json_encode(app_url('pages/city-municipality/api.php')); ?>;

    function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    function load() {
      fetch(apiUrl)
        .then(function(r){ return r.json(); })
        .then(function(data) {
          if (!data.rows || data.rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="padding:2rem;text-align:center;color:var(--muted);">No data found.</td></tr>';
            return;
          }
          var html = '';
          data.rows.forEach(function(r, i) {
            html += '<tr>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);color:var(--muted);">' + (i+1) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:600;">' + esc(r.name) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:700;color:var(--bp-blue);">' + esc(r.barangays) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:700;color:#b8860b;">' + esc(r.households) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:700;color:var(--bp-blue-deep);">' + esc(r.residents) + '</td>'
              + '</tr>';
          });
          tbody.innerHTML = html;
        })
        .catch(function(){ tbody.innerHTML = '<tr><td colspan="5" style="padding:2rem;text-align:center;color:var(--muted);">Failed to load.</td></tr>'; });
    }

    function open() { modal.hidden = false; document.body.style.overflow = 'hidden'; load(); }
    function close() { modal.hidden = true; document.body.style.overflow = ''; }

    document.querySelectorAll('.js-open-muni-modal').forEach(function(b){ b.addEventListener('click', open); });
    if (closeBtn) closeBtn.addEventListener('click', close);
    if (modal) modal.addEventListener('click', function(e){ if (e.target === modal) close(); });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && modal && !modal.hidden) close(); });
  })();

  // ── Barangay Modal ──────────────────────────────────────────────
  (function () {
    var modal      = document.getElementById('brgy-modal');
    var closeBtn   = document.getElementById('brgy-modal-close');
    var tbody      = document.getElementById('brgy-modal-tbody');
    var pagination = document.getElementById('brgy-pagination');
    var searchEl   = document.getElementById('brgy-search');
    var muniSel    = document.getElementById('brgy-filter-muni');
    var apiUrl     = <?php echo json_encode(app_url('pages/barangay/api.php')); ?>;
    var state      = { q: '', muni: 0, page: 1 };
    var debounce   = null;

    function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

    function load() {
      var params = new URLSearchParams({ page: state.page });
      if (state.q) params.set('q', state.q);
      if (state.muni) params.set('muni', state.muni);
      fetch(apiUrl + '?' + params)
        .then(function(r){ return r.json(); })
        .then(function(data) {
          // Populate muni select once
          if (muniSel && muniSel.options.length === 1 && data.municipalities) {
            data.municipalities.forEach(function(m) {
              var opt = document.createElement('option');
              opt.value = m.city_municipality_id;
              opt.textContent = m.name;
              muniSel.appendChild(opt);
            });
          }
          if (!data.rows || data.rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="padding:2rem;text-align:center;color:var(--muted);">No barangays found.</td></tr>';
            if (pagination) pagination.innerHTML = '';
            return;
          }
          var html = '';
          data.rows.forEach(function(r, i) {
            html += '<tr>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);color:var(--muted);">' + (data.offset + i + 1) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:600;">' + esc(r.barangay) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);">' + esc(r.municipality) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:700;color:#b8860b;">' + esc(r.households) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:700;color:var(--bp-blue-deep);">' + esc(r.residents) + '</td>'
              + '</tr>';
          });
          tbody.innerHTML = html;
          if (pagination) pagination.innerHTML = '<span>Showing ' + (data.offset+1) + '–' + Math.min(data.offset + data.rows.length, data.total) + ' of ' + data.total + '</span>';
        })
        .catch(function(){ tbody.innerHTML = '<tr><td colspan="5" style="padding:2rem;text-align:center;color:var(--muted);">Failed to load.</td></tr>'; });
    }

    function open() { modal.hidden = false; document.body.style.overflow = 'hidden'; state = {q:'',muni:0,page:1}; if(searchEl) searchEl.value=''; if(muniSel) muniSel.value=0; load(); }
    function close() { modal.hidden = true; document.body.style.overflow = ''; }

    document.querySelectorAll('.js-open-brgy-modal').forEach(function(b){ b.addEventListener('click', open); });
    if (closeBtn) closeBtn.addEventListener('click', close);
    if (modal) modal.addEventListener('click', function(e){ if (e.target === modal) close(); });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && modal && !modal.hidden) close(); });
    if (searchEl) searchEl.addEventListener('input', function(){ clearTimeout(debounce); debounce = setTimeout(function(){ state.q = searchEl.value.trim(); state.page = 1; load(); }, 350); });
    if (muniSel) muniSel.addEventListener('change', function(){ state.muni = parseInt(muniSel.value)||0; state.page = 1; load(); });
  })();

  // ── Household Modal ─────────────────────────────────────────────
  (function () {
    var modal      = document.getElementById('hh-modal');
    var closeBtn   = document.getElementById('hh-modal-close');
    var tbody      = document.getElementById('hh-modal-tbody');
    var kpiRow     = document.getElementById('hh-kpi-row');
    var pagination = document.getElementById('hh-pagination');
    var searchEl   = document.getElementById('hh-search');
    var muniSel    = document.getElementById('hh-filter-muni');
    var apiUrl     = <?php echo json_encode(app_url('pages/households/api.php')); ?>;
    var state      = { q: '', muni: 0, page: 1 };
    var debounce   = null;

    function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
    function kpiCard(label, value, color) {
      return '<div style="background:var(--white);border:1px solid var(--line);border-radius:10px;padding:0.6rem 1rem;min-width:110px;">'
        + '<p style="font-size:0.68rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);margin:0 0 0.2rem;">' + esc(label) + '</p>'
        + '<p style="font-size:1.3rem;font-weight:800;margin:0;color:' + color + ';">' + esc(String(value)) + '</p>'
        + '</div>';
    }

    function resultBadge(r) {
      var s = String(r||'').toLowerCase();
      var label = s === 'refused' ? 'Pending' : (r || '—');
      if (s === 'complete')   return '<span style="display:inline-flex;padding:0.15rem 0.55rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#e8f5e9;color:#2e7d32;">' + esc(r) + '</span>';
      if (s === 'incomplete') return '<span style="display:inline-flex;padding:0.15rem 0.55rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#fff8e1;color:#b8860b;">' + esc(r) + '</span>';
      if (s === 'refused')    return '<span style="display:inline-flex;padding:0.15rem 0.55rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:var(--line);color:var(--muted);">Pending</span>';
      return r ? esc(r) : '<span style="color:var(--muted)">—</span>';
    }

    function load() {
      var params = new URLSearchParams({ page: state.page });
      if (state.q) params.set('q', state.q);
      if (state.muni) params.set('muni', state.muni);
      fetch(apiUrl + '?' + params)
        .then(function(r){ return r.json(); })
        .then(function(data) {
          if (muniSel && muniSel.options.length === 1 && data.municipalities) {
            data.municipalities.forEach(function(m) {
              var opt = document.createElement('option');
              opt.value = m.city_municipality_id;
              opt.textContent = m.name;
              muniSel.appendChild(opt);
            });
          }
          if (kpiRow) kpiRow.innerHTML =
            kpiCard('Total Households', data.total_households, 'var(--bp-blue)') +
            kpiCard('Total Members', data.total_members, 'var(--bp-blue-deep)');

          if (!data.rows || data.rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" style="padding:2rem;text-align:center;color:var(--muted);">No households found.</td></tr>';
            if (pagination) pagination.innerHTML = '';
            return;
          }
          var html = '';
          data.rows.forEach(function(r, i) {
            html += '<tr>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);color:var(--muted);">' + (data.offset + i + 1) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:700;color:var(--bp-blue);">HH-' + esc(r.household_number) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);">' + esc(r.barangay||'—') + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);font-weight:700;color:var(--bp-blue);">' + esc(r.total_members) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);">' + resultBadge(r.result) + '</td>'
              + '<td style="padding:0.6rem 1rem;border-bottom:1px solid var(--line);color:var(--muted);">' + (r.date_encoded ? esc(r.date_encoded.replace(/-/g, '/')) : '—') + '</td>'
              + '</tr>';
          });
          tbody.innerHTML = html;
          if (pagination) pagination.innerHTML = '<span>Showing ' + (data.offset+1) + '–' + Math.min(data.offset + data.rows.length, data.total) + ' of ' + data.total + '</span>';
        })
        .catch(function(){ tbody.innerHTML = '<tr><td colspan="8" style="padding:2rem;text-align:center;color:var(--muted);">Failed to load.</td></tr>'; });
    }

    function open() { modal.hidden = false; document.body.style.overflow = 'hidden'; state = {q:'',muni:0,page:1}; if(searchEl) searchEl.value=''; if(muniSel) muniSel.value=0; load(); }
    function close() { modal.hidden = true; document.body.style.overflow = ''; }

    document.querySelectorAll('.js-open-hh-modal').forEach(function(b){ b.addEventListener('click', open); });
    if (closeBtn) closeBtn.addEventListener('click', close);
    if (modal) modal.addEventListener('click', function(e){ if (e.target === modal) close(); });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape' && modal && !modal.hidden) close(); });
    if (searchEl) searchEl.addEventListener('input', function(){ clearTimeout(debounce); debounce = setTimeout(function(){ state.q = searchEl.value.trim(); state.page = 1; load(); }, 350); });
    if (muniSel) muniSel.addEventListener('change', function(){ state.muni = parseInt(muniSel.value)||0; state.page = 1; load(); });
  })();
  </script>
</body>
</html>
