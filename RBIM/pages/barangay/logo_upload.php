<?php

declare(strict_types=1);

require_once __DIR__ . '/../../login.php';
require_once __DIR__ . '/../../includes/barangay_logo_upload.php';

$user = require_role('super_admin', 'muni_admin', 'admin');
$role = (string) ($user['role'] ?? '');
$isMuniAdmin = $role === 'muni_admin';
$isBarangayAdmin = $role === 'admin';
$userMuniId = (int) ($user['city_municipality_id'] ?? 0);
$userBarangayId = (int) ($user['barangay_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_POST['action'] ?? '') !== 'upload_logo') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Invalid request.']);
    exit;
}

$uploadBarangayId = (int) ($_POST['barangay_id'] ?? 0);
$csrfToken = (string) ($_POST['csrf_token'] ?? '');

$barangays = [];
try {
    $pdo = db();
    if ($isBarangayAdmin) {
        if ($userBarangayId > 0) {
            $stmt = $pdo->prepare(
                'SELECT barangay_id, city_municipality_id FROM barangay WHERE barangay_id = :bid LIMIT 1'
            );
            $stmt->execute([':bid' => $userBarangayId]);
            $barangays = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } elseif ($isMuniAdmin) {
        if ($userMuniId > 0) {
            $stmt = $pdo->prepare(
                'SELECT barangay_id, city_municipality_id FROM barangay WHERE city_municipality_id = :mid'
            );
            $stmt->execute([':mid' => $userMuniId]);
            $barangays = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } else {
        $barangays = $pdo->query(
            'SELECT barangay_id, city_municipality_id FROM barangay ORDER BY barangay ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $barangays = [];
}

rbim_barangay_logo_upload_respond($csrfToken, $uploadBarangayId, $barangays, true);