<?php
declare(strict_types=1);

/**
 * Shared helpers for household registry and resident listing pages.
 */

function registry_resident_category(?string $raw): string
{
    $value = trim((string) $raw);
    if ($value === '') {
        return 'unclassified';
    }
    if (stripos($value, 'Non-Migrant') === 0) {
        return 'inhabitant';
    }
    if (stripos($value, 'Migrant') === 0) {
        return 'migrant';
    }
    return 'unclassified';
}

function registry_resident_category_label(string $category): string
{
    return match ($category) {
        'inhabitant' => 'Inhabitant',
        'migrant' => 'Migrant',
        default => 'Unclassified',
    };
}

function registry_sex_label($sex): string
{
    $code = (int) $sex;
    if ($code === 1) {
        return 'Male';
    }
    if ($code === 2) {
        return 'Female';
    }
    return '—';
}

function registry_format_date(?string $date): string
{
    $value = trim((string) $date);
    if ($value === '' || $value === '0000-00-00') {
        return '—';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return $value;
    }
    return date('M j, Y', $ts);
}

/** Registry tables: yyyy/mm/dd */
function registry_format_date_numeric(?string $date): string
{
    $value = trim((string) $date);
    if ($value === '' || $value === '0000-00-00') {
        return '—';
    }
    $ts = strtotime(substr($value, 0, 10));
    if ($ts === false) {
        return $value;
    }
    return date('Y/m/d', $ts);
}

function registry_session_creation_date(array $row): ?string
{
    foreach (['household_created_at', 'date_encoded', 'visit_date'] as $key) {
        $value = trim((string) ($row[$key] ?? ''));
        if ($value !== '' && $value !== '0000-00-00') {
            return substr($value, 0, 10);
        }
    }
    return null;
}

function registry_ensure_household_code_schema(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $ensured = true;

    try {
        $chk = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = \'survey_session\'
               AND COLUMN_NAME = \'household_code\''
        );
        $chk->execute();
        if ((int) $chk->fetchColumn() === 0) {
            $pdo->exec(
                'ALTER TABLE survey_session
                 ADD COLUMN household_code VARCHAR(32) NULL DEFAULT NULL AFTER household_number'
            );
        }
        $idx = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = \'survey_session\'
               AND INDEX_NAME = \'uq_survey_session_household_code\''
        );
        $idx->execute();
        if ((int) $idx->fetchColumn() > 0) {
            try {
                $pdo->exec(
                    'ALTER TABLE survey_session DROP INDEX uq_survey_session_household_code'
                );
            } catch (Throwable $e) {
                // Index may have been removed already.
            }
        }
    } catch (Throwable $e) {
        // Column or index may already exist with different metadata.
    }
}

/** Strip legacy -001, -002 suffixes; UI uses HH-yymmdd only. */
function registry_strip_household_code_suffix(?string $code): string
{
    $code = trim((string) $code);
    if ($code === '') {
        return '';
    }
    if (preg_match('/^(HH-\d{6})-\d{3}$/', $code, $matches)) {
        return $matches[1];
    }

    return $code;
}

function registry_household_code_base(string $dateYmd): string
{
    $ts = strtotime($dateYmd);
    if ($ts === false) {
        $ts = time();
    }
    return 'HH-' . date('ymd', $ts);
}

function registry_next_household_code(PDO $pdo, string $dateYmd): string
{
    unset($pdo);

    return registry_household_code_base($dateYmd);
}

function registry_allocate_household_code(PDO $pdo, string $dateYmd): string
{
    return registry_next_household_code($pdo, $dateYmd);
}

/**
 * Assign HH-yymmdd codes to legacy sessions without overwriting existing codes.
 */
function registry_normalize_suffixed_household_codes(PDO $pdo): void
{
    $stmt = $pdo->query(
        "SELECT session_id, household_code
         FROM survey_session
         WHERE household_code REGEXP '^HH-[0-9]{6}-[0-9]{3}$'"
    );
    if ($stmt === false) {
        return;
    }
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($rows === []) {
        return;
    }

    $update = $pdo->prepare(
        'UPDATE survey_session SET household_code = :code WHERE session_id = :id'
    );
    foreach ($rows as $row) {
        $base = registry_strip_household_code_suffix((string) ($row['household_code'] ?? ''));
        if ($base === '') {
            continue;
        }
        $update->execute([
            ':code' => $base,
            ':id' => (int) $row['session_id'],
        ]);
    }
}

function registry_backfill_household_codes(PDO $pdo): void
{
    registry_ensure_household_code_schema($pdo);
    registry_normalize_suffixed_household_codes($pdo);

    $stmt = $pdo->prepare(
        "SELECT session_id, date_encoded, visit_date
         FROM survey_session
         WHERE household_code IS NULL OR household_code = ''
         ORDER BY session_id ASC"
    );
    $stmt->execute();
    $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($pending === []) {
        return;
    }

    $update = $pdo->prepare(
        "UPDATE survey_session
         SET household_code = :code
         WHERE session_id = :id
           AND (household_code IS NULL OR household_code = '')"
    );

    foreach ($pending as $row) {
        $dateYmd = registry_session_creation_date($row) ?? date('Y-m-d');
        $code = registry_next_household_code($pdo, $dateYmd);
        $update->execute([
            ':code' => $code,
            ':id' => (int) $row['session_id'],
        ]);
    }
}

function registry_household_id_for_display(array $row): string
{
    $stored = registry_strip_household_code_suffix($row['household_code'] ?? null);
    if ($stored !== '') {
        return $stored;
    }
    $dateYmd = registry_session_creation_date($row);
    if ($dateYmd === null) {
        return '—';
    }

    return registry_household_code_base($dateYmd);
}

function registry_display_household_id(?string $householdCode): string
{
    $code = registry_strip_household_code_suffix($householdCode);
    return $code !== '' ? $code : '—';
}

/**
 * Map households.status and survey result to Active / Inactive for the registry UI.
 */
function registry_household_activity_label(?string $householdStatus, ?string $surveyResult): string
{
    $status = trim((string) $householdStatus);
    if ($status === 'Completed') {
        return 'Active';
    }
    if ($status === 'Pending') {
        return 'Inactive';
    }
    $result = trim((string) $surveyResult);
    if (strcasecmp($result, 'Complete') === 0) {
        return 'Active';
    }

    return 'Inactive';
}

function registry_household_is_active(?string $householdStatus, ?string $surveyResult): bool
{
    return registry_household_activity_label($householdStatus, $surveyResult) === 'Active';
}

/**
 * Status column for residents: Inhabitant, Migrant, or Unclassified when Q36 is empty.
 */
function registry_resident_status_label(?string $q36): string
{
    $cat = registry_resident_category($q36);
    return registry_resident_category_label($cat);
}

/**
 * @return array{sql: string, params: array<string, mixed>}
 */
function registry_scope_sql(string $role, int $barangayId, int $muniId, int $filterMuniId, int $filterBrgyId, string $sessionAlias = 'ss'): array
{
    $parts = [];
    $params = [];

    if ($role === 'admin') {
        if ($barangayId > 0) {
            $parts[] = $sessionAlias . '.barangay_id = :scope_barangay';
            $params[':scope_barangay'] = $barangayId;
        } else {
            $parts[] = '1 = 0';
        }
    } elseif ($role === 'muni_admin') {
        if ($muniId > 0) {
            $parts[] = 'b.city_municipality_id = :scope_muni';
            $params[':scope_muni'] = $muniId;
            if ($filterBrgyId > 0) {
                $parts[] = $sessionAlias . '.barangay_id = :filter_brgy';
                $params[':filter_brgy'] = $filterBrgyId;
            }
        } else {
            $parts[] = '1 = 0';
        }
    } else {
        if ($filterBrgyId > 0) {
            $parts[] = $sessionAlias . '.barangay_id = :filter_brgy';
            $params[':filter_brgy'] = $filterBrgyId;
        } elseif ($filterMuniId > 0) {
            $parts[] = 'b.city_municipality_id = :filter_muni';
            $params[':filter_muni'] = $filterMuniId;
        }
    }

    $sql = $parts ? implode(' AND ', $parts) : '1 = 1';
    return ['sql' => $sql, 'params' => $params];
}