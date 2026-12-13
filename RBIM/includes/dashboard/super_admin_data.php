<?php

$page_title = 'Super Admin Dashboard';
$role_label = 'Super Administrator';
$pageHeading = 'Dashboard';
$pageSubheading = 'Province of Siquijor · CPD – Negros Island Region';

$showFullscreenBtn = false;
$dashboardMainId = 'dashboard-main';
$dashboardIncludeMap = true;

$css = app_url('assets/css/dashboard-super-admin.css?v=' . filemtime(__DIR__ . '/../../assets/css/dashboard-super-admin.css'));
$mapCss = app_url('maps/super-admin-dashboard-map.css?v=' . filemtime(__DIR__ . '/../../maps/super-admin-dashboard-map.css'));
$mapJs = app_url('maps/super-admin-dashboard-map.js?v=' . filemtime(__DIR__ . '/../../maps/super-admin-dashboard-map.js'));
$mapLeafletCss = app_url('maps/vendor/leaflet/leaflet.css');
$mapLeafletJs = app_url('maps/vendor/leaflet/leaflet.js');
$mapGeo = app_url('maps/siquijor-municipalities.geojson');
$mapBarangayGeo = app_url('maps/siquijor-barangays.geojson');
$mapGeoJsonInline = '{}';
$mapBarangayGeoJsonInline = '{}';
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

$municipalityMapStats = [];
$municipalityBarangayLists = [];

try {
    $pdo = db();
    $totalCities = (int) $pdo->query('SELECT COUNT(*) FROM city_municipality')->fetchColumn();
        $totalBarangays = (int) $pdo->query('SELECT COUNT(*) FROM barangay')->fetchColumn();
        $totalHouseholds = (int) $pdo->query('SELECT COUNT(*) FROM households')->fetchColumn();
        $totalResidents = (int) $pdo->query('SELECT COUNT(*) FROM register_members')->fetchColumn();

        $munStatsStmt = $pdo->query(
            "SELECT
                cm.name AS municipality,
                COUNT(DISTINCT b.barangay_id) AS barangays,
                COUNT(DISTINCT h.id) AS households,
                (
                    SELECT COUNT(*)
                    FROM register_members rm
                    INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                    INNER JOIN barangay b2 ON b2.barangay_id = ss.barangay_id
                    WHERE b2.city_municipality_id = cm.city_municipality_id
                ) AS residents
             FROM city_municipality cm
             LEFT JOIN barangay b ON b.city_municipality_id = cm.city_municipality_id
             LEFT JOIN households h ON h.barangay_id = b.barangay_id
             GROUP BY cm.city_municipality_id, cm.name
             ORDER BY cm.name ASC"
        );
        foreach ($munStatsStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $municipalityMapStats[(string) $row['municipality']] = [
                'barangays' => (int) $row['barangays'],
                'households' => (int) $row['households'],
                'residents' => (int) $row['residents'],
            ];
        }

        $brgyListStmt = $pdo->query(
            "SELECT
                cm.name AS municipality,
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
             GROUP BY b.barangay_id, b.barangay, cm.name
             ORDER BY cm.name ASC, b.barangay ASC"
        );
        foreach ($brgyListStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $munName = (string) $row['municipality'];
            if (!isset($municipalityBarangayLists[$munName])) {
                $municipalityBarangayLists[$munName] = [];
            }
            $municipalityBarangayLists[$munName][] = [
                'name' => (string) $row['barangay'],
                'households' => (int) $row['households'],
                'residents' => (int) $row['residents'],
            ];
        }
    } catch (Throwable $e) {
        $totalCities = 0;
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
            FROM register_members rm';
    $resTypeStmt = db()->prepare($resScopeSql);
    $resTypeStmt->execute();
    $resTypeRow = $resTypeStmt->fetch(PDO::FETCH_ASSOC);
    if (is_array($resTypeRow)) {
        $residentInhabitants = (int) ($resTypeRow['inhabitants'] ?? 0);
        $residentMigrants = (int) ($resTypeRow['migrants'] ?? 0);
    }
} catch (Throwable $e) {
    $residentInhabitants = 0;
    $residentMigrants = 0;
}


    $munRows = [];
    foreach ($municipalityMapStats as $name => $stats) {
        $munRows[] = [
            'name' => (string) $name,
            'barangays' => (int) ($stats['barangays'] ?? 0),
            'households' => (int) ($stats['households'] ?? 0),
            'residents' => (int) ($stats['residents'] ?? 0),
        ];
    }
    usort($munRows, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
    $avgBrgyPerMun = $totalCities > 0 ? round($totalBarangays / $totalCities, 1) : 0.0;

    $kpiModalPayload = [
        'city' => [
            'title' => 'Total City / Municipality',
            'count' => $totalCities,
            'subtitle' => 'Municipalities · Province of Siquijor',
            'href' => $urlCityStats,
            'accent' => 'blue',
            'summary' => 'Cities and municipalities covered by RBIM in the Province of Siquijor.',
            'metrics' => [
                ['label' => 'Province', 'value' => 'Siquijor'],
                ['label' => 'Barangays (province)', 'value' => number_format($totalBarangays)],
            ],
            'listTitle' => 'Municipality coverage',
            'list' => array_map(static function (array $row): array {
                return [
                    'title' => $row['name'],
                    'meta' => number_format($row['barangays']) . ' barangays',
                ];
            }, $munRows),
        ],
        'barangay' => [
            'title' => 'Total Barangays',
            'count' => $totalBarangays,
            'subtitle' => 'Barangays · Province of Siquijor',
            'href' => $urlBarangayStats,
            'accent' => 'red',
            'summary' => 'Barangay units with linked household registration and survey data.',
            'metrics' => [
                ['label' => 'Municipalities', 'value' => number_format($totalCities)],
                ['label' => 'Avg. per municipality', 'value' => (string) $avgBrgyPerMun],
            ],
            'listTitle' => 'Barangays by municipality',
            'list' => array_map(static function (array $row): array {
                return [
                    'title' => $row['name'],
                    'meta' => number_format($row['barangays']) . ' barangays',
                ];
            }, $munRows),
        ],
        'household' => [
            'title' => 'Total Households',
            'count' => $totalHouseholds,
            'subtitle' => 'Registered household profiles',
            'href' => $urlHouseholdRegistry,
            'accent' => 'gold',
            'summary' => 'Household profiles recorded through barangay surveys province-wide.',
            'metrics' => [
                ['label' => 'Barangays', 'value' => number_format($totalBarangays)],
                ['label' => 'Residents on record', 'value' => number_format($totalResidents)],
            ],
            'listTitle' => 'Households by municipality',
            'list' => array_map(static function (array $row): array {
                return [
                    'title' => $row['name'],
                    'meta' => number_format($row['households']) . ' households',
                ];
            }, $munRows),
        ],
        'resident' => [
            'title' => 'Total Residents',
            'count' => $totalResidents,
            'subtitle' => 'Inhabitants and migrants on record',
            'href' => $urlTotalResidents,
            'accent' => 'navy',
            'summary' => 'Registered members classified as inhabitants (permanent) or migrants (transferred).',
            'metrics' => [
                ['label' => 'Inhabitants', 'value' => number_format($residentInhabitants)],
                ['label' => 'Migrants', 'value' => number_format($residentMigrants)],
            ],
            'listTitle' => 'Residents by municipality',
            'list' => array_map(static function (array $row): array {
                return [
                    'title' => $row['name'],
                    'meta' => number_format($row['residents']) . ' residents',
                ];
            }, $munRows),
        ],
    ];
