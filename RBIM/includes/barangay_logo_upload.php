<?php

declare(strict_types=1);

require_once __DIR__ . '/brand_assets.php';
require_once __DIR__ . '/logo_image_upload.php';

function rbim_barangay_logo_csrf_token(): string
{
    if (function_exists('rbim_start_session')) {
        rbim_start_session();
    } elseif (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['brgy_logo_csrf'])) {
        $_SESSION['brgy_logo_csrf'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['brgy_logo_csrf'];
}

/**
 * @param array<int, array{barangay_id?: int, city_municipality_id?: int}> $allowedBarangays
 */
function rbim_barangay_logo_upload_respond(
    string $csrfToken,
    int $uploadBarangayId,
    array $allowedBarangays,
    bool $allowedByRole
): void {
    header('Content-Type: application/json; charset=utf-8');

    if ($csrfToken === '' || !hash_equals(rbim_barangay_logo_csrf_token(), $csrfToken)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Your session has expired. Refresh the page and try again.']);
        exit;
    }

    $allowed = false;
    if ($uploadBarangayId > 0 && $allowedByRole) {
        foreach ($allowedBarangays as $row) {
            if ((int) ($row['barangay_id'] ?? 0) === $uploadBarangayId) {
                $allowed = true;
                break;
            }
        }
    }

    if (!$allowed) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'You cannot update this barangay logo.']);
        exit;
    }

    $file = $_FILES['barangay_logo'] ?? null;
    $directory = __DIR__ . '/../assets/img/barangay-uploads';
    $stored = rbim_store_logo_upload($file, $directory, 'assets/img/barangay-uploads', 'barangay-' . $uploadBarangayId, true);
    if (!$stored['ok']) {
        http_response_code($stored['http_status']);
        echo json_encode(['ok' => false, 'error' => $stored['error']]);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'logo_url' => $stored['logo_url'],
        'barangay_id' => $uploadBarangayId,
    ]);
    exit;
}