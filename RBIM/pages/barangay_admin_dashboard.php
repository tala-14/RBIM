<?php
/**
 * Barangay Admin dashboard — edit only this file and includes/dashboard/barangay_admin_* / views/barangay_admin_main.php
 */
require_once __DIR__ . '/../login.php';
require_once __DIR__ . '/../includes/brand_assets.php';
require_once __DIR__ . '/../includes/barangay_logo_upload.php';

$user = require_role('admin');

require __DIR__ . '/../includes/dashboard/common.php';
require __DIR__ . '/../includes/dashboard/barangay_admin_data.php';

$dashboardBarangayScripts = true;

require __DIR__ . '/../includes/dashboard/layout_head.php';
require __DIR__ . '/../includes/dashboard/views/barangay_admin_main.php';
require __DIR__ . '/../includes/dashboard/layout_foot.php';