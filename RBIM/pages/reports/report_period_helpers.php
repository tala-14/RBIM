<?php
declare(strict_types=1);

/**
 * Time-period parsing for Statistics Reports (survey_session dates + household created_at).
 */

function rpt_period_modes(): array
{
    return ['weekly', 'monthly', 'yearly'];
}

function rpt_validate_ymd(string $value): ?string
{
    $value = trim($value);
    if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return null;
    }
    $parts = explode('-', $value);
    if (!checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
        return null;
    }

    return $value;
}

/** @return array{mode:string,start:?string,end:?string,label:string,error:?string,active:bool} */
function rpt_parse_period_from_request(array $get): array
{
    $mode = strtolower(trim((string) ($get['period'] ?? '')));
    $empty = [
        'mode' => '',
        'start' => null,
        'end' => null,
        'label' => 'All time',
        'error' => null,
        'active' => false,
    ];
    if ($mode === '' || !in_array($mode, rpt_period_modes(), true)) {
        return $empty;
    }

    $today = new DateTimeImmutable('today');

    if ($mode === 'weekly') {
        $ref = rpt_validate_ymd((string) ($get['week_ref'] ?? '')) ?? $today->format('Y-m-d');
        $dt = new DateTimeImmutable($ref);
        $dow = (int) $dt->format('N');
        $startDt = $dt->modify('-' . ($dow - 1) . ' days');
        $endDt = $startDt->modify('+6 days');
        $start = $startDt->format('Y-m-d');
        $end = $endDt->format('Y-m-d');

        return [
            'mode' => 'weekly',
            'start' => $start,
            'end' => $end,
            'label' => 'Week of ' . $startDt->format('M j, Y') . ' – ' . $endDt->format('M j, Y'),
            'error' => null,
            'active' => true,
        ];
    }

    if ($mode === 'monthly') {
        $monthRaw = trim((string) ($get['month'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}$/', $monthRaw)) {
            $monthRaw = $today->format('Y-m');
        }
        $startDt = DateTimeImmutable::createFromFormat('Y-m-d', $monthRaw . '-01');
        if ($startDt === false) {
            return ['mode' => '', 'start' => null, 'end' => null, 'label' => 'All time', 'error' => 'Invalid month.', 'active' => false];
        }
        $endDt = $startDt->modify('last day of this month');

        return [
            'mode' => 'monthly',
            'start' => $startDt->format('Y-m-d'),
            'end' => $endDt->format('Y-m-d'),
            'label' => $startDt->format('F Y'),
            'error' => null,
            'active' => true,
        ];
    }

    if ($mode === 'yearly') {
        $year = (int) ($get['year'] ?? 0);
        if ($year < 1900 || $year > 2100) {
            $year = (int) $today->format('Y');
        }
        $start = sprintf('%04d-01-01', $year);
        $end = sprintf('%04d-12-31', $year);

        return [
            'mode' => 'yearly',
            'start' => $start,
            'end' => $end,
            'label' => (string) $year,
            'error' => null,
            'active' => true,
        ];
    }

    return $empty;
}

/** @return array<string, string> */
function rpt_period_sql_params(array $periodFilter): array
{
    if (empty($periodFilter['active']) || empty($periodFilter['start']) || empty($periodFilter['end'])) {
        return [];
    }

    return [
        ':pstart' => (string) $periodFilter['start'],
        ':pend' => (string) $periodFilter['end'],
    ];
}

function rpt_period_session_sql(string $sessionAlias = 'ss'): string
{
    return " AND COALESCE({$sessionAlias}.date_encoded, {$sessionAlias}.visit_date) BETWEEN :pstart AND :pend ";
}

function rpt_period_household_sql(string $householdAlias = 'h'): string
{
    return " AND DATE({$householdAlias}.created_at) BETWEEN :pstart AND :pend ";
}

/** @return int[] */
function rpt_period_year_options(PDO $pdo): array
{
    $years = [];
    try {
        $stmt = $pdo->query(
            "SELECT DISTINCT YEAR(COALESCE(date_encoded, visit_date)) AS yr
             FROM survey_session
             WHERE COALESCE(date_encoded, visit_date) IS NOT NULL
               AND COALESCE(date_encoded, visit_date) <> '0000-00-00'
             ORDER BY yr DESC"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $y) {
            $yi = (int) $y;
            if ($yi >= 1900 && $yi <= 2100) {
                $years[] = $yi;
            }
        }
    } catch (Throwable $e) {
        $years = [];
    }
    $current = (int) date('Y');
    if ($years === []) {
        for ($y = $current; $y >= $current - 10; $y--) {
            $years[] = $y;
        }
    } elseif (!in_array($current, $years, true)) {
        array_unshift($years, $current);
    }

    return array_values(array_unique($years));
}

/**
 * @param resource $handle
 * @param list<string|null> $fields
 */
function rpt_fputcsv($handle, array $fields): void
{
    $line = array_map(static fn ($v): string => (string) $v, $fields);
    fputcsv($handle, $line, ',', '"', '\\');
}

/**
 * @param array<string, scalar|null> $filterMeta
 * @param list<array{label: string, value: int}> $kpiRows
 * @param array<string, array{male: int, female: int}> $pyramidRows
 * @param array<string, array{labels?: list<string>, values?: list<int|float>}> $chartPayload
 * @param list<array<string, string>> $residentRows
 */
function rpt_send_statistics_csv(
    array $filterMeta,
    array $kpiRows,
    array $pyramidRows,
    array $chartPayload,
    array $residentRows = []
): void {
    $filename = 'rbim-statistics-' . date('Y-m-d-His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Cache-Control: no-store, no-cache, must-revalidate');

    $out = fopen('php://output', 'w');
    if ($out === false) {
        return;
    }
  // UTF-8 BOM so Microsoft Excel opens accented characters correctly.
    fprintf($out, "\xEF\xBB\xBF");

    rpt_fputcsv($out, ['RBIM Statistics Reports Export']);
    rpt_fputcsv($out, ['Generated', date('Y-m-d H:i:s')]);
    rpt_fputcsv($out, ['Active filters']);
    foreach ($filterMeta as $label => $value) {
        rpt_fputcsv($out, [$label, (string) $value]);
    }
    rpt_fputcsv($out, []);

    rpt_fputcsv($out, ['Summary statistics']);
    rpt_fputcsv($out, ['Indicator', 'Count']);
    foreach ($kpiRows as $row) {
        rpt_fputcsv($out, [(string) ($row['label'] ?? ''), (string) ($row['value'] ?? 0)]);
    }
    rpt_fputcsv($out, []);

    rpt_fputcsv($out, ['Population pyramid']);
    rpt_fputcsv($out, ['Age group', 'Male', 'Female']);
    foreach ($pyramidRows as $band => $counts) {
        if (!is_array($counts)) {
            continue;
        }
        rpt_fputcsv($out, [
            (string) $band,
            (string) (int) ($counts['male'] ?? 0),
            (string) (int) ($counts['female'] ?? 0),
        ]);
    }
    rpt_fputcsv($out, []);

    foreach ($chartPayload as $section => $data) {
        if (!is_array($data)) {
            continue;
        }
        $labels = $data['labels'] ?? [];
        $values = $data['values'] ?? [];
        if ($labels === []) {
            continue;
        }
        $title = preg_replace('/(?<!^)[A-Z]/', ' $0', (string) $section) ?? (string) $section;
        $title = ucwords(str_replace(['_', '-'], ' ', $title));
        rpt_fputcsv($out, [$title]);
        rpt_fputcsv($out, ['Category', 'Count']);
        foreach ($labels as $index => $label) {
            rpt_fputcsv($out, [(string) $label, (string) ($values[$index] ?? 0)]);
        }
        rpt_fputcsv($out, []);
    }

    if ($residentRows !== []) {
        rpt_fputcsv($out, ['Resident records']);
        rpt_fputcsv($out, ['Record count', (string) count($residentRows)]);
        $headers = array_keys($residentRows[0]);
        rpt_fputcsv($out, $headers);
        foreach ($residentRows as $record) {
            $line = [];
            foreach ($headers as $header) {
                $line[] = (string) ($record[$header] ?? '');
            }
            rpt_fputcsv($out, $line);
        }
    }

    fclose($out);
}