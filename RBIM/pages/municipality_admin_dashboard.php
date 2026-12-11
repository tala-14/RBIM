<?php
/**
 * Municipality Admin dashboard — edit only this file and includes/dashboard/municipality_admin_* / views/municipality_admin_main.php
 */
require_once __DIR__ . '/../login.php';
require_once __DIR__ . '/../includes/brand_assets.php';

$user = require_role('muni_admin');

require __DIR__ . '/../includes/dashboard/common.php';
require __DIR__ . '/../includes/dashboard/municipality_admin_data.php';

require __DIR__ . '/../includes/dashboard/layout_head.php';
require __DIR__ . '/../includes/dashboard/views/municipality_admin_main.php';
require __DIR__ . '/../includes/dashboard/layout_foot.php';