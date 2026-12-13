<?php
/**
 * Super Admin dashboard — edit only this file and includes/dashboard/super_admin_* / views/super_admin_main.php
 */
require_once __DIR__ . '/../login.php';
require_once __DIR__ . '/../includes/brand_assets.php';

$user = require_role('super_admin');

require __DIR__ . '/../includes/dashboard/common.php';
require __DIR__ . '/../includes/dashboard/super_admin_data.php';

require __DIR__ . '/../includes/dashboard/layout_head.php';
require __DIR__ . '/../includes/dashboard/views/super_admin_main.php';
require __DIR__ . '/../includes/dashboard/layout_foot.php';