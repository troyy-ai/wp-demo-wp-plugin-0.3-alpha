=== Database Table Viewer ===
Contributors: Dan S.
Tags: database, table, viewer, admin, debug
Requires at least: 5.8
Tested up to: 6.8.3
Requires PHP: 7.4
Tested with php up to 8.4
Stable tag: 0.2-alpha
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A plugin to view database tables in the WordPress admin dashboard.

== Description ==

Database Table Viewer allows administrators to easily view and inspect database tables directly from the WordPress admin dashboard.

**Features:**
*   View list of all database tables.
*   View table structure and data.
*   Sort and filter table data.
*   **Export table data to CSV.**
*   Database Statistics.

**Database Operations:** 
* Clean up transients, optimize tables, and remove post revisions.

== Installation ==

1.  Upload the plugin files to the `/wp-content/plugins/ directory, or install the plugin through the WordPress plugins screen directly.
2.  Activate the plugin through the 'Plugins' screen in WordPress.
3.  Use the 'DB Table Viewer' menu to access the plugin page.

== Frequently Asked Questions ==

= Does this plugin modify my database? =
The viewer part is read-only. 
However, the "DB Operations" section allows you to perform cleanup actions like deleting transients and optimizing tables. Always backup your database before performing operations.

== Changelog ==

= 0.2-alpha =
*   Added CSV export functionality.
*   Added database statistics.
*   Updated minimum requirements.

= 0.1-alpha =
*   Initial release.
