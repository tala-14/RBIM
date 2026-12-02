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

$page_title = 'Household Registry';
$role_label = role_label($role);
$user_name = user_display_name($user);
$user_initials = user_initials($user);
$logo = app_url('assets/img/system-logo.jpg');
$css = app_url('assets/css/dashboard.css');
$formCss = app_url('assets/css/admin-forms.css');
$logout = app_url('logout.php');
$activeNav = 'household_registry';
$pageHeading = 'Household Registry';
$pageSubheading = $isBarangayAdmin
    ? (string) ($user['barangay'] ?? 'Manage and view household records with family members')
    : 'Manage and view household records with family members';

$filterMuniId = $isSuperAdmin ? max(0, (int) ($_GET['muni'] ?? 0)) : ($isMuniAdmin ? $muniId : 0);
$filterBrgyId = ($isSuperAdmin || $isMuniAdmin) ? max(0, (int) ($_GET['brgy'] ?? 0)) : 0;
$filterStatus = (string) ($_GET['status'] ?? 'all');
if (!in_array($filterStatus, ['all', 'completed', 'pending'], true)) {
    $legacyActivity = (string) ($_GET['activity'] ?? '');
    if ($legacyActivity === 'active') {
        $filterStatus = 'completed';
    } elseif ($legacyActivity === 'inactive') {
        $filterStatus = 'pending';
    } else {
        $filterStatus = 'all';
    }
}

$municipalities = [];
$barangays = [];
$households = [];
$totalHouseholds = 0;
$totalMembers = 0;
$completedHouseholds = 0;
$pendingHouseholds = 0;

/**
 * Registry status column: households.status (Pending | Completed), else survey result.
 */
function reg_household_registry_status(?string $householdStatus, ?string $surveyResult): string
{
    $status = trim((string) $householdStatus);
    if ($status === 'Completed' || $status === 'Pending') {
        return $status;
    }
    $result = trim((string) $surveyResult);
    if (strcasecmp($result, 'Complete') === 0) {
        return 'Completed';
    }

    return 'Pending';
}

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
                ss.session_id,
                ss.household_number,
                ss.household_code,
                ss.barangay,
                ss.barangay_id,
                ss.date_encoded,
                ss.visit_date,
                ss.result,
                COALESCE(rm.member_count, 0) AS total_members,
                (
                    SELECT h.status
                    FROM households h
                    WHERE h.barangay_id = ss.barangay_id
                      AND DATE(h.created_at) = COALESCE(ss.date_encoded, ss.visit_date)
                    ORDER BY h.created_at ASC
                    LIMIT 1
                ) AS household_status,
                (
                    SELECT h.created_at
                    FROM households h
                    WHERE h.barangay_id = ss.barangay_id
                      AND DATE(h.created_at) = COALESCE(ss.date_encoded, ss.visit_date)
                    ORDER BY h.created_at ASC
                    LIMIT 1
                ) AS household_created_at
            FROM survey_session ss
            INNER JOIN barangay b ON b.barangay_id = ss.barangay_id
            INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
            LEFT JOIN (
                SELECT session_id, COUNT(*) AS member_count
                FROM register_members
                GROUP BY session_id
            ) rm ON rm.session_id = ss.session_id
            WHERE {$scope['sql']}
            ORDER BY ss.household_number DESC, ss.session_id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($scope['params']);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $statusLabel = reg_household_registry_status(
            $row['household_status'] ?? null,
            $row['result'] ?? null
        );
        $row['registry_status'] = $statusLabel;
        $members = (int) ($row['total_members'] ?? 0);

        $totalHouseholds++;
        $totalMembers += $members;
        if ($statusLabel === 'Completed') {
            $completedHouseholds++;
        } else {
            $pendingHouseholds++;
        }

        if ($filterStatus === 'completed' && $statusLabel !== 'Completed') {
            continue;
        }
        if ($filterStatus === 'pending' && $statusLabel !== 'Pending') {
            continue;
        }

        $createdRaw = $row['household_created_at'] ?? null;
        if ($createdRaw === null || $createdRaw === '') {
            $row['household_created_at'] = $row['date_encoded'] ?? $row['visit_date'] ?? null;
        }
        $row['household_id'] = registry_household_id_for_display($row);
        $row['date_created'] = registry_format_date_numeric(registry_session_creation_date($row));

        $households[] = $row;
    }
} catch (Throwable $e) {
    $households = [];
}

$addHouseholdUrl = app_url('pages/household_list.php');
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
  <link rel="stylesheet" href="<?php echo htmlspecialchars($formCss); ?>">
  <style>
    .reg-status--completed {
      color: #0f5c2e;
      background: #e8f8ef;
    }
    .reg-status--pending {
      color: #92400e;
      background: #fef3c7;
    }
  </style>
</head>
<body>
  <div class="overlay" id="sidebar-overlay" hidden></div>

  <div class="app">
    <?php require __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main">
      <?php require __DIR__ . '/../../includes/topbar.php'; ?>

      <main class="content">
        <div class="hh-page reg-page">
          <section class="stats-grid kpi-compact kpi-compact-4 reg-kpi" aria-label="Household totals">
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
            </article>
            <article class="stat-card kpi-navy">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Household Members</p>
                  <p class="stat-value"><?php echo number_format($totalMembers); ?></p>
                </div>
                <div class="stat-icon navy" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
            </article>
            <article class="stat-card kpi-blue">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Completed Households</p>
                  <p class="stat-value"><?php echo number_format($completedHouseholds); ?></p>
                </div>
                <div class="stat-icon blue" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/></svg>
                </div>
              </div>
            </article>
            <article class="stat-card kpi-red">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Pending Households</p>
                  <p class="stat-value"><?php echo number_format($pendingHouseholds); ?></p>
                </div>
                <div class="stat-icon red" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M4.93 4.93l14.14 14.14"/></svg>
                </div>
              </div>
            </article>
          </section>

          <section class="hh-panel">
            <div class="hh-panel-head reg-panel-head">
              <div class="mgmt-toolbar reg-toolbar">
                <div class="mgmt-search">
                  <span class="mgmt-search-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                  </span>
                  <input type="search" id="reg-hh-search" class="mgmt-search-input" placeholder="<?php echo $isBarangayAdmin ? 'Search household ID, status…' : 'Search household ID, barangay, status…'; ?>" autocomplete="off">
                </div>
                <?php if ($isSuperAdmin || $isMuniAdmin): ?>
                <form method="get" class="reg-filters" action="household_registry.php">
                  <select name="status" class="mgmt-select" onchange="this.form.submit()">
                    <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>All statuses</option>
                    <option value="completed" <?php echo $filterStatus === 'completed' ? 'selected' : ''; ?>>Completed only</option>
                    <option value="pending" <?php echo $filterStatus === 'pending' ? 'selected' : ''; ?>>Pending only</option>
                  </select>
                  <?php if ($isSuperAdmin): ?>
                  <select name="muni" id="filter-muni" class="mgmt-select" onchange="this.form.submit()">
                    <option value="0">All municipalities</option>
                    <?php foreach ($municipalities as $mun): ?>
                      <option value="<?php echo (int) $mun['city_municipality_id']; ?>" <?php echo $filterMuniId === (int) $mun['city_municipality_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars((string) $mun['name']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php endif; ?>
                  <select name="brgy" id="filter-brgy" class="mgmt-select" onchange="this.form.submit()">
                    <option value="0">All barangays</option>
                    <?php foreach ($barangays as $brgy): ?>
                      <option value="<?php echo (int) $brgy['barangay_id']; ?>" <?php echo $filterBrgyId === (int) $brgy['barangay_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars((string) $brgy['barangay']); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </form>
                <?php elseif ($isBarangayAdmin): ?>
                <form method="get" class="reg-filters" action="household_registry.php">
                  <select name="status" class="mgmt-select" onchange="this.form.submit()">
                    <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>All statuses</option>
                    <option value="completed" <?php echo $filterStatus === 'completed' ? 'selected' : ''; ?>>Completed only</option>
                    <option value="pending" <?php echo $filterStatus === 'pending' ? 'selected' : ''; ?>>Pending only</option>
                  </select>
                </form>
                <?php endif; ?>
                <?php if ($isBarangayAdmin): ?>
                <a class="hh-add-btn" href="<?php echo htmlspecialchars($addHouseholdUrl); ?>">
                  <svg viewBox="0 0 24 24"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                  Add Household
                </a>
                <?php endif; ?>
              </div>
              <p class="reg-results" id="reg-hh-results" aria-live="polite">
                Showing <strong><?php echo number_format(count($households)); ?></strong> household<?php echo count($households) === 1 ? '' : 's'; ?>
              </p>
            </div>

            <div class="hh-table-wrap reg-table-wrap">
              <table class="hh-table reg-table" id="reg-household-table">
                <thead>
                  <tr>
                    <th>Household ID</th>
                    <?php if (!$isBarangayAdmin): ?>
                    <th>Barangay</th>
                    <?php endif; ?>
                    <th>Members</th>
                    <th>Status</th>
                    <th>Date Created</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($households)): ?>
                    <tr class="reg-empty-row">
                      <td colspan="<?php echo $isBarangayAdmin ? 4 : 5; ?>" class="hh-empty">No household records found for this scope.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($households as $hh): ?>
                      <?php
                        $hhId = (string) ($hh['household_id'] ?? '—');
                        $statusLabel = (string) ($hh['registry_status'] ?? 'Pending');
                        $statusClass = $statusLabel === 'Completed' ? 'completed' : 'pending';
                        $searchParts = [$hhId, $statusLabel, (string) ($hh['date_created'] ?? '')];
                        if (!$isBarangayAdmin) {
                            $searchParts[] = (string) ($hh['barangay'] ?? '');
                        }
                        $searchBlob = strtolower(implode(' ', $searchParts));
                      ?>
                      <tr class="reg-hh-row" data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>">
                        <td class="reg-household-id"><?php echo htmlspecialchars($hhId); ?></td>
                        <?php if (!$isBarangayAdmin): ?>
                        <td><?php echo htmlspecialchars((string) ($hh['barangay'] ?? '—')); ?></td>
                        <?php endif; ?>
                        <td class="reg-num"><?php echo number_format((int) ($hh['total_members'] ?? 0)); ?></td>
                        <td>
                          <span class="reg-status reg-status--<?php echo htmlspecialchars($statusClass); ?>"><?php echo htmlspecialchars($statusLabel); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars((string) ($hh['date_created'] ?? '—')); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>

  <?php require __DIR__ . '/../../includes/scripts.php'; ?>
  <script>
    (function () {
      var input = document.getElementById('reg-hh-search');
      var rows = document.querySelectorAll('.reg-hh-row');
      var results = document.getElementById('reg-hh-results');
      if (!input) return;

      function update() {
        var q = input.value.trim().toLowerCase();
        var visible = 0;
        rows.forEach(function (row) {
          var blob = row.getAttribute('data-search') || '';
          var show = !q || blob.indexOf(q) !== -1;
          row.hidden = !show;
          if (show) visible += 1;
        });
        if (results) {
          results.innerHTML = 'Showing <strong>' + visible.toLocaleString() + '</strong> household' + (visible === 1 ? '' : 's')
            + (q ? ' matching your search' : '');
        }
      }

      input.addEventListener('input', update);
    })();
  </script>
</body>
</html>