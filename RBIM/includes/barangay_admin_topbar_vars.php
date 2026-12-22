<?php
declare(strict_types=1);

/**
 * Barangay admin: same topbar logo (circular badge) on every module.
 * Expects $user in scope. Sets $showTopbarBrgyLogo, $topbarBrgyLogoUrl, $topbarBrgyLogoAlt.
 */
if (!isset($user) || !is_array($user) || (string) ($user['role'] ?? '') !== 'admin') {
    return;
}

require_once __DIR__ . '/brand_assets.php';

$barangayId = (int) ($user['barangay_id'] ?? 0);
$barangayName = trim((string) ($user['barangay'] ?? ''));
$municipalityName = trim((string) ($user['municipality'] ?? ''));
$municipalityId = (int) ($user['city_municipality_id'] ?? 0);

$logoFallback = rbim_qat_municipality_logo_url(
    $municipalityId,
    $municipalityName,
    rbim_qat_municipality_logo_fallback_url()
);

$showTopbarBrgyLogo = true;
$topbarBrgyLogoUrl = rbim_barangay_logo_url($barangayName, $municipalityName, $logoFallback, $barangayId);
$topbarBrgyLogoAlt = $barangayName !== ''
    ? 'Barangay ' . $barangayName . ' official logo'
    : 'Barangay official logo';