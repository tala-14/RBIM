<?php

declare(strict_types=1);

require_once __DIR__ . '/../../login.php';
require_once __DIR__ . '/../../includes/municipality_logo_upload.php';

$user = require_role('super_admin', 'muni_admin');
$role = (string) ($user['role'] ?? '');
$isMuniAdmin = $role === 'muni_admin';
$userMuniId = (int) ($user['city_municipality_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_POST['action'] ?? '') !== 'upload_logo') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Invalid request.']);
    exit;
}

$municipalities = [];
try {
    $pdo = db();
    $municipalities = $pdo->query(
        'SELECT city_municipality_id, name FROM city_municipality ORDER BY name ASC'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $municipalities = [];
}

$uploadMuniId = $isMuniAdmin ? $userMuniId : (int) ($_POST['city_municipality_id'] ?? 0);
$csrfToken = (string) ($_POST['csrf_token'] ?? '');

rbim_municipality_logo_upload_respond($csrfToken, $uploadMuniId, $municipalities, true);