<?php
declare(strict_types=1);
require_once __DIR__ . '/../../login.php';
$user = require_login();
header('Content-Type: application/json');
try {
    $pdo = db();
    $rows = $pdo->query(
        "SELECT cm.city_municipality_id, cm.name,
                COUNT(DISTINCT b.barangay_id) AS barangays,
                COUNT(DISTINCT h.id) AS households,
                (SELECT COUNT(*) FROM register_members rm
                 INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                 INNER JOIN barangay b2 ON b2.barangay_id = ss.barangay_id
                 WHERE b2.city_municipality_id = cm.city_municipality_id) AS residents
         FROM city_municipality cm
         LEFT JOIN barangay b ON b.city_municipality_id = cm.city_municipality_id
         LEFT JOIN households h ON h.barangay_id = b.barangay_id
         GROUP BY cm.city_municipality_id, cm.name
         ORDER BY cm.name ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $total = count($rows);
    echo json_encode(['total' => $total, 'rows' => $rows], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
