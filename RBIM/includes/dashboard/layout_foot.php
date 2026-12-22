<?php
/**
 * Dashboard HTML shell end (closes layout, KPI modal, scripts).
 */
$dashboardIncludeMap = !empty($dashboardIncludeMap);
$dashboardIncludeBarangayPurokMap = !empty($dashboardIncludeBarangayPurokMap);
$dashboardIncludeBarangayPurokPanel = !empty($dashboardIncludeBarangayPurokPanel);
?>
      </main>
    </div>
  </div>

  <?php if (!empty($kpiModalPayload)): ?>
    <?php require __DIR__ . '/kpi_modal.php'; ?>
  <?php endif; ?>

  <?php require __DIR__ . '/../scripts.php'; ?>

  <?php if ($dashboardIncludeMap): ?>
    <script>
      window.RBIM_SIQUIJOR_GEOJSON = <?php echo $mapGeoJsonInline; ?>;
      window.RBIM_SIQUIJOR_BARANGAY_GEOJSON = <?php echo $mapBarangayGeoJsonInline; ?>;
    </script>
    <script src="<?php echo htmlspecialchars($mapLeafletJs); ?>"></script>
    <script src="<?php echo htmlspecialchars($mapJs); ?>"></script>
  <?php endif; ?>

  <?php if ($dashboardIncludeBarangayPurokMap): ?>
    <script>
      window.RBIM_BARANGAY_PUROK_BOUNDARY = <?php echo $barangayPurokMapGeoJsonInline; ?>;
      window.RBIM_BARANGAY_PUROK_STREETS = <?php echo $barangayPurokStreetsInline ?? '[]'; ?>;
      window.RBIM_BARANGAY_PUROK_LIST = <?php echo $barangayPurokListInline ?? '[]'; ?>;
      window.RBIM_BARANGAY_MAP_STATS = <?php echo $barangayMapStatsInline ?? '{"puroks":0,"households":0,"residents":0}'; ?>;
      window.RBIM_BARANGAY_MAP_VIEW = <?php echo $barangayMapViewInline ?? '{"lat":9.2,"lng":123.5,"zoom":17}'; ?>;
    </script>
    <script src="<?php echo htmlspecialchars($mapLeafletJs); ?>"></script>
    <script src="<?php echo htmlspecialchars($barangayPurokMapJs); ?>"></script>
  <?php endif; ?>

  <?php if ($dashboardIncludeBarangayPurokPanel): ?>
    <script>
      window.RBIM_BARANGAY_PUROK_LIST = <?php echo $barangayPurokListInline ?? '[]'; ?>;
      window.RBIM_BARANGAY_MAP_STATS = <?php echo $barangayMapStatsInline ?? '{"puroks":0,"households":0,"residents":0}'; ?>;
    </script>
    <script src="<?php echo htmlspecialchars($barangayPurokPanelJs); ?>"></script>
  <?php endif; ?>

  <?php if (!empty($kpiModalPayload)): ?>
    <script>
      window.RBIM_KPI_MODALS = <?php echo json_encode($kpiModalPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>
    <?php require __DIR__ . '/kpi_modal_script.php'; ?>
  <?php endif; ?>
</body>
</html>
