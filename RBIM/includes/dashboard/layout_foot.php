<?php
/**
 * Dashboard HTML shell end (closes layout, KPI modal, scripts).
 */
$dashboardIncludeMap = !empty($dashboardIncludeMap);
$dashboardBarangayScripts = !empty($dashboardBarangayScripts);
?>
      </main>
    </div>
  </div>

  <?php if (!empty($kpiModalPayload)): ?>
    <?php require __DIR__ . '/kpi_modal.php'; ?>
  <?php endif; ?>

  <?php require __DIR__ . '/../scripts.php'; ?>

  <?php if ($dashboardBarangayScripts): ?>
    <script src="<?php echo htmlspecialchars($barangayLogoJs); ?>"></script>
    <script>
      if (window.bindBarangayLogoSingle) {
        bindBarangayLogoSingle({
          uploadUrl: <?php echo json_encode($barangayLogoUploadUrl); ?>,
          barangayId: <?php echo (int) $barangayId; ?>,
          onSuccess: function () { window.location.reload(); }
        });
      }
    </script>
    <script>
      (function () {
        var root = document.getElementById('rpt-fullscreen-root');
        var button = document.getElementById('rpt-fullscreen-toggle');
        if (!root || !button) return;
        var enterIcon = button.querySelector('.topbar-fs-icon-enter');
        var exitIcon = button.querySelector('.topbar-fs-icon-exit');
        var label = button.querySelector('.topbar-fs-label');
        function active() {
          return document.fullscreenElement === root || document.webkitFullscreenElement === root;
        }
        function update() {
          var isActive = active();
          button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
          button.setAttribute('aria-label', isActive ? 'Exit fullscreen' : 'Enter fullscreen');
          button.title = isActive ? 'Exit fullscreen' : 'Fullscreen';
          if (label) label.textContent = isActive ? 'Exit fullscreen' : 'Fullscreen';
          if (enterIcon) enterIcon.hidden = isActive;
          if (exitIcon) exitIcon.hidden = !isActive;
        }
        button.addEventListener('click', function () {
          if (active()) {
            if (document.exitFullscreen) document.exitFullscreen();
            else if (document.webkitExitFullscreen) document.webkitExitFullscreen();
          } else if (root.requestFullscreen) {
            root.requestFullscreen();
          } else if (root.webkitRequestFullscreen) {
            root.webkitRequestFullscreen();
          }
        });
        document.addEventListener('fullscreenchange', update);
        document.addEventListener('webkitfullscreenchange', update);
        update();
      })();
    </script>
  <?php endif; ?>

  <?php if ($dashboardIncludeMap): ?>
    <script>
      window.RBIM_SIQUIJOR_GEOJSON = <?php echo $mapGeoJsonInline; ?>;
      window.RBIM_SIQUIJOR_BARANGAY_GEOJSON = <?php echo $mapBarangayGeoJsonInline; ?>;
    </script>
    <script src="<?php echo htmlspecialchars($mapLeafletJs); ?>"></script>
    <script src="<?php echo htmlspecialchars($mapJs); ?>"></script>
  <?php endif; ?>

  <?php if (!empty($kpiModalPayload)): ?>
    <script>
      window.RBIM_KPI_MODALS = <?php echo json_encode($kpiModalPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>
    <?php require __DIR__ . '/kpi_modal_script.php'; ?>
  <?php endif; ?>
</body>
</html>