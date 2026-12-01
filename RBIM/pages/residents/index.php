<?php
declare(strict_types=1);

require_once __DIR__ . '/../../login.php';

$user = require_role('super_admin');
$page_title = 'Total Residents';
$role_label = role_label('super_admin');
$user_name = user_display_name($user);
$user_initials = user_initials($user);
$logo = app_url('assets/img/system-logo.jpg');
$css = app_url('assets/css/dashboard.css');
$formCss = app_url('assets/css/admin-forms.css');
$logout = app_url('logout.php');
$activeNav = 'total_residents';
$pageHeading = 'Total Residents';
$pageSubheading = 'Province of Siquijor';

$perPage      = 50;
$currentPage  = max(1, (int) ($_GET['page'] ?? 1));
$searchQuery  = trim((string) ($_GET['q'] ?? ''));
$filterMuni   = max(0, (int) ($_GET['muni'] ?? 0));
$filterSex    = trim((string) ($_GET['sex'] ?? ''));
$filterType   = trim((string) ($_GET['type'] ?? ''));
$offset       = ($currentPage - 1) * $perPage;

$municipalities  = [];
$residents       = [];
$yearlyStats     = [];
$totalCount      = 0;
$totalPages      = 1;
$grandTotal      = 0;
$totalMale       = 0;
$totalFemale     = 0;
$totalInhabitant = 0;
$totalMigrant    = 0;
$totalSenior     = 0;

function tr_sex_label($val): string
{
    $v = (string) $val;
    if ($v === '1' || strtolower($v) === 'male')   return 'Male';
    if ($v === '2' || strtolower($v) === 'female') return 'Female';
    return $v !== '' ? $v : '—';
}

function tr_display(?string $v): string
{
    $v = trim((string) $v);
    return $v !== '' ? htmlspecialchars($v) : '<span class="tr-none">—</span>';
}

function tr_page_url(int $page, string $q, int $muni, string $sex, string $type = ''): string
{
    $p = ['page' => $page];
    if ($q !== '')    $p['q']    = $q;
    if ($muni > 0)    $p['muni'] = $muni;
    if ($sex !== '')  $p['sex']  = $sex;
    if ($type !== '') $p['type'] = $type;
    return 'index.php?' . http_build_query($p);
}

try {
    $pdo = db();

    $municipalities = $pdo->query(
        'SELECT city_municipality_id, name FROM city_municipality ORDER BY name ASC'
    )->fetchAll();

    // Grand totals (unfiltered KPI)
    $grandTotal      = (int) $pdo->query('SELECT COUNT(*) FROM register_members')->fetchColumn();
    $totalMale       = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE sex IN ('1','Male','male')")->fetchColumn();
    $totalFemale     = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE sex IN ('2','Female','female')")->fetchColumn();
    $totalMigrant    = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE q36_type_of_resident LIKE 'Migrant%'")->fetchColumn();
    $totalInhabitant = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE q36_type_of_resident LIKE 'Non-Migrant%'")->fetchColumn();
    $totalSenior     = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE q31_registered_senior = 'Yes'")->fetchColumn();

    // Yearly stats
    $yearlyStats = $pdo->query(
        "SELECT YEAR(ss.visit_date) AS yr,
                SUM(CASE WHEN rm.q36_type_of_resident LIKE 'Non-Migrant%' THEN 1 ELSE 0 END) AS inhabitants,
                SUM(CASE WHEN rm.q36_type_of_resident LIKE 'Migrant%' THEN 1 ELSE 0 END) AS migrants
         FROM register_members rm
         LEFT JOIN survey_session ss ON ss.session_id = rm.session_id
         WHERE ss.visit_date IS NOT NULL
         GROUP BY yr ORDER BY yr ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    // Build filtered query
    $where  = ['1 = 1'];
    $params = [];

    if ($searchQuery !== '') {
        $where[] = '(rm.name LIKE :s1 OR ss.barangay LIKE :s2 OR ss.city_municipality LIKE :s3 OR ss.household_head LIKE :s4)';
        $params[':s1'] = '%' . $searchQuery . '%';
        $params[':s2'] = '%' . $searchQuery . '%';
        $params[':s3'] = '%' . $searchQuery . '%';
        $params[':s4'] = '%' . $searchQuery . '%';
    }

    if ($filterMuni > 0) {
        $where[] = 'ss.barangay_id IN (SELECT barangay_id FROM barangay WHERE city_municipality_id = :muni_id)';
        $params[':muni_id'] = $filterMuni;
    }

    if ($filterSex === '1') {
        $where[] = "rm.sex IN ('1','Male','male')";
    } elseif ($filterSex === '2') {
        $where[] = "rm.sex IN ('2','Female','female')";
    }

    if ($filterType === 'migrant') {
        $where[] = "rm.q36_type_of_resident LIKE 'Migrant%'";
    } elseif ($filterType === 'inhabitant') {
        $where[] = "rm.q36_type_of_resident LIKE 'Non-Migrant%'";
    }

    $whereClause = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM register_members rm LEFT JOIN survey_session ss ON ss.session_id = rm.session_id WHERE $whereClause");
    $countStmt->execute($params);
    $totalCount  = (int) $countStmt->fetchColumn();
    $totalPages  = max(1, (int) ceil($totalCount / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $offset      = ($currentPage - 1) * $perPage;

    $sql = "SELECT rm.member_id, rm.name, rm.relationship, rm.sex, rm.age,
                   rm.marital_status, rm.q36_type_of_resident,
                   ss.barangay, ss.city_municipality
            FROM register_members rm
            LEFT JOIN survey_session ss ON ss.session_id = rm.session_id
            WHERE $whereClause
            ORDER BY ss.city_municipality ASC, ss.barangay ASC, rm.name ASC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $residents = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    $residents   = [];
    $yearlyStats = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($page_title); ?> &mdash; RBIM</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo htmlspecialchars($css); ?>?v=<?php echo filemtime(__DIR__ . '/../../assets/css/dashboard.css'); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars($formCss); ?>?v=<?php echo filemtime(__DIR__ . '/../../assets/css/admin-forms.css'); ?>">
  <style>
    /* KPI */
    .tr-kpi-grid { display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem;margin-bottom:1.5rem; }
    .tr-kpi-card { background:var(--white);border:1px solid var(--line);border-radius:12px;padding:1rem 1.25rem; }
    .tr-kpi-label { font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--muted);margin:0 0 0.3rem; }
    .tr-kpi-value { font-size:1.75rem;font-weight:800;margin:0;line-height:1.1;color:var(--bp-blue); }
    .tr-kpi-card--male   .tr-kpi-value { color:#1a56c4; }
    .tr-kpi-card--female .tr-kpi-value { color:#c0392b; }
    .tr-kpi-card--inh    .tr-kpi-value { color:#2e7d32; }
    .tr-kpi-card--mig    .tr-kpi-value { color:#b8860b; }

    /* Toolbar */
    .tr-toolbar { display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.25rem; }
    .tr-search-wrap { position:relative;flex:1;min-width:220px; }
    .tr-search-wrap svg { position:absolute;left:0.75rem;top:50%;transform:translateY(-50%);width:16px;height:16px;stroke:var(--muted);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;pointer-events:none; }
    .tr-search, .tr-select { padding:0.55rem 0.75rem;border:1px solid var(--line);border-radius:8px;font-size:0.875rem;font-family:inherit;background:var(--white);color:var(--text);outline:none;transition:border-color 0.15s,box-shadow 0.15s; }
    .tr-search { width:100%;padding-left:2.25rem; }
    .tr-search:focus, .tr-select:focus { border-color:var(--bp-blue-soft);box-shadow:0 0 0 3px var(--bp-blue-pale); }
    .tr-clear { font-size:0.8rem;color:var(--muted);text-decoration:none;white-space:nowrap; }
    .tr-clear:hover { color:var(--bp-blue); }

    /* Panel / Table */
    .tr-panel { background:var(--white);border:1px solid var(--line);border-radius:12px;overflow:hidden; }
    .tr-panel-head { display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:0.85rem 1.25rem;border-bottom:1px solid var(--line);background:var(--surface); }
    .tr-panel-title { font-size:0.9rem;font-weight:700;color:var(--text);margin:0; }
    .tr-count-badge { font-size:0.75rem;font-weight:700;background:var(--bp-blue-pale);color:var(--bp-blue);padding:0.2rem 0.65rem;border-radius:20px; }
    .tr-table-wrap { overflow-x:auto; }
    .tr-table { width:100%;border-collapse:collapse;font-size:0.85rem; }
    .tr-table thead th { padding:0.6rem 1rem;text-align:left;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:var(--muted);background:var(--surface);border-bottom:1px solid var(--line);white-space:nowrap; }
    .tr-table tbody td { padding:0.65rem 1rem;border-bottom:1px solid var(--line);color:var(--text);vertical-align:middle; }
    .tr-table tbody tr:last-child td { border-bottom:none; }
    .tr-table tbody tr:hover td { background:var(--surface); }
    .tr-name { font-weight:600; }
    .tr-none { color:var(--muted); }
    .tr-sex-m { color:var(--bp-blue);font-weight:600; }
    .tr-sex-f { color:#c0392b;font-weight:600; }
    .tr-empty { text-align:center;padding:3rem 1rem;color:var(--muted);font-size:0.9rem; }

    /* Pagination */
    .tr-pagination { display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;padding:0.85rem 1.25rem;border-top:1px solid var(--line);font-size:0.82rem;color:var(--muted); }
    .tr-pages { display:flex;gap:0.3rem;flex-wrap:wrap; }
    .tr-page-btn { display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 0.5rem;border-radius:6px;font-size:0.82rem;font-weight:600;text-decoration:none;color:var(--text);border:1px solid var(--line);background:var(--white);transition:background 0.15s,color 0.15s; }
    .tr-page-btn:hover { background:var(--bp-blue-pale);color:var(--bp-blue); }
    .tr-page-btn.is-active { background:var(--bp-blue);color:#fff;border-color:var(--bp-blue); }
    .tr-page-btn[aria-disabled="true"] { opacity:0.4;pointer-events:none; }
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
          <div class="tr-kpi-grid">
            <div class="tr-kpi-card">
              <p class="tr-kpi-label">Total Residents</p>
              <p class="tr-kpi-value"><?php echo number_format($grandTotal); ?></p>
            </div>
            <div class="tr-kpi-card tr-kpi-card--male">
              <p class="tr-kpi-label">Male</p>
              <p class="tr-kpi-value"><?php echo number_format($totalMale); ?></p>
            </div>
            <div class="tr-kpi-card tr-kpi-card--female">
              <p class="tr-kpi-label">Female</p>
              <p class="tr-kpi-value"><?php echo number_format($totalFemale); ?></p>
            </div>
            <div class="tr-kpi-card">
              <p class="tr-kpi-label">Senior Citizens</p>
              <p class="tr-kpi-value" style="color:#7c3aed;"><?php echo number_format($totalSenior); ?></p>
            </div>
            <div class="tr-kpi-card tr-kpi-card--inh">
              <p class="tr-kpi-label">Inhabitants</p>
              <p class="tr-kpi-value"><?php echo number_format($totalInhabitant); ?></p>
            </div>
            <div class="tr-kpi-card tr-kpi-card--mig">
              <p class="tr-kpi-label">Migrants</p>
              <p class="tr-kpi-value"><?php echo number_format($totalMigrant); ?></p>
            </div>
          </div>

          <!-- Yearly Statistics Bar Chart -->
          <?php if (!empty($yearlyStats)): ?>
          <div style="background:var(--white);border:1px solid var(--line);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;">
            <p style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:var(--muted);margin:0 0 0.85rem;">Yearly Statistics</p>
            <div style="display:flex;gap:0.65rem;align-items:flex-end;flex-wrap:wrap;min-height:80px;">
              <?php
                $maxYr = 0;
                foreach ($yearlyStats as $y) {
                    $t = (int)$y['inhabitants'] + (int)$y['migrants'];
                    if ($t > $maxYr) $maxYr = $t;
                }
                if ($maxYr === 0) $maxYr = 1;
              ?>
              <?php foreach ($yearlyStats as $y): ?>
                <?php
                  $inh  = (int) $y['inhabitants'];
                  $mig  = (int) $y['migrants'];
                  $tot  = $inh + $mig;
                  $inhH = (int) round(($inh / $maxYr) * 80);
                  $migH = (int) round(($mig / $maxYr) * 80);
                ?>
                <div style="display:flex;flex-direction:column;align-items:center;gap:0.3rem;min-width:52px;">
                  <span style="font-size:0.72rem;font-weight:700;color:var(--text);"><?php echo $tot; ?></span>
                  <div style="display:flex;gap:3px;align-items:flex-end;" title="<?php echo htmlspecialchars((string)$y['yr']); ?>: <?php echo $tot; ?> residents">
                    <?php if ($inh > 0): ?>
                      <div style="width:20px;height:<?php echo max(4,$inhH); ?>px;background:#2e7d32;border-radius:3px 3px 0 0;" title="Inhabitants: <?php echo $inh; ?>"></div>
                    <?php endif; ?>
                    <?php if ($mig > 0): ?>
                      <div style="width:20px;height:<?php echo max(4,$migH); ?>px;background:#1a56c4;border-radius:3px 3px 0 0;" title="Migrants: <?php echo $mig; ?>"></div>
                    <?php endif; ?>
                  </div>
                  <span style="font-size:0.68rem;color:var(--muted);white-space:nowrap;"><?php echo htmlspecialchars((string)$y['yr']); ?></span>
                </div>
              <?php endforeach; ?>
            </div>
            <div style="display:flex;gap:1.25rem;margin-top:0.75rem;flex-wrap:wrap;">
              <span style="display:inline-flex;align-items:center;gap:0.35rem;font-size:0.75rem;color:var(--muted);">
                <span style="width:10px;height:10px;border-radius:2px;background:#2e7d32;display:inline-block;"></span> Inhabitants
              </span>
              <span style="display:inline-flex;align-items:center;gap:0.35rem;font-size:0.75rem;color:var(--muted);">
                <span style="width:10px;height:10px;border-radius:2px;background:#1a56c4;display:inline-block;"></span> Migrants
              </span>
            </div>
          </div>
          <?php endif; ?>

          <!-- Toolbar -->
          <form method="get" class="tr-toolbar" action="index.php">
            <div class="tr-search-wrap">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
              <input type="search" name="q" class="tr-search" placeholder="Search name, barangay, municipality..." value="<?php echo htmlspecialchars($searchQuery); ?>" autocomplete="off">
            </div>
            <button type="submit" class="btn btn-primary" style="white-space:nowrap;">Search</button>
            <select name="muni" class="tr-select" onchange="this.form.submit()">
              <option value="0">All Municipalities</option>
              <?php foreach ($municipalities as $mun): ?>
                <option value="<?php echo (int)$mun['city_municipality_id']; ?>" <?php echo $filterMuni === (int)$mun['city_municipality_id'] ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars((string)$mun['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <select name="sex" class="tr-select" onchange="this.form.submit()">
              <option value="">All Sexes</option>
              <option value="1" <?php echo $filterSex === '1' ? 'selected' : ''; ?>>Male</option>
              <option value="2" <?php echo $filterSex === '2' ? 'selected' : ''; ?>>Female</option>
            </select>
            <select name="type" class="tr-select" onchange="this.form.submit()">
              <option value="">All Types</option>
              <option value="inhabitant" <?php echo $filterType === 'inhabitant' ? 'selected' : ''; ?>>Inhabitants</option>
              <option value="migrant"    <?php echo $filterType === 'migrant'    ? 'selected' : ''; ?>>Migrants</option>
            </select>
            <?php if ($searchQuery !== '' || $filterMuni > 0 || $filterSex !== '' || $filterType !== ''): ?>
              <a href="index.php" class="tr-clear">Clear filters</a>
            <?php endif; ?>
          </form>

          <!-- Table -->
          <div class="tr-panel">
            <div class="tr-panel-head">
              <p class="tr-panel-title">Residents</p>
              <span class="tr-count-badge"><?php echo number_format($totalCount); ?> record<?php echo $totalCount !== 1 ? 's' : ''; ?></span>
            </div>

            <?php if (empty($residents)): ?>
              <p class="tr-empty">No residents found<?php echo $searchQuery !== '' || $filterMuni > 0 || $filterSex !== '' || $filterType !== '' ? ' matching your filters' : ''; ?>.</p>
            <?php else: ?>
              <div class="tr-table-wrap">
                <table class="tr-table">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Full Name</th>
                      <th>Sex</th>
                      <th>Age</th>
                      <th>Type</th>
                      <th>Barangay</th>
                      <th>Municipality</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($residents as $i => $r): ?>
                      <?php
                        $sexRaw   = (string) ($r['sex'] ?? '');
                        $sexLabel = tr_sex_label($sexRaw);
                        $sexClass = ($sexRaw === '1' || strtolower($sexRaw) === 'male') ? 'tr-sex-m'
                                  : (($sexRaw === '2' || strtolower($sexRaw) === 'female') ? 'tr-sex-f' : '');
                        $typeRaw  = (string) ($r['q36_type_of_resident'] ?? '');
                      ?>
                      <tr>
                        <td class="tr-none"><?php echo $offset + $i + 1; ?></td>
                        <td class="tr-name"><?php echo tr_display($r['name']); ?></td>
                        <td><span class="<?php echo $sexClass; ?>"><?php echo htmlspecialchars($sexLabel); ?></span></td>
                        <td><?php echo $r['age'] !== '' && $r['age'] !== null ? htmlspecialchars((string)$r['age']) : '<span class="tr-none">—</span>'; ?></td>
                        <td>
                          <?php if (stripos($typeRaw, 'Non-Migrant') !== false): ?>
                            <span style="display:inline-flex;padding:0.2rem 0.6rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#e8f5e9;color:#2e7d32;">Inhabitant</span>
                          <?php elseif (stripos($typeRaw, 'Migrant') !== false): ?>
                            <span style="display:inline-flex;padding:0.2rem 0.6rem;border-radius:20px;font-size:0.72rem;font-weight:700;background:#e3f2fd;color:#1a56c4;">Migrant</span>
                          <?php else: ?>
                            <span class="tr-none">—</span>
                          <?php endif; ?>
                        </td>
                        <td><?php echo tr_display($r['barangay']); ?></td>
                        <td><?php echo tr_display($r['city_municipality']); ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <?php if ($totalPages > 1): ?>
                <div class="tr-pagination">
                  <span>Showing <?php echo number_format($offset + 1); ?>–<?php echo number_format(min($offset + $perPage, $totalCount)); ?> of <?php echo number_format($totalCount); ?></span>
                  <div class="tr-pages">
                    <a class="tr-page-btn" href="<?php echo htmlspecialchars(tr_page_url($currentPage - 1, $searchQuery, $filterMuni, $filterSex, $filterType)); ?>" <?php echo $currentPage <= 1 ? 'aria-disabled="true"' : ''; ?>>&#8592;</a>
                    <?php
                      $start = max(1, $currentPage - 2);
                      $end   = min($totalPages, $currentPage + 2);
                      if ($start > 1) echo '<span class="tr-page-btn" style="pointer-events:none;border:none;background:none;">…</span>';
                      for ($p = $start; $p <= $end; $p++):
                    ?>
                      <a class="tr-page-btn <?php echo $p === $currentPage ? 'is-active' : ''; ?>" href="<?php echo htmlspecialchars(tr_page_url($p, $searchQuery, $filterMuni, $filterSex, $filterType)); ?>"><?php echo $p; ?></a>
                    <?php endfor;
                      if ($end < $totalPages) echo '<span class="tr-page-btn" style="pointer-events:none;border:none;background:none;">…</span>';
                    ?>
                    <a class="tr-page-btn" href="<?php echo htmlspecialchars(tr_page_url($currentPage + 1, $searchQuery, $filterMuni, $filterSex, $filterType)); ?>" <?php echo $currentPage >= $totalPages ? 'aria-disabled="true"' : ''; ?>>&#8594;</a>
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
