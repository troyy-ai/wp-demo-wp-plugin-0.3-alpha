=== Database Table Viewer ===
Contributors: Dan S.
Tags: database, table, viewer, admin, debug
Requires at least: 5.8
Tested up to: 6.8.3
Requires PHP: 7.4
Stable tag: 0.5-beta
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A plugin to view database tables in the WordPress admin dashboard.

== Description ==

Database Table Viewer allows administrators to easily view and inspect database tables directly from the WordPress admin dashboard. Beyond viewing data, it allows administrators to perform basic DB optimization operations.

**Features:**

*   **Table Inspection:** View a list of all database tables, their structure, and raw data.
*   **Data Management:** Sort and filter table data efficiently.
*   **Statistics:** View detailed Database Statistics.
*   **Export:** Export specific table data to CSV format.
*   **Maintenance:** Clean up transients, optimize tables, and remove post revisions.

== Installation ==

1.  Upload the plugin files to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2.  Activate the plugin through the 'Plugins' screen in WordPress.
3.  Use the 'DB Table Viewer' menu to access the plugin page.

== Screenshots ==

1. Main page
2. DB Operations page

== Frequently Asked Questions ==

= Does this plugin modify my database? =

1. The viewer part is **read-only**.
2. The "DB Operations" section allows you to perform **cleanup** actions like deleting transients and optimizing tables.
    - ⚠️ _Always backup your database before performing bulk operations._

== Changelog ==

= 0.5-beta =
*   Security: Fixed critical SQL injection vulnerabilities.
*   Security: Added CSRF protection to CSV export.
*   Security: Added capability checks to all admin functions.
*   Improvement: Added warning notice to DB Operations page.
*   Fix: Resolved "Unknown column" error in table viewer.

= 0.3-alpha =
*   Security improvements: Added nonce verification, capability checks, and input sanitization/validation.
*   Code cleanup and standardization.

= 0.2-alpha =
*   Added CSV export functionality.
*   Added database statistics.
*   Updated minimum requirements.

= 0.1-alpha =
*   Initial release.
