<?php
declare(strict_types=1);

require_once __DIR__ . '/../../login.php';
require_once __DIR__ . '/../../includes/registry_helpers.php';

$user = require_role('super_admin', 'muni_admin', 'admin');
$role = (string) ($user['role'] ?? '');
$isSuperAdmin = $role === 'super_admin';
$isMuniAdmin = $role === 'muni_admin';
$isBarangayAdmin = $role === 'admin';
$barangayId = (int) ($user['barangay_id'] ?? 0);
$muniId = (int) ($user['city_municipality_id'] ?? 0);

$page_title = 'Total Residents';
$role_label = role_label($role);
$user_name = user_display_name($user);
$user_initials = user_initials($user);
$css = app_url('assets/css/dashboard.css?v=' . filemtime(__DIR__ . '/../../assets/css/dashboard.css'));
$formCss = app_url('assets/css/admin-forms.css');
$residentsCss = app_url('assets/css/total-residents.css?v=' . filemtime(__DIR__ . '/../../assets/css/total-residents.css'));
$overviewKpiCss = app_url('assets/css/rbim-overview-kpi.css?v=' . filemtime(__DIR__ . '/../../assets/css/rbim-overview-kpi.css'));
$cmCss = app_url('assets/css/city-municipality.css?v=' . filemtime(__DIR__ . '/../../assets/css/city-municipality.css'));
$logout = app_url('logout.php');
$activeNav = 'total_residents';
$pageHeading = 'Total Residents';
$pageSubheading = 'A clear overview of registered residents and residency classifications.';
$topbarHeadingIcon = true;
$topbarHeadingIconVariant = 'residents';

$filterMuniId = $isSuperAdmin ? max(0, (int) ($_GET['muni'] ?? 0)) : ($isMuniAdmin ? $muniId : 0);
$filterBrgyId = ($isSuperAdmin || $isMuniAdmin) ? max(0, (int) ($_GET['brgy'] ?? 0)) : 0;

$municipalities = [];
$barangays = [];
$residents = [];
$countTotal = 0;
$countInhabitant = 0;
$countMigrant = 0;

try {
    $pdo = db();

    if ($isSuperAdmin) {
        $municipalities = $pdo->query(
            'SELECT city_municipality_id, name FROM city_municipality ORDER BY name ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($isSuperAdmin || $isMuniAdmin) {
        $brgySql = 'SELECT barangay_id, barangay, city_municipality_id FROM barangay';
        $brgyParams = [];
        if ($isMuniAdmin && $muniId > 0) {
            $brgySql .= ' WHERE city_municipality_id = :mid';
            $brgyParams[':mid'] = $muniId;
            $filterMuniId = $muniId;
        } elseif ($filterMuniId > 0) {
            $brgySql .= ' WHERE city_municipality_id = :mid';
            $brgyParams[':mid'] = $filterMuniId;
        }
        $brgySql .= ' ORDER BY barangay ASC';
        $brgyStmt = $pdo->prepare($brgySql);
        $brgyStmt->execute($brgyParams);
        $barangays = $brgyStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $scope = registry_scope_sql($role, $barangayId, $muniId, $filterMuniId, $filterBrgyId, 'ss');
    $sql = "SELECT
                rm.member_id,
                rm.name,
                rm.q36_type_of_resident,
                ss.session_id,
                ss.household_code,
                ss.date_encoded,
                ss.visit_date,
                (
                    SELECT h.created_at
                    FROM households h
                    WHERE h.barangay_id = ss.barangay_id
                      AND DATE(h.created_at) = COALESCE(ss.date_encoded, ss.visit_date)
                    ORDER BY h.created_at ASC
                    LIMIT 1
                ) AS household_created_at,
                b.barangay
            FROM register_members rm
            INNER JOIN survey_session ss ON ss.session_id = rm.session_id
            INNER JOIN barangay b ON b.barangay_id = ss.barangay_id
            INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
            WHERE {$scope['sql']}
            ORDER BY rm.member_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($scope['params']);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $category = registry_resident_category($row['q36_type_of_resident'] ?? null);
        $countTotal++;
        if ($category === 'inhabitant') {
            $countInhabitant++;
        } elseif ($category === 'migrant') {
            $countMigrant++;
        }

        $row['resident_category'] = $category;
        $row['status_label'] = registry_resident_status_label($row['q36_type_of_resident'] ?? null);
        $row['household_id'] = registry_household_id_for_display($row);
        $row['date_created'] = registry_format_date_numeric(registry_session_creation_date($row));

        $residents[] = $row;
    }
} catch (Throwable $e) {
    $residents = [];
}

$residentListCount = count($residents);

$filterAction = 'total_residents.php';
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
  <?php
    $brgyDashCss = app_url('assets/css/dashboard-barangay.css?v=' . filemtime(__DIR__ . '/../../assets/css/dashboard-barangay.css'));
  ?>
  <link rel="stylesheet" href="<?php echo htmlspecialchars($css); ?>">
  <?php if ($isBarangayAdmin): ?>
  <link rel="stylesheet" href="<?php echo htmlspecialchars($brgyDashCss); ?>">
  <?php else: ?>
  <link rel="stylesheet" href="<?php echo htmlspecialchars($overviewKpiCss); ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?php echo htmlspecialchars($formCss); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars($cmCss); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars($residentsCss); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/admin-sidebar.css?v=' . filemtime(__DIR__ . '/../../assets/css/admin-sidebar.css'))); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/rbim-admin-scroll.css?v=' . filemtime(__DIR__ . '/../../assets/css/rbim-admin-scroll.css'))); ?>">
</head>
<body class="<?php echo $isBarangayAdmin ? 'rbim-barangay-dashboard' : ''; ?>">
  <div class="overlay" id="sidebar-overlay" hidden></div>

  <div class="app">
    <?php require __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main">
      <?php require __DIR__ . '/../../includes/topbar.php'; ?>

      <main class="content">
        <div class="hh-page reg-page residents-page">
          <?php if ($isBarangayAdmin): ?>
          <div class="rbim-brgy-kpi-band">
            <section class="stats-grid kpi-3 stats-grid--brgy-dash stats-grid--brgy-trend" aria-label="Resident totals">
              <article class="stat-card kpi-gold">
                <div class="stat-top">
                  <div class="stat-icon gold" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                  </div>
                  <div class="rbim-kpi-metric">
                    <p class="stat-label">Total Residents</p>
                    <p class="stat-value"><?php echo number_format($countTotal); ?></p>
                  </div>
                </div>
                <p class="stat-foot"><span class="stat-foot-text">Residents linked to households</span></p>
              </article>
              <article class="stat-card kpi-navy">
                <div class="stat-top">
                  <div class="stat-icon navy" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="6" r="2.5"/><path d="M12 11.5a4.5 4.5 0 0 0-4.5 4.5V19h9v-3a4.5 4.5 0 0 0-4.5-4.5z"/><path d="M8.5 19.5v2.5"/><path d="M15.5 19.5v2.5"/></svg>
                  </div>
                  <div class="rbim-kpi-metric">
                    <p class="stat-label">Inhabitants</p>
                    <p class="stat-value"><?php echo number_format($countInhabitant); ?></p>
                  </div>
                </div>
                <p class="stat-foot"><span class="stat-foot-text">Residents with inhabitant status</span></p>
              </article>
              <article class="stat-card kpi-red">
                <div class="stat-top">
                  <div class="stat-icon red" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="9" cy="7" r="2.5"/><path d="M4 21v-2a4 4 0 0 1 4-4h2"/><path d="M14 9h5l-1.5 3H15v9"/><path d="M18 6v3"/></svg>
                  </div>
                  <div class="rbim-kpi-metric">
                    <p class="stat-label">Migrants</p>
                    <p class="stat-value"><?php echo number_format($countMigrant); ?></p>
                  </div>
                </div>
                <p class="stat-foot"><span class="stat-foot-text">Residents with migrant status</span></p>
              </article>
            </section>
          </div>
          <?php else: ?>
          <div class="rbim-overview-band">
            <section class="stats-grid kpi-compact kpi-compact-3 rbim-overview-kpi" aria-label="Resident totals">
              <article class="stat-card rbim-kpi-card--gold">
                <div class="stat-top">
                  <div class="rbim-overview-metric">
                    <p class="stat-label">Total Residents</p>
                    <p class="stat-value"><?php echo number_format($countTotal); ?></p>
                  </div>
                  <div class="stat-icon gold" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                  </div>
                </div>
              </article>
              <article class="stat-card rbim-kpi-card--navy">
                <div class="stat-top">
                  <div class="rbim-overview-metric">
                    <p class="stat-label">Inhabitants</p>
                    <p class="stat-value"><?php echo number_format($countInhabitant); ?></p>
                  </div>
                  <div class="stat-icon blue" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                  </div>
                </div>
              </article>
              <article class="stat-card rbim-kpi-card--red">
                <div class="stat-top">
                  <div class="rbim-overview-metric">
                    <p class="stat-label">Migrants</p>
                    <p class="stat-value"><?php echo number_format($countMigrant); ?></p>
                  </div>
                  <div class="stat-icon red" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                  </div>
                </div>
              </article>
            </section>
          </div>
          <?php endif; ?>

          <section class="residents-records-block" aria-labelledby="residents-records-title">
          <div class="residents-records-toolbar">
            <div class="residents-records-heading">
              <h2 id="residents-records-title">Resident Records</h2>
              <p class="residents-directory-count" id="reg-res-results" aria-live="polite">
                Showing <strong><?php echo number_format($residentListCount); ?></strong>
                <?php echo $residentListCount === 1 ? 'record' : 'records'; ?>
              </p>
            </div>
            <form method="get" class="residents-filter-form residents-header-filters" action="<?php echo htmlspecialchars($filterAction); ?>">
              <?php if ($isSuperAdmin): ?>
              <label class="residents-filter-field">
                <span>Municipality</span>
                <select name="muni" id="reg-res-muni" class="mgmt-select" onchange="this.form.submit()">
                  <option value="0">All municipalities</option>
                  <?php foreach ($municipalities as $mun): ?>
                    <option value="<?php echo (int) $mun['city_municipality_id']; ?>" <?php echo $filterMuniId === (int) $mun['city_municipality_id'] ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars((string) $mun['name']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <?php endif; ?>
              <?php if ($isSuperAdmin || $isMuniAdmin): ?>
              <label class="residents-filter-field">
                <span>Barangay</span>
                <select name="brgy" id="reg-res-brgy" class="mgmt-select" onchange="this.form.submit()">
                  <option value="0">All barangays</option>
                  <?php foreach ($barangays as $brgy): ?>
                    <option value="<?php echo (int) $brgy['barangay_id']; ?>" <?php echo $filterBrgyId === (int) $brgy['barangay_id'] ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars((string) $brgy['barangay']); ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <?php endif; ?>
              <div class="residents-search-field">
                <label class="reg-search-label" for="reg-res-search">Search residents</label>
                <div class="mgmt-search residents-search">
                  <span class="mgmt-search-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                  </span>
                  <input type="search" id="reg-res-search" class="mgmt-search-input" placeholder="Search name, household ID, barangay, or status..." autocomplete="off" aria-label="Search resident records">
                </div>
              </div>
            </form>
          </div>

          <section class="hh-panel residents-panel" aria-label="Resident directory table">
            <div class="hh-table-wrap reg-table-wrap residents-table-wrap">
              <table class="hh-table reg-table" id="reg-residents-table">
                <thead>
                  <tr>
                    <th>Household ID</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Barangay</th>
                    <th>Date Created</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($residents)): ?>
                    <tr class="reg-empty-row">
                      <td colspan="5" class="hh-empty residents-table-empty">
                        <div class="residents-empty-state">
                          <div class="residents-empty-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" focusable="false"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/><path d="M8 11h6M11 8v6"/></svg>
                          </div>
                          <p class="residents-empty-title">No residents match the current filters</p>
                          <p class="residents-empty-hint">Adjust municipality, barangay, or search to see records.</p>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <tr class="reg-search-empty-row" hidden>
                      <td colspan="5" class="hh-empty residents-table-empty residents-table-empty--search">
                        <div class="residents-empty-state residents-empty-state--compact">
                          <p class="residents-empty-title">No residents match your search</p>
                          <p class="residents-empty-hint">Clear the search box or try another name or household ID.</p>
                        </div>
                      </td>
                    </tr>
                    <?php foreach ($residents as $res): ?>
                      <?php
                        $hhId = (string) ($res['household_id'] ?? '—');
                        $cat = (string) ($res['resident_category'] ?? 'unclassified');
                        $statusLabel = (string) ($res['status_label'] ?? 'Unclassified');
                        $searchBlob = strtolower(implode(' ', [
                            $hhId,
                            (string) ($res['name'] ?? ''),
                            $statusLabel,
                            (string) ($res['barangay'] ?? ''),
                            (string) ($res['date_created'] ?? ''),
                        ]));
                      ?>
                      <tr class="reg-res-row" data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>">
                        <td class="reg-household-id"><?php echo htmlspecialchars($hhId); ?></td>
                        <td><?php echo htmlspecialchars((string) ($res['name'] ?? '—')); ?></td>
                        <td>
                          <span class="reg-badge reg-badge--<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($statusLabel); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars((string) ($res['barangay'] ?? '—')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($res['date_created'] ?? '—')); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </section>
          </section>
        </div>
      </main>
    </div>
  </div>

  <?php require __DIR__ . '/../../includes/scripts.php'; ?>
  <script>
    (function () {
      var input = document.getElementById('reg-res-search');
      var rows = document.querySelectorAll('.reg-res-row');
      var searchEmptyRow = document.querySelector('.reg-search-empty-row');
      var results = document.getElementById('reg-res-results');
      if (!input) return;

      function updateResults() {
        var q = input.value.trim().toLowerCase();
        var visible = 0;
        rows.forEach(function (row) {
          var blob = row.getAttribute('data-search') || '';
          var show = !q || blob.indexOf(q) !== -1;
          row.hidden = !show;
          if (show) visible += 1;
        });
        if (searchEmptyRow) {
          searchEmptyRow.hidden = !q || visible > 0;
        }
        if (results) {
          var searchNote = q ? ' <span class="residents-directory-count-note">· matching search</span>' : '';
          results.innerHTML = '<strong>' + visible.toLocaleString() + '</strong> '
            + (visible === 1 ? 'record' : 'records') + searchNote;
        }
      }

      input.addEventListener('input', updateResults);
    })();
  </script>
</body>
</html>
