<?php

$role = (string) ($user['role'] ?? '');
$showFullscreenBtn = false;
$dashboardMainId = 'dashboard-main';
$dashboardIncludeMap = true;

$css = app_url('assets/css/dashboard-municipality.css?v=' . filemtime(__DIR__ . '/../../assets/css/dashboard-municipality.css'));
$mapCss = app_url('maps/municipality-dashboard-map.css?v=' . filemtime(__DIR__ . '/../../maps/municipality-dashboard-map.css'));
$mapJs = app_url('maps/municipality-dashboard-map.js?v=' . filemtime(__DIR__ . '/../../maps/municipality-dashboard-map.js'));
$mapLeafletCss = app_url('maps/vendor/leaflet/leaflet.css');
$mapLeafletJs = app_url('maps/vendor/leaflet/leaflet.js');
    $page_title = 'Municipality Admin Dashboard';
    $role_label = role_label('muni_admin');
    $municipality = (string) ($user['municipality'] ?? 'Unassigned municipality');
    $pageHeading = 'Dashboard';
    $pageSubheading = '';
    $muniId = (int) ($user['city_municipality_id'] ?? 0);
    $totalBarangays = 0;
    $totalHouseholds = 0;
    $totalResidents = 0;
    $mapGeo = app_url('maps/siquijor-municipalities.geojson');
    $mapBarangayGeo = app_url('maps/siquijor-barangays.geojson');
    $mapGeoJsonInline = '{}';
    $mapBarangayGeoJsonInline = '{}';
    $municipalityMapStats = [];
    $municipalityBarangayLists = [];
    $geoFile = __DIR__ . '/../../maps/siquijor-municipalities.geojson';
    $brgyGeoFile = __DIR__ . '/../../maps/siquijor-barangays.geojson';
    if (is_file($geoFile)) {
        $raw = file_get_contents($geoFile);
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['features'])) {
                $mapGeoJsonInline = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
    }
    if (is_file($brgyGeoFile)) {
        $raw = file_get_contents($brgyGeoFile);
        if ($raw !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && !empty($decoded['features'])) {
                $mapBarangayGeoJsonInline = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
    }
    if ($mapGeoJsonInline === false || $mapGeoJsonInline === null || $mapGeoJsonInline === '') {
        $mapGeoJsonInline = '{}';
    }
    if ($mapBarangayGeoJsonInline === false || $mapBarangayGeoJsonInline === null || $mapBarangayGeoJsonInline === '') {
        $mapBarangayGeoJsonInline = '{}';
    }

    $filterGeoForMunicipality = static function (string $json, string $municipalityName, string $property = 'name'): string {
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || empty($decoded['features'])) {
            return '{}';
        }

        $decoded['features'] = array_values(array_filter(
            $decoded['features'],
            static function (array $feature) use ($municipalityName, $property): bool {
                $value = (string) ($feature['properties'][$property] ?? '');
                return strcasecmp($value, $municipalityName) === 0;
            }
        ));

        $encoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $encoded === false ? '{}' : $encoded;
    };

    try {
        $pdo = db();
        if ($muniId > 0) {
            $muniNameStmt = $pdo->prepare('SELECT name FROM city_municipality WHERE city_municipality_id = :id LIMIT 1');
            $muniNameStmt->execute([':id' => $muniId]);
            $dbMunicipality = $muniNameStmt->fetchColumn();
            if (is_string($dbMunicipality) && $dbMunicipality !== '') {
                $municipality = $dbMunicipality;
            }

            $mapBarangayGeoJsonInline = $filterGeoForMunicipality($mapBarangayGeoJsonInline, $municipality, 'municipality');
            $bc = $pdo->prepare('SELECT COUNT(*) FROM barangay WHERE city_municipality_id = :id');
            $bc->execute([':id' => $muniId]);
            $totalBarangays = (int) $bc->fetchColumn();

            $hh = $pdo->prepare(
                'SELECT COUNT(*) FROM households h
                 INNER JOIN barangay b ON b.barangay_id = h.barangay_id
                 WHERE b.city_municipality_id = :id'
            );
            $hh->execute([':id' => $muniId]);
            $totalHouseholds = (int) $hh->fetchColumn();

            $res = $pdo->prepare(
                'SELECT COUNT(*) FROM register_members rm
                 INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                 INNER JOIN barangay b ON b.barangay_id = ss.barangay_id
                 WHERE b.city_municipality_id = :id'
            );
            $res->execute([':id' => $muniId]);
            $totalResidents = (int) $res->fetchColumn();

            $municipalityMapStats[$municipality] = [
                'barangays' => $totalBarangays,
                'households' => $totalHouseholds,
                'residents' => $totalResidents,
            ];

            $brgyListStmt = $pdo->prepare(
                "SELECT
                    b.barangay AS barangay,
                    COUNT(DISTINCT h.id) AS households,
                    (
                        SELECT COUNT(*)
                        FROM register_members rm
                        INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                        WHERE ss.barangay_id = b.barangay_id
                    ) AS residents
                 FROM barangay b
                 INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
                 LEFT JOIN households h ON h.barangay_id = b.barangay_id
                 WHERE cm.city_municipality_id = :muni_id
                 GROUP BY b.barangay_id, b.barangay
                 ORDER BY b.barangay ASC"
            );
            $brgyListStmt->execute([':muni_id' => $muniId]);
            $municipalityBarangayLists[$municipality] = [];
            foreach ($brgyListStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $municipalityBarangayLists[$municipality][] = [
                    'name' => (string) $row['barangay'],
                    'households' => (int) $row['households'],
                    'residents' => (int) $row['residents'],
                ];
            }
        }
    } catch (Throwable $e) {
        $totalBarangays = 0;
        $totalHouseholds = 0;
        $totalResidents = 0;
        $municipalityMapStats = [];
        $municipalityBarangayLists = [];
    }
$residentInhabitants = 0;
$residentMigrants = 0;
try {
    $resScopeSql = 'SELECT
            COALESCE(SUM(CASE WHEN rm.q36_type_of_resident LIKE \'Non-Migrant%\' THEN 1 ELSE 0 END), 0) AS inhabitants,
            COALESCE(SUM(CASE WHEN rm.q36_type_of_resident LIKE \'Migrant%\' THEN 1 ELSE 0 END), 0) AS migrants
            FROM register_members rm
            INNER JOIN survey_session ss ON ss.session_id = rm.session_id
            INNER JOIN barangay b ON b.barangay_id = ss.barangay_id
            WHERE b.city_municipality_id = :muni_id';
    $muniScopeId = (int) ($muniId ?? $user['city_municipality_id'] ?? 0);
  if ($muniScopeId > 0) {
    $resTypeStmt = db()->prepare($resScopeSql);
    $resTypeStmt->execute([':muni_id' => $muniScopeId]);
    $resTypeRow = $resTypeStmt->fetch(PDO::FETCH_ASSOC);
    if (is_array($resTypeRow)) {
        $residentInhabitants = (int) ($resTypeRow['inhabitants'] ?? 0);
        $residentMigrants = (int) ($resTypeRow['migrants'] ?? 0);
    }
  }
} catch (Throwable $e) {
    $residentInhabitants = 0;
    $residentMigrants = 0;
}
    $brgyRows = [];
    $brgyList = $municipalityBarangayLists[$municipality] ?? [];
    foreach ($brgyList as $row) {
        $brgyRows[] = [
            'name' => (string) ($row['name'] ?? ''),
            'households' => (int) ($row['households'] ?? 0),
            'residents' => (int) ($row['residents'] ?? 0),
        ];
    }
    $avgHhPerBrgy = $totalBarangays > 0 ? round($totalHouseholds / $totalBarangays, 1) : 0.0;
    $avgResPerBrgy = $totalBarangays > 0 ? round($totalResidents / $totalBarangays, 1) : 0.0;
    $muniLabel = $municipality !== '' ? $municipality : 'Your municipality';

    $kpiModalPayload = [
        'barangay' => [
            'title' => 'Total Barangays',
            'count' => $totalBarangays,
            'subtitle' => 'Barangays · ' . $muniLabel,
            'href' => $urlBarangayStats,
            'accent' => 'red',
            'summary' => 'Barangays under ' . $muniLabel . ' with registration coverage.',
            'metrics' => [
                ['label' => 'Municipality', 'value' => $muniLabel],
                ['label' => 'Households (municipality)', 'value' => number_format($totalHouseholds)],
            ],
            'listTitle' => 'Barangays in ' . $muniLabel,
            'list' => array_map(static function (array $row): array {
                return [
                    'title' => $row['name'],
                    'meta' => number_format($row['households']) . ' households · '
                        . number_format($row['residents']) . ' residents',
                ];
            }, $brgyRows),
        ],
        'household' => [
            'title' => 'Total Households',
            'count' => $totalHouseholds,
            'subtitle' => 'Registered household profiles',
            'href' => $urlHouseholdRegistry,
            'accent' => 'gold',
            'summary' => 'Household profiles registered in ' . $muniLabel . '.',
            'metrics' => [
                ['label' => 'Barangays', 'value' => number_format($totalBarangays)],
                ['label' => 'Avg. per barangay', 'value' => (string) $avgHhPerBrgy],
            ],
            'listTitle' => 'Households by barangay',
            'list' => array_map(static function (array $row): array {
                return [
                    'title' => $row['name'],
                    'meta' => number_format($row['households']) . ' households',
                ];
            }, $brgyRows),
        ],
        'resident' => [
            'title' => 'Total Residents',
            'count' => $totalResidents,
            'subtitle' => 'Inhabitants and migrants on record',
            'href' => $urlTotalResidents,
            'accent' => 'navy',
            'summary' => 'Registered members in ' . $muniLabel . ' — inhabitants and migrants.',
            'metrics' => [
                ['label' => 'Inhabitants', 'value' => number_format($residentInhabitants)],
                ['label' => 'Migrants', 'value' => number_format($residentMigrants)],
            ],
            'listTitle' => 'Residents by barangay',
            'list' => array_map(static function (array $row): array {
                return [
                    'title' => $row['name'],
                    'meta' => number_format($row['residents']) . ' residents',
                ];
            }, $brgyRows),
        ],
    ];