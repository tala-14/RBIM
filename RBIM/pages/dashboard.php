<?php
require_once __DIR__ . '/../login.php';

$user = require_login();
$role = (string) ($user['role'] ?? '');

if ($role !== 'super_admin' && $role !== 'muni_admin' && $role !== 'admin') {
    redirect(app_url('index.php'));
}

$urlCityStats = app_url('pages/city-municipality/statistics.php');
$urlBarangayStats = app_url('pages/barangay/statistics.php');
$urlReportsStats = app_url('pages/reports/statistics.php');
$urlHouseholdRegistry = app_url(
    $role === 'admin'
        ? 'pages/household_list.php'
        : 'pages/barangay/household_registry.php'
);
$urlTotalResidents = app_url('pages/barangay/total_residents.php');

$isSuperAdmin = $role === 'super_admin';
$isMuniAdmin = $role === 'muni_admin';
$isBarangayAdmin = $role === 'admin';
$showKpiModals = $isSuperAdmin || $isMuniAdmin || $isBarangayAdmin;
$user_name = user_display_name($user);
$user_initials = user_initials($user);
$logo = app_url('assets/img/system-logo.jpg');
$css = app_url('assets/css/dashboard.css');
$logout = app_url('logout.php');
$activeNav = 'dashboard';

if ($isSuperAdmin) {
    $page_title = 'Super Admin Dashboard';
    $role_label = 'Super Administrator';
    $pageHeading = 'Dashboard';
    $pageSubheading = 'Province of Siquijor · CPD – Negros Island Region';
    $mapCss = app_url('maps/siquijor-map.css');
    $mapJs = app_url('maps/siquijor-map.js');
    $mapLeafletCss = app_url('maps/vendor/leaflet/leaflet.css');
    $mapLeafletJs = app_url('maps/vendor/leaflet/leaflet.js');
    $mapGeo = app_url('maps/siquijor-municipalities.geojson');
    $mapBarangayGeo = app_url('maps/siquijor-barangays.geojson');
    $mapGeoJsonInline = '{}';
    $mapBarangayGeoJsonInline = '{}';
    $geoFile = __DIR__ . '/../maps/siquijor-municipalities.geojson';
    $brgyGeoFile = __DIR__ . '/../maps/siquijor-barangays.geojson';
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
} elseif ($isMuniAdmin) {
    $page_title = 'Municipality Admin Dashboard';
    $role_label = role_label('muni_admin');
    $municipality = (string) ($user['municipality'] ?? 'Unassigned municipality');
    $pageHeading = 'Dashboard';
    $pageSubheading = '';
    $muniId = (int) ($user['city_municipality_id'] ?? 0);
    $totalBarangays = 0;
    $totalHouseholds = 0;
    $totalResidents = 0;
    $mapCss = app_url('maps/siquijor-map.css');
    $mapJs = app_url('maps/siquijor-map.js');
    $mapLeafletCss = app_url('maps/vendor/leaflet/leaflet.css');
    $mapLeafletJs = app_url('maps/vendor/leaflet/leaflet.js');
    $mapGeo = app_url('maps/siquijor-municipalities.geojson');
    $mapBarangayGeo = app_url('maps/siquijor-barangays.geojson');
    $mapGeoJsonInline = '{}';
    $mapBarangayGeoJsonInline = '{}';
    $municipalityMapStats = [];
    $municipalityBarangayLists = [];
    $geoFile = __DIR__ . '/../maps/siquijor-municipalities.geojson';
    $brgyGeoFile = __DIR__ . '/../maps/siquijor-barangays.geojson';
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
} else {
    $page_title = 'Admin Dashboard';
    $role_label = role_label('admin');
    $barangay = $user['barangay'] ?: 'Unassigned barangay';
    $pageHeading = 'Dashboard';
    $pageSubheading = $barangay;
    $barangayId = (int) ($user['barangay_id'] ?? 0);
    $brgyTotalHouseholds = 0;
    $brgyTotalResidents = 0;
    $brgyTotalInhabitants = 0;
    $brgyTotalMigrants = 0;

    if ($barangayId > 0) {
        try {
            $pdo = db();
            $hhStmt = $pdo->prepare('SELECT COUNT(*) FROM households WHERE barangay_id = :bid');
            $hhStmt->execute([':bid' => $barangayId]);
            $brgyTotalHouseholds = (int) $hhStmt->fetchColumn();

            $resStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM register_members rm
                 INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                 WHERE ss.barangay_id = :bid'
            );
            $resStmt->execute([':bid' => $barangayId]);
            $brgyTotalResidents = (int) $resStmt->fetchColumn();

            $typeStmt = $pdo->prepare(
                'SELECT
                    COALESCE(SUM(CASE WHEN rm.q36_type_of_resident LIKE \'Non-Migrant%\' THEN 1 ELSE 0 END), 0) AS inhabitants,
                    COALESCE(SUM(CASE WHEN rm.q36_type_of_resident LIKE \'Migrant%\' THEN 1 ELSE 0 END), 0) AS migrants
                 FROM register_members rm
                 INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                 WHERE ss.barangay_id = :bid'
            );
            $typeStmt->execute([':bid' => $barangayId]);
            $typeRow = $typeStmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($typeRow)) {
                $brgyTotalInhabitants = (int) ($typeRow['inhabitants'] ?? 0);
                $brgyTotalMigrants = (int) ($typeRow['migrants'] ?? 0);
            }
        } catch (Throwable $e) {
            $brgyTotalHouseholds = 0;
            $brgyTotalResidents = 0;
            $brgyTotalInhabitants = 0;
            $brgyTotalMigrants = 0;
        }
    }
}

$residentInhabitants = 0;
$residentMigrants = 0;
if ($isSuperAdmin || $isMuniAdmin) {
    try {
        $resScopeSql = 'SELECT
            COALESCE(SUM(CASE WHEN rm.q36_type_of_resident LIKE \'Non-Migrant%\' THEN 1 ELSE 0 END), 0) AS inhabitants,
            COALESCE(SUM(CASE WHEN rm.q36_type_of_resident LIKE \'Migrant%\' THEN 1 ELSE 0 END), 0) AS migrants
            FROM register_members rm';
        $resParams = [];
        if ($isMuniAdmin) {
            $muniScopeId = (int) ($muniId ?? $user['city_municipality_id'] ?? 0);
            if ($muniScopeId <= 0) {
                throw new RuntimeException('Municipality not assigned');
            }
            $resScopeSql .= ' INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                INNER JOIN barangay b ON b.barangay_id = ss.barangay_id
                WHERE b.city_municipality_id = :muni_id';
            $resParams[':muni_id'] = $muniScopeId;
        }
        $resTypeStmt = db()->prepare($resScopeSql);
        $resTypeStmt->execute($resParams);
        $resTypeRow = $resTypeStmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($resTypeRow)) {
            $residentInhabitants = (int) ($resTypeRow['inhabitants'] ?? 0);
            $residentMigrants = (int) ($resTypeRow['migrants'] ?? 0);
        }
    } catch (Throwable $e) {
        $residentInhabitants = 0;
        $residentMigrants = 0;
    }
}

$kpiModalPayload = [];
if ($isSuperAdmin) {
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
} elseif ($isMuniAdmin) {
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
} elseif ($isBarangayAdmin) {
    $brgyLabel = $barangay !== '' ? $barangay : 'Your barangay';
    $urlResidentsInhabitant = app_url('pages/barangay/total_residents.php?' . http_build_query(['status' => 'inhabitant']));
    $urlResidentsMigrant = app_url('pages/barangay/total_residents.php?' . http_build_query(['status' => 'migrant']));
    $kpiModalPayload = [
        'household' => [
            'title' => 'Total Households',
            'count' => $brgyTotalHouseholds,
            'subtitle' => 'Household list · ' . $brgyLabel,
            'href' => $urlHouseholdRegistry,
            'accent' => 'gold',
            'summary' => 'Registered household profiles recorded in ' . $brgyLabel . '. Open the household list to view or manage records.',
            'metrics' => [
                ['label' => 'Barangay', 'value' => $brgyLabel],
                ['label' => 'Residents on record', 'value' => number_format($brgyTotalResidents)],
            ],
            'listTitle' => '',
            'list' => [],
        ],
        'resident' => [
            'title' => 'Total Residents',
            'count' => $brgyTotalResidents,
            'subtitle' => 'Registered residents · ' . $brgyLabel,
            'href' => $urlTotalResidents,
            'accent' => 'navy',
            'summary' => 'All registered members in ' . $brgyLabel . ', including inhabitants and migrants.',
            'metrics' => [
                ['label' => 'Inhabitants', 'value' => number_format($brgyTotalInhabitants)],
                ['label' => 'Migrants', 'value' => number_format($brgyTotalMigrants)],
            ],
            'listTitle' => '',
            'list' => [],
        ],
        'inhabitant' => [
            'title' => 'Total Inhabitants',
            'count' => $brgyTotalInhabitants,
            'subtitle' => 'Inhabitants · ' . $brgyLabel,
            'href' => $urlResidentsInhabitant,
            'accent' => 'blue',
            'summary' => 'Residents classified as inhabitants (Q36 non-migrant / length of stay over 5 years) in ' . $brgyLabel . '.',
            'metrics' => [
                ['label' => 'Barangay', 'value' => $brgyLabel],
                ['label' => 'All residents', 'value' => number_format($brgyTotalResidents)],
            ],
            'listTitle' => '',
            'list' => [],
        ],
        'migrant' => [
            'title' => 'Total Migrants',
            'count' => $brgyTotalMigrants,
            'subtitle' => 'Migrants · ' . $brgyLabel,
            'href' => $urlResidentsMigrant,
            'accent' => 'red',
            'summary' => 'Residents classified as migrants (Q36 migrant / stay between 6 months and 5 years) in ' . $brgyLabel . '.',
            'metrics' => [
                ['label' => 'Barangay', 'value' => $brgyLabel],
                ['label' => 'All residents', 'value' => number_format($brgyTotalResidents)],
            ],
            'listTitle' => '',
            'list' => [],
        ],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($page_title); ?> — RBIM</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo htmlspecialchars($css); ?>">
  <link rel="stylesheet" href="<?php echo htmlspecialchars(app_url('assets/css/admin-forms.css')); ?>">
  <?php if ($isSuperAdmin || $isMuniAdmin): ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapLeafletCss); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($mapCss); ?>">
  <?php endif; ?>
</head>
<body>
  <div class="overlay" id="sidebar-overlay" hidden></div>

  <div class="app">
    <?php require __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="main">
      <?php require __DIR__ . '/../includes/topbar.php'; ?>

      <main class="content">
        <?php if ($isSuperAdmin): ?>
          <section class="stats-grid kpi-4" aria-label="Key performance indicators">
            <article class="stat-card kpi-blue stat-card--interactive" data-kpi="city" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total City / Municipality — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total City / Municipality</p>
                  <p class="stat-value"><?php echo number_format($totalCities); ?></p>
                </div>
                <div class="stat-icon blue" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Municipalities · Province of Siquijor</button></p>
            </article>

            <article class="stat-card kpi-red stat-card--interactive" data-kpi="barangay" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Barangays — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Barangays</p>
                  <p class="stat-value"><?php echo number_format($totalBarangays); ?></p>
                </div>
                <div class="stat-icon red" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Barangays · Province of Siquijor</button></p>
            </article>

            <article class="stat-card kpi-gold stat-card--interactive" data-kpi="household" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Households — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Households</p>
                  <p class="stat-value"><?php echo number_format($totalHouseholds); ?></p>
                </div>
                <div class="stat-icon gold" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Registered household profiles</button></p>
            </article>

            <article class="stat-card kpi-navy stat-card--interactive" data-kpi="resident" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Residents — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Residents</p>
                  <p class="stat-value"><?php echo number_format($totalResidents); ?></p>
                </div>
                <div class="stat-icon navy" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Inhabitants and migrants on record</button></p>
            </article>
          </section>

          <section class="rbim-map-panel" aria-label="Siquijor municipality map">
            <div class="rbim-map-head">
              <div class="rbim-map-head-main">
                <span class="rbim-map-head-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                  <p class="rbim-map-kicker">Geographic overview</p>
                  <h2>Province of Siquijor</h2>
                  <p>CyclOSM map of Siquijor — click a municipality for coverage stats.</p>
                </div>
              </div>
              <div class="rbim-map-head-meta">
                <button type="button" class="rbim-map-reset" id="rbim-map-reset" title="Reset map view">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                  Reset view
                </button>
              </div>
            </div>
            <div class="rbim-map-layout">
              <div class="rbim-map-stage">
                <div
                  id="rbim-siquijor-map"
                  class="rbim-map-canvas is-loading"
                  data-geojson="<?php echo htmlspecialchars($mapGeo); ?>"
                  data-barangay-geojson="<?php echo htmlspecialchars($mapBarangayGeo); ?>"
                  data-stats="<?php echo htmlspecialchars(json_encode($municipalityMapStats, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                  data-barangays="<?php echo htmlspecialchars(json_encode($municipalityBarangayLists, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                ></div>
                <div class="rbim-map-loading" id="rbim-map-loading" aria-live="polite">Loading map…</div>
                <div class="rbim-map-hint" id="rbim-map-hint">CyclOSM · click a municipality</div>
                <div class="rbim-map-float" id="rbim-map-float" hidden>
                  <div class="rbim-map-float-head" id="rbim-map-float-drag">
                    <div>
                      <p class="rbim-map-float-kicker">Municipality · drag / resize</p>
                      <h3 id="rbim-map-float-title">—</h3>
                    </div>
                    <button type="button" class="rbim-map-float-close" id="rbim-map-float-close" aria-label="Close municipality details">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                  </div>
                  <div class="rbim-map-float-metrics" id="rbim-map-float-metrics"></div>
                  <div class="rbim-map-float-list-wrap">
                    <p class="rbim-map-float-list-title">Barangay list</p>
                    <ul class="rbim-map-float-list" id="rbim-map-float-list"></ul>
                  </div>
                  <div class="rbim-map-float-resize" id="rbim-map-float-resize" title="Drag to resize" aria-hidden="true"></div>
                </div>
              </div>
              <aside class="rbim-map-side">
                <div class="rbim-map-selected" id="rbim-map-selected">
                  <p class="rbim-map-selected-label">Selected area</p>
                  <h3 id="rbim-map-selected-name">Province overview</h3>
                  <p id="rbim-map-selected-sub">CyclOSM view · click a municipality</p>
                  <div class="rbim-map-selected-grid" id="rbim-map-selected-grid">
                    <div><span>Barangays</span><strong><?php echo number_format($totalBarangays); ?></strong></div>
                    <div><span>Households</span><strong><?php echo number_format($totalHouseholds); ?></strong></div>
                    <div><span>Residents</span><strong><?php echo number_format($totalResidents); ?></strong></div>
                  </div>
                </div>
                <h3 class="rbim-map-side-title">Municipalities</h3>
                <div class="rbim-map-legend" id="rbim-map-legend"></div>
              </aside>
            </div>
          </section>
        <?php elseif ($isMuniAdmin): ?>
          <section class="stats-grid kpi-3" aria-label="Municipality key performance indicators">
            <article class="stat-card kpi-red stat-card--interactive" data-kpi="barangay" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Barangays — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Barangays</p>
                  <p class="stat-value"><?php echo number_format($totalBarangays); ?></p>
                </div>
                <div class="stat-icon red" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
                </div>
              </div>
              <p class="stat-foot">Barangays · <?php echo htmlspecialchars($municipality); ?></p>
            </article>

            <article class="stat-card kpi-gold stat-card--interactive" data-kpi="household" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Households — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Households</p>
                  <p class="stat-value"><?php echo number_format($totalHouseholds); ?></p>
                </div>
                <div class="stat-icon gold" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Registered household profiles</button></p>
            </article>

            <article class="stat-card kpi-navy stat-card--interactive" data-kpi="resident" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Residents — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Residents</p>
                  <p class="stat-value"><?php echo number_format($totalResidents); ?></p>
                </div>
                <div class="stat-icon navy" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Inhabitants and migrants on record</button></p>
            </article>
          </section>

          <section class="rbim-map-panel rbim-map-panel--muni" aria-label="Municipality geographic overview">
            <div class="rbim-map-head">
              <div class="rbim-map-head-main">
                <span class="rbim-map-head-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                  <p class="rbim-map-kicker">Geographic overview</p>
                  <h2><?php echo htmlspecialchars($municipality); ?></h2>
                  <p>CyclOSM map of your municipality — click a barangay for coverage stats.</p>
                </div>
              </div>
              <div class="rbim-map-head-meta">
                <button type="button" class="rbim-map-reset" id="rbim-map-reset" title="Reset map view">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                  Reset view
                </button>
              </div>
            </div>
            <div class="rbim-map-layout rbim-map-layout--muni">
              <div class="rbim-map-stage">
                <div
                  id="rbim-siquijor-map"
                  class="rbim-map-canvas is-loading"
                  data-geojson="<?php echo htmlspecialchars($mapGeo); ?>"
                  data-barangay-geojson="<?php echo htmlspecialchars($mapBarangayGeo); ?>"
                  data-focus-municipality="<?php echo htmlspecialchars($municipality); ?>"
                  data-municipality="<?php echo htmlspecialchars($municipality); ?>"
                  data-stats="<?php echo htmlspecialchars(json_encode($municipalityMapStats, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                  data-barangays="<?php echo htmlspecialchars(json_encode($municipalityBarangayLists, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                ></div>
                <div class="rbim-map-loading" id="rbim-map-loading" aria-live="polite">Loading map…</div>
                <div class="rbim-map-hint" id="rbim-map-hint">CyclOSM · click a barangay</div>
                <div class="rbim-map-float rbim-map-float--muni" id="rbim-map-float" hidden>
                  <div class="rbim-map-float-head" id="rbim-map-float-drag">
                    <div>
                      <p class="rbim-map-float-kicker">Municipality · drag / resize</p>
                      <h3 id="rbim-map-float-title">—</h3>
                    </div>
                    <button type="button" class="rbim-map-float-close" id="rbim-map-float-close" aria-label="Close municipality details" hidden>
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                  </div>
                  <div class="rbim-map-float-metrics" id="rbim-map-float-metrics"></div>
                  <div class="rbim-map-float-list-wrap">
                    <p class="rbim-map-float-list-title">Barangay list</p>
                    <ul class="rbim-map-float-list" id="rbim-map-float-list"></ul>
                  </div>
                  <div class="rbim-map-float-resize" id="rbim-map-float-resize" title="Drag to resize" aria-hidden="true"></div>
                </div>
              </div>
            </div>
          </section>
        <?php else: ?>
          <section class="stats-grid kpi-4" aria-label="Barangay key performance indicators">
            <article class="stat-card kpi-gold stat-card--interactive" data-kpi="household" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Households — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Households</p>
                  <p class="stat-value"><?php echo number_format($brgyTotalHouseholds); ?></p>
                </div>
                <div class="stat-icon gold" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Household registry · <?php echo htmlspecialchars($barangay); ?></button></p>
            </article>

            <article class="stat-card kpi-navy stat-card--interactive" data-kpi="resident" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Residents — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Residents</p>
                  <p class="stat-value"><?php echo number_format($brgyTotalResidents); ?></p>
                </div>
                <div class="stat-icon navy" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Registered residents · <?php echo htmlspecialchars($barangay); ?></button></p>
            </article>

            <article class="stat-card kpi-blue stat-card--interactive" data-kpi="inhabitant" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Inhabitants — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Inhabitants</p>
                  <p class="stat-value"><?php echo number_format($brgyTotalInhabitants); ?></p>
                </div>
                <div class="stat-icon blue" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Inhabitants · <?php echo htmlspecialchars($barangay); ?></button></p>
            </article>

            <article class="stat-card kpi-red stat-card--interactive" data-kpi="migrant" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Migrants — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Migrants</p>
                  <p class="stat-value"><?php echo number_format($brgyTotalMigrants); ?></p>
                </div>
                <div class="stat-icon red" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Migrants · <?php echo htmlspecialchars($barangay); ?></button></p>
            </article>
          </section>
        <?php endif; ?>
      </main>
    </div>
  </div>

  <?php if ($showKpiModals): ?>
    <div class="kpi-modal-backdrop" id="kpi-modal-backdrop" hidden>
      <div class="kpi-modal" id="kpi-modal" role="dialog" aria-modal="true" aria-labelledby="kpi-modal-title">
        <div class="kpi-modal-head" id="kpi-modal-head">
          <div>
            <p class="kpi-modal-kicker" id="kpi-modal-kicker">Category preview</p>
            <h2 class="kpi-modal-title" id="kpi-modal-title">—</h2>
            <p class="kpi-modal-sub" id="kpi-modal-sub"></p>
          </div>
          <button type="button" class="kpi-modal-close" id="kpi-modal-close" aria-label="Close preview">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
          </button>
        </div>
        <div class="kpi-modal-body">
          <p class="kpi-modal-count" id="kpi-modal-count" aria-label="Total count">0</p>
          <p class="kpi-modal-summary" id="kpi-modal-summary"></p>
          <dl class="kpi-modal-metrics" id="kpi-modal-metrics"></dl>
          <div class="kpi-modal-list-wrap" id="kpi-modal-list-wrap" hidden>
            <p class="kpi-modal-list-title" id="kpi-modal-list-title"></p>
            <ul class="kpi-modal-list" id="kpi-modal-list"></ul>
          </div>
        </div>
        <div class="kpi-modal-foot kpi-modal-foot--split">
          <button type="button" class="kpi-modal-btn kpi-modal-cancel" id="kpi-modal-cancel">Cancel</button>
          <a class="kpi-modal-btn" id="kpi-modal-view" href="#">View Full Page</a>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php require __DIR__ . '/../includes/scripts.php'; ?>
  <?php if ($isSuperAdmin || $isMuniAdmin): ?>
    <script>
      window.RBIM_SIQUIJOR_GEOJSON = <?php echo $mapGeoJsonInline; ?>;
      window.RBIM_SIQUIJOR_BARANGAY_GEOJSON = <?php echo $mapBarangayGeoJsonInline; ?>;
    </script>
    <script src="<?php echo htmlspecialchars($mapLeafletJs); ?>"></script>
    <script src="<?php echo htmlspecialchars($mapJs); ?>"></script>
  <?php endif; ?>
  <?php if ($showKpiModals): ?>
    <script>
      window.RBIM_KPI_MODALS = <?php echo json_encode($kpiModalPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>
    <script>
      (function () {
        var modalData = window.RBIM_KPI_MODALS || {};
        var backdrop = document.getElementById('kpi-modal-backdrop');
        var modal = document.getElementById('kpi-modal');
        if (!backdrop || !modal) return;

        var head = document.getElementById('kpi-modal-head');
        var kicker = document.getElementById('kpi-modal-kicker');
        var titleEl = document.getElementById('kpi-modal-title');
        var subEl = document.getElementById('kpi-modal-sub');
        var countEl = document.getElementById('kpi-modal-count');
        var summaryEl = document.getElementById('kpi-modal-summary');
        var metricsEl = document.getElementById('kpi-modal-metrics');
        var listWrap = document.getElementById('kpi-modal-list-wrap');
        var listTitle = document.getElementById('kpi-modal-list-title');
        var listEl = document.getElementById('kpi-modal-list');
        var viewBtn = document.getElementById('kpi-modal-view');
        var closeBtn = document.getElementById('kpi-modal-close');
        var accentClasses = ['kpi-modal-head--blue', 'kpi-modal-head--red', 'kpi-modal-head--gold', 'kpi-modal-head--navy'];
        var countClasses = ['kpi-modal-count--blue', 'kpi-modal-count--red', 'kpi-modal-count--gold', 'kpi-modal-count--navy'];
        var closing = false;
        var lastFocus = null;
        var listLimit = 10;

        function formatCount(n) {
          var num = Number(n);
          if (!isFinite(num)) return '0';
          return num.toLocaleString('en-PH');
        }

        function setAccent(accent) {
          var map = { blue: 0, red: 1, gold: 2, navy: 3 };
          var idx = map[accent] != null ? map[accent] : 0;
          accentClasses.forEach(function (c, i) {
            head.classList.toggle(c, i === idx);
          });
          countClasses.forEach(function (c, i) {
            countEl.classList.toggle(c, i === idx);
          });
        }

        function renderMetrics(metrics) {
          metricsEl.innerHTML = '';
          if (!metrics || !metrics.length) {
            metricsEl.hidden = true;
            return;
          }
          metricsEl.hidden = false;
          metrics.forEach(function (row) {
            var dt = document.createElement('dt');
            dt.textContent = row.label || '';
            var dd = document.createElement('dd');
            dd.textContent = row.value || '';
            metricsEl.appendChild(dt);
            metricsEl.appendChild(dd);
          });
        }

        function renderList(payload) {
          var items = payload.list || [];
          listEl.innerHTML = '';
          if (!items.length) {
            listWrap.hidden = true;
            return;
          }
          listWrap.hidden = false;
          listTitle.textContent = payload.listTitle || 'Details';
          var shown = items.slice(0, listLimit);
          shown.forEach(function (item) {
            var li = document.createElement('li');
            var strong = document.createElement('strong');
            strong.textContent = item.title || '—';
            var span = document.createElement('span');
            span.textContent = item.meta || '';
            li.appendChild(strong);
            li.appendChild(span);
            listEl.appendChild(li);
          });
          if (items.length > listLimit) {
            var more = document.createElement('li');
            more.className = 'kpi-modal-list-more';
            more.textContent = '+' + (items.length - listLimit) + ' more on the full page';
            listEl.appendChild(more);
          }
        }

        function populate(key) {
          var data = modalData[key];
          if (!data) return;
          setAccent(data.accent || 'blue');
          kicker.textContent = 'Category preview';
          titleEl.textContent = data.title || '—';
          subEl.textContent = data.subtitle || '';
          countEl.textContent = formatCount(data.count);
          summaryEl.textContent = data.summary || '';
          renderMetrics(data.metrics);
          renderList(data);
          viewBtn.href = data.href || '#';
        }

        function openModal(key) {
          if (!modalData[key] || closing) return;
          populate(key);
          lastFocus = document.activeElement;
          backdrop.hidden = false;
          document.body.classList.add('kpi-modal-open');
          requestAnimationFrame(function () {
            backdrop.classList.add('is-open');
          });
          closeBtn.focus();
        }

        function finishClose() {
          backdrop.hidden = true;
          backdrop.classList.remove('is-closing');
          closing = false;
          document.body.classList.remove('kpi-modal-open');
          if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
          }
        }

        function closeModal() {
          if (backdrop.hidden || closing || !backdrop.classList.contains('is-open')) return;
          closing = true;
          backdrop.classList.remove('is-open');
          backdrop.classList.add('is-closing');
          window.setTimeout(finishClose, 280);
        }

        document.querySelectorAll('.stat-card--interactive[data-kpi]').forEach(function (card) {
          var kpiKey = card.getAttribute('data-kpi');
          card.addEventListener('click', function () {
            openModal(kpiKey);
          });
          card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              openModal(kpiKey);
            }
          });
          card.querySelectorAll('.stat-foot-link').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
              e.stopPropagation();
              openModal(kpiKey);
            });
          });
        });

        closeBtn.addEventListener('click', closeModal);
        var cancelBtn = document.getElementById('kpi-modal-cancel');
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        backdrop.addEventListener('click', function (e) {
          if (e.target === backdrop) closeModal();
        });
        modal.addEventListener('click', function (e) {
          e.stopPropagation();
        });

        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape' && backdrop.classList.contains('is-open')) {
            closeModal();
          }
        });
      })();
    </script>
  <?php endif; ?>
</body>
</html>
