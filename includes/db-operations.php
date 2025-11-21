<?php
// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

function dtv_operations_page_content() {
    // Check user capabilities
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'You do not have sufficient permissions to access this page.', 'database-table-viewer' ) );
    }

    global $wpdb;
    $message = '';

    // Handle Actions
    if ( isset( $_POST['dtv_action'] ) && check_admin_referer( 'dtv_operations_action', 'dtv_nonce' ) ) {
        $action = sanitize_text_field( $_POST['dtv_action'] );

        switch ( $action ) {
            case 'delete_expired_transients':
                $sql = "DELETE a, b FROM {$wpdb->options} a, {$wpdb->options} b
                        WHERE a.option_name LIKE %s
                        AND a.option_name NOT LIKE %s
                        AND b.option_name = CONCAT( '_transient_timeout_', SUBSTRING( a.option_name, 12 ) )
                        AND b.option_value < %d";
                $rows = $wpdb->query( $wpdb->prepare( $sql, $wpdb->esc_like( '_transient_' ) . '%', $wpdb->esc_like( '_transient_timeout_' ) . '%', time() ) );
                $message = sprintf( __( 'Deleted %d expired transients.', 'database-table-viewer' ), $rows );
                break;

            case 'delete_all_transients':
                $sql = "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s";
                $rows = $wpdb->query( $wpdb->prepare( $sql, $wpdb->esc_like( '_transient_' ) . '%', $wpdb->esc_like( '_transient_timeout_' ) . '%' ) );
                $message = sprintf( __( 'Deleted %d transients.', 'database-table-viewer' ), $rows );
                break;

            case 'optimize_database':
                $tables = $wpdb->get_results( 'SHOW TABLES', ARRAY_N );
                $tables = array_map( function( $row ) { return $row[0]; }, $tables );
                foreach ( $tables as $table ) {
                    // Additional validation: ensure table name is alphanumeric with underscores
                    if ( preg_match( '/^[a-zA-Z0-9_]+$/', $table ) ) {
                        $wpdb->query( "OPTIMIZE TABLE `" . esc_sql( $table ) . "`" );
                    }
                }
                $message = __( 'Database optimized successfully.', 'database-table-viewer' );
                break;

            case 'remove_post_revisions':
                $sql = "DELETE FROM {$wpdb->posts} WHERE post_type = 'revision'";
                $rows = $wpdb->query( $sql );
                $message = sprintf( __( 'Deleted %d post revisions.', 'database-table-viewer' ), $rows );
                break;

            case 'delete_spam_comments':
                $sql = "DELETE c, cm FROM {$wpdb->comments} c 
                        LEFT JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id 
                        WHERE c.comment_approved = 'spam'";
                $rows = $wpdb->query( $sql );
                $message = __( 'Deleted spam comments.', 'database-table-viewer' );
                break;

            case 'delete_trashed_comments':
                $sql = "DELETE c, cm FROM {$wpdb->comments} c 
                        LEFT JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id 
                        WHERE c.comment_approved = 'trash'";
                $rows = $wpdb->query( $sql );
                $message = __( 'Deleted trashed comments.', 'database-table-viewer' );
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
    $expired_transients_count = $wpdb->get_var( $wpdb->prepare( $sql_expired, $wpdb->esc_like( '_transient_' ) . '%', $wpdb->esc_like( '_transient_timeout_' ) . '%', time() ) );

    // All Transients
    $sql_all_transients = "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s";
    $all_transients_count = $wpdb->get_var( $wpdb->prepare( $sql_all_transients, $wpdb->esc_like( '_transient_' ) . '%', $wpdb->esc_like( '_transient_timeout_' ) . '%' ) );

    // Database Overhead
    $tables_status = $wpdb->get_results( 'SHOW TABLE STATUS', ARRAY_A );
    $total_overhead = 0;
    $tables_with_overhead = 0;
    foreach ( $tables_status as $status ) {
        if ( $status['Data_free'] > 0 ) {
            $total_overhead += $status['Data_free'];
            $tables_with_overhead++;
        }
    }

    // Post Revisions
    $revisions_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" );

    // Spam Comments
    $spam_comments_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'" );

    // Trashed Comments
    $trashed_comments_count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'trash'" );

    ?>
    <div class="wrap">
        <h1><?php _e( 'Database Operations', 'database-table-viewer' ); ?></h1>
        <div style="display: flex; justify-content: space-between; align-items: center;">
            
            <a href="<?php echo esc_url( add_query_arg( array() ) ); ?>" class="button"><?php _e( 'Refresh Stats', 'database-table-viewer' ); ?></a>
        </div>
        
        <!-- Warning Notice -->
        <div class="notice notice-warning" style="border-left-color: #dc3232; margin-top: 20px;">
            <h2 style="margin-top: 0.5em;">⚠️ <?php _e( 'Important: Read Before Proceeding', 'database-table-viewer' ); ?></h2>
            <p><strong><?php _e( 'Database operations can permanently modify or delete data.', 'database-table-viewer' ); ?></strong></p>
            <ul style="list-style: disc; margin-left: 20px;">
                <li><?php _e( 'Always create a complete database backup before running any operations.', 'database-table-viewer' ); ?></li>
                <li><?php _e( 'Some operations (like deleting transients or revisions) cannot be undone.', 'database-table-viewer' ); ?></li>
                <li><?php _e( 'Test operations on a staging environment first if possible.', 'database-table-viewer' ); ?></li>
                <li><?php _e( 'Optimize operations may temporarily lock tables and affect site performance.', 'database-table-viewer' ); ?></li>
            </ul>
            <p style="margin-bottom: 0.5em;">
                <strong><?php _e( 'Recommended backup plugins:', 'database-table-viewer' ); ?></strong>
                UpdraftPlus, BackWPup, or use your hosting provider's backup tools.
            </p>
        </div>
        
        <?php if ( $message ) : ?>
            <div class="updated notice is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
        <?php endif; ?>

        <div class="dtv-operations-list">
            <!-- Delete Expired Transients -->
            <div class="dtv-operation-row">
                <div class="dtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field( 'dtv_operations_action', 'dtv_nonce' ); ?>
                        <input type="hidden" name="dtv_action" value="delete_expired_transients">
                        <input type="submit" class="button button-primary" value="<?php _e( 'Run', 'database-table-viewer' ); ?>">
                    </form>
                </div>
                <div class="dtv-op-stats">
                    <strong><?php _e( 'Found:', 'database-table-viewer' ); ?></strong> <?php echo number_format( $expired_transients_count ); ?> <?php _e( 'expired transients', 'database-table-viewer' ); ?><br>
                    <small><?php _e( 'Location:', 'database-table-viewer' ); ?> <code><?php echo $wpdb->options; ?></code></small>
                </div>
                <div class="dtv-op-desc">
                    <h3><?php _e( 'Delete Expired Transients', 'database-table-viewer' ); ?></h3>
                    <p><?php _e( 'Clean up expired temporary data (transients) from the database.', 'database-table-viewer' ); ?></p>
                </div>
            </div>

            <!-- Delete All Transients -->
            <div class="dtv-operation-row">
                <div class="dtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field( 'dtv_operations_action', 'dtv_nonce' ); ?>
                        <input type="hidden" name="dtv_action" value="delete_all_transients">
                        <input type="submit" class="button button-secondary" value="<?php _e( 'Run', 'database-table-viewer' ); ?>">
                    </form>
                </div>
                <div class="dtv-op-stats">
                    <strong><?php _e( 'Found:', 'database-table-viewer' ); ?></strong> <?php echo number_format( $all_transients_count ); ?> <?php _e( 'transients', 'database-table-viewer' ); ?><br>
                    <small><?php _e( 'Location:', 'database-table-viewer' ); ?> <code><?php echo $wpdb->options; ?></code></small>
                </div>
                <div class="dtv-op-desc">
                    <h3><?php _e( 'Delete All Transients', 'database-table-viewer' ); ?></h3>
                    <p><?php _e( 'Clear all temporary data (transients). Useful for clearing caches.', 'database-table-viewer' ); ?></p>
                </div>
            </div>

            <!-- Optimize Database -->
            <div class="dtv-operation-row">
                <div class="dtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field( 'dtv_operations_action', 'dtv_nonce' ); ?>
                        <input type="hidden" name="dtv_action" value="optimize_database">
                        <input type="submit" class="button button-secondary" value="<?php _e( 'Run', 'database-table-viewer' ); ?>">
                    </form>
                </div>
                <div class="dtv-op-stats">
                    <strong><?php _e( 'Overhead:', 'database-table-viewer' ); ?></strong> <?php echo dtv_format_size( $total_overhead ); ?><br>
                    <small><?php printf( __( 'Across %d tables', 'database-table-viewer' ), $tables_with_overhead ); ?></small>
                </div>
                <div class="dtv-op-desc">
                    <h3><?php _e( 'Optimize Database', 'database-table-viewer' ); ?></h3>
                    <p><?php _e( 'Run OPTIMIZE TABLE on all tables to reclaim unused space.', 'database-table-viewer' ); ?></p>
                </div>
            </div>

            <!-- Remove Post Revisions -->
            <div class="dtv-operation-row">
                <div class="dtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field( 'dtv_operations_action', 'dtv_nonce' ); ?>
                        <input type="hidden" name="dtv_action" value="remove_post_revisions">
                        <input type="submit" class="button button-secondary" value="<?php _e( 'Run', 'database-table-viewer' ); ?>">
                    </form>
                </div>
                <div class="dtv-op-stats">
                    <strong><?php _e( 'Found:', 'database-table-viewer' ); ?></strong> <?php echo number_format( $revisions_count ); ?> <?php _e( 'revisions', 'database-table-viewer' ); ?><br>
                    <small><?php _e( 'Location:', 'database-table-viewer' ); ?> <code><?php echo $wpdb->posts; ?></code></small>
                </div>
                <div class="dtv-op-desc">
                    <h3><?php _e( 'Remove Post Revisions', 'database-table-viewer' ); ?></h3>
                    <p><?php _e( 'Delete old post revisions to free up database space.', 'database-table-viewer' ); ?></p>
                </div>
            </div>

            <!-- Delete Spam Comments -->
            <div class="dtv-operation-row">
                <div class="dtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field( 'dtv_operations_action', 'dtv_nonce' ); ?>
                        <input type="hidden" name="dtv_action" value="delete_spam_comments">
                        <input type="submit" class="button button-secondary" value="<?php _e( 'Run', 'database-table-viewer' ); ?>">
                    </form>
                </div>
                <div class="dtv-op-stats">
                    <strong><?php _e( 'Found:', 'database-table-viewer' ); ?></strong> <?php echo number_format( $spam_comments_count ); ?> <?php _e( 'spam comments', 'database-table-viewer' ); ?><br>
                    <small><?php _e( 'Location:', 'database-table-viewer' ); ?> <code><?php echo $wpdb->comments; ?></code></small>
                </div>
                <div class="dtv-op-desc">
                    <h3><?php _e( 'Delete Spam Comments', 'database-table-viewer' ); ?></h3>
                    <p><?php _e( 'Delete all comments marked as spam.', 'database-table-viewer' ); ?></p>
                </div>
            </div>

            <!-- Delete Trashed Comments -->
            <div class="dtv-operation-row">
                <div class="dtv-op-action">
                    <form method="post">
                        <?php wp_nonce_field( 'dtv_operations_action', 'dtv_nonce' ); ?>
                        <input type="hidden" name="dtv_action" value="delete_trashed_comments">
                        <input type="submit" class="button button-secondary" value="<?php _e( 'Run', 'database-table-viewer' ); ?>">
                    </form>
                </div>
                <div class="dtv-op-stats">
                    <strong><?php _e( 'Found:', 'database-table-viewer' ); ?></strong> <?php echo number_format( $trashed_comments_count ); ?> <?php _e( 'trashed comments', 'database-table-viewer' ); ?><br>
                    <small><?php _e( 'Location:', 'database-table-viewer' ); ?> <code><?php echo $wpdb->comments; ?></code></small>
                </div>
                <div class="dtv-op-desc">
                    <h3><?php _e( 'Delete Trashed Comments', 'database-table-viewer' ); ?></h3>
                    <p><?php _e( 'Delete all comments in the trash.', 'database-table-viewer' ); ?></p>
                </div>
            </div>
        </div>
    </div>
    <?php
}
