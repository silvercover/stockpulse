<?php

namespace SilvercoverSmsStock\Admin;

use SilvercoverSmsStock\Database;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

class LogsPage {

    private int $per_page = 20;

    public function render(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        global $wpdb;
        $log_table = Database::get_notifications_log_table();

        $table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $log_table ) ) === $log_table;
        if ( ! $table_exists ) {
            ?>
            <div class="wrap">
                <h1><?php esc_html_e( 'Notification Logs', 'silvercover-sms-stock' ); ?></h1>
                <p><?php esc_html_e( 'Log table does not exist.', 'silvercover-sms-stock' ); ?></p>
            </div>
            <?php
            return;
        }

        // Read and sanitize read-only GET filters
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
        if ( ! in_array( $status_filter, array( 'sent', 'failed' ), true ) ) {
            $status_filter = '';
        }

        $date_from = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
            $date_from = '';
        }

        $date_to = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
            $date_to = '';
        }

        $search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';

        $current_page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        $offset = ( $current_page - 1 ) * $this->per_page;

        // Build WHERE clause safely
        $where  = array( '1=1' );
        $values = array();

        if ( $status_filter !== '' ) {
            $where[]  = 'status = %s';
            $values[] = $status_filter;
        }

        if ( $date_from !== '' ) {
            $from_gmt = get_gmt_from_date( $date_from . ' 00:00:00', 'Y-m-d H:i:s' );
            $where[]  = 'sent_at >= %s';
            $values[] = $from_gmt;
        }

        if ( $date_to !== '' ) {
            $to_gmt   = get_gmt_from_date( $date_to . ' 23:59:59', 'Y-m-d H:i:s' );
            $where[]  = 'sent_at <= %s';
            $values[] = $to_gmt;
        }

        if ( $search !== '' ) {
            $like     = '%' . $wpdb->esc_like( $search ) . '%';
            $where[]  = '(phone LIKE %s OR message LIKE %s)';
            $values[] = $like;
            $values[] = $like;
        }

        $where_sql = implode( ' AND ', $where );

        // Count total matching logs
        if ( ! empty( $values ) ) {
            $total_items = (int) $wpdb->get_var(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
                $wpdb->prepare( "SELECT COUNT(*) FROM {$log_table} WHERE {$where_sql}", ...$values )
            );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $total_items = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$log_table}" );
        }

        $total_pages = $total_items > 0 ? (int) ceil( $total_items / $this->per_page ) : 1;

        // Fetch paginated logs
        $query_values = array_merge( $values, array( $this->per_page, $offset ) );
        $logs         = $wpdb->get_results(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
            $wpdb->prepare( "SELECT * FROM {$log_table} WHERE {$where_sql} ORDER BY id DESC LIMIT %d OFFSET %d", ...$query_values ),
            ARRAY_A
        );

        $has_filters = ( $status_filter !== '' || $date_from !== '' || $date_to !== '' || $search !== '' );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Notification Logs', 'silvercover-sms-stock' ); ?></h1>

            <!-- Filters -->
            <div class="sp-stats-filters" style="margin:15px 0;">
                <form method="get" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <input type="hidden" name="page" value="silvercover-sms-stock-logs">

                    <select name="status">
                        <option value=""><?php esc_html_e( 'All Statuses', 'silvercover-sms-stock' ); ?></option>
                        <option value="sent" <?php selected( $status_filter, 'sent' ); ?>>
                            <?php esc_html_e( 'Sent Successfully', 'silvercover-sms-stock' ); ?>
                        </option>
                        <option value="failed" <?php selected( $status_filter, 'failed' ); ?>>
                            <?php esc_html_e( 'Failed', 'silvercover-sms-stock' ); ?>
                        </option>
                    </select>

                    <label>
                        <?php esc_html_e( 'From:', 'silvercover-sms-stock' ); ?>
                        <input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>">
                    </label>

                    <label>
                        <?php esc_html_e( 'To:', 'silvercover-sms-stock' ); ?>
                        <input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>">
                    </label>

                    <input type="search"
                           name="s"
                           value="<?php echo esc_attr( $search ); ?>"
                           placeholder="<?php echo esc_attr__( 'Search phone or message...', 'silvercover-sms-stock' ); ?>"
                           class="regular-text"
                           style="max-width:220px;">

                    <?php submit_button( __( 'Filter', 'silvercover-sms-stock' ), 'secondary', 'filter_action', false ); ?>

                    <?php if ( $has_filters ) : ?>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=silvercover-sms-stock-logs' ) ); ?>" class="button">
                            <?php esc_html_e( 'Reset', 'silvercover-sms-stock' ); ?>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if ( empty( $logs ) ) : ?>
                <p><?php esc_html_e( 'No notification logs found.', 'silvercover-sms-stock' ); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?php esc_html_e( 'Product', 'silvercover-sms-stock' ); ?></th>
                            <th><?php esc_html_e( 'Phone', 'silvercover-sms-stock' ); ?></th>
                            <th><?php esc_html_e( 'Channel', 'silvercover-sms-stock' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'silvercover-sms-stock' ); ?></th>
                            <th><?php esc_html_e( 'Message', 'silvercover-sms-stock' ); ?></th>
                            <th><?php esc_html_e( 'Date', 'silvercover-sms-stock' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $logs as $row ) : ?>
                            <?php
                            $pid          = absint( $row['product_id'] ?? 0 );
                            $vid          = absint( $row['variation_id'] ?? 0 );
                            $product_name = $pid > 0 ? get_the_title( $pid ) : '—';
                            $edit_link    = $pid > 0 ? get_edit_post_link( $pid ) : '';

                            $variation_label = '';
                            if ( $vid > 0 ) {
                                $variation = wc_get_product( $vid );
                                if ( $variation && $variation instanceof \WC_Product_Variation ) {
                                    $parts = array();
                                    foreach ( $variation->get_variation_attributes() as $attr_key => $attr_value ) {
                                        $taxonomy = str_replace( 'attribute_', '', $attr_key );
                                        $term     = get_term_by( 'slug', $attr_value, $taxonomy );
                                        $parts[]  = $term ? $term->name : $attr_value;
                                    }
                                    $variation_label = implode( ' - ', $parts );
                                }
                            }

                            $is_sent      = ( $row['status'] ?? '' ) === 'sent';
                            $status_class = $is_sent ? 'sp-status-active' : 'sp-status-expired';
                            $status_label = $is_sent
                                ? __( 'Sent', 'silvercover-sms-stock' )
                                : __( 'Failed', 'silvercover-sms-stock' );

                            $sent_at_local = '—';
                            if ( ! empty( $row['sent_at'] ) ) {
                                $timestamp     = strtotime( $row['sent_at'] . ' UTC' );
                                $sent_at_local = $timestamp ? wp_date( 'Y/m/d H:i:s', $timestamp ) : '—';
                            }
                            ?>
                            <tr>
                                <td><?php echo esc_html( $row['id'] ); ?></td>
                                <td>
                                    <?php if ( $edit_link ) : ?>
                                        <a href="<?php echo esc_url( $edit_link ); ?>">
                                            <?php echo esc_html( $product_name ?: '#' . $pid ); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo esc_html( $product_name ); ?>
                                    <?php endif; ?>
                                    <?php if ( $variation_label !== '' ) : ?>
                                        <br><small><?php echo esc_html( $variation_label ); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td dir="ltr"><?php echo esc_html( $row['phone'] ?? '' ); ?></td>
                                <td><?php echo esc_html( strtoupper( $row['channel'] ?? 'sms' ) ); ?></td>
                                <td>
                                    <span class="sp-status <?php echo esc_attr( $status_class ); ?>">
                                        <?php echo esc_html( $status_label ); ?>
                                    </span>
                                </td>
                                <td><?php echo esc_html( $row['message'] ?? '—' ); ?></td>
                                <td dir="ltr"><?php echo esc_html( $sent_at_local ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ( $total_pages > 1 ) : ?>
                    <div class="sp-stats-pagination">
                        <?php
                        $add_args = array();
                        if ( $status_filter !== '' ) {
                            $add_args['status'] = $status_filter;
                        }
                        if ( $date_from !== '' ) {
                            $add_args['date_from'] = $date_from;
                        }
                        if ( $date_to !== '' ) {
                            $add_args['date_to'] = $date_to;
                        }
                        if ( $search !== '' ) {
                            $add_args['s'] = $search;
                        }

                        echo wp_kses_post(
                            paginate_links( array(
                                'base'      => add_query_arg( 'paged', '%#%' ),
                                'format'    => '',
                                'current'   => $current_page,
                                'total'     => $total_pages,
                                'prev_text' => '&laquo; ' . __( 'Previous', 'silvercover-sms-stock' ),
                                'next_text' => __( 'Next', 'silvercover-sms-stock' ) . ' &raquo;',
                                'type'      => 'plain',
                                'add_args'  => $add_args,
                            ) )
                        );
                        ?>
                        <span class="sp-stats-page-info">
                            <?php
                            printf(
                                /* translators: 1: current page number, 2: total pages, 3: total records */
                                esc_html__( 'Page %1$d of %2$d (%3$d records)', 'silvercover-sms-stock' ),
                                absint( $current_page ),
                                absint( $total_pages ),
                                absint( $total_items )
                            );
                            ?>
                        </span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php
    }
}
