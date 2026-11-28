<?php

namespace AutoRestockNotifier;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

class Core {

    public function run(): void {
        // i18n
        $i18n = new I18n();
        add_action( 'init', array( $i18n, 'load_textdomain' ) );

        // Unsubscribe handler
        $unsubscribe = new UnsubscribeHandler();
        $unsubscribe->init();

        // Admin
        if ( is_admin() ) {
            $admin = new Admin\Admin();
            $admin->init();
        }

        // Frontend
        $frontend = new Frontend\Frontend();
        $frontend->init();

        // My Account — waitlist tab
        $myaccount = new Frontend\MyAccount();
        $myaccount->init();

        // Stock status change hooks — Simple products
        add_action( 'woocommerce_product_set_stock_status', array( $this, 'on_stock_status_change' ), 10, 3 );

        // Stock status change hooks — Variations
        add_action( 'woocommerce_variation_set_stock_status', array( $this, 'on_stock_status_change' ), 10, 3 );

        // Also listen to stock quantity changes (covers manual edits)
        add_action( 'woocommerce_product_set_stock', array( $this, 'on_stock_quantity_change' ), 10, 1 );
        add_action( 'woocommerce_variation_set_stock', array( $this, 'on_stock_quantity_change' ), 10, 1 );

        // Listen to product save (covers bulk edit, quick edit, REST API)
        add_action( 'woocommerce_process_product_meta', array( $this, 'on_product_save' ), 99, 1 );
        add_action( 'woocommerce_save_product_variation', array( $this, 'on_variation_save' ), 99, 2 );

        // Action Scheduler hooks
        add_action( 'auto_restock_notifier_send_batch_notifications', array( $this, 'process_batch_notifications' ), 10, 2 );
        add_action( 'auto_restock_notifier_continue_notifications', array( $this, 'process_batch_notifications' ), 10, 3 );
        add_action( 'auto_restock_notifier_cleanup_expired', array( $this, 'process_cleanup_expired' ) );

        // Schedule cleanup AFTER Action Scheduler is fully initialized
        add_action( 'init', array( $this, 'schedule_cleanup' ), 99 );

        // CSV export handler
        add_action( 'admin_init', array( $this, 'handle_csv_export' ) );

        // Conversion tracking
        add_action( 'woocommerce_order_status_completed', array( $this, 'track_conversion' ) );
        add_action( 'woocommerce_order_status_processing', array( $this, 'track_conversion' ) );

        // Dashboard widget
        add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );

        // Plugin action links
        add_filter( 'plugin_action_links_' . plugin_basename( AUTO_RESTOCK_NOTIFIER_FILE ), array( $this, 'add_action_links' ) );
        add_action( 'admin_footer-plugins.php', array( $this, 'render_uninstall_warning_script' ) );
    }

    /* =====================================================================
       Stock Status Change Handlers
       ===================================================================== */

    /**
     * Handle stock status change for both simple products and variations.
     *
     * Fires on:
     * - woocommerce_product_set_stock_status (simple products)
     * - woocommerce_variation_set_stock_status (variations)
     *
     * @param int               $product_id   Product or Variation ID.
     * @param string            $stock_status New stock status.
     * @param \WC_Product|null  $product      Product object.
     */
    public function on_stock_status_change( int $product_id, string $stock_status, $product = null ): void {
        if ( $stock_status === 'outofstock' ) {
            global $wpdb;
            $table = Database::get_subscriptions_table();
            // Re-arm only completed persistent subscriptions for a new stock cycle.
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query($wpdb->prepare("UPDATE {$table} SET send_claim=NULL WHERE status='active' AND notified_at IS NOT NULL AND send_claim IS NOT NULL AND ((product_id=%d AND COALESCE(variation_id,0)=0) OR variation_id=%d)",$product_id,$product_id));
            return;
        }
        if ( ! $this->should_notify() || $stock_status !== 'instock' ) { return; }

        if ( $product === null ) {
            $product = wc_get_product( $product_id );
        }

        if ( ! $product ) {
            return;
        }

        $this->maybe_notify_for_product( $product );
    }

    /**
     * Handle stock quantity change.
     * When quantity goes from 0 to >0, product becomes in stock.
     *
     * Fires on:
     * - woocommerce_product_set_stock
     * - woocommerce_variation_set_stock
     *
     * @param \WC_Product $product Product object.
     */
    public function on_stock_quantity_change( $product ): void {
        if ( ! $this->should_notify() ) {
            return;
        }

        if ( ! $product instanceof \WC_Product ) {
            return;
        }

        if ( ! $product->is_in_stock() ) {
            return;
        }

        $stock_qty = $product->get_stock_quantity();

        // Only notify if stock just became positive
        if ( $stock_qty !== null && $stock_qty <= 0 ) {
            return;
        }

        $this->maybe_notify_for_product( $product );
    }

    /**
     * Handle product save (covers quick edit, bulk edit, REST API).
     *
     * @param int $product_id Product ID.
     */
    public function on_product_save( int $product_id ): void {
        if ( ! $this->should_notify() ) {
            return;
        }

        $product = wc_get_product( $product_id );

        if ( ! $product ) {
            return;
        }

        // Only for simple products — variations handled separately
        if ( $product->is_type( 'variable' ) ) {
            return;
        }

        if ( ! $product->is_in_stock() ) {
            return;
        }

        $this->maybe_notify_for_product( $product );
    }

    /**
     * Handle variation save.
     *
     * @param int $variation_id Variation ID.
     * @param int $loop         Loop index.
     */
    public function on_variation_save( int $variation_id, int $loop = 0 ): void {
        if ( ! $this->should_notify() ) {
            return;
        }

        $variation = wc_get_product( $variation_id );

        if ( ! $variation || ! $variation instanceof \WC_Product_Variation ) {
            return;
        }

        if ( ! $variation->is_in_stock() ) {
            return;
        }

        $this->maybe_notify_for_product( $variation );
    }

    /**
     * Check conditions and schedule notification for a product.
     *
     * @param \WC_Product $product Product or Variation object.
     */
    private function maybe_notify_for_product( \WC_Product $product ): void {
        $product_id   = $product->get_id();
        $variation_id = 0;
        $parent_id    = $product_id;

        if ( $product instanceof \WC_Product_Variation ) {
            $variation_id = $product_id;
            $parent_id    = $product->get_parent_id();
        }

        // Check if notifications are disabled for this product
        if ( get_post_meta( $parent_id, '_auto_restock_notifier_disabled', true ) === 'yes' ) {
            return;
        }

        // Prevent duplicate notifications within the same request
        $cache_key = 'auto_restock_notifier_notified_' . $parent_id . '_' . $variation_id;
        if ( wp_cache_get( $cache_key, 'auto-restock-notifier' ) ) {
            return;
        }
        wp_cache_set( $cache_key, true, 'auto-restock-notifier', 60 );

        // Check if there are active subscribers
        $manager       = new SubscriptionManager();
        $subscriptions = $manager->get_active_subscriptions_for_product( $parent_id, $variation_id, 1 );

        if ( empty( $subscriptions ) ) {
            return;
        }

        $this->schedule_batch_notifications( $parent_id, $variation_id );
    }

    /**
     * Check if auto-notification should run.
     */
    private function should_notify(): bool {
        if ( get_option( 'auto_restock_notifier_enabled', 'yes' ) !== 'yes' ) {
            return false;
        }

        if ( get_option( 'auto_restock_notifier_auto_notify', 'yes' ) !== 'yes' ) {
            return false;
        }

        return true;
    }

    /* =====================================================================
       Batch Notifications
       ===================================================================== */

    /**
     * Schedule batch notifications via Action Scheduler or run immediately.
     */
    public function schedule_batch_notifications( int $product_id, int $variation_id = 0 ): void {
        if ( ! function_exists( 'as_enqueue_async_action' ) ) {
            $this->process_batch_notifications( $product_id, $variation_id );
            return;
        }

        // Prevent duplicate scheduled actions
        $args = array( 'product_id' => $product_id, 'variation_id' => $variation_id );

        if ( function_exists( 'as_has_scheduled_action' ) && as_has_scheduled_action( 'auto_restock_notifier_send_batch_notifications', $args, 'auto-restock-notifier' ) ) {
            return;
        }

        as_enqueue_async_action(
            'auto_restock_notifier_send_batch_notifications',
            $args,
            'auto-restock-notifier'
        );
    }

    /**
     * Process batch notifications (called by Action Scheduler or directly).
     */
    public function process_batch_notifications( int $product_id, int $variation_id = 0, int $after = 0 ): void {
        if ( ! $this->should_notify() || get_post_meta($product_id, '_auto_restock_notifier_disabled', true) === 'yes' ) { return; }
        // Double-check product is still in stock
        $check_id = $variation_id > 0 ? $variation_id : $product_id;
        $product  = wc_get_product( $check_id );

        if ( ! $product || ! $product->is_in_stock() ) {
            return;
        }

        $notification_manager = new NotificationManager();
        $notification_manager->notify_subscribers( $product_id, $variation_id, $after );
    }

    /* =====================================================================
       Cleanup Expired
       ===================================================================== */

    public function process_cleanup_expired(): void {
        $manager = new SubscriptionManager();
        $manager->cleanup_expired();
    }

    /**
     * Schedule daily cleanup — must run after Action Scheduler is initialized.
     */
    public function schedule_cleanup(): void {
        if ( ! function_exists( 'as_has_scheduled_action' ) ) {
            return;
        }

        if ( ! as_has_scheduled_action( 'auto_restock_notifier_cleanup_expired' ) ) {
            as_schedule_recurring_action(
                time() + MINUTE_IN_SECONDS,
                DAY_IN_SECONDS,
                'auto_restock_notifier_cleanup_expired',
                array(),
                'auto-restock-notifier'
            );
        }
    }

    /* =====================================================================
       CSV Export
       ===================================================================== */

    public function handle_csv_export(): void {
        if ( ! isset( $_GET['auto_restock_notifier_export_csv'] ) || $_GET['auto_restock_notifier_export_csv'] !== '1' ) {
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'Unauthorized.', 'auto-restock-notifier' ) );
        }

        if ( ! isset( $_GET['_wpnonce'] ) ) {
            wp_die( esc_html__( 'Security check failed.', 'auto-restock-notifier' ) );
        }

        $nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );

        if ( ! wp_verify_nonce( $nonce, 'auto_restock_notifier_export_csv' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'auto-restock-notifier' ) );
        }

        $filters = array(
            'product_id' => isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0,
            'status'     => isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '',
            'search'     => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
        );

        $exporter = new CsvExporter();
        $exporter->export( $filters );
    }

    /* =====================================================================
       Conversion Tracking — FIX: Fully parameterized queries
       ===================================================================== */

    /**
     * Track conversion when a subscriber places an order.
     */
    public function track_conversion( int $order_id ): void {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            return;
        }

        // Prevent double tracking
        if ( $order->get_meta( '_auto_restock_notifier_conversion_tracked' ) === 'yes' ) {
            return;
        }

        $billing_phone = $order->get_billing_phone();

        if ( empty( $billing_phone ) ) {
            return;
        }

        $manager       = new SubscriptionManager();
        $billing_phone = $manager->normalize_phone( $billing_phone );

        global $wpdb;
        $table = Database::get_subscriptions_table();

        $converted_count = 0;

        foreach ( $order->get_items() as $item ) {
            $product_id   = $item->get_product_id();
            $variation_id = $item->get_variation_id();

            if ( $variation_id > 0 ) {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
                $subscription_id = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE phone = %s AND product_id = %d AND variation_id = %d AND status = 'notified'
                     LIMIT 1",
                    $billing_phone,
                    $product_id,
                    $variation_id
                ) );
            } else {
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
                $subscription_id = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE phone = %s AND product_id = %d AND (variation_id IS NULL OR variation_id = 0) AND status = 'notified'
                     LIMIT 1",
                    $billing_phone,
                    $product_id
                ) );
            }

            if ( $subscription_id ) {
                $manager->update_status( (int) $subscription_id, 'converted' );
                $converted_count++;
            }
        }

        if ( $converted_count > 0 ) {
            $order->update_meta_data( '_auto_restock_notifier_conversion_tracked', 'yes' );
            $order->save();

            do_action( 'auto_restock_notifier_conversion_tracked', $order_id, $converted_count );
        }
    }

    /* =====================================================================
       Dashboard Widget
       ===================================================================== */

    public function register_dashboard_widget(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        wp_add_dashboard_widget(
            'auto_restock_notifier_dashboard_widget',
            __( 'Auto Restock Notifier Overview', 'auto-restock-notifier' ),
            array( $this, 'render_dashboard_widget' )
        );
    }

    public function render_dashboard_widget(): void {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $stats = $wpdb->get_row(
            "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                SUM(CASE WHEN status = 'notified' THEN 1 ELSE 0 END) as notified_count,
                SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted_count
            FROM {$table}",
            ARRAY_A
        );

        $conversion_rate = 0;
        if ( (int) $stats['notified_count'] > 0 ) {
            $conversion_rate = round( ( (int) $stats['converted_count'] / (int) $stats['notified_count'] ) * 100, 1 );
        }

        ?>
        <div class="sp-dashboard-stats">
            <ul>
                <li>
                    <strong><?php esc_html_e( 'Active Subscriptions:', 'auto-restock-notifier' ); ?></strong>
                    <?php echo esc_html( number_format_i18n( $stats['active_count'] ) ); ?>
                </li>
                <li>
                    <strong><?php esc_html_e( 'Notified:', 'auto-restock-notifier' ); ?></strong>
                    <?php echo esc_html( number_format_i18n( $stats['notified_count'] ) ); ?>
                </li>
                <li>
                    <strong><?php esc_html_e( 'Converted:', 'auto-restock-notifier' ); ?></strong>
                    <?php echo esc_html( number_format_i18n( $stats['converted_count'] ) ); ?>
                </li>
                <li>
                    <strong><?php esc_html_e( 'Conversion Rate:', 'auto-restock-notifier' ); ?></strong>
                    <?php echo esc_html( $conversion_rate . '%' ); ?>
                </li>
                <li>
                    <strong><?php esc_html_e( 'Total Records:', 'auto-restock-notifier' ); ?></strong>
                    <?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?>
                </li>
            </ul>
            <p>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=auto-restock-notifier' ) ); ?>" class="button">
                    <?php esc_html_e( 'View Waitlist', 'auto-restock-notifier' ); ?>
                </a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=auto-restock-notifier-stats' ) ); ?>" class="button" style="margin-inline-start:5px;">
                    <?php esc_html_e( 'View Statistics', 'auto-restock-notifier' ); ?>
                </a>
            </p>
        </div>
        <?php
    }

    /* =====================================================================
       Plugin Action Links
       ===================================================================== */

    public function add_action_links( array $links ): array {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            esc_url( admin_url( 'admin.php?page=auto-restock-notifier-settings' ) ),
            esc_html__( 'Settings', 'auto-restock-notifier' )
        );

        array_unshift( $links, $settings_link );

        return $links;
    }

    public function render_uninstall_warning_script(): void {
        $plugin_file = plugin_basename( AUTO_RESTOCK_NOTIFIER_FILE );
        $warning     = __(
            "WARNING: Deleting Auto Restock Notifier will permanently remove ALL data including:\n\n• All waitlist subscriptions\n• All notification logs\n• All plugin settings\n• Database tables\n\nThis action CANNOT be undone.\n\nAre you sure you want to delete Auto Restock Notifier?",
            'auto-restock-notifier'
        );

        ?>
        <script>
        (function() {
            'use strict';

            var pluginFile = '<?php echo esc_js( $plugin_file ); ?>';
            var warningMsg = '<?php echo esc_js( $warning ); ?>';

            document.addEventListener('click', function(e) {
                var link = e.target.closest('a');
                if (!link) return;
                var href = link.getAttribute('href');
                if (!href) return;
                if (href.indexOf('action=delete-selected') !== -1 && href.indexOf(encodeURIComponent(pluginFile)) !== -1) {
                    if (!confirm(warningMsg)) {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                }
            }, true);

            var bulkForm = document.getElementById('bulk-action-form');
            if (bulkForm) {
                bulkForm.addEventListener('submit', function(e) {
                    var action1 = document.querySelector('select[name="action"]');
                    var action2 = document.querySelector('select[name="action2"]');
                    var selectedAction = '';
                    if (action1 && action1.value === 'delete-selected') selectedAction = 'delete-selected';
                    if (action2 && action2.value === 'delete-selected') selectedAction = 'delete-selected';
                    if (selectedAction !== 'delete-selected') return;

                    var checkboxes = document.querySelectorAll('input[name="checked[]"]:checked');
                    var ourPluginSelected = false;
                    checkboxes.forEach(function(cb) {
                        if (cb.value === pluginFile) ourPluginSelected = true;
                    });

                    if (ourPluginSelected) {
                        if (!confirm(warningMsg)) {
                            e.preventDefault();
                            e.stopPropagation();
                            return false;
                        }
                    }
                });
            }
        })();
        </script>
        <?php
    }
}
