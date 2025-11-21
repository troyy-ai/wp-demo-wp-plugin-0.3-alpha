# Database Table Viewer

> A plugin to view database tables in the WordPress admin dashboard.


## Description

**Database Table Viewer** allows administrators to easily view and inspect database tables directly from the WordPress admin dashboard. Beyond viewing data, it allows administrators to perform basic DB optimization operations.

## Features

- **Table Inspection:** View a list of all database tables, their structure, and raw data.
    
- **Data Management:** Sort and filter table data efficiently.
    
- **Statistics:** View detailed Database Statistics.
    
- **Export:** Export specific table data to CSV format.
    
- **Maintenance:** Clean up transients, optimize tables, and remove post revisions.
    

## Technical Requirements

|   |   |
|---|---|
|**Requirement**|**Version**|
|**PHP**|7.4 or higher (Tested up to 8.4)|
|**WordPress**|5.8 or higher (Tested up to 6.8.3)|

## Installation

1. Upload the plugin files to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
    
2. Activate the plugin through the **'Plugins'** screen in WordPress.
    
3. Use the **'DB Table Viewer'** menu to access the plugin page.


## Screenshots

##### Main page
![db-display](https://github.com/user-attachments/assets/4133cd08-ed5d-4f42-984d-bab38670599f) 

##### DB Operations page
![db-operations](https://github.com/user-attachments/assets/9a43f12b-a372-4a4d-9368-bd91dd6dcd3c)

    

## Frequently Asked Questions

**Does this plugin modify my database?**

1. The viewer part is **read-only**.
    
2. The "DB Operations" section allows you to perform **cleanup** actions like deleting transients and optimizing tables.
    
    - ⚠️ _Always backup your database before performing bulk operations._
        

## Changelog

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
*   **Enhancement**: Added CSV export filename sanitization./validation.

### 0.3-alpha

- Security improvements: Added nonce verification, capability checks, and input sanitization/validation.

- Code cleanup and standardization.

### 0.2-alpha

- Added CSV export functionality.
    
- Added database statistics.
    
- Updated minimum requirements.
    

### 0.1-alpha

- Initial release.
    

Contributors: Dan S.

License: GPLv2 or later

Tags: database, table, viewer, admin, debug
