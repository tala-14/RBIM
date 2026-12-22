<?php
declare(strict_types=1);

/**
 * Purok registry and map pin layout for barangay dashboards.
 */

function rbim_purok_default_count(): int
{
    return 7;
}

function rbim_purok_seed_path(int $barangayId): ?string
{
    if ($barangayId <= 0) {
        return null;
    }
    $path = __DIR__ . '/../data/purok-seeds/' . $barangayId . '.json';
    return is_file($path) ? $path : null;
}

/**
 * @return array<string, mixed>|null
 */
function rbim_purok_seed_document(int $barangayId): ?array
{
    $path = rbim_purok_seed_path($barangayId);
    if ($path === null) {
        return null;
    }
    $raw = file_get_contents($path);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($data) ? $data : null;
}

/**
 * Default street-level camera for the barangay dashboard (road map, Bing-style zoom).
 *
 * @return array{lat:float,lng:float,zoom:float,bing_place_id?:string}
 */
function rbim_barangay_map_view(int $barangayId, ?array $boundaryFeature): array
{
    $seed = rbim_purok_seed_document($barangayId);
    $view = is_array($seed['map_view'] ?? null) ? $seed['map_view'] : [];
    if (isset($view['lat'], $view['lng']) && is_numeric($view['lat']) && is_numeric($view['lng'])) {
        $lat = (float) $view['lat'];
        $lng = (float) $view['lng'];
        if (is_array($boundaryFeature) && !rbim_purok_point_in_boundary($boundaryFeature, $lng, $lat)) {
            $snapped = rbim_purok_snap_inside_boundary($boundaryFeature, $lng, $lat);
            $lat = $snapped['latitude'];
            $lng = $snapped['longitude'];
        }
        $result = [
            'lat' => $lat,
            'lng' => $lng,
            'zoom' => isset($view['zoom']) && is_numeric($view['zoom']) ? (float) $view['zoom'] : 17.0,
        ];
        if (!empty($view['bing_place_id']) && is_string($view['bing_place_id'])) {
            $result['bing_place_id'] = $view['bing_place_id'];
        }

        return $result;
    }

    if (is_array($boundaryFeature)) {
        [$lng, $lat] = rbim_purok_boundary_centroid($boundaryFeature);

        return ['lat' => $lat, 'lng' => $lng, 'zoom' => 16.5];
    }

    return ['lat' => 9.2, 'lng' => 123.5, 'zoom' => 17.0];
}

function rbim_barangay_bing_maps_url(string $barangayName, array $mapView): string
{
    $lat = $mapView['lat'];
    $lng = $mapView['lng'];
    $zoom = isset($mapView['zoom']) ? (float) $mapView['zoom'] : 19.0;
    $lvl = number_format(min(21.0, max(10.0, $zoom)), 1, '.', '');
    $q = rawurlencode($barangayName);
    $cp = rawurlencode((string) $lat) . '%7E' . rawurlencode((string) $lng);

    if (!empty($mapView['bing_place_id'])) {
        $placeId = rawurlencode((string) $mapView['bing_place_id']);

        return 'https://www.bing.com/maps/search?FORM=HDRSC6&style=r&ss=id.vdpid%3A'
            . $placeId
            . '&q=' . $q
            . '&cp=' . $cp
            . '&lvl=' . $lvl;
    }

    return 'https://www.bing.com/maps/search?FORM=HDRSC6&style=r&q=' . $q . '&cp=' . $cp . '&lvl=' . $lvl;
}

function rbim_purok_point_in_ring(float $lng, float $lat, array $ring): bool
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
        if (($yi > $lat) !== ($yj > $lat)) {
            $x = ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi;
            if ($lng < $x) {
                $inside = !$inside;
            }
        }
    }
    return $inside;
}

function rbim_purok_point_in_boundary(array $boundary, float $lng, float $lat): bool
{
    $geometry = $boundary['geometry'] ?? [];
    $type = $geometry['type'] ?? '';
    $coordinates = $geometry['coordinates'] ?? [];
    if ($type === 'Polygon' && isset($coordinates[0]) && is_array($coordinates[0])) {
        return rbim_purok_point_in_ring($lng, $lat, $coordinates[0]);
    }
    if ($type === 'MultiPolygon') {
        foreach ($coordinates as $polygon) {
            if (isset($polygon[0]) && is_array($polygon[0])
                && rbim_purok_point_in_ring($lng, $lat, $polygon[0])) {
                return true;
            }
        }
    }
    return false;
}

/**
 * @return array{latitude:float,longitude:float}
 */
function rbim_purok_snap_inside_boundary(array $boundary, float $lng, float $lat): array
{
    if (rbim_purok_point_in_boundary($boundary, $lng, $lat)) {
        return ['latitude' => $lat, 'longitude' => $lng];
    }

    [$centroidLng, $centroidLat] = rbim_purok_boundary_centroid($boundary);
    for ($step = 20; $step >= 1; $step--) {
        $t = $step / 20;
        $candidateLng = $lng + ($centroidLng - $lng) * $t;
        $candidateLat = $lat + ($centroidLat - $lat) * $t;
        if (rbim_purok_point_in_boundary($boundary, $candidateLng, $candidateLat)) {
            return [
                'latitude' => round($candidateLat, 7),
                'longitude' => round($candidateLng, 7),
            ];
        }
    }

    return [
        'latitude' => round($centroidLat, 7),
        'longitude' => round($centroidLng, 7),
    ];
}

/**
 * @return list<array{type:string,coordinates:list<list<float>>}>
 */
function rbim_purok_streets_for_barangay(int $barangayId, ?array $boundary = null): array
{
    $seed = rbim_purok_seed_document($barangayId);
    if ($seed === null || !is_array($seed['streets'] ?? null)) {
        return [];
    }

    $lines = [];
    foreach ($seed['streets'] as $street) {
        if (!is_array($street)) {
            continue;
        }
        $name = trim((string) ($street['name'] ?? ''));
        $coords = $street['coordinates'] ?? [];
        if ($name === '' || !is_array($coords) || $coords === []) {
            continue;
        }
        $line = [];
        foreach ($coords as $pair) {
            if (!is_array($pair) || count($pair) < 2) {
                continue;
            }
            $lng = (float) $pair[0];
            $lat = (float) $pair[1];
            if (is_array($boundary) && !rbim_purok_point_in_boundary($boundary, $lng, $lat)) {
                continue;
            }
            $line[] = [$lat, $lng];
        }
        if (count($line) >= 2) {
            $lines[] = [
                'name' => $name,
                'ref' => (string) ($street['ref'] ?? ''),
                'coordinates' => $line,
            ];
        }
    }

    return $lines;
}

function rbim_barangay_boundary_feature(string $barangayName, string $municipalityName): ?array
{
    $geoPath = __DIR__ . '/../maps/siquijor-barangays.geojson';
    $geoContents = is_file($geoPath) ? file_get_contents($geoPath) : false;
    $geoData = is_string($geoContents) ? json_decode($geoContents, true) : null;
    if (!is_array($geoData['features'] ?? null)) {
        return null;
    }

    $barangayName = trim($barangayName);
    $municipalityName = trim($municipalityName);

    foreach ($geoData['features'] as $feature) {
        $properties = $feature['properties'] ?? [];
        $nameOk = strcasecmp(trim((string) ($properties['name'] ?? '')), $barangayName) === 0;
        $muniOk = $municipalityName === ''
            || strcasecmp(trim((string) ($properties['municipality'] ?? '')), $municipalityName) === 0;
        if ($nameOk && $muniOk) {
            return is_array($feature) ? $feature : null;
        }
    }

    return null;
}

/**
 * @return list<array{purok_id:int,purok_name:string}>
 */
function rbim_purok_registry_rows(PDO $pdo, int $barangayId): array
{
    if ($barangayId <= 0) {
        return [];
    }

    $seed = rbim_purok_seed_document($barangayId);
    if ($seed !== null && is_array($seed['areas'] ?? null) && $seed['areas'] !== []) {
        $rows = [];
        foreach ($seed['areas'] as $area) {
            if (!is_array($area)) {
                continue;
            }
            $name = trim((string) ($area['name'] ?? ''));
            $id = (int) ($area['id'] ?? 0);
            if ($name === '' || $id <= 0) {
                continue;
            }
            $rows[] = [
                'purok_id' => $id,
                'purok_name' => $name,
            ];
        }
        if ($rows !== []) {
            return $rows;
        }
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT purok_id, purok_name
             FROM purok
             WHERE barangay_id = :barangay_id
             ORDER BY purok_name ASC'
        );
        $stmt->execute([':barangay_id' => $barangayId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (is_array($rows) && $rows !== []) {
            return array_values(array_map(static function (array $row): array {
                return [
                    'purok_id' => (int) ($row['purok_id'] ?? 0),
                    'purok_name' => (string) ($row['purok_name'] ?? ''),
                ];
            }, $rows));
        }
    } catch (Throwable $e) {
        // Table may not exist yet; fall back to defaults below.
    }

    $defaults = [];
    $count = rbim_purok_default_count();
    for ($i = 1; $i <= $count; $i++) {
        $defaults[] = [
            'purok_id' => $barangayId * 1000 + $i,
            'purok_name' => 'Purok ' . $i,
        ];
    }

    return $defaults;
}

/**
 * @return array<string, array{latitude:float,longitude:float}>
 */
function rbim_purok_saved_coordinates(PDO $pdo, int $barangayId): array
{
    $map = [];
    if ($barangayId <= 0) {
        return $map;
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT purok_name, latitude, longitude
             FROM barangay_puroks
             WHERE barangay_id = :barangay_id'
        );
        $stmt->execute([':barangay_id' => $barangayId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $name = trim((string) ($row['purok_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $map[$name] = [
                'latitude' => (float) ($row['latitude'] ?? 0),
                'longitude' => (float) ($row['longitude'] ?? 0),
            ];
        }
    } catch (Throwable $e) {
        return $map;
    }

    return $map;
}

/**
 * @return array{0:float,1:float} centroid lng, lat
 */
function rbim_purok_boundary_centroid(array $boundary): array
{
    $geometry = $boundary['geometry'] ?? [];
    $type = $geometry['type'] ?? '';
    $coordinates = $geometry['coordinates'] ?? [];
    $ring = null;

    if ($type === 'Polygon' && isset($coordinates[0]) && is_array($coordinates[0])) {
        $ring = $coordinates[0];
    } elseif ($type === 'MultiPolygon' && isset($coordinates[0][0]) && is_array($coordinates[0][0])) {
        $ring = $coordinates[0][0];
    }

    if (!is_array($ring) || $ring === []) {
        return [123.5, 9.2];
    }

    $sumLng = 0.0;
    $sumLat = 0.0;
    $count = 0;
    foreach ($ring as $point) {
        if (!is_array($point) || !isset($point[0], $point[1])) {
            continue;
        }
        $sumLng += (float) $point[0];
        $sumLat += (float) $point[1];
        $count++;
    }

    if ($count === 0) {
        return [123.5, 9.2];
    }

    return [$sumLng / $count, $sumLat / $count];
}

/**
 * @return array{latitude:float,longitude:float}
 */
function rbim_purok_layout_position(array $boundary, int $index, int $total): array
{
    $total = max(1, $total);
    $index = max(1, min($index, $total));

    [$centroidLng, $centroidLat] = rbim_purok_boundary_centroid($boundary);

    $geometry = $boundary['geometry'] ?? [];
    $coordinates = $geometry['coordinates'] ?? [];
    $ring = $geometry['type'] === 'Polygon'
        ? ($coordinates[0] ?? [])
        : ($coordinates[0][0] ?? []);

    $minLng = $centroidLng;
    $maxLng = $centroidLng;
    $minLat = $centroidLat;
    $maxLat = $centroidLat;

    if (is_array($ring)) {
        foreach ($ring as $point) {
            if (!is_array($point) || !isset($point[0], $point[1])) {
                continue;
            }
            $lng = (float) $point[0];
            $lat = (float) $point[1];
            $minLng = min($minLng, $lng);
            $maxLng = max($maxLng, $lng);
            $minLat = min($minLat, $lat);
            $maxLat = max($maxLat, $lat);
        }
    }

    $spanLng = max($maxLng - $minLng, 0.0005);
    $spanLat = max($maxLat - $minLat, 0.0005);
    $radiusLng = $spanLng * 0.22;
    $radiusLat = $spanLat * 0.22;
    $angle = (2 * M_PI * ($index - 1)) / $total;

    return [
        'latitude' => round($centroidLat + $radiusLat * sin($angle), 7),
        'longitude' => round($centroidLng + $radiusLng * cos($angle), 7),
    ];
}

/**
 * @return list<array{purok_id:int,purok_name:string,latitude:float,longitude:float,mapped:bool}>
 */
function rbim_purok_map_rows(
    PDO $pdo,
    int $barangayId,
    string $barangayName,
    string $municipalityName
): array {
    $boundary = rbim_barangay_boundary_feature($barangayName, $municipalityName);
    $seed = rbim_purok_seed_document($barangayId);
    if ($seed !== null && is_array($seed['areas'] ?? null) && $seed['areas'] !== []) {
        $out = [];
        foreach ($seed['areas'] as $area) {
            if (!is_array($area)) {
                continue;
            }
            $name = trim((string) ($area['name'] ?? ''));
            $purokId = (int) ($area['id'] ?? 0);
            if ($name === '' || $purokId <= 0) {
                continue;
            }
            $lat = (float) ($area['latitude'] ?? 0);
            $lng = (float) ($area['longitude'] ?? 0);
            $mapped = !empty($area['mapped']);
            if ($lat === 0.0 && $lng === 0.0) {
                continue;
            }
            if (is_array($boundary) && !rbim_purok_point_in_boundary($boundary, $lng, $lat)) {
                $snapped = rbim_purok_snap_inside_boundary($boundary, $lng, $lat);
                $lat = $snapped['latitude'];
                $lng = $snapped['longitude'];
            }

            $out[] = [
                'purok_id' => $purokId,
                'purok_name' => $name,
                'latitude' => $lat,
                'longitude' => $lng,
                'mapped' => $mapped,
                'kind' => (string) ($area['kind'] ?? 'purok'),
                'reference' => (string) ($area['reference'] ?? ''),
            ];
        }

        return $out;
    }

    $registry = rbim_purok_registry_rows($pdo, $barangayId);
    if ($registry === []) {
        return [];
    }

    $saved = rbim_purok_saved_coordinates($pdo, $barangayId);
    $total = count($registry);
    $out = [];

    foreach ($registry as $i => $row) {
        $name = trim((string) ($row['purok_name'] ?? ''));
        $purokId = (int) ($row['purok_id'] ?? 0);
        if ($name === '' || $purokId <= 0) {
            continue;
        }

        if (isset($saved[$name])) {
            $lat = $saved[$name]['latitude'];
            $lng = $saved[$name]['longitude'];
            $mapped = true;
        } elseif (is_array($boundary)) {
            $pos = rbim_purok_layout_position($boundary, $i + 1, $total);
            $lat = $pos['latitude'];
            $lng = $pos['longitude'];
            $mapped = false;
        } else {
            $lat = 0.0;
            $lng = 0.0;
            $mapped = false;
        }

        if (is_array($boundary) && ($lat !== 0.0 || $lng !== 0.0)
            && !rbim_purok_point_in_boundary($boundary, $lng, $lat)) {
            $snapped = rbim_purok_snap_inside_boundary($boundary, $lng, $lat);
            $lat = $snapped['latitude'];
            $lng = $snapped['longitude'];
        }

        $out[] = [
            'purok_id' => $purokId,
            'purok_name' => $name,
            'latitude' => $lat,
            'longitude' => $lng,
            'mapped' => $mapped,
            'kind' => 'purok',
            'reference' => '',
        ];
    }

    return $out;
}

function rbim_purok_count_for_barangay(PDO $pdo, int $barangayId): int
{
    return count(rbim_purok_registry_rows($pdo, $barangayId));
}

/**
 * @return array{ok:bool,error?:string,row?:array<string,mixed>}
 */
function rbim_purok_create_for_barangay(
    PDO $pdo,
    int $barangayId,
    string $barangayName,
    string $municipalityName,
    string $purokName,
    string $kind = 'purok'
): array {
    $purokName = trim(preg_replace('/\s+/u', ' ', $purokName) ?? '');
    if ($purokName === '') {
        return ['ok' => false, 'error' => 'Enter a purok or sitio name.'];
    }
    if (mb_strlen($purokName) > 100) {
        return ['ok' => false, 'error' => 'Name must be 100 characters or less.'];
    }

    $kind = strtolower(trim($kind));
    if (!in_array($kind, ['purok', 'sitio', 'landmark'], true)) {
        $kind = 'purok';
    }

    foreach (rbim_purok_registry_rows($pdo, $barangayId) as $existing) {
        $existingName = trim((string) ($existing['purok_name'] ?? ''));
        if ($existingName !== '' && strcasecmp($existingName, $purokName) === 0) {
            return ['ok' => false, 'error' => 'That name is already listed for this barangay.'];
        }
    }

    $boundary = rbim_barangay_boundary_feature($barangayName, $municipalityName);
    $seedPath = rbim_purok_seed_path($barangayId);
    if ($seedPath !== null) {
        $document = rbim_purok_seed_document($barangayId);
        if (!is_array($document)) {
            return ['ok' => false, 'error' => 'Unable to update the purok registry for this barangay.'];
        }
        $areas = is_array($document['areas'] ?? null) ? $document['areas'] : [];
        $maxId = 0;
        foreach ($areas as $area) {
            if (!is_array($area)) {
                continue;
            }
            $maxId = max($maxId, (int) ($area['id'] ?? 0));
        }
        $nextIndex = count($areas) + 1;
        $position = is_array($boundary)
            ? rbim_purok_layout_position($boundary, $nextIndex, $nextIndex)
            : ['latitude' => 9.2, 'longitude' => 123.5];

        $areas[] = [
            'id' => $maxId > 0 ? $maxId + 1 : ($barangayId * 1000 + $nextIndex),
            'kind' => $kind,
            'name' => $purokName,
            'latitude' => $position['latitude'],
            'longitude' => $position['longitude'],
            'reference' => 'Added by barangay admin',
            'mapped' => true,
        ];
        $document['areas'] = $areas;
        $encoded = json_encode(
            $document,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if (!is_string($encoded) || file_put_contents($seedPath, $encoded . "\n") === false) {
            return ['ok' => false, 'error' => 'Could not save the new purok. Check folder permissions.'];
        }
    } else {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO purok (barangay_id, purok_name) VALUES (:barangay_id, :purok_name)'
            );
            $insert->execute([
                ':barangay_id' => $barangayId,
                ':purok_name' => $purokName,
            ]);
        } catch (PDOException $e) {
            return ['ok' => false, 'error' => 'That name could not be saved. It may already exist.'];
        }
    }

    $legend = rbim_purok_legend_rows($pdo, $barangayId, $barangayName, $municipalityName);
    $created = null;
    foreach ($legend as $row) {
        if (strcasecmp(trim((string) ($row['purok_name'] ?? '')), $purokName) === 0) {
            $created = $row;
            break;
        }
    }

    return [
        'ok' => true,
        'row' => $created,
    ];
}

/**
 * @return list<array<string,mixed>>
 */
function rbim_purok_legend_rows_for_stats(PDO $pdo, int $barangayId, string $barangayName, string $municipalityName): array
{
    $rows = rbim_purok_legend_rows($pdo, $barangayId, $barangayName, $municipalityName);

    return array_values(array_filter($rows, static function (array $row): bool {
        return ($row['kind'] ?? 'purok') !== 'street';
    }));
}

function rbim_purok_zone_name_matches_address(string $zoneName, string $address): bool
{
    $addressNorm = mb_strtolower(trim($address));
    $zoneNorm = mb_strtolower(trim($zoneName));
    if ($zoneNorm === '' || $addressNorm === '') {
        return false;
    }
    if (str_contains($addressNorm, $zoneNorm)) {
        return true;
    }
    $parts = preg_split('/\s*[–\-]\s*/u', $zoneName, 2);
    $short = mb_strtolower(trim((string) ($parts[0] ?? '')));

    return $short !== '' && str_contains($addressNorm, $short);
}

/**
 * @return array<string, array{households:int,residents:int}>
 */
function rbim_purok_zone_stats_for_barangay(PDO $pdo, int $barangayId, array $zoneRows): array
{
    $stats = [];
    foreach ($zoneRows as $zone) {
        $name = trim((string) ($zone['purok_name'] ?? ''));
        if ($name !== '') {
            $stats[$name] = ['households' => 0, 'residents' => 0];
        }
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT ss.session_id, ss.address, ss.household_number
             FROM survey_session ss
             WHERE ss.barangay_id = :barangay_id'
        );
        $stmt->execute([':barangay_id' => $barangayId]);
        $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($sessions === []) {
            return $stats;
        }

        $sessionIds = [];
        $zoneBySession = [];
        foreach ($sessions as $session) {
            $sessionId = (int) ($session['session_id'] ?? 0);
            if ($sessionId <= 0) {
                continue;
            }
            $address = (string) ($session['address'] ?? '');
            foreach ($zoneRows as $zone) {
                $zoneName = trim((string) ($zone['purok_name'] ?? ''));
                if ($zoneName === '') {
                    continue;
                }
                if (rbim_purok_zone_name_matches_address($zoneName, $address)) {
                    $zoneBySession[$sessionId] = $zoneName;
                    break;
                }
            }
        }

        $householdsSeen = [];
        foreach ($sessions as $session) {
            $sessionId = (int) ($session['session_id'] ?? 0);
            $zoneName = $zoneBySession[$sessionId] ?? '';
            if ($zoneName === '' || !isset($stats[$zoneName])) {
                continue;
            }
            $hhKey = $zoneName . '|' . (string) ($session['household_number'] ?? $sessionId);
            if (!isset($householdsSeen[$hhKey])) {
                $householdsSeen[$hhKey] = true;
                $stats[$zoneName]['households']++;
            }
        }

        if ($zoneBySession !== []) {
            $idList = array_keys($zoneBySession);
            $placeholders = implode(',', array_fill(0, count($idList), '?'));
            $residentStmt = $pdo->prepare(
                'SELECT session_id, COUNT(*) AS residents
                 FROM register_members
                 WHERE session_id IN (' . $placeholders . ')
                 GROUP BY session_id'
            );
            $residentStmt->execute($idList);
            foreach ($residentStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $sessionId = (int) ($row['session_id'] ?? 0);
                $zoneName = $zoneBySession[$sessionId] ?? '';
                if ($zoneName === '' || !isset($stats[$zoneName])) {
                    continue;
                }
                $stats[$zoneName]['residents'] += (int) ($row['residents'] ?? 0);
            }
        }
    } catch (Throwable $e) {
        return $stats;
    }

    return $stats;
}

/**
 * Purok / sitio / landmark / street rows shown in the barangay map legend.
 *
 * @return list<array{purok_id:int,purok_name:string,latitude:float,longitude:float,mapped:bool,kind:string,reference:string,households:int,residents:int}>
 */
function rbim_purok_legend_rows(
    PDO $pdo,
    int $barangayId,
    string $barangayName,
    string $municipalityName
): array {
    $rows = rbim_purok_map_rows($pdo, $barangayId, $barangayName, $municipalityName);
    $boundary = rbim_barangay_boundary_feature($barangayName, $municipalityName);
    $streets = rbim_purok_streets_for_barangay($barangayId, $boundary);
    $streetId = 9000;

    foreach ($streets as $street) {
        $name = trim((string) ($street['name'] ?? ''));
        $coords = $street['coordinates'] ?? [];
        if ($name === '' || !is_array($coords) || count($coords) < 2) {
            continue;
        }
        $mid = $coords[(int) floor(count($coords) / 2)];
        if (!is_array($mid) || count($mid) < 2) {
            continue;
        }
        $midLat = (float) $mid[0];
        $midLng = (float) $mid[1];
        if (is_array($boundary) && !rbim_purok_point_in_boundary($boundary, $midLng, $midLat)) {
            $snapped = rbim_purok_snap_inside_boundary($boundary, $midLng, $midLat);
            $midLat = $snapped['latitude'];
            $midLng = $snapped['longitude'];
        }
        $rows[] = [
            'purok_id' => $streetId,
            'purok_name' => $name,
            'latitude' => $midLat,
            'longitude' => $midLng,
            'mapped' => true,
            'kind' => 'street',
            'reference' => ($street['ref'] ?? '') !== ''
                ? 'Route ' . (string) $street['ref'] . ' · OpenStreetMap'
                : 'OpenStreetMap',
        ];
        $streetId++;
    }

    $zoneStats = rbim_purok_zone_stats_for_barangay($pdo, $barangayId, $rows);
    foreach ($rows as $index => $row) {
        $zoneName = trim((string) ($row['purok_name'] ?? ''));
        $counts = $zoneStats[$zoneName] ?? ['households' => 0, 'residents' => 0];
        $rows[$index]['households'] = (int) $counts['households'];
        $rows[$index]['residents'] = (int) $counts['residents'];
    }

    return $rows;
}