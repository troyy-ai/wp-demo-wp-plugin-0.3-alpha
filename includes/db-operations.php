<?php
// If this file is called directly, abort.
if (! defined('WPINC')) {
    die;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching -- This file performs database operations that require real-time stats


function mrdtv_operations_page_content()
{
    // Check user capabilities
    if (! current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'database-table-viewer'));
    }

    global $wpdb;
    $message = '';

    // Handle Actions
    if (isset($_POST['mrdtv_action']) && check_admin_referer('mrdtv_operations_action', 'mrdtv_nonce')) {
        $action = sanitize_text_field(wp_unslash($_POST['mrdtv_action']));

        switch ($action) {
            case 'delete_expired_transients':
                $sql = "DELETE a, b FROM {$wpdb->options} a, {$wpdb->options} b
                        WHERE a.option_name LIKE %s
                        AND a.option_name NOT LIKE %s
                        AND b.option_name = CONCAT( '_transient_timeout_', SUBSTRING( a.option_name, 12 ) )
                        AND b.option_value < %d";
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Using prepare() with placeholders
                $rows = $wpdb->query($wpdb->prepare($sql, $wpdb->esc_like('_transient_') . '%', $wpdb->esc_like('_transient_timeout_') . '%', time()));
                // Divide by 2 because each transient has both a value row and a timeout row
                $transient_count = intval($rows / 2);
                /* translators: %d: Number of expired transients deleted */
                $message = sprintf(__('Deleted %d expired transients.', 'database-table-viewer'), $transient_count);
                break;

            case 'delete_all_transients':
                $sql = "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s";
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Using prepare() with placeholders
                $rows = $wpdb->query($wpdb->prepare($sql, $wpdb->esc_like('_transient_') . '%', $wpdb->esc_like('_transient_timeout_') . '%'));
                // Divide by 2 because each transient has both a value row and a timeout row
                $transient_count = intval($rows / 2);
                /* translators: %d: Number of transients deleted */
                $message = sprintf(__('Deleted %d transients.', 'database-table-viewer'), $transient_count);
                break;

            case 'optimize_database':
                $tables = $wpdb->get_results('SHOW TABLES', ARRAY_N);
                $tables = array_map(function ($row) {
                    return $row[0];
                }, $tables);
                foreach ($tables as $table) {
                    // Additional validation: ensure table name is alphanumeric with underscores
                    if (preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
                        $wpdb->query("OPTIMIZE TABLE `" . esc_sql($table) . "`");
                    }
                }
                $message = __('Database optimized successfully.', 'database-table-viewer');
                break;

            case 'remove_post_revisions':
                $sql = "DELETE FROM {$wpdb->posts} WHERE post_type = 'revision'";
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Simple DELETE with hardcoded string, no dynamic values
                $rows = $wpdb->query($sql);
                /* translators: %d: Number of post revisions deleted */
                $message = sprintf(__('Deleted %d post revisions.', 'database-table-viewer'), $rows);
                break;

            case 'delete_spam_comments':
                $sql = "DELETE c, cm FROM {$wpdb->comments} c 
                        LEFT JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id 
                        WHERE c.comment_approved = 'spam'";
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- DELETE with hardcoded string value (spam), no user input
                $rows = $wpdb->query($sql);
                $message = __('Deleted spam comments.', 'database-table-viewer');
                break;

            case 'delete_trashed_comments':
                $sql = "DELETE c, cm FROM {$wpdb->comments} c 
                        LEFT JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id 
                        WHERE c.comment_approved = 'trash'";
                // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- DELETE with hardcoded string value (trash), no user input
                $rows = $wpdb->query($sql);
                $message = __('Deleted trashed comments.', 'database-table-viewer');
                break;
        }
    }

    // Calculate Stats
    // Expired Transients
    $sql_expired = "SELECT COUNT(*) FROM {$wpdb->options} a, {$wpdb->options} b
                    WHERE a.option_name LIKE %s
                    AND a.option_name NOT LIKE %s
                    AND b.option_name = CONCAT( '_transient_timeout_', SUBSTRING( a.option_name, 12 ) )
                    AND b.option_value < %d";
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Using prepare() with placeholders
    $expired_transients_count = $wpdb->get_var($wpdb->prepare($sql_expired, $wpdb->esc_like('_transient_') . '%', $wpdb->esc_like('_transient_timeout_') . '%', time()));

    // All Transients (count only the value entries, not the timeout entries)
    $sql_all_transients = "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name NOT LIKE %s";
    // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Using prepare() with placeholders
    $all_transients_count = $wpdb->get_var($wpdb->prepare($sql_all_transients, $wpdb->esc_like('_transient_') . '%', $wpdb->esc_like('_transient_timeout_') . '%'));

    // Database Overhead
    $tables_status = $wpdb->get_results('SHOW TABLE STATUS', ARRAY_A);
    $total_overhead = 0;
    $tables_with_overhead = 0;
    foreach ($tables_status as $status) {
        if ($status['Data_free'] > 0) {
            $total_overhead += $status['Data_free'];
            $tables_with_overhead++;
        }
    }

    // Post Revisions
    $revisions_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'");

    // Spam Comments
    $spam_comments_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'");

    // Trashed Comments
    $trashed_comments_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'trash'");

?>
    <div class="wrap">
        <h1><?php esc_html_e('Database Operations', 'database-table-viewer'); ?></h1>
        <div style="display: flex; justify-content: space-between; align-items: center;">

            <a href="<?php echo esc_url(add_query_arg(array())); ?>" class="button"><?php esc_html_e('Refresh Stats', 'database-table-viewer'); ?></a>
        </div>

        <!-- Warning Notice -->
        <div class="notice notice-warning" style="border-left-color: #dc3232; margin-top: 20px;">
            <h2 style="margin-top: 0.5em;">⚠️ <?php esc_html_e('Important: Read Before Proceeding', 'database-table-viewer'); ?></h2>
            <p><strong><?php esc_html_e('Database operations can permanently modify or delete data.', 'database-table-viewer'); ?></strong></p>
            <ul style="list-style: disc; margin-left: 20px;">
                <li><?php esc_html_e('Always create a complete database backup before running any operations.', 'database-table-viewer'); ?></li>
                <li><?php esc_html_e('Some operations (like deleting transients or revisions) cannot be undone.', 'database-table-viewer'); ?></li>
                <li><?php esc_html_e('Test operations on a staging environment first if possible.', 'database-table-viewer'); ?></li>
                <li><?php esc_html_e('Optimize operations may temporarily lock tables and affect site performance.', 'database-table-viewer'); ?></li>
            </ul>
            <p style="margin-bottom: 0.5em;">
                <strong><?php esc_html_e('Recommended backup plugins:', 'database-table-viewer'); ?></strong>
                UpdraftPlus, BackWPup, or use your hosting provider's backup tools.
            </p>
        </div>

        <?php if ($message) : ?>
            <div class="updated notice is-dismissible">
                <p><?php echo esc_html($message); ?></p>
            </div>
        <?php endif; ?>

        <div class="mrdtv-operations-list">
            <!-- Delete Expired Transients -->
            <div class="mrdtv-operation-row">
                <div class="mrdtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field('mrdtv_operations_action', 'mrdtv_nonce'); ?>
                        <input type="hidden" name="mrdtv_action" value="delete_expired_transients">
                        <input type="submit" class="button button-primary" value="<?php esc_attr_e('Run', 'database-table-viewer'); ?>">
                    </form>
                </div>
                <div class="mrdtv-op-stats">
                    <strong><?php esc_html_e('Found:', 'database-table-viewer'); ?></strong> <?php echo number_format($expired_transients_count); ?> <?php esc_html_e('expired transients', 'database-table-viewer'); ?><br>
                    <small><?php esc_html_e('Location:', 'database-table-viewer'); ?> <code><?php echo esc_html($wpdb->options); ?></code></small>
                </div>
                <div class="mrdtv-op-desc">
                    <h3><?php esc_html_e('Delete Expired Transients', 'database-table-viewer'); ?></h3>
                    <p><?php esc_html_e('Clean up expired temporary data (transients) from the database.', 'database-table-viewer'); ?></p>
                </div>
            </div>

            <!-- Delete All Transients -->
            <div class="mrdtv-operation-row">
                <div class="mrdtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field('mrdtv_operations_action', 'mrdtv_nonce'); ?>
                        <input type="hidden" name="mrdtv_action" value="delete_all_transients">
                        <input type="submit" class="button button-secondary" value="<?php esc_attr_e('Run', 'database-table-viewer'); ?>">
                    </form>
                </div>
                <div class="mrdtv-op-stats">
                    <strong><?php esc_html_e('Found:', 'database-table-viewer'); ?></strong> <?php echo number_format($all_transients_count); ?> <?php esc_html_e('transients', 'database-table-viewer'); ?><br>
                    <small><?php esc_html_e('Location:', 'database-table-viewer'); ?> <code><?php echo esc_html($wpdb->options); ?></code></small>
                </div>
                <div class="mrdtv-op-desc">
                    <h3><?php esc_html_e('Delete All Transients', 'database-table-viewer'); ?></h3>
                    <p><?php esc_html_e('Clear all temporary data (transients). Useful for clearing caches.', 'database-table-viewer'); ?></p>
                </div>
            </div>

            <!-- Optimize Database -->
            <div class="mrdtv-operation-row">
                <div class="mrdtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field('mrdtv_operations_action', 'mrdtv_nonce'); ?>
                        <input type="hidden" name="mrdtv_action" value="optimize_database">
                        <input type="submit" class="button button-secondary" value="<?php esc_attr_e('Run', 'database-table-viewer'); ?>">
                    </form>
                </div>
                <div class="mrdtv-op-stats">
                    <strong><?php esc_html_e('Overhead:', 'database-table-viewer'); ?></strong> <?php echo esc_html(mrdtv_format_size($total_overhead)); ?><br>
                    <small><?php
                            /* translators: %d: Number of database tables with overhead */
                            printf(esc_html__('Across %d tables', 'database-table-viewer'), intval($tables_with_overhead));
                            ?></small>
                </div>
                <div class="mrdtv-op-desc">
                    <h3><?php esc_html_e('Optimize Database', 'database-table-viewer'); ?></h3>
                    <p><?php esc_html_e('Run OPTIMIZE TABLE on all tables to reclaim unused space.', 'database-table-viewer'); ?></p>
                </div>
            </div>

            <!-- Remove Post Revisions -->
            <div class="mrdtv-operation-row">
                <div class="mrdtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field('mrdtv_operations_action', 'mrdtv_nonce'); ?>
                        <input type="hidden" name="mrdtv_action" value="remove_post_revisions">
                        <input type="submit" class="button button-secondary" value="<?php esc_attr_e('Run', 'database-table-viewer'); ?>">
                    </form>
                </div>
                <div class="mrdtv-op-stats">
                    <strong><?php esc_html_e('Found:', 'database-table-viewer'); ?></strong> <?php echo number_format($revisions_count); ?> <?php esc_html_e('revisions', 'database-table-viewer'); ?><br>
                    <small><?php esc_html_e('Location:', 'database-table-viewer'); ?> <code><?php echo esc_html($wpdb->posts); ?></code></small>
                </div>
                <div class="mrdtv-op-desc">
                    <h3><?php esc_html_e('Remove Post Revisions', 'database-table-viewer'); ?></h3>
                    <p><?php esc_html_e('Delete old post revisions to free up database space.', 'database-table-viewer'); ?></p>
                </div>
            </div>

            <!-- Delete Spam Comments -->
            <div class="mrdtv-operation-row">
                <div class="mrdtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field('mrdtv_operations_action', 'mrdtv_nonce'); ?>
                        <input type="hidden" name="mrdtv_action" value="delete_spam_comments">
                        <input type="submit" class="button button-secondary" value="<?php esc_attr_e('Run', 'database-table-viewer'); ?>">
                    </form>
                </div>
                <div class="mrdtv-op-stats">
                    <strong><?php esc_html_e('Found:', 'database-table-viewer'); ?></strong> <?php echo number_format($spam_comments_count); ?> <?php esc_html_e('spam comments', 'database-table-viewer'); ?><br>
                    <small><?php esc_html_e('Location:', 'database-table-viewer'); ?> <code><?php echo esc_html($wpdb->comments); ?></code></small>
                </div>
                <div class="mrdtv-op-desc">
                    <h3><?php esc_html_e('Delete Spam Comments', 'database-table-viewer'); ?></h3>
                    <p><?php esc_html_e('Delete all comments marked as spam.', 'database-table-viewer'); ?></p>
                </div>
            </div>

            <!-- Delete Trashed Comments -->
            <div class="mrdtv-operation-row">
                <div class="mrdtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field('mrdtv_operations_action', 'mrdtv_nonce'); ?>
                        <input type="hidden" name="mrdtv_action" value="delete_trashed_comments">
                        <input type="submit" class="button button-secondary" value="<?php esc_attr_e('Run', 'database-table-viewer'); ?>">
                    </form>
                </div>
                <div class="mrdtv-op-stats">
                    <strong><?php esc_html_e('Found:', 'database-table-viewer'); ?></strong> <?php echo number_format($trashed_comments_count); ?> <?php esc_html_e('trashed comments', 'database-table-viewer'); ?><br>
                    <small><?php esc_html_e('Location:', 'database-table-viewer'); ?> <code><?php echo esc_html($wpdb->comments); ?></code></small>
                </div>
                <div class="mrdtv-op-desc">
                    <h3><?php esc_html_e('Delete Trashed Comments', 'database-table-viewer'); ?></h3>
                    <p><?php esc_html_e('Delete all comments in the trash.', 'database-table-viewer'); ?></p>
                </div>
            </div>
        </div>
    </div>
<?php
}
