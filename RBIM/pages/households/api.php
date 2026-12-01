<?php
declare(strict_types=1);
require_once __DIR__ . '/../../login.php';
$user = require_login();
header('Content-Type: application/json');

$perPage     = 50;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$searchQuery = trim((string) ($_GET['q'] ?? ''));
$filterMuni  = max(0, (int) ($_GET['muni'] ?? 0));
$offset      = ($currentPage - 1) * $perPage;

try {
    $pdo = db();

    $totalHouseholds = (int) $pdo->query('SELECT COUNT(*) FROM survey_session')->fetchColumn();
    $totalMembers    = (int) $pdo->query('SELECT COUNT(*) FROM register_members')->fetchColumn();

    $where  = ['1 = 1'];
    $params = [];
    if ($searchQuery !== '') {
        $where[] = '(ss.barangay LIKE :s1 OR ss.city_municipality LIKE :s2 OR ss.household_head LIKE :s3)';
        $params[':s1'] = '%' . $searchQuery . '%';
        $params[':s2'] = '%' . $searchQuery . '%';
        $params[':s3'] = '%' . $searchQuery . '%';
    }
    if ($filterMuni > 0) {
        $where[] = 'b.city_municipality_id = :muni_id';
        $params[':muni_id'] = $filterMuni;
    }
    $whereClause = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM survey_session ss LEFT JOIN barangay b ON b.barangay_id = ss.barangay_id WHERE $whereClause");
    $countStmt->execute($params);
    $totalCount = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalCount / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $offset = ($currentPage - 1) * $perPage;

    $sql = "SELECT ss.session_id, ss.household_number, ss.barangay, ss.city_municipality,
                   ss.household_head, ss.address, ss.result, ss.date_encoded,
                   COALESCE(rm.member_count, 0) AS total_members
            FROM survey_session ss
            LEFT JOIN barangay b ON b.barangay_id = ss.barangay_id
            LEFT JOIN (SELECT session_id, COUNT(*) AS member_count FROM register_members GROUP BY session_id) rm ON rm.session_id = ss.session_id
            WHERE $whereClause
            ORDER BY ss.city_municipality ASC, ss.barangay ASC, ss.session_id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $municipalities = $pdo->query('SELECT city_municipality_id, name FROM city_municipality ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'total'          => $totalCount,
        'total_pages'    => $totalPages,
        'page'           => $currentPage,
        'offset'         => $offset,
        'total_households' => $totalHouseholds,
        'total_members'  => $totalMembers,
        'municipalities' => $municipalities,
        'rows'           => $rows,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
