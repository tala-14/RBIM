<?php
/**
 * Binds barangay logo upload when sidebar footer controls are present.
 */
if (!function_exists('app_url')) {
    return;
}
$bindLogoJs = app_url(
    'assets/js/barangay-logo-upload.js?v='
    . (is_file(__DIR__ . '/../assets/js/barangay-logo-upload.js')
        ? filemtime(__DIR__ . '/../assets/js/barangay-logo-upload.js')
        : '1')
);
?>
<script src="<?php echo htmlspecialchars($bindLogoJs); ?>"></script>
<script>
  (function () {
    var meta = document.getElementById('sidebar-brgy-logo-meta');
    if (!meta || !window.bindBarangayLogoSingle) return;
    if (!document.getElementById('brgy-logo-change') && !document.getElementById('brgy-logo-change-topbar')) return;

    bindBarangayLogoSingle({
      uploadUrl: meta.getAttribute('data-upload-url') || '',
      barangayId: parseInt(meta.getAttribute('data-barangay-id'), 10) || 0,
      changeButtonSelector: '#brgy-logo-change, #brgy-logo-change-topbar',
      previewSelector: '#brgy-branding-preview, #topbar-brgy-logo-img, .topbar-brgy-logo-img'
    });
  })();
</script>