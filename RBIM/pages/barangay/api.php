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

    $totalBarangays = (int) $pdo->query('SELECT COUNT(*) FROM barangay')->fetchColumn();

    $where  = ['1 = 1'];
    $params = [];
    if ($searchQuery !== '') {
        $where[] = '(b.barangay LIKE :s1 OR cm.name LIKE :s2)';
        $params[':s1'] = '%' . $searchQuery . '%';
        $params[':s2'] = '%' . $searchQuery . '%';
    }
    if ($filterMuni > 0) {
        $where[] = 'cm.city_municipality_id = :muni_id';
        $params[':muni_id'] = $filterMuni;
    }
    $whereClause = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM barangay b INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id WHERE $whereClause");
    $countStmt->execute($params);
    $totalCount = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($totalCount / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $offset = ($currentPage - 1) * $perPage;

    $sql = "SELECT b.barangay_id, b.barangay, cm.name AS municipality,
                   COUNT(DISTINCT ss.session_id) AS households,
                   COUNT(DISTINCT rm.member_id) AS residents
            FROM barangay b
            INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
            LEFT JOIN survey_session ss ON ss.barangay_id = b.barangay_id
            LEFT JOIN register_members rm ON rm.session_id = ss.session_id
            WHERE $whereClause
            GROUP BY b.barangay_id, b.barangay, cm.name
            ORDER BY cm.name ASC, b.barangay ASC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $municipalities = $pdo->query('SELECT city_municipality_id, name FROM city_municipality ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'total'         => $totalCount,
        'total_all'     => $totalBarangays,
        'total_pages'   => $totalPages,
        'page'          => $currentPage,
        'offset'        => $offset,
        'municipalities' => $municipalities,
        'rows'          => $rows,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
