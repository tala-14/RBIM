<?php
/**
 * Statistics Reports filter bar (rendered in page content).
 * Expects: $isSuperAdmin, $isMuniAdmin, $filtersActive, $municipalities, $barangays,
 *          $filterMuniId, $filterBrgyId, $filterSex, $filterAge, $ageBandOptions,
 *          $periodFilter, $filterWeekRef, $filterMonth, $filterYear, $periodYearOptions
 */
$currentPeriod = (string) ($periodFilter['mode'] ?? '');
?>
<form class="rpt-filters" method="get" action="" id="rpt-cross-filter">
  <?php if ($filtersActive): ?>
    <div class="rpt-filters-head">
      <a class="rpt-filter-reset" id="rpt-filter-clear-all" href="statistics.php">Clear all filters</a>
    </div>
  <?php endif; ?>
  <div class="rpt-filters-grid">
    <label class="rpt-filter-field">
      <span>Time period</span>
      <select name="period" id="filter-period">
        <option value="" <?php echo $currentPeriod === '' ? 'selected' : ''; ?>>All time</option>
        <option value="weekly" <?php echo $currentPeriod === 'weekly' ? 'selected' : ''; ?>>Weekly</option>
        <option value="monthly" <?php echo $currentPeriod === 'monthly' ? 'selected' : ''; ?>>Monthly</option>
        <option value="yearly" <?php echo $currentPeriod === 'yearly' ? 'selected' : ''; ?>>Yearly</option>
      </select>
    </label>
    <label class="rpt-filter-field rpt-period-field" data-period-panel="weekly" <?php echo $currentPeriod === 'weekly' ? '' : 'hidden'; ?>>
      <span>Week (reference date)</span>
      <input type="date" name="week_ref" id="filter-week-ref" value="<?php echo htmlspecialchars($filterWeekRef); ?>">
    </label>
    <label class="rpt-filter-field rpt-period-field" data-period-panel="monthly" <?php echo $currentPeriod === 'monthly' ? '' : 'hidden'; ?>>
      <span>Month</span>
      <input type="month" name="month" id="filter-month" value="<?php echo htmlspecialchars($filterMonth); ?>">
    </label>
    <label class="rpt-filter-field rpt-period-field" data-period-panel="yearly" <?php echo $currentPeriod === 'yearly' ? '' : 'hidden'; ?>>
      <span>Year</span>
      <select name="year" id="filter-year">
        <?php foreach ($periodYearOptions as $y): ?>
          <option value="<?php echo $y; ?>" <?php echo $filterYear === $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <?php if ($isSuperAdmin): ?>
      <label class="rpt-filter-field">
        <span>Municipality</span>
        <select name="muni" id="filter-muni">
          <option value="0">All municipalities</option>
          <?php foreach ($municipalities as $mun): ?>
            <option value="<?php echo (int) $mun['city_municipality_id']; ?>" <?php echo $filterMuniId === (int) $mun['city_municipality_id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars((string) $mun['name']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="rpt-filter-field">
        <span>Barangay</span>
        <select name="brgy" id="filter-brgy">
          <option value="0">All barangays</option>
          <?php foreach ($barangays as $brgy): ?>
            <option value="<?php echo (int) $brgy['barangay_id']; ?>" <?php echo $filterBrgyId === (int) $brgy['barangay_id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars((string) $brgy['barangay']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php elseif (!empty($isMuniAdmin)): ?>
      <label class="rpt-filter-field">
        <span>Barangay</span>
        <select name="brgy" id="filter-brgy">
          <option value="0">All barangays</option>
          <?php foreach ($barangays as $brgy): ?>
            <option value="<?php echo (int) $brgy['barangay_id']; ?>" <?php echo $filterBrgyId === (int) $brgy['barangay_id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars((string) $brgy['barangay']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>
    <label class="rpt-filter-field">
      <span>Sex</span>
      <select name="sex" id="filter-sex">
        <option value="">All</option>
        <option value="1" <?php echo $filterSex === '1' ? 'selected' : ''; ?>>Male</option>
        <option value="2" <?php echo $filterSex === '2' ? 'selected' : ''; ?>>Female</option>
      </select>
    </label>
    <label class="rpt-filter-field">
      <span>Age group</span>
      <select name="age" id="filter-age">
        <option value="">All ages</option>
        <?php foreach ($ageBandOptions as $band): ?>
          <option value="<?php echo htmlspecialchars($band); ?>" <?php echo $filterAge === $band ? 'selected' : ''; ?>>
            <?php echo htmlspecialchars($band); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="rpt-filter-field rpt-filter-action">
      <span>Cross graph</span>
      <button type="button" class="btn btn-primary rpt-cross-open-btn" id="cross-graph-open" aria-haspopup="dialog">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg>
        Open
      </button>
    </div>
    <div class="rpt-filter-field rpt-filter-action rpt-filter-tools">
      <span>Report</span>
      <div class="rpt-filter-tool-btns">
        <a class="rpt-filter-tool-btn" id="rpt-export-csv" href="<?php echo htmlspecialchars(($statisticsCsvHref ?? ('statistics.php?' . http_build_query(array_merge($_GET, ['export' => 'csv']))))); ?>" download>
          <svg class="rpt-filter-tool-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
          <span>Export CSV</span>
        </a>
        <button type="button" class="rpt-filter-tool-btn rpt-filter-tool-btn--print" id="rpt-print-report">
          <svg class="rpt-filter-tool-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
          <span>Print Report</span>
        </button>
      </div>
    </div>
  </div>
</form>