<?php
declare(strict_types=1);

require_once __DIR__ . '/../../login.php';

$user = require_login();
$role = (string) ($user['role'] ?? '');
if (!in_array($role, ['super_admin', 'muni_admin', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

header('Content-Type: application/json');

$perPage     = 50;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$searchQuery = trim((string) ($_GET['q'] ?? ''));
$filterMuni  = max(0, (int) ($_GET['muni'] ?? 0));
$filterSex   = trim((string) ($_GET['sex'] ?? ''));
$filterType  = trim((string) ($_GET['type'] ?? ''));
$offset      = ($currentPage - 1) * $perPage;

try {
    $pdo = db();

    // Grand totals (unfiltered)
    $grandTotal  = (int) $pdo->query('SELECT COUNT(*) FROM register_members')->fetchColumn();
    $totalMale   = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE sex IN ('1','Male','male')")->fetchColumn();
    $totalFemale = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE sex IN ('2','Female','female')")->fetchColumn();
    $totalInhabitant = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE q36_type_of_resident LIKE 'Non-Migrant%'")->fetchColumn();
    $totalMigrant    = (int) $pdo->query("SELECT COUNT(*) FROM register_members WHERE q36_type_of_resident LIKE 'Migrant%'")->fetchColumn();

    // Build filtered query
    $where  = ['1 = 1'];
    $params = [];

    if ($searchQuery !== '') {
        $where[] = '(rm.name LIKE :s1 OR ss.barangay LIKE :s2 OR ss.city_municipality LIKE :s3)';
        $params[':s1'] = '%' . $searchQuery . '%';
        $params[':s2'] = '%' . $searchQuery . '%';
        $params[':s3'] = '%' . $searchQuery . '%';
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

    // Count filtered
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM register_members rm LEFT JOIN survey_session ss ON ss.session_id = rm.session_id WHERE $whereClause");
    $countStmt->execute($params);
    $totalCount = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalCount / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $offset = ($currentPage - 1) * $perPage;

    // Fetch rows
    $sql = "SELECT rm.member_id, rm.name, rm.sex, rm.age, rm.marital_status,
                   rm.q36_type_of_resident,
                   ss.barangay, ss.city_municipality
            FROM register_members rm
            LEFT JOIN survey_session ss ON ss.session_id = rm.session_id
            WHERE $whereClause
            ORDER BY ss.city_municipality ASC, ss.barangay ASC, rm.name ASC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Yearly stats
    $yearlyStmt = $pdo->query(
        "SELECT YEAR(ss.visit_date) as yr,
                SUM(CASE WHEN rm.q36_type_of_resident LIKE 'Non-Migrant%' THEN 1 ELSE 0 END) as inhabitants,
                SUM(CASE WHEN rm.q36_type_of_resident LIKE 'Migrant%' THEN 1 ELSE 0 END) as migrants
         FROM register_members rm
         LEFT JOIN survey_session ss ON ss.session_id = rm.session_id
         WHERE ss.visit_date IS NOT NULL
         GROUP BY yr
         ORDER BY yr ASC"
    );
    $yearlyStats = $yearlyStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'total'        => $totalCount,
        'total_pages'  => $totalPages,
        'page'         => $currentPage,
        'offset'       => $offset,
        'male'         => $totalMale,
        'female'       => $totalFemale,
        'inhabitants'  => $totalInhabitant,
        'migrants'     => $totalMigrant,
        'yearly'       => $yearlyStats,
        'rows'         => $rows,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
