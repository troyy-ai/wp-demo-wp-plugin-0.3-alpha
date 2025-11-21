# Database Table Viewer for WordPress

![Version](https://img.shields.io/badge/version-0.6--beta-blue.svg) ![License](https://img.shields.io/badge/license-GPLv2-green.svg) ![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)

**Database Table Viewer** is a powerful, secure, and lightweight WordPress plugin that gives administrators direct access to their database tables from the admin dashboard. Inspect data, optimize tables, and create secure backups without needing external tools like phpMyAdmin.

---

## 🚀 Features

### 🔍 Table Inspector
*   **View Data**: Browse raw data from any database table with pagination.
*   **Inspect Structure**: View column types, keys, defaults, and extra info.
*   **Export**: Download any table's data to CSV format for external analysis.

### 🛠️ Database Operations
*   **Optimization**: Run `OPTIMIZE TABLE` to reclaim unused space and defragment data files.
*   **Cleanup**: One-click removal of expired transients and spam comments.
*   **Maintenance**: Bulk delete post revisions to reduce database bloat.

### 💾 Backup & Restore
*   **Full Backup**: Create complete `.sql` dumps of your entire database.
*   **Secure Storage**: Backups are stored in **randomized directories** (e.g., `dtv-backups-x8s7d6...`) to prevent URL guessing.
*   **Download**: Securely download backups directly from the dashboard.
*   **Disk Monitoring**: Real-time monitoring of server disk space with low-space warnings.

### 🛡️ Security First
We take security seriously. This plugin is hardened for production environments:
*   **Active Protection**: Automatically generates `.htaccess` to deny access to backup folders (Apache) and provides configuration for Nginx.
*   **Active Health Checks**: The plugin **actively probes** its own backup directory via HTTP to verify it is unreachable from the public internet.
*   **Strict Validation**: All table and column names are whitelisted and escaped to prevent SQL injection.
*   **CSRF Protection**: All actions (export, delete, backup) are protected by WordPress nonces.
*   **Capability Checks**: Only administrators with `manage_options` can access the plugin.

---

## 📦 Installation

1.  Download the plugin `.zip` file.
2.  Go to your WordPress Admin > **Plugins** > **Add New**.
3.  Click **Upload Plugin** and select the zip file.
4.  Click **Activate**.
5.  Navigate to **DB Table Viewer** in the admin menu.

---

## 📖 Usage

### Viewing Tables
1.  Go to **DB Table Viewer**.
2.  Select a table from the dropdown menu.
3.  Click **View Table**.
4.  Use the **Export to CSV** button to download the current table's data.

### Database Operations
1.  Go to **DB Table Viewer** > **DB Operations**.
2.  View your database statistics (Size, Row Count).
3.  Select an action (e.g., "Optimize Database", "Delete Transients").
4.  Click **Run Operation**.

### Creating Backups
1.  Go to **DB Table Viewer** > **DB Backup**.
2.  Check the **Storage & Security** card to ensure your backup folder is protected.
3.  Click **Create New Backup**.
4.  Once created, click **Download** to save the SQL file to your computer.

---

## 🔒 Nginx Configuration
If you are using Nginx, the plugin cannot automatically protect the backup directory. Please add the following rule to your Nginx server block (instructions also available in the plugin dashboard):

```nginx
location ^~ /wp-content/uploads/dtv-backups-[YOUR-RANDOM-ID]/ {
    deny all;
    return 403;
}
```

---

## 📝 Changelog

### 0.6-beta
*   **New Feature**: Added "DB Backup" page for creating full database SQL dumps.
*   **Security**: Randomized backup directory names to prevent URL guessing.
*   **Security**: Active HTTP security check to verify backup directory protection.
*   **Security**: Automatic `.htaccess` generation for Apache and guidance for Nginx.
*   **Enhancement**: Added disk space monitoring and low space warnings.
*   **Enhancement**: Added "Storage & Security" dashboard with backup path and security status.

### 0.5-beta
*   **Security**: Implemented strict table name validation and whitelisting to prevent SQL injection.
*   **Security**: Added nonce verification for CSV export to prevent CSRF attacks.
*   **Security**: Added capability checks (`manage_options`) to all admin pages and export functions.
*   **Security**: Added `esc_sql()` escaping for all dynamic table and column names.
*   **Fix**: Resolved "Unknown column" error in `SHOW COLUMNS` query by fixing quoting.
*   **Enhancement**: Added warning notice to "DB Operations" page regarding data loss risks.
*   **Enhancement**: Added CSV export filename sanitization.

### 0.3-alpha
*   **Security**: Implemented strict table name validation and whitelisting to prevent SQL injection.
*   **Security**: Added nonce verification for CSV export to prevent CSRF attacks.
*   **Security**: Added capability checks (`manage_options`) to all admin pages and export functions.
*   **Security**: Added `esc_sql()` escaping for all dynamic table and column names.
*   **Fix**: Resolved "Unknown column" error in `SHOW COLUMNS` query by fixing quoting.
*   **Enhancement**: Added warning notice to "DB Operations" page regarding data loss risks.
*   **Enhancement**: Added CSV export filename sanitization.

### 0.2-alpha
*   Added CSV export functionality.
*   Added "DB Operations" page for database maintenance tasks.
*   Improved UI with better styling.

### 0.1-alpha
*   Initial release.
