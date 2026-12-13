<?php

$role = (string) ($user['role'] ?? '');
$barangayId = (int) ($user['barangay_id'] ?? 0);
$showFullscreenBtn = true;
$dashboardMainId = 'rpt-fullscreen-root';
$dashboardIncludeMap = false;

$barangayLogoUploadUrl = app_url('pages/barangay/logo_upload.php');
$barangayLogoJs = app_url('assets/js/barangay-logo-upload.js?v=' . filemtime(__DIR__ . '/../../assets/js/barangay-logo-upload.js'));
$barangayMunicipality = '';
$barangayMunicipalityId = 0;
$barangayLogo = '';
$barangayLogoCsrf = '';

$css = app_url('assets/css/dashboard-barangay.css?v=' . filemtime(__DIR__ . '/../../assets/css/dashboard-barangay.css'));

$page_title = 'Admin Dashboard';
$role_label = role_label('admin');
$barangay = (string) ($user['barangay'] ?? 'Unassigned barangay');
$pageHeading = 'Dashboard';
$pageSubheading = $barangay;

if ($barangayId > 0) {
    try {
        $stmt = db()->prepare(
            'SELECT b.barangay, cm.name AS municipality, cm.city_municipality_id
             FROM barangay b
             INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
             WHERE b.barangay_id = :barangay_id
             LIMIT 1'
        );
        $stmt->execute([':barangay_id' => $barangayId]);
        $barangayRow = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($barangayRow)) {
            $barangay = (string) ($barangayRow['barangay'] ?? $barangay);
            $barangayMunicipality = (string) ($barangayRow['municipality'] ?? '');
            $barangayMunicipalityId = (int) ($barangayRow['city_municipality_id'] ?? 0);
            $pageSubheading = $barangay;
        }
    } catch (Throwable $e) {
        // Keep the dashboard available with the account's assigned barangay label.
    }
}

$logoFallback = rbim_qat_municipality_logo_url(
    $barangayMunicipalityId,
    $barangayMunicipality,
    rbim_qat_municipality_logo_fallback_url()
);
$barangayLogo = rbim_barangay_logo_url($barangay, $barangayMunicipality, $logoFallback, $barangayId);
$barangayLogoCsrf = rbim_barangay_logo_csrf_token();