<?php

/**
 * Plugin Name: Database Table Viewer
 * Plugin URI: https://miriad.eu
 * Description: A plugin to view database tables in the WordPress admin dashboard.
 * Version: 1.0
 * Author: Dan S.
 * Author URI: https://miriad.eu
 * Author Email: hello@miriad.eu
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: database-table-viewer
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 6.9
 * Requires PHP: 7.4
 */

// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- This plugin displays real-time database contents; caching would be counterproductive


// Hook for adding admin menus
add_action('admin_menu', 'mrdtv_add_admin_menu');

// Hook for enqueueing admin styles and scripts
add_action('admin_enqueue_scripts', 'mrdtv_enqueue_admin_assets');

// Hook for handling CSV export
add_action('admin_init', 'mrdtv_handle_csv_export');

function mrdtv_handle_csv_export()
{
    if (isset($_GET['mrdtv_export']) && $_GET['mrdtv_export'] === 'csv') {
        // Verify nonce
        if (! isset($_GET['mrdtv_export_nonce']) || ! wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['mrdtv_export_nonce'])), 'mrdtv_csv_export')) {
            wp_die(esc_html__('Security check failed.', 'database-table-viewer'));
        }

        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions.', 'database-table-viewer'));
        }

        global $wpdb;
        $table = isset($_GET['table']) ? sanitize_text_field(wp_unslash($_GET['table'])) : '';

        if (! $table) {
            return;
        }

        // Validate table exists in database
        $tables = $wpdb->get_results('SHOW TABLES', ARRAY_N);
        $valid_tables = array_map(function ($row) {
            return $row[0];
        }, $tables);

        if (! in_array($table, $valid_tables, true)) {
            wp_die(esc_html__('Invalid table name.', 'database-table-viewer'));
        }
        // Untaint $table by re-assigning from whitelist
        $table = $valid_tables[array_search($table, $valid_tables)];

        // Fetch columns
        $columns = $wpdb->get_results("SHOW COLUMNS FROM `" . esc_sql($table) . "`");
        $all_column_names = array_map(function ($col) {
            return $col->Field;
        }, $columns);

        $selected_columns = isset($_GET['columns']) ? array_map('sanitize_text_field', wp_unslash((array) $_GET['columns'])) : $all_column_names;
        $selected_columns = array_intersect($selected_columns, $all_column_names);

        // Untaint selected columns
        $valid_selected_columns = array();
        foreach ($selected_columns as $col) {
            if (in_array($col, $all_column_names, true)) {
                $valid_selected_columns[] = $col;
            }
        }
        $selected_columns = $valid_selected_columns;

        if (empty($selected_columns)) {
            $selected_columns = $all_column_names;
        }

        // Fetch data
        $escaped_cols = array_map('esc_sql', $selected_columns);
        $cols_sql = '`' . implode('`, `', $escaped_cols) . '`';
        $escaped_table = esc_sql($table);
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Identifiers are manually escaped via esc_sql
        $query = sprintf('SELECT %s FROM `%s`', $cols_sql, $escaped_table);
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query constructed with esc_sql escaped identifiers
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query constructed with manually escaped identifiers
        $results = $wpdb->get_results($query, ARRAY_A);

        // Set headers
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($table . '_export_' . gmdate('Y-m-d')) . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');

        // Output column headers
        fputcsv($output, $selected_columns);

        // Output rows
        foreach ($results as $row) {
            fputcsv($output, $row);
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Using php://output stream
        fclose($output);
        exit;
    }
}

// Action function to enqueue admin styles and scripts
function mrdtv_enqueue_admin_assets($hook)
{
    $allowed_hooks = array(
        'toplevel_page_database-table-viewer',
        'db-table-viewer_page_mrdtv-db-operations',
        'database-table-viewer_page_mrdtv-db-operations', // Covering potential hook variations
        'database-table-viewer_page_mrdtv-db-backup'
    );

    if (! in_array($hook, $allowed_hooks)) {
        return;
    }
    wp_enqueue_style(
        'mrdtv-admin-styles',
        plugin_dir_url(__FILE__) . 'css/style.css',
        array(),
        '1.0'
    );
    wp_enqueue_script(
        'mrdtv-admin-script',
        plugin_dir_url(__FILE__) . 'js/main.js',
        array(),
        '1.0',
        true
    );
}

// Action function to add the menu page
function mrdtv_add_admin_menu()
{
    add_menu_page(
        __('Database Table Viewer', 'database-table-viewer'),
        __('DB Table Viewer', 'database-table-viewer'),
        'manage_options',
        'database-table-viewer',
        'mrdtv_admin_page_content',
        'dashicons-database-view'
    );
    add_submenu_page(
        'database-table-viewer',
        __('DB Operations', 'database-table-viewer'),
        __('DB Operations', 'database-table-viewer'),
        'manage_options',
        'mrdtv-db-operations',
        'mrdtv_operations_page_content'
    );
    add_submenu_page(
        'database-table-viewer',
        __('DB Backup', 'database-table-viewer'),
        __('DB Backup', 'database-table-viewer'),
        'manage_options',
        'mrdtv-db-backup',
        'mrdtv_backup_page_content'
    );
}

// Helper function to format size
function mrdtv_format_size($bytes)
{
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } elseif ($bytes > 1) {
        return $bytes . ' bytes';
    } elseif ($bytes == 1) {
        return $bytes . ' byte';
    } else {
        return '0 bytes';
    }
}

// Include operations logic
require_once plugin_dir_path(__FILE__) . 'includes/db-operations.php';
require_once plugin_dir_path(__FILE__) . 'includes/db-backup.php';

// Function to display the admin page content
function mrdtv_admin_page_content()
{
    // Check user capabilities
    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'database-table-viewer'));
    }

    global $wpdb;
    $tables = $wpdb->get_results('SHOW TABLES');
    $tables_in_db = 'Tables_in_' . DB_NAME;
    $selected_table = isset($_GET['table']) ? sanitize_text_field(wp_unslash($_GET['table'])) : '';
?>
    <div class="wrap">
        <h1><?php esc_html_e('Database Table Viewer', 'database-table-viewer'); ?></h1>
        <form method="get">
            <input type="hidden" name="page" value="database-table-viewer">
            <label for="mrdtv_table_select"><?php esc_html_e('Select a table:', 'database-table-viewer'); ?></label>
            <select name="table" id="mrdtv_table_select">
                <option value=""><?php esc_html_e('Select a table', 'database-table-viewer'); ?></option>
                <?php foreach ($tables as $table) : ?>
                    <option value="<?php echo esc_attr($table->$tables_in_db); ?>" <?php selected($selected_table, $table->$tables_in_db); ?>><?php echo esc_html($table->$tables_in_db); ?></option>
                <?php endforeach; ?>
            </select>
            <input type="submit" value="<?php esc_attr_e('View Table', 'database-table-viewer'); ?>" class="button button-primary">
        </form>

        <?php
        // Fetch database stats
        $table_status = $wpdb->get_results('SHOW TABLE STATUS', ARRAY_A);
        $total_size = 0;
        $total_tables = count($table_status);
        $largest_tables = array();

        foreach ($table_status as $status) {
            $size = $status['Data_length'] + $status['Index_length'];
            $total_size += $size;
            $largest_tables[] = array(
                'name' => $status['Name'],
                'size' => $size
            );
        }

        // Sort by size descending
        usort($largest_tables, function ($a, $b) {
            return $b['size'] - $a['size'];
        });
        $largest_tables = array_slice($largest_tables, 0, 3);
        ?>

        <details class="mrdtv-collapsible" open>
            <summary><?php esc_html_e('Database Statistics', 'database-table-viewer'); ?></summary>
            <div class="mrdtv-db-stats" style="margin-top: 10px;">
                <div class="mrdtv-stat-card">
                    <h3><?php esc_html_e('Database Overview', 'database-table-viewer'); ?></h3>
                    <p><strong><?php esc_html_e('Total Tables:', 'database-table-viewer'); ?></strong> <?php echo intval($total_tables); ?></p>
                    <p><strong><?php esc_html_e('Total Size:', 'database-table-viewer'); ?></strong> <?php echo esc_html(mrdtv_format_size($total_size)); ?></p>
                    <p><strong><?php esc_html_e('Database Software:', 'database-table-viewer'); ?></strong> <?php echo esc_html($wpdb->get_var("SELECT VERSION()")); ?></p>
                </div>
                <div class="mrdtv-stat-card">
                    <h3><?php esc_html_e('Largest Tables', 'database-table-viewer'); ?></h3>
                    <ul>
                        <?php foreach ($largest_tables as $table) : ?>
                            <li>
                                <strong><?php echo esc_html($table['name']); ?>:</strong> <?php echo esc_html(mrdtv_format_size($table['size'])); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </details>

        <?php if ($selected_table) : ?>
            <h2><?php echo esc_html($selected_table); ?></h2>
            <?php
            $table_exists = false;
            foreach ($tables as $table) {
                if ($table->$tables_in_db === $selected_table) {
                    $table_exists = true;
                    break;
                }
            }

            if (! $table_exists) {
                echo '<div class="error"><p>' . esc_html__('Invalid table selected.', 'database-table-viewer') . '</p></div>';
            } else {
                // Get selected table stats
                $selected_table_stats = null;
                foreach ($table_status as $status) {
                    if ($status['Name'] === $selected_table) {
                        $selected_table_stats = $status;
                        break;
                    }
                }

                if ($selected_table_stats) :
            ?>
                    <details class="mrdtv-collapsible" open>
                        <summary><?php esc_html_e('Table Details', 'database-table-viewer'); ?></summary>
                        <div class="mrdtv-table-details" style="margin-top: 10px;">
                            <ul style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin: 0;">
                                <li><strong><?php esc_html_e('Rows:', 'database-table-viewer'); ?></strong> <?php echo number_format($selected_table_stats['Rows']); ?></li>
                                <li><strong><?php esc_html_e('Size:', 'database-table-viewer'); ?></strong> <?php echo esc_html(mrdtv_format_size($selected_table_stats['Data_length'] + $selected_table_stats['Index_length'])); ?></li>
                                <li><strong><?php esc_html_e('Engine:', 'database-table-viewer'); ?></strong> <?php echo esc_html($selected_table_stats['Engine']); ?></li>
                                <li><strong><?php esc_html_e('Collation:', 'database-table-viewer'); ?></strong> <?php echo esc_html($selected_table_stats['Collation']); ?></li>
                            </ul>
                        </div>
                    </details>
                <?php
                endif;

                // Validate selected table exists
                $all_tables = $wpdb->get_results('SHOW TABLES', ARRAY_N);
                $valid_tables = array_map(function ($row) {
                    return $row[0];
                }, $all_tables);

                if (! in_array($selected_table, $valid_tables, true)) {
                    echo '<div class="error"><p>' . esc_html__('Invalid table selected.', 'database-table-viewer') . '</p></div>';
                    return;
                }
                // Untaint selected table
                $selected_table = $valid_tables[array_search($selected_table, $valid_tables)];

                // Fetch all columns
                $columns = $wpdb->get_results("SHOW COLUMNS FROM `" . esc_sql($selected_table) . "`");
                $all_column_names = array_map(function ($col) {
                    return $col->Field;
                }, $columns);

                // Handle column selection
                $selected_columns = isset($_GET['columns']) ? array_map('sanitize_text_field', wp_unslash((array) $_GET['columns'])) : $all_column_names;
                // Sanitize selected columns
                $selected_columns = array_intersect($selected_columns, $all_column_names);

                // Untaint selected columns
                $valid_selected_columns = array();
                foreach ($selected_columns as $col) {
                    if (in_array($col, $all_column_names, true)) {
                        $valid_selected_columns[] = $col;
                    }
                }
                $selected_columns = $valid_selected_columns;

                if (empty($selected_columns)) {
                    $selected_columns = $all_column_names;
                }

                // Column Selector UI
                ?>
                <details class="mrdtv-collapsible">
                    <summary><?php esc_html_e('Manage Columns', 'database-table-viewer'); ?></summary>
                    <form method="get" style="margin-top: 10px;">
                        <input type="hidden" name="page" value="database-table-viewer">
                        <input type="hidden" name="table" value="<?php echo esc_attr($selected_table); ?>">

                        <div style="margin-bottom: 10px;">
                            <button type="button" id="mrdtv-select-all" class="button button-small"><?php esc_html_e('Select All', 'database-table-viewer'); ?></button>
                            <button type="button" id="mrdtv-deselect-all" class="button button-small"><?php esc_html_e('Deselect All', 'database-table-viewer'); ?></button>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px;">
                            <?php foreach ($all_column_names as $col_name) : ?>
                                <label>
                                    <input type="checkbox" name="columns[]" class="mrdtv-column-checkbox" value="<?php echo esc_attr($col_name); ?>" <?php checked(in_array($col_name, $selected_columns)); ?>>
                                    <?php echo esc_html($col_name); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="submit">
                            <input type="submit" value="<?php esc_attr_e('Apply Columns', 'database-table-viewer'); ?>" class="button button-secondary">
                            <button type="submit" name="mrdtv_export" value="csv" class="button button-primary"><?php esc_html_e('Export CSV', 'database-table-viewer'); ?></button>
                            <input type="hidden" name="mrdtv_export_nonce" value="<?php echo esc_attr(wp_create_nonce('mrdtv_csv_export')); ?>">
                        </p>
                    </form>
                </details>
                <?php

                $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
                $per_page = 100;
                $offset = ($paged - 1) * $per_page;

                // Construct query with selected columns
                $escaped_cols = array_map('esc_sql', $selected_columns);
                $cols_sql = '`' . implode('`, `', $escaped_cols) . '`';
                $escaped_table = esc_sql($selected_table);

                // Use prepare for LIMIT and OFFSET, but identifiers must be interpolated
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table/column identifiers are manually escaped via esc_sql
                $query = sprintf('SELECT %s FROM `%s` LIMIT %%d OFFSET %%d', $cols_sql, $escaped_table);
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query template constructed above with escaped identifiers
                $query = $wpdb->prepare($query, $per_page, $offset);
                // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query uses esc_sql for identifiers and prepare for values
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Query uses prepare() for values, manual escaping for identifiers
                $results = $wpdb->get_results($query, ARRAY_A);

                if ($wpdb->last_error) {
                    echo '<div class="error"><p>' . esc_html($wpdb->last_error) . '</p></div>';
                } else {
                    $total_rows = $wpdb->get_var("SELECT COUNT(*) FROM `" . esc_sql($selected_table) . "`");
                    $total_pages = ceil($total_rows / $per_page);

                    if ($results) :
                ?>
                        <div class="mrdtv-table-container">
                            <table class="wp-list-table widefat striped">
                                <thead>
                                    <tr>
                                        <?php foreach ($selected_columns as $col_name) : ?>
                                            <th><?php echo esc_html($col_name); ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $row) : ?>
                                        <tr>
                                            <?php foreach ($row as $key => $value) : ?>
                                                <td>
                                                    <?php
                                                    $content = $value;
                                                    if (strlen($content) > 100) {
                                                        $short_content = mb_substr($content, 0, 100);
                                                        echo '<span>' . esc_html($short_content) . '... <a href="#" class="read-more">' . esc_html__('Read more', 'database-table-viewer') . '</a></span>';
                                                        echo '<span style="display: none;">' . esc_html($content) . ' <a href="#" class="show-less">' . esc_html__('Show less', 'database-table-viewer') . '</a></span>';
                                                    } else {
                                                        echo esc_html($content);
                                                    }
                                                    ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php
                        if ($total_pages > 1) {
                            $page_links = paginate_links(array(
                                'base' => add_query_arg('paged', '%#%'),
                                'format' => '',
                                'prev_text' => __('&laquo;', 'database-table-viewer'),
                                'next_text' => __('&raquo;', 'database-table-viewer'),
                                'total' => $total_pages,
                                'current' => $paged
                            ));

                            if ($page_links) {
                                echo '<div class="tablenav"><div class="tablenav-pages" style="margin: 1em 0">';
                                echo wp_kses_post($page_links);
                                echo '</div></div>';
                            }
                        }
                        ?>
                    <?php else : ?>
                        <p><?php esc_html_e('No data in this table.', 'database-table-viewer'); ?></p>
                    <?php endif; ?>
                <?php } ?>
            <?php } ?>
        <?php endif; ?>
    </div>
<?php
}
