=== Database Table Viewer ===
Contributors: Dan S.
Tags: database, table, viewer, admin, debug
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0
License: GPLv2 or later

A plugin to view database tables in the WordPress admin dashboard.

== Description ==

Database Table Viewer allows administrators to easily view the contents of their WordPress database tables directly from the admin dashboard. It provides a clean and simple interface to select tables, browse data, perform maintenance, and create backups.

== Features ==

**🔍 Table Inspector**
*   **View Data**: Browse raw data from any database table.
*   **Inspect Structure**: View column types, keys, and defaults.
*   **Export**: Download table data to CSV format.

**🛠️ Database Operations**
*   **Optimization**: Run `OPTIMIZE TABLE` to reclaim space.
*   **Cleanup**: Delete expired transients and spam comments.
*   **Maintenance**: Remove post revisions to reduce database bloat.

**💾 Backup & Restore**
*   **Full Backup**: Create complete SQL dumps of your database.
*   **Secure Storage**: Backups are stored in randomized, protected directories.
*   **Download**: Securely download backups from the dashboard.

**🛡️ Security & Monitoring**
*   **Active Protection**: Automatic `.htaccess` generation and Nginx guidance.
*   **Health Checks**: Active HTTP probes to verify backup directory security.
*   **Disk Monitoring**: Real-time disk space usage and low-space warnings.
*   **Hardened**: Strict SQL injection prevention and CSRF protection.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/database-table-viewer` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Use the 'DB Table Viewer' menu to access the plugin page.

== Changelog ==

= 1.0 =
*   **Official Release**: First stable release for WordPress.org Plugin Directory.
*   **WordPress.org Compliance**: Renamed all function, option, and asset prefixes to use unique `mrdtv_` namespace.
*   **Enhancement**: Improved code organization and UI consistency.
*   **Fix**: Corrected transient count display to show accurate numbers.

= 0.7-beta =
*   **WordPress.org Compliance**: Renamed all function, option, and asset prefixes to use unique `mrdtv_` namespace.
*   **Enhancement**: Improved code organization for WordPress.org Plugin Directory submission.

= 0.6-beta =
*   **New Feature**: Added "DB Backup" page for creating full database SQL dumps.
*   **Security**: Implemented randomized backup directory names to prevent URL guessing.
*   **Security**: Added active HTTP security check to verify backup directory protection.
*   **Security**: Added automatic .htaccess generation for Apache and guidance for Nginx.
*   **Enhancement**: Added disk space monitoring and low space warnings.
*   **Enhancement**: Added "Storage & Security" dashboard with backup path and security status.

= 0.5-beta =
*   **Security**: Implemented strict table name validation and whitelisting to prevent SQL injection.
*   **Security**: Added nonce verification for CSV export to prevent CSRF attacks.
*   **Security**: Added capability checks (`manage_options`) to all admin pages and export functions.
*   **Security**: Added `esc_sql()` escaping for all dynamic table and column names.
*   **Fix**: Resolved "Unknown column" error in `SHOW COLUMNS` query by fixing quoting.
*   **Enhancement**: Added warning notice to "DB Operations" page regarding data loss risks.
*   **Enhancement**: Added CSV export filename sanitization.

= 0.3-alpha =
*   **Security**: Implemented strict table name validation and whitelisting to prevent SQL injection.
*   **Security**: Added nonce verification for CSV export to prevent CSRF attacks.
*   **Security**: Added capability checks (`manage_options`) to all admin pages and export functions.
*   **Security**: Added `esc_sql()` escaping for all dynamic table and column names.
*   **Fix**: Resolved "Unknown column" error in `SHOW COLUMNS` query by fixing quoting.
*   **Enhancement**: Added warning notice to "DB Operations" page regarding data loss risks.
*   **Enhancement**: Added CSV export filename sanitization.

= 0.2-alpha =
*   Added CSV export functionality.
*   Added "DB Operations" page for database maintenance tasks.
*   Improved UI with better styling.

= 0.1-alpha =
*   Initial release.
