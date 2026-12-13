<?php

declare(strict_types=1);

require_once __DIR__ . '/brand_assets.php';
require_once __DIR__ . '/logo_image_upload.php';

function rbim_municipality_logo_csrf_token(): string
{
    if (function_exists('rbim_start_session')) {
        rbim_start_session();
    } elseif (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['muni_logo_csrf'])) {
        $_SESSION['muni_logo_csrf'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['muni_logo_csrf'];
}

/**
 * Handle municipality logo upload (POST multipart). Writes JSON and exits.
 *
 * @param array<int, array{city_municipality_id?: int}> $municipalities
 */
function rbim_municipality_logo_upload_respond(
    string $csrfToken,
    int $uploadMuniId,
    array $municipalities,
    bool $allowedByRole
): void {
    header('Content-Type: application/json; charset=utf-8');

    if ($csrfToken === '' || !hash_equals(rbim_municipality_logo_csrf_token(), $csrfToken)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Your session has expired. Refresh the page and try again.']);
        exit;
    }

    $allowed = false;
    if ($uploadMuniId > 0 && $allowedByRole) {
        foreach ($municipalities as $mun) {
            if ((int) ($mun['city_municipality_id'] ?? 0) === $uploadMuniId) {
                $allowed = true;
                break;
            }
        }
    }

    if (!$allowed) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'You cannot update this municipality logo.']);
        exit;
    }

    $file = $_FILES['municipality_logo'] ?? null;
    $logoDirectory = __DIR__ . '/../assets/img/qat-municipality-logos';
    $stored = rbim_store_logo_upload($file, $logoDirectory, 'assets/img/qat-municipality-logos', 'municipality-' . $uploadMuniId, true);
    if (!$stored['ok']) {
        http_response_code($stored['http_status']);
        echo json_encode(['ok' => false, 'error' => $stored['error']]);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'logo_url' => $stored['logo_url'],
    ]);
    exit;
}

/**
 * Save municipality logo after create (optional file).
 *
 * @return array{ok: true, logo_url: string}|array{ok: false, error: string, http_status: int}|null null if no file
 */
function rbim_municipality_logo_store_for_id(int $municipalityId, ?array $file): ?array
{
    if ($municipalityId <= 0) {
        return ['ok' => false, 'error' => 'Invalid municipality.', 'http_status' => 400];
    }

    $inspect = rbim_inspect_logo_upload($file, false);
    if (!$inspect['ok']) {
        return ['ok' => false, 'error' => $inspect['error'], 'http_status' => $inspect['http_status']];
    }

    if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $logoDirectory = __DIR__ . '/../assets/img/qat-municipality-logos';
    $stored = rbim_store_logo_upload($file, $logoDirectory, 'assets/img/qat-municipality-logos', 'municipality-' . $municipalityId, true);
    if (!$stored['ok']) {
        return ['ok' => false, 'error' => $stored['error'], 'http_status' => $stored['http_status']];
    }

    return ['ok' => true, 'logo_url' => $stored['logo_url']];
}