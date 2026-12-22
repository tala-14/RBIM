<?php

require_once __DIR__ . '/../purok_registry.php';

$role = (string) ($user['role'] ?? '');
$barangayId = (int) ($user['barangay_id'] ?? 0);
$showFullscreenBtn = false;
$dashboardMainId = 'dashboard-main';
$dashboardBodyClass = 'rbim-barangay-dashboard';
$dashboardIncludeMap = false;
$dashboardIncludeBarangayPurokMap = false;
$dashboardIncludeBarangayPurokPanel = true;

$barangayPurokBaseMapCss = app_url('maps/super-admin-dashboard-map.css?v=' . filemtime(__DIR__ . '/../../maps/super-admin-dashboard-map.css'));
$barangayPurokMapCss = app_url('maps/barangay-purok-map.css?v=' . filemtime(__DIR__ . '/../../maps/barangay-purok-map.css'));
$barangayPurokPanelJs = app_url('maps/barangay-purok-panel.js?v=' . filemtime(__DIR__ . '/../../maps/barangay-purok-panel.js'));
$barangayPurokApiUrl = app_url('pages/barangay/purok_api.php');
$barangayPurokMapGeoJsonInline = '{"type":"FeatureCollection","features":[]}';
$barangayPurokStreetsInline = '[]';
$barangayPurokListInline = '[]';
$barangayMapStatsInline = '{"puroks":0,"households":0,"residents":0}';
$barangayMapViewInline = '{"lat":9.2,"lng":123.5,"zoom":17}';
$barangayBingMapsUrl = '';
if (empty($_SESSION['barangay_purok_csrf'])) {
    $_SESSION['barangay_purok_csrf'] = bin2hex(random_bytes(32));
}
$barangayPurokCsrf = (string) $_SESSION['barangay_purok_csrf'];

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

$totalHouseholds = 0;
$totalResidents = 0;
$totalPuroks = 0;
$residentInhabitants = 0;
$residentMigrants = 0;
$adminHouseholdPreview = [];
$adminResidentPreview = [];
$adminInhabitantPreview = [];
$adminMigrantPreview = [];

if ($barangayId > 0) {
    try {
        $pdo = db();
        $barangayStmt = $pdo->prepare(
            'SELECT b.barangay, cm.name AS municipality, cm.city_municipality_id
             FROM barangay b
             INNER JOIN city_municipality cm ON cm.city_municipality_id = b.city_municipality_id
             WHERE b.barangay_id = :barangay_id
             LIMIT 1'
        );
        $barangayStmt->execute([':barangay_id' => $barangayId]);
        $barangayRow = $barangayStmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($barangayRow)) {
            $barangay = (string) ($barangayRow['barangay'] ?? $barangay);
            $barangayMunicipality = (string) ($barangayRow['municipality'] ?? '');
            $barangayMunicipalityId = (int) ($barangayRow['city_municipality_id'] ?? 0);
            $pageSubheading = $barangay;
        }

        $householdCountStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM survey_session WHERE barangay_id = :barangay_id'
        );
        $householdCountStmt->execute([':barangay_id' => $barangayId]);
        $totalHouseholds = (int) $householdCountStmt->fetchColumn();

        $residentStatsStmt = $pdo->prepare(
            "SELECT
                COUNT(*) AS residents,
                COALESCE(SUM(CASE WHEN rm.q36_type_of_resident LIKE 'Non-Migrant%' THEN 1 ELSE 0 END), 0) AS inhabitants,
                COALESCE(SUM(CASE WHEN rm.q36_type_of_resident LIKE 'Migrant%' THEN 1 ELSE 0 END), 0) AS migrants
             FROM register_members rm
             INNER JOIN survey_session ss ON ss.session_id = rm.session_id
             WHERE ss.barangay_id = :barangay_id"
        );
        $residentStatsStmt->execute([':barangay_id' => $barangayId]);
        $residentStats = $residentStatsStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $totalResidents = (int) ($residentStats['residents'] ?? 0);
        $residentInhabitants = (int) ($residentStats['inhabitants'] ?? 0);
        $residentMigrants = (int) ($residentStats['migrants'] ?? 0);

        $totalPuroks = rbim_purok_count_for_barangay($pdo, $barangayId);

        $householdListStmt = $pdo->prepare(
            "SELECT ss.session_id, ss.household_number, ss.household_head, ss.result,
                    COALESCE(rm.member_count, 0) AS member_count
             FROM survey_session ss
             LEFT JOIN (
                SELECT session_id, COUNT(*) AS member_count
                FROM register_members
                GROUP BY session_id
             ) rm ON rm.session_id = ss.session_id
             WHERE ss.barangay_id = :barangay_id
             ORDER BY ss.session_id DESC
             LIMIT 10"
        );
        $householdListStmt->execute([':barangay_id' => $barangayId]);
        foreach ($householdListStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $number = trim((string) ($row['household_number'] ?? ''));
            $title = trim((string) ($row['household_head'] ?? ''));
            if ($title === '') {
                $title = $number !== '' ? 'Household #' . $number : 'Household record #' . (int) $row['session_id'];
            }
            $adminHouseholdPreview[] = [
                'title' => $title,
                'meta' => ($number !== '' ? 'Household #' . $number : 'Household record')
                    . ' - ' . number_format((int) ($row['member_count'] ?? 0)) . ' members'
                    . ' - ' . (trim((string) ($row['result'] ?? '')) ?: 'Status unavailable'),
            ];
        }

        $fetchResidentPreview = static function (?string $typePattern = null) use ($pdo, $barangayId): array {
            $sql = "SELECT rm.name, rm.q36_type_of_resident, ss.household_number
                    FROM register_members rm
                    INNER JOIN survey_session ss ON ss.session_id = rm.session_id
                    WHERE ss.barangay_id = :barangay_id";
            $params = [':barangay_id' => $barangayId];
            if ($typePattern !== null) {
                $sql .= ' AND rm.q36_type_of_resident LIKE :type_pattern';
                $params[':type_pattern'] = $typePattern;
            }
            $sql .= ' ORDER BY rm.member_id DESC LIMIT 10';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $preview = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $rawType = trim((string) ($row['q36_type_of_resident'] ?? ''));
                if (stripos($rawType, 'Non-Migrant') === 0) {
                    $typeLabel = 'Inhabitant';
                } elseif (stripos($rawType, 'Migrant') === 0) {
                    $typeLabel = 'Migrant';
                } else {
                    $typeLabel = 'Resident';
                }
                $householdNumber = trim((string) ($row['household_number'] ?? ''));
                $preview[] = [
                    'title' => trim((string) ($row['name'] ?? '')) ?: 'Unnamed resident',
                    'meta' => ($householdNumber !== '' ? 'Household #' . $householdNumber : 'Household not listed')
                        . ' - ' . $typeLabel,
                ];
            }
            return $preview;
        };
        $adminResidentPreview = $fetchResidentPreview();
        $adminInhabitantPreview = $fetchResidentPreview('Non-Migrant%');
        $adminMigrantPreview = $fetchResidentPreview('Migrant%');
    } catch (Throwable $e) {
        $totalHouseholds = 0;
        $totalResidents = 0;
        $residentInhabitants = 0;
        $residentMigrants = 0;
        $adminHouseholdPreview = [];
        $adminResidentPreview = [];
        $adminInhabitantPreview = [];
        $adminMigrantPreview = [];
    }
}

if ($barangayId > 0) {
    $boundaryFeature = rbim_barangay_boundary_feature($barangay, $barangayMunicipality);
    if (is_array($boundaryFeature)) {
        $encodedBoundary = json_encode(
            ['type' => 'FeatureCollection', 'features' => [$boundaryFeature]],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        if (is_string($encodedBoundary)) {
            $barangayPurokMapGeoJsonInline = $encodedBoundary;
        }
    }
    $barangayMapView = rbim_barangay_map_view($barangayId, $boundaryFeature);
    $barangayBingMapsUrl = rbim_barangay_bing_maps_url($barangay, $barangayMapView);
    $encodedMapView = json_encode(
        $barangayMapView,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if (is_string($encodedMapView)) {
        $barangayMapViewInline = $encodedMapView;
    }
    $streetLines = rbim_purok_streets_for_barangay($barangayId, $boundaryFeature);
    $encodedStreets = json_encode(
        $streetLines,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    if (is_string($encodedStreets)) {
        $barangayPurokStreetsInline = $encodedStreets;
    }

    try {
        $pdoMap = db();
        $legendRows = rbim_purok_legend_rows($pdoMap, $barangayId, $barangay, $barangayMunicipality);
        $zoneRows = rbim_purok_legend_rows_for_stats($pdoMap, $barangayId, $barangay, $barangayMunicipality);
        $encodedLegend = json_encode(
            $legendRows,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        if (is_string($encodedLegend)) {
            $barangayPurokListInline = $encodedLegend;
        }
        $totalPuroks = count($zoneRows);
        $encodedStats = json_encode(
            [
                'puroks' => $totalPuroks,
                'households' => $totalHouseholds,
                'residents' => $totalResidents,
            ],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if (is_string($encodedStats)) {
            $barangayMapStatsInline = $encodedStats;
        }
    } catch (Throwable $e) {
        $barangayPurokListInline = '[]';
    }
}

require __DIR__ . '/../barangay_admin_topbar_vars.php';
$barangayLogo = $topbarBrgyLogoUrl;
$barangayLogoCsrf = rbim_barangay_logo_csrf_token();
$topbarMuniLogoUrl = null;
$topbarHeadingIcon = true;
$topbarHeadingIconVariant = 'dashboard';

$barangayLabel = $barangay !== '' ? $barangay : 'your barangay';
$scopeLabel = 'Barangay ' . $barangayLabel;
$kpiModalPayload = [
    'household' => [
        'title' => 'Total Households',
        'count' => $totalHouseholds,
        'subtitle' => $scopeLabel,
        'href' => $urlHouseholdRegistry,
        'accent' => 'gold',
        'summary' => 'Registered household surveys in ' . $scopeLabel . '.',
        'metrics' => [
            ['label' => 'Barangay', 'value' => $barangayLabel],
            ['label' => 'Residents on record', 'value' => number_format($totalResidents)],
        ],
        'listTitle' => 'Recent household records',
        'listTotal' => $totalHouseholds,
        'list' => $adminHouseholdPreview,
    ],
    'resident' => [
        'title' => 'Total Residents',
        'count' => $totalResidents,
        'subtitle' => $scopeLabel,
        'href' => $urlTotalResidents,
        'accent' => 'navy',
        'summary' => 'Residents linked to households in ' . $scopeLabel . '.',
        'metrics' => [
            ['label' => 'Inhabitants', 'value' => number_format($residentInhabitants)],
            ['label' => 'Migrants', 'value' => number_format($residentMigrants)],
        ],
        'listTitle' => 'Recent resident records',
        'listTotal' => $totalResidents,
        'list' => $adminResidentPreview,
    ],
    'migrant' => [
        'title' => 'Total Migrants',
        'count' => $residentMigrants,
        'subtitle' => $scopeLabel,
        'href' => $urlTotalResidents . '?status=migrant',
        'accent' => 'red',
        'summary' => 'Residents with migrant status in ' . $scopeLabel . '.',
        'metrics' => [
            ['label' => 'Barangay', 'value' => $barangayLabel],
            ['label' => 'Total residents', 'value' => number_format($totalResidents)],
        ],
        'listTitle' => 'Recent migrant records',
        'listTotal' => $residentMigrants,
        'list' => $adminMigrantPreview,
    ],
    'inhabitant' => [
        'title' => 'Total Inhabitants',
        'count' => $residentInhabitants,
        'subtitle' => $scopeLabel,
        'href' => $urlTotalResidents . '?status=inhabitant',
        'accent' => 'blue',
        'summary' => 'Residents with inhabitant status in ' . $scopeLabel . '.',
        'metrics' => [
            ['label' => 'Barangay', 'value' => $barangayLabel],
            ['label' => 'Total residents', 'value' => number_format($totalResidents)],
        ],
        'listTitle' => 'Recent inhabitant records',
        'listTotal' => $residentInhabitants,
        'list' => $adminInhabitantPreview,
    ],
];
