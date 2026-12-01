<?php

namespace SilvercoverSmsStock\Admin;

use SilvercoverSmsStock\Database;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.Security.NonceVerification.Recommended, PluginCheck.Security.DirectDB.UnescapedDBParameter

class StatsPage {

    private int $per_page = 20;

    public function render(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $this->handle_purge_logs();

        global $wpdb;
        $table     = Database::get_subscriptions_table();
        $log_table = Database::get_notifications_log_table();

        // Overall stats
        $stats = $wpdb->get_row(
            "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN status = 'notified' THEN 1 ELSE 0 END) as notified_count,
                SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted_count,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
                SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired_count
            FROM {$table}",
            ARRAY_A
        );

        $conversion_rate = 0;
        if ( (int) $stats['notified_count'] > 0 ) {
            $conversion_rate = round( ( (int) $stats['converted_count'] / (int) $stats['notified_count'] ) * 100, 1 );
        }

        // Recent subscriptions
        $seven_days_ago = gmdate( 'Y-m-d H:i:s', time() - ( 7 * DAY_IN_SECONDS ) );
        $recent_count   = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE created_at >= %s",
                $seven_days_ago
            )
        );

        $today_start = gmdate( 'Y-m-d 00:00:00' );
        $today_count = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE created_at >= %s",
                $today_start
            )
        );

        // Log stats
        $log_exists   = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $log_table ) ) === $log_table;
        $log_count    = 0;
        $log_oldest   = '';
        $log_sent     = 0;
        $log_failed   = 0;

        if ( $log_exists ) {
            $log_stats = $wpdb->get_row(
                "SELECT
                    COUNT(*) as total,
                    MIN(sent_at) as oldest,
                    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent_count,
                    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
                FROM {$log_table}",
                ARRAY_A
            );

            $log_count  = (int) ( $log_stats['total'] ?? 0 );
            $log_oldest = $log_stats['oldest'] ?? '';
            $log_sent   = (int) ( $log_stats['sent_count'] ?? 0 );
            $log_failed = (int) ( $log_stats['failed_count'] ?? 0 );
        }

        // Pagination and sorting for popular products
        $current_page = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
        $offset       = ( $current_page - 1 ) * $this->per_page;

        $stock_filter = isset( $_GET['stock_status'] ) ? sanitize_text_field( wp_unslash( $_GET['stock_status'] ) ) : '';

        $allowed_orderby = array(
            'demand_count' => 'demand_count',
            'active_count' => 'active_count',
        );
        $raw_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'demand_count';
        $orderby     = $allowed_orderby[ $raw_orderby ] ?? 'demand_count';

        $raw_order = isset( $_GET['order'] ) ? strtoupper( sanitize_key( wp_unslash( $_GET['order'] ) ) ) : 'DESC';
        $order     = in_array( $raw_order, array( 'ASC', 'DESC' ), true ) ? $raw_order : 'DESC';

        $total_products = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM (
                SELECT product_id, variation_id
                FROM {$table}
                GROUP BY product_id, variation_id
            ) AS grouped"
        );

        $total_pages = ceil( $total_products / $this->per_page );

        $popular_products = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT
                    s.product_id,
                    s.variation_id,
                    COUNT(*) as demand_count,
                    SUM(CASE WHEN s.status = 'active' THEN 1 ELSE 0 END) as active_count
                FROM {$table} AS s
                GROUP BY s.product_id, s.variation_id
                ORDER BY {$orderby} {$order}, s.product_id ASC
                LIMIT %d OFFSET %d",
                $this->per_page,
                $offset
            ),
            ARRAY_A
        );

        if ( ! empty( $stock_filter ) ) {
            $popular_products = array_filter( $popular_products, function ( $row ) use ( $stock_filter ) {
                $pid     = absint( $row['variation_id'] ?? 0 ) ?: absint( $row['product_id'] );
                $product = wc_get_product( $pid );
                if ( ! $product ) {
                    return false;
                }
                if ( $stock_filter === 'instock' ) {
                    return $product->is_in_stock();
                }
                if ( $stock_filter === 'outofstock' ) {
                    return ! $product->is_in_stock();
                }
                return true;
            } );
        }

        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Silvercover SMS Stock Alerts for WooCommerce Statistics', 'silvercover-sms-stock' ); ?></h1>

            <?php settings_errors( 'silvercover_sms_stock_stats' ); ?>

            <!-- Summary Cards -->
            <div class="sp-stats-cards">
                <div class="sp-stat-card sp-stat-active">
                    <div class="sp-stat-icon">📋</div>
                    <div class="sp-stat-content">
                        <div class="sp-stat-number"><?php echo esc_html( number_format_i18n( $stats['active_count'] ) ); ?></div>
                        <div class="sp-stat-label"><?php esc_html_e( 'Active', 'silvercover-sms-stock' ); ?></div>
                    </div>
                </div>
                <div class="sp-stat-card sp-stat-notified">
                    <div class="sp-stat-icon">📨</div>
                    <div class="sp-stat-content">
                        <div class="sp-stat-number"><?php echo esc_html( number_format_i18n( $stats['notified_count'] ) ); ?></div>
                        <div class="sp-stat-label"><?php esc_html_e( 'Notified', 'silvercover-sms-stock' ); ?></div>
                    </div>
                </div>
                <div class="sp-stat-card sp-stat-converted">
                    <div class="sp-stat-icon">🛒</div>
                    <div class="sp-stat-content">
                        <div class="sp-stat-number"><?php echo esc_html( number_format_i18n( $stats['converted_count'] ) ); ?></div>
                        <div class="sp-stat-label"><?php esc_html_e( 'Converted', 'silvercover-sms-stock' ); ?></div>
                    </div>
                </div>
                <div class="sp-stat-card sp-stat-rate">
                    <div class="sp-stat-icon">📊</div>
                    <div class="sp-stat-content">
                        <div class="sp-stat-number"><?php echo esc_html( $conversion_rate . '%' ); ?></div>
                        <div class="sp-stat-label"><?php esc_html_e( 'Conversion Rate', 'silvercover-sms-stock' ); ?></div>
                    </div>
                </div>
                <div class="sp-stat-card">
                    <div class="sp-stat-icon">📅</div>
                    <div class="sp-stat-content">
                        <div class="sp-stat-number"><?php echo esc_html( number_format_i18n( $today_count ) ); ?></div>
                        <div class="sp-stat-label"><?php esc_html_e( 'Today', 'silvercover-sms-stock' ); ?></div>
                    </div>
                </div>
                <div class="sp-stat-card">
                    <div class="sp-stat-icon">📆</div>
                    <div class="sp-stat-content">
                        <div class="sp-stat-number"><?php echo esc_html( number_format_i18n( $recent_count ) ); ?></div>
                        <div class="sp-stat-label"><?php esc_html_e( 'Last 7 Days', 'silvercover-sms-stock' ); ?></div>
                    </div>
                </div>
                <div class="sp-stat-card">
                    <div class="sp-stat-icon">📁</div>
                    <div class="sp-stat-content">
                        <div class="sp-stat-number"><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></div>
                        <div class="sp-stat-label"><?php esc_html_e( 'Total', 'silvercover-sms-stock' ); ?></div>
                    </div>
                </div>
            </div>

            <!-- Notification Logs Management -->
            <h2><?php esc_html_e( 'Notification Logs', 'silvercover-sms-stock' ); ?></h2>

            <div class="sp-logs-summary">
                <table class="widefat" style="max-width:600px;">
                    <tbody>
                        <tr>
                            <td><strong><?php esc_html_e( 'Total Log Records', 'silvercover-sms-stock' ); ?></strong></td>
                            <td><?php echo esc_html( number_format_i18n( $log_count ) ); ?></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Sent Successfully', 'silvercover-sms-stock' ); ?></strong></td>
                            <td><span style="color:green;"><?php echo esc_html( number_format_i18n( $log_sent ) ); ?></span></td>
                        </tr>
                        <tr>
                            <td><strong><?php esc_html_e( 'Failed', 'silvercover-sms-stock' ); ?></strong></td>
                            <td><span style="color:red;"><?php echo esc_html( number_format_i18n( $log_failed ) ); ?></span></td>
                        </tr>
                        <?php if ( ! empty( $log_oldest ) ) : ?>
                            <tr>
                                <td><strong><?php esc_html_e( 'Oldest Record', 'silvercover-sms-stock' ); ?></strong></td>
                                <td><?php echo esc_html( wp_date( 'Y/m/d H:i', strtotime( $log_oldest ) ) ); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if ( $log_count > 0 ) : ?>
                    <div class="sp-logs-actions" style="margin-top:15px;">
                        <form method="post" style="display:inline-block; margin-left:10px;">
                            <?php wp_nonce_field( 'silvercover_sms_stock_purge_logs', '_sp_purge_nonce' ); ?>
                            <input type="hidden" name="sp_purge_logs" value="older_than_30">
                            <button type="submit" class="button"
                                    onclick="return confirm('<?php echo esc_js( __( 'Delete all notification logs older than 30 days?', 'silvercover-sms-stock' ) ); ?>')">
                                <?php esc_html_e( 'Delete Logs Older Than 30 Days', 'silvercover-sms-stock' ); ?>
                            </button>
                        </form>

                        <form method="post" style="display:inline-block; margin-left:10px;">
                            <?php wp_nonce_field( 'silvercover_sms_stock_purge_logs', '_sp_purge_nonce' ); ?>
                            <input type="hidden" name="sp_purge_logs" value="older_than_60">
                            <button type="submit" class="button"
                                    onclick="return confirm('<?php echo esc_js( __( 'Delete all notification logs older than 60 days?', 'silvercover-sms-stock' ) ); ?>')">
                                <?php esc_html_e( 'Delete Logs Older Than 60 Days', 'silvercover-sms-stock' ); ?>
                            </button>
                        </form>

                        <form method="post" style="display:inline-block; margin-left:10px;">
                            <?php wp_nonce_field( 'silvercover_sms_stock_purge_logs', '_sp_purge_nonce' ); ?>
                            <input type="hidden" name="sp_purge_logs" value="failed_only">
                            <button type="submit" class="button"
                                    onclick="return confirm('<?php echo esc_js( __( 'Delete all failed notification logs?', 'silvercover-sms-stock' ) ); ?>')">
                                <?php esc_html_e( 'Delete Failed Logs Only', 'silvercover-sms-stock' ); ?>
                            </button>
                        </form>

                        <form method="post" style="display:inline-block; margin-left:10px;">
                            <?php wp_nonce_field( 'silvercover_sms_stock_purge_logs', '_sp_purge_nonce' ); ?>
                            <input type="hidden" name="sp_purge_logs" value="all">
                            <button type="submit" class="button button-link-delete"
                                    onclick="return confirm('<?php echo esc_js( __( 'WARNING: This will permanently delete ALL notification logs. This action cannot be undone. Continue?', 'silvercover-sms-stock' ) ); ?>')">
                                <?php esc_html_e( 'Delete All Logs', 'silvercover-sms-stock' ); ?>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Most Demanded Products -->
            <h2 style="margin-top:30px;"><?php esc_html_e( 'Most Demanded Products', 'silvercover-sms-stock' ); ?></h2>

            <!-- Filters -->
            <div class="sp-stats-filters">
                <form method="get">
                    <input type="hidden" name="page" value="silvercover-sms-stock-stats">
                    <?php if ( isset( $_GET['orderby'] ) ) : ?>
                        <input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
                    <?php endif; ?>
                    <?php if ( isset( $_GET['order'] ) ) : ?>
                        <input type="hidden" name="order" value="<?php echo esc_attr( strtolower( $order ) ); ?>">
                    <?php endif; ?>
                    <select name="stock_status">
                        <option value=""><?php esc_html_e( 'All Stock Statuses', 'silvercover-sms-stock' ); ?></option>
                        <option value="outofstock" <?php selected( $stock_filter, 'outofstock' ); ?>>
                            <?php esc_html_e( 'Out of Stock Only', 'silvercover-sms-stock' ); ?>
                        </option>
                        <option value="instock" <?php selected( $stock_filter, 'instock' ); ?>>
                            <?php esc_html_e( 'In Stock Only', 'silvercover-sms-stock' ); ?>
                        </option>
                    </select>
                    <?php submit_button( __( 'Filter', 'silvercover-sms-stock' ), 'secondary', 'filter_action', false ); ?>
                </form>
            </div>

            <?php if ( empty( $popular_products ) ) : ?>
                <p><?php esc_html_e( 'No data available yet.', 'silvercover-sms-stock' ); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><?php esc_html_e( 'Product', 'silvercover-sms-stock' ); ?></th>
                            <th><?php esc_html_e( 'Variation', 'silvercover-sms-stock' ); ?></th>
                            <th><?php esc_html_e( 'Stock Status', 'silvercover-sms-stock' ); ?></th>
                            <?php $this->render_sortable_header( 'demand_count', __( 'Total Requests', 'silvercover-sms-stock' ), $orderby, $order ); ?>
                            <?php $this->render_sortable_header( 'active_count', __( 'Active Waiting', 'silvercover-sms-stock' ), $orderby, $order ); ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rank = $offset;
                        foreach ( $popular_products as $row ) :
                            $rank++;
                            $pid     = absint( $row['product_id'] );
                            $vid     = absint( $row['variation_id'] ?? 0 );
                            $product = wc_get_product( $vid ?: $pid );

                            if ( ! $product ) {
                                continue;
                            }

                            $product_name = get_the_title( $pid );
                            $edit_link    = get_edit_post_link( $pid );
                            $in_stock     = $product->is_in_stock();

                            $variation_label = '—';
                            if ( $vid > 0 && $product instanceof \WC_Product_Variation ) {
                                $attrs = $product->get_variation_attributes();
                                $parts = array();
                                foreach ( $attrs as $attr_key => $attr_value ) {
                                    $taxonomy = str_replace( 'attribute_', '', $attr_key );
                                    $term     = get_term_by( 'slug', $attr_value, $taxonomy );
                                    $parts[]  = $term ? $term->name : $attr_value;
                                }
                                $variation_label = implode( ' - ', $parts );
                            }
                            ?>
                            <tr>
                                <td><?php echo esc_html( $rank ); ?></td>
                                <td>
                                    <a href="<?php echo esc_url( $edit_link ); ?>">
                                        <?php echo esc_html( $product_name ); ?>
                                    </a>
                                </td>
                                <td><?php echo esc_html( $variation_label ); ?></td>
                                <td>
                                    <?php if ( $in_stock ) : ?>
                                        <span style="color:green;">&#10003; <?php esc_html_e( 'In Stock', 'silvercover-sms-stock' ); ?></span>
                                    <?php else : ?>
                                        <span style="color:red;">&#10007; <?php esc_html_e( 'Out of Stock', 'silvercover-sms-stock' ); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo esc_html( number_format_i18n( $row['demand_count'] ) ); ?></strong></td>
                                <td><?php echo esc_html( number_format_i18n( $row['active_count'] ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ( $total_pages > 1 ) : ?>
                    <div class="sp-stats-pagination">
                        <?php
                        $pagination_args = array(
                            'base'      => add_query_arg( 'paged', '%#%' ),
                            'format'    => '',
                            'current'   => $current_page,
                            'total'     => $total_pages,
                            'prev_text' => '&laquo; ' . __( 'Previous', 'silvercover-sms-stock' ),
                            'next_text' => __( 'Next', 'silvercover-sms-stock' ) . ' &raquo;',
                            'type'      => 'plain',
                            'add_args'  => array(),
                        );

                        if ( ! empty( $stock_filter ) ) {
                            $pagination_args['add_args']['stock_status'] = $stock_filter;
                        }
                        if ( isset( $_GET['orderby'] ) ) {
                            $pagination_args['add_args']['orderby'] = $orderby;
                        }
                        if ( isset( $_GET['order'] ) ) {
                            $pagination_args['add_args']['order'] = strtolower( $order );
                        }

                        echo wp_kses_post( paginate_links( $pagination_args ) );
                        ?>
                        <span class="sp-stats-page-info">
                            <?php
                            printf(
                                /* translators: 1: current page number, 2: total pages, 3: total products */
                                esc_html__( 'Page %1$d of %2$d (%3$d products)', 'silvercover-sms-stock' ),
                                absint( $current_page ),
                                absint( $total_pages ),
                                absint( $total_products )
                            );
                            ?>
                        </span>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Render a sortable table header cell using WordPress admin sorting classes.
     */
    private function render_sortable_header( string $column, string $label, string $current_orderby, string $current_order ): void {
        $is_sorted  = ( $current_orderby === $column );
        $order_lc   = strtolower( $current_order );
        $next_order = ( $is_sorted && $order_lc === 'desc' ) ? 'asc' : 'desc';
        $class      = $is_sorted ? 'sorted ' . $order_lc : 'sortable desc';

        $url = add_query_arg(
            array(
                'orderby' => $column,
                'order'   => $next_order,
                'paged'   => 1,
            )
        );
        ?>
        <th scope="col" class="manage-column <?php echo esc_attr( $class ); ?>">
            <a href="<?php echo esc_url( $url ); ?>">
                <span><?php echo esc_html( $label ); ?></span>
                <span class="sorting-indicators">
                    <span class="sorting-indicator asc" aria-hidden="true"></span>
                    <span class="sorting-indicator desc" aria-hidden="true"></span>
                </span>
            </a>
        </th>
        <?php
    }

    /**
     * Handle log purge actions.
     */
    private function handle_purge_logs(): void {
        if ( ! isset( $_POST['sp_purge_logs'] ) ) {
            return;
        }

        if ( ! isset( $_POST['_sp_purge_nonce'] ) ) {
            return;
        }

        $nonce = sanitize_text_field( wp_unslash( $_POST['_sp_purge_nonce'] ) );

        if ( ! wp_verify_nonce( $nonce, 'silvercover_sms_stock_purge_logs' ) ) {
            add_settings_error( 'silvercover_sms_stock_stats', 'nonce_failed', __( 'Security check failed.', 'silvercover-sms-stock' ), 'error' );
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        global $wpdb;
        $log_table = Database::get_notifications_log_table();

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $log_table ) ) !== $log_table ) {
            add_settings_error( 'silvercover_sms_stock_stats', 'no_table', __( 'Log table does not exist.', 'silvercover-sms-stock' ), 'error' );
            return;
        }

        $action  = sanitize_text_field( wp_unslash( $_POST['sp_purge_logs'] ) );
        $deleted = 0;

        switch ( $action ) {
            case 'older_than_30':
                $cutoff  = gmdate( 'Y-m-d H:i:s', time() - ( 30 * DAY_IN_SECONDS ) );
                $deleted = $wpdb->query(
                    $wpdb->prepare( "DELETE FROM {$log_table} WHERE sent_at < %s", $cutoff )
                );
                break;

            case 'older_than_60':
                $cutoff  = gmdate( 'Y-m-d H:i:s', time() - ( 60 * DAY_IN_SECONDS ) );
                $deleted = $wpdb->query(
                    $wpdb->prepare( "DELETE FROM {$log_table} WHERE sent_at < %s", $cutoff )
                );
                break;

            case 'failed_only':
                $deleted = $wpdb->query( "DELETE FROM {$log_table} WHERE status = 'failed'" );
                break;

            case 'all':
                $deleted = $wpdb->query( "TRUNCATE TABLE {$log_table}" );
                $deleted = $deleted !== false ? 1 : 0;
                break;

            default:
                add_settings_error( 'silvercover_sms_stock_stats', 'invalid_action', __( 'Invalid purge action.', 'silvercover-sms-stock' ), 'error' );
                return;
        }

        if ( $deleted !== false ) {
            $messages = array(
                'older_than_30' => __( 'Logs older than 30 days have been deleted.', 'silvercover-sms-stock' ),
                'older_than_60' => __( 'Logs older than 60 days have been deleted.', 'silvercover-sms-stock' ),
                'failed_only'   => __( 'All failed logs have been deleted.', 'silvercover-sms-stock' ),
                'all'           => __( 'All notification logs have been deleted.', 'silvercover-sms-stock' ),
            );

            add_settings_error(
                'silvercover_sms_stock_stats',
                'purge_success',
                $messages[ $action ] ?? __( 'Logs purged.', 'silvercover-sms-stock' ),
                'success'
            );
        } else {
            add_settings_error( 'silvercover_sms_stock_stats', 'purge_failed', __( 'Failed to purge logs.', 'silvercover-sms-stock' ), 'error' );
        }
    }
}
