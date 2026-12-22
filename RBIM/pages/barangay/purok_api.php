<?php
declare(strict_types=1);

require_once __DIR__ . '/../../login.php';
require_once __DIR__ . '/../../includes/purok_registry.php';
$user = require_role('admin');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function rbim_purok_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}

function rbim_purok_point_in_ring(float $x, float $y, array $ring): bool
{
    $inside = false;
    $count = count($ring);
    if ($count < 4) {
        return false;
    }

    for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
        if (!isset($ring[$i][0], $ring[$i][1], $ring[$j][0], $ring[$j][1])) {
            continue;
        }
        $xi = (float) $ring[$i][0];
        $yi = (float) $ring[$i][1];
        $xj = (float) $ring[$j][0];
        $yj = (float) $ring[$j][1];

        $cross = ($x - $xi) * ($yj - $yi) - ($y - $yi) * ($xj - $xi);
        if (abs($cross) < 1.0e-9
            && $x >= min($xi, $xj) - 1.0e-9 && $x <= max($xi, $xj) + 1.0e-9
            && $y >= min($yi, $yj) - 1.0e-9 && $y <= max($yi, $yj) + 1.0e-9) {
            return true;
        }

        if (($yi > $y) !== ($yj > $y)) {
            $crossingX = ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi;
            if ($x < $crossingX) {
                $inside = !$inside;
            }
        }
    }

    return $inside;
}

function rbim_purok_point_in_polygon(float $lng, float $lat, array $rings): bool
{
    if (!isset($rings[0]) || !is_array($rings[0]) || !rbim_purok_point_in_ring($lng, $lat, $rings[0])) {
        return false;
    }
    foreach (array_slice($rings, 1) as $hole) {
        if (is_array($hole) && rbim_purok_point_in_ring($lng, $lat, $hole)) {
            return false;
        }
    }
    return true;
}

function rbim_purok_point_in_feature(float $lng, float $lat, array $feature): bool
{
    $geometry = $feature['geometry'] ?? [];
    $type = $geometry['type'] ?? '';
    $coordinates = $geometry['coordinates'] ?? [];
    if ($type === 'Polygon') {
        return rbim_purok_point_in_polygon($lng, $lat, $coordinates);
    }
    if ($type === 'MultiPolygon') {
        foreach ($coordinates as $polygon) {
            if (is_array($polygon) && rbim_purok_point_in_polygon($lng, $lat, $polygon)) {
                return true;
            }
        }
    }
    return false;
}

$barangayId = (int) ($user['barangay_id'] ?? 0);
if ($barangayId <= 0) {
    rbim_purok_json_response(['ok' => false, 'error' => 'Your account is not assigned to a barangay.'], 403);
}

try {
    $pdo = db();
    $scopeStmt = $pdo->prepare(
        'SELECT b.barangay, cm.name AS municipality
         FROM barangay b
         INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
         WHERE b.barangay_id = :barangay_id
         LIMIT 1'
    );
    $scopeStmt->execute([':barangay_id' => $barangayId]);
    $scope = $scopeStmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($scope)) {
        rbim_purok_json_response(['ok' => false, 'error' => 'The assigned barangay could not be found.'], 404);
    }

    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $barangayName = (string) ($scope['barangay'] ?? '');
    $municipalityName = (string) ($scope['municipality'] ?? '');

    if ($method === 'GET') {
        $puroks = rbim_purok_legend_rows($pdo, $barangayId, $barangayName, $municipalityName);
        $zoneRows = rbim_purok_legend_rows_for_stats($pdo, $barangayId, $barangayName, $municipalityName);
        rbim_purok_json_response([
            'ok' => true,
            'puroks' => $puroks,
            'stats' => [
                'puroks' => count($zoneRows),
            ],
        ]);
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        rbim_purok_json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }

    $csrfSession = (string) ($_SESSION['barangay_purok_csrf'] ?? '');
    $csrfHeader = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $rawBody = file_get_contents('php://input');
    $jsonBody = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
    $body = is_array($jsonBody) ? $jsonBody : $_POST;
    $csrfBody = is_array($body) ? (string) ($body['csrf_token'] ?? '') : '';
    $csrfToken = $csrfHeader !== '' ? $csrfHeader : $csrfBody;
    if ($csrfSession === '' || !hash_equals($csrfSession, $csrfToken)) {
        rbim_purok_json_response(['ok' => false, 'error' => 'Security check failed. Refresh the page and try again.'], 403);
    }

    $action = is_array($body) ? strtolower(trim((string) ($body['action'] ?? 'create'))) : 'create';
    if ($action !== 'create') {
        rbim_purok_json_response(['ok' => false, 'error' => 'Unsupported action.'], 400);
    }

    $name = is_array($body) ? trim((string) ($body['name'] ?? '')) : '';
    $kind = is_array($body) ? trim((string) ($body['kind'] ?? 'purok')) : 'purok';
    $created = rbim_purok_create_for_barangay($pdo, $barangayId, $barangayName, $municipalityName, $name, $kind);
    if (empty($created['ok'])) {
        rbim_purok_json_response([
            'ok' => false,
            'error' => (string) ($created['error'] ?? 'Unable to add purok.'),
        ], 400);
    }

    $puroks = rbim_purok_legend_rows($pdo, $barangayId, $barangayName, $municipalityName);
    $zoneRows = rbim_purok_legend_rows_for_stats($pdo, $barangayId, $barangayName, $municipalityName);
    rbim_purok_json_response([
        'ok' => true,
        'puroks' => $puroks,
        'row' => $created['row'] ?? null,
        'stats' => [
            'puroks' => count($zoneRows),
        ],
    ]);
} catch (PDOException $e) {
    rbim_purok_json_response(['ok' => false, 'error' => 'Unable to access purok map data right now.'], 500);
} catch (Throwable $e) {
    rbim_purok_json_response(['ok' => false, 'error' => 'Unable to access purok map data right now.'], 500);
}
