# Role-specific dashboards

RBIM has three separate dashboard entry points. Changes for one role should not touch the others.

| Role | Entry page | Data / logic | Main UI partial | Stylesheet |
|------|------------|--------------|-----------------|------------|
| Super Admin | `pages/super_admin_dashboard.php` | `includes/dashboard/super_admin_data.php` | `views/super_admin_main.php` | `assets/css/dashboard-super-admin.css` |
| Municipality Admin | `pages/municipality_admin_dashboard.php` | `includes/dashboard/municipality_admin_data.php` | `views/municipality_admin_main.php` | `assets/css/dashboard-municipality.css` |
| Barangay Admin | `pages/barangay_admin_dashboard.php` | `includes/dashboard/barangay_admin_data.php` | `views/barangay_admin_main.php` | `assets/css/dashboard-barangay.css` |

Shared shell (sidebar, topbar, KPI modal):

- `common.php` — URLs and display names
- `layout_head.php` / `layout_foot.php`
- `kpi_modal.php` / `kpi_modal_script.php`

`pages/dashboard.php` only redirects by role via `dashboard_path_for_role()` in `login.php`.