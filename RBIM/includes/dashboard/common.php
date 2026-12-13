<?php
/**
 * Shared dashboard shell variables (included by each role dashboard entry).
 * Expects $user from require_role().
 */

$urlCityStats = app_url('pages/city-municipality/statistics.php');
$urlBarangayStats = app_url('pages/barangay/statistics.php');
$urlReportsStats = app_url('pages/reports/statistics.php');
$urlHouseholdRegistry = app_url('pages/barangay/household_registry.php');
$urlTotalResidents = app_url('pages/barangay/total_residents.php');

$role = (string) ($user['role'] ?? '');
$user_name = user_display_name($user);
$user_initials = user_initials($user);
$logoAlt = 'Province of Siquijor official seal';
$logout = app_url('logout.php');
$activeNav = 'dashboard';