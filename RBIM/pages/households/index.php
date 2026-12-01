<?php
declare(strict_types=1);

require_once __DIR__ . '/../../login.php';

$user = require_role('super_admin');
$page_title = 'Household Registry';
$role_label = role_label('super_admin');
$user_name = user_display_name($user);
$user_initials = user_initials($user);
$logo = app_url('assets/img/system-logo.jpg');
$css = app_url('assets/css/dashboard.css');
$formCss = app_url('assets/css/admin-forms.css');
$logout = app_url('logout.php');
$activeNav = 'household_registry';
$pageHeading = 'Household Registry';
$pageSubheading = 'Province of Siquijor';

$perPage     = 50;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$searchQuery = trim((string) ($_GET['q'] ?? ''));
$filterMuniId = max(0, (int) ($_GET['muni'] ?? 0));
$offset      = ($currentPage - 1) * $perPage;

$municipalities   = [];
$households       = [];
$totalCount       = 0;
$totalPages       = 1;
$totalHouseholds  = 0;
$totalMembers     = 0;
$totalMunis       = 0;
$totalBarangays   = 0;

function hh_page_url(int $page, string $q, int $muni): string
{
    $p = ['page' => $page];
    if ($q !== '')   $p['q']    = $q;
    if ($muni > 0)   $p['muni'] = $muni;
    return 'index.php?' . http_build_query($p);
}

try {
    $pdo = db();

    $municipalities = $pdo->query(
        'SELECT city_municipality_id, name FROM city_municipality ORDER BY name ASC'
    )->fetchAll();

    // Grand KPI totals (unfiltered)
    $totalHouseholds = (int) $pdo->query('SELECT COUNT(*) FROM survey_session')->fetchColumn();
    $totalMembers    = (int) $pdo->query('SELECT COUNT(*) FROM register_members')->fetchColumn();
    $totalMunis      = (int) $pdo->query('SELECT COUNT(*) FROM city_municipality')->fetchColumn();
    $totalBarangays  = (int) $pdo->query('SELECT COUNT(*) FROM barangay')->fetchColumn();

    // Yearly stats
    $yearlyStats = $pdo->query(
        "SELECT YEAR(ss.visit_date) AS yr,
                COUNT(*) AS total_households,
                SUM(CASE WHEN LOWER(ss.result) = 'complete' THEN 1 ELSE 0 END) AS complete,
                SUM(CASE WHEN LOWER(ss.result) = 'incomplete' THEN 1 ELSE 0 END) AS incomplete
         FROM survey_session ss
         WHERE ss.visit_date IS NOT NULL
         GROUP BY yr ORDER BY yr ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Build filtered query
    $where  = ['1 = 1'];
    $params = [];

    if ($searchQuery !== '') {
        $where[] = '(ss.barangay LIKE :s1 OR ss.city_municipality LIKE :s2 OR ss.household_head LIKE :s3 OR ss.address LIKE :s4 OR ss.respondent_name LIKE :s5)';
        $params[':s1'] = '%' . $searchQuery . '%';
        $params[':s2'] = '%' . $searchQuery . '%';
        $params[':s3'] = '%' . $searchQuery . '%';
        $params[':s4'] = '%' . $searchQuery . '%';
        $params[':s5'] = '%' . $searchQuery . '%';
    }

    if ($filterMuniId > 0) {
        $where[] = 'b.city_municipality_id = :muni_id';
        $params[':muni_id'] = $filterMuniId;
    }

    $whereClause = implode(' AND ', $where);

    // Count
    $countSql = "SELECT COUNT(*) FROM survey_session ss
                 LEFT JOIN barangay b ON b.barangay_id = ss.barangay_id
                 WHERE $whereClause";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalCount  = (int) $countStmt->fetchColumn();
    $totalPages  = max(1, (int) ceil($totalCount / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $offset      = ($currentPage - 1) * $perPage;

    // Fetch page
    $sql = "SELECT
                ss.session_id,
                ss.household_number,
                ss.barangay,
                ss.city_municipality,
                ss.address,
                ss.household_head,
                ss.respondent_name,
                ss.visit_date,
                ss.result,
                ss.date_encoded,
                COALESCE(rm.member_count, 0) AS total_members
            FROM survey_session ss
            LEFT JOIN barangay b ON b.barangay_id = ss.barangay_id
            LEFT JOIN (
                SELECT session_id, COUNT(*) AS member_count
                FROM register_members
                GROUP BY session_id
            ) rm ON rm.session_id = ss.session_id
            WHERE $whereClause
            ORDER BY ss.city_municipality ASC, ss.barangay ASC, ss.session_id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $households = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    $households = [];
    $yearlyStats = [];
    error_log('Household registry error: ' . $e->getMessage());
}

$thStyle = 'padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap;';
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
  <link rel="stylesheet" href="<?php echo htmlspecialchars($css); ?>?v=<?php echo filemtime(__DIR__ . '/../../assets/css/dashboard.css'); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars($formCss); ?>?v=<?php echo filemtime(__DIR__ . '/../../assets/css/admin-forms.css'); ?>">
  <style>
    .hhr-kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 1rem;
      margin-bottom: 1.5rem;
    }
    .hhr-kpi-card {
      background: var(--white);
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 1rem 1.25rem;
    }
    .hhr-kpi-label {
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--muted);
      margin: 0 0 0.3rem;
    }
    .hhr-kpi-value {
      font-size: 1.75rem;
      font-weight: 800;
      margin: 0;
      line-height: 1.1;
      color: var(--bp-blue);
    }
    .hhr-kpi-card--red   .hhr-kpi-value { color: #c0392b; }
    .hhr-kpi-card--gold  .hhr-kpi-value { color: #b8860b; }
    .hhr-kpi-card--navy  .hhr-kpi-value { color: var(--bp-blue-deep); }

    .hhr-toolbar {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      flex-wrap: wrap;
      margin-bottom: 1.25rem;
    }
    .hhr-search-wrap {
      position: relative;
      flex: 1;
      min-width: 220px;
    }
    .hhr-search-wrap svg {
      position: absolute;
      left: 0.75rem;
      top: 50%;
      transform: translateY(-50%);
      width: 16px; height: 16px;
      stroke: var(--muted);
      fill: none;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
      pointer-events: none;
    }
    .hhr-search, .hhr-select {
      padding: 0.55rem 0.75rem;
      border: 1px solid var(--line);
      border-radius: 8px;
      font-size: 0.875rem;
      font-family: inherit;
      background: var(--white);
      color: var(--text);
      outline: none;
      transition: border-color 0.15s, box-shadow 0.15s;
    }
    .hhr-search { width: 100%; padding-left: 2.25rem; }
    .hhr-search:focus, .hhr-select:focus {
      border-color: var(--bp-blue-soft);
      box-shadow: 0 0 0 3px var(--bp-blue-pale);
    }
    .hhr-clear { font-size: 0.8rem; color: var(--muted); text-decoration: none; white-space: nowrap; }
    .hhr-clear:hover { color: var(--bp-blue); }

    .hhr-panel {
      background: var(--white);
      border: 1px solid var(--line);
      border-radius: 12px;
      overflow: hidden;
    }
    .hhr-panel-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding: 0.85rem 1.25rem;
      border-bottom: 1px solid var(--line);
      background: var(--surface);
    }
    .hhr-panel-title { font-size: 0.9rem; font-weight: 700; color: var(--text); margin: 0; }
    .hhr-count-badge {
      font-size: 0.75rem;
      font-weight: 700;
      background: var(--bp-blue-pale);
      color: var(--bp-blue);
      padding: 0.2rem 0.65rem;
      border-radius: 20px;
    }
    .hhr-table-wrap { overflow-x: auto; }
    .hhr-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.85rem;
    }
    .hhr-table thead th {
      padding: 0.6rem 1rem;
      text-align: left;
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--muted);
      background: var(--surface);
      border-bottom: 1px solid var(--line);
      white-space: nowrap;
    }
    .hhr-table tbody td {
      padding: 0.65rem 1rem;
      border-bottom: 1px solid var(--line);
      color: var(--text);
      vertical-align: middle;
    }
    .hhr-table tbody tr:last-child td { border-bottom: none; }
    .hhr-table tbody tr:hover td { background: var(--surface); }
    .hhr-hhnum { font-weight: 700; color: var(--bp-blue); }
    .hhr-muted { color: var(--muted); }
    .hhr-name  { font-weight: 600; }
    .hhr-status-complete   { display:inline-flex;padding:0.15rem 0.55rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#e8f5e9;color:#2e7d32; }
    .hhr-status-incomplete { display:inline-flex;padding:0.15rem 0.55rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#fff8e1;color:#b8860b; }
    .hhr-status-other      { display:inline-flex;padding:0.15rem 0.55rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:var(--line);color:var(--muted); }
    .hhr-empty { text-align: center; padding: 3rem 1rem; color: var(--muted); font-size: 0.9rem; }

    .hhr-pagination {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      flex-wrap: wrap;
      padding: 0.85rem 1.25rem;
      border-top: 1px solid var(--line);
      font-size: 0.82rem;
      color: var(--muted);
    }
    .hhr-pages { display: flex; gap: 0.3rem; flex-wrap: wrap; }
    .hhr-page-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 32px;
      height: 32px;
      padding: 0 0.5rem;
      border-radius: 6px;
      font-size: 0.82rem;
      font-weight: 600;
      text-decoration: none;
      color: var(--text);
      border: 1px solid var(--line);
      background: var(--white);
      transition: background 0.15s, color 0.15s;
    }
    .hhr-page-btn:hover { background: var(--bp-blue-pale); color: var(--bp-blue); }
    .hhr-page-btn.is-active { background: var(--bp-blue); color: #fff; border-color: var(--bp-blue); }
    .hhr-page-btn[aria-disabled="true"] { opacity: 0.4; pointer-events: none; }
  </style>
</head>
<body>
  <div class="overlay" id="sidebar-overlay" hidden></div>

  <div class="app">
    <?php require __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main">
      <?php require __DIR__ . '/../../includes/topbar.php'; ?>

      <main class="content">
        <section class="mgmt-page">

          <!-- KPI Cards -->
          <div class="hhr-kpi-grid">
            <div class="hhr-kpi-card">
              <p class="hhr-kpi-label">Total Households</p>
              <p class="hhr-kpi-value"><?php echo number_format($totalHouseholds); ?></p>
            </div>
            <div class="hhr-kpi-card hhr-kpi-card--navy">
              <p class="hhr-kpi-label">Total Members</p>
              <p class="hhr-kpi-value"><?php echo number_format($totalMembers); ?></p>
            </div>
            <div class="hhr-kpi-card hhr-kpi-card--gold">
              <p class="hhr-kpi-label">Municipalities</p>
              <p class="hhr-kpi-value"><?php echo number_format($totalMunis); ?></p>
            </div>
            <div class="hhr-kpi-card hhr-kpi-card--red">
              <p class="hhr-kpi-label">Barangays</p>
              <p class="hhr-kpi-value"><?php echo number_format($totalBarangays); ?></p>
            </div>
          </div>

          <!-- Yearly Statistics Chart -->
          <?php if (!empty($yearlyStats)): ?>
          <div style="background:var(--white);border:1px solid var(--line);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;">
            <p style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--muted);margin:0 0 0.85rem;">Yearly Statistics</p>
            <div style="display:flex;gap:0.65rem;align-items:flex-end;flex-wrap:wrap;min-height:80px;">
              <?php
                $maxYr = 0;
                foreach ($yearlyStats as $y) {
                    if ((int)$y['total_households'] > $maxYr) $maxYr = (int)$y['total_households'];
                }
                if ($maxYr === 0) $maxYr = 1;
              ?>
              <?php foreach ($yearlyStats as $y): ?>
                <?php
                  $tot  = (int) $y['total_households'];
                  $comp = (int) $y['complete'];
                  $inc  = (int) $y['incomplete'];
                  $barH = (int) round(($tot / $maxYr) * 80);
                  $compH = $tot > 0 ? (int) round(($comp / $tot) * $barH) : 0;
                  $incH  = $tot > 0 ? (int) round(($inc  / $tot) * $barH) : 0;
                  $otherH = max(0, $barH - $compH - $incH);
                ?>
                <div style="display:flex;flex-direction:column;align-items:center;gap:0.3rem;min-width:48px;">
                  <span style="font-size:0.72rem;font-weight:700;color:var(--text);"><?php echo $tot; ?></span>
                  <div style="display:flex;flex-direction:column;align-items:center;gap:1px;justify-content:flex-end;" title="<?php echo htmlspecialchars($y['yr'] . ': ' . $tot . ' households'); ?>">
                    <?php if ($otherH > 0): ?>
                      <div style="width:28px;height:<?php echo max(2,$otherH); ?>px;background:var(--line);border-radius:3px 3px 0 0;"></div>
                    <?php endif; ?>
                    <?php if ($incH > 0): ?>
                      <div style="width:28px;height:<?php echo max(2,$incH); ?>px;background:#f59e0b;<?php echo $otherH === 0 ? 'border-radius:3px 3px 0 0;' : ''; ?>"></div>
                    <?php endif; ?>
                    <?php if ($compH > 0): ?>
                      <div style="width:28px;height:<?php echo max(2,$compH); ?>px;background:#2e7d32;<?php echo $otherH === 0 && $incH === 0 ? 'border-radius:3px 3px 0 0;' : ''; ?>"></div>
                    <?php endif; ?>
                  </div>
                  <span style="font-size:0.68rem;color:var(--muted);white-space:nowrap;"><?php echo htmlspecialchars((string)$y['yr']); ?></span>
                </div>
              <?php endforeach; ?>
            </div>
            <div style="display:flex;gap:1.25rem;margin-top:0.75rem;flex-wrap:wrap;">
              <span style="display:inline-flex;align-items:center;gap:0.35rem;font-size:0.75rem;color:var(--muted);">
                <span style="width:10px;height:10px;border-radius:2px;background:#2e7d32;display:inline-block;"></span> Complete
              </span>
              <span style="display:inline-flex;align-items:center;gap:0.35rem;font-size:0.75rem;color:var(--muted);">
                <span style="width:10px;height:10px;border-radius:2px;background:#f59e0b;display:inline-block;"></span> Incomplete
              </span>
              <span style="display:inline-flex;align-items:center;gap:0.35rem;font-size:0.75rem;color:var(--muted);">
                <span style="width:10px;height:10px;border-radius:2px;background:var(--line);display:inline-block;"></span> Other
              </span>
            </div>
          </div>
          <?php endif; ?>

          <!-- Toolbar -->
          <form method="get" class="hhr-toolbar" action="index.php">
            <div class="hhr-search-wrap">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
              <input
                type="search"
                name="q"
                class="hhr-search"
                placeholder="Search barangay, municipality..."
                value="<?php echo htmlspecialchars($searchQuery); ?>"
                autocomplete="off"
              >
            </div>
            <button type="submit" class="btn btn-primary" style="white-space:nowrap;">Search</button>
            <select name="muni" class="hhr-select" onchange="this.form.submit()">
              <option value="0">All Municipalities</option>
              <?php foreach ($municipalities as $mun): ?>
                <option value="<?php echo (int) $mun['city_municipality_id']; ?>" <?php echo $filterMuniId === (int) $mun['city_municipality_id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars((string) $mun['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if ($searchQuery !== '' || $filterMuniId > 0): ?>
              <a href="index.php" class="hhr-clear">Clear filters</a>
            <?php endif; ?>
          </form>

          <!-- Table -->
          <div class="hhr-panel">
            <div class="hhr-panel-head">
              <p class="hhr-panel-title">Households</p>
              <span class="hhr-count-badge"><?php echo number_format($totalCount); ?> record<?php echo $totalCount !== 1 ? 's' : ''; ?></span>
            </div>

            <?php if (empty($households)): ?>
              <p class="hhr-empty">No households found<?php echo $searchQuery !== '' || $filterMuniId > 0 ? ' matching your filters' : ''; ?>.</p>
            <?php else: ?>
              <div class="hhr-table-wrap">
                <table class="hhr-table">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>HOUSEHOLD ID</th>
                      <th>BARANGAY</th>
                      <th>MEMBERS</th>
                      <th>STATUS</th>
                      <th>DATE CREATED</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($households as $i => $hh): ?>
                      <?php
                        $resultRaw = trim((string) ($hh['result'] ?? ''));
                        $resultDisplay = strcasecmp($resultRaw, 'Refused') === 0 ? 'Pending' : $resultRaw;
                        $resultClass = strcasecmp($resultRaw, 'Complete') === 0
                          ? 'hhr-status-complete'
                          : (strcasecmp($resultRaw, 'Incomplete') === 0
                              ? 'hhr-status-incomplete'
                              : 'hhr-status-other');
                        $hhNum = 'HH-' . (int) ($hh['household_number'] ?? 0);
                      ?>
                      <tr>
                        <td class="hhr-muted"><?php echo $offset + $i + 1; ?></td>
                        <td class="hhr-hhnum"><?php echo htmlspecialchars($hhNum); ?></td>
                        <td><?php echo $hh['barangay'] !== '' && $hh['barangay'] !== null ? htmlspecialchars((string)$hh['barangay']) : '<span class="hhr-muted">—</span>'; ?></td>
                        <td style="font-weight:700;color:var(--bp-blue);"><?php echo number_format((int)$hh['total_members']); ?></td>
                        <td><?php if ($resultRaw !== ''): ?><span class="<?php echo $resultClass; ?>"><?php echo htmlspecialchars($resultDisplay); ?></span><?php else: ?><span class="hhr-muted">—</span><?php endif; ?></td>
                        <td class="hhr-muted"><?php
                          $dc = trim((string)($hh['date_encoded'] ?? ''));
                          echo $dc !== '' && $dc !== '0000-00-00' ? htmlspecialchars(date('Y/m/d', strtotime($dc))) : '—';
                        ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <!-- Pagination -->
              <?php if ($totalPages > 1): ?>
                <div class="hhr-pagination">
                  <span>Showing <?php echo number_format($offset + 1); ?>–<?php echo number_format(min($offset + $perPage, $totalCount)); ?> of <?php echo number_format($totalCount); ?></span>
                  <div class="hhr-pages">
                    <a class="hhr-page-btn" href="<?php echo htmlspecialchars(hh_page_url($currentPage - 1, $searchQuery, $filterMuniId)); ?>" <?php echo $currentPage <= 1 ? 'aria-disabled="true"' : ''; ?>>&#8592;</a>
                    <?php
                      $start = max(1, $currentPage - 2);
                      $end   = min($totalPages, $currentPage + 2);
                      if ($start > 1) echo '<span class="hhr-page-btn" style="pointer-events:none;border:none;background:none;">…</span>';
                      for ($p = $start; $p <= $end; $p++):
                    ?>
                      <a class="hhr-page-btn <?php echo $p === $currentPage ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars(hh_page_url($p, $searchQuery, $filterMuniId)); ?>"><?php echo $p; ?></a>
                    <?php endfor;
                      if ($end < $totalPages) echo '<span class="hhr-page-btn" style="pointer-events:none;border:none;background:none;">…</span>';
                    ?>
                    <a class="hhr-page-btn" href="<?php echo htmlspecialchars(hh_page_url($currentPage + 1, $searchQuery, $filterMuniId)); ?>" <?php echo $currentPage >= $totalPages ? 'aria-disabled="true"' : ''; ?>>&#8594;</a>
                  </div>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>

        </section>
      </main>
    </div>
  </div>

  <?php require __DIR__ . '/../../includes/scripts.php'; ?>
</body>
</html>
