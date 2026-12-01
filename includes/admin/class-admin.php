<?php

namespace SilvercoverSmsStock\Admin;

use SilvercoverSmsStock\Channels\SmsChannel;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Admin {

    public function init(): void {
        add_action( 'admin_menu', array( $this, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

        // AJAX handlers
        add_action( 'wp_ajax_silvercover_sms_stock_test_connection', array( $this, 'ajax_test_connection' ) );
        add_action( 'wp_ajax_silvercover_sms_stock_send_test_sms', array( $this, 'ajax_send_test_sms' ) );

        // Screen options
        add_filter( 'set-screen-option', array( $this, 'set_screen_option' ), 10, 3 );

        // WooCommerce HPOS compatibility
        add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );

        // Product meta box
        add_action( 'woocommerce_product_options_inventory_product_data', array( $this, 'render_product_meta_box' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta_box' ) );
        add_action( 'post_submitbox_misc_actions', array( $this, 'render_submitbox_waitlist_count' ) );
    }

    /* =====================================================================
       Menus
       ===================================================================== */

    public function register_menus(): void {
        $waitlist_hook = add_menu_page(
            __( 'Silvercover SMS Stock Alerts for WooCommerce', 'silvercover-sms-stock' ),
            __( 'SMS Stock Alerts', 'silvercover-sms-stock' ),
            'manage_woocommerce',
            'silvercover-sms-stock',
            array( $this, 'render_waitlist_page' ),
            'dashicons-bell',
            56
        );

        add_submenu_page(
            'silvercover-sms-stock',
            __( 'Waitlist', 'silvercover-sms-stock' ),
            __( 'Waitlist', 'silvercover-sms-stock' ),
            'manage_woocommerce',
            'silvercover-sms-stock',
            array( $this, 'render_waitlist_page' )
        );

        add_submenu_page(
            'silvercover-sms-stock',
            __( 'Settings', 'silvercover-sms-stock' ),
            __( 'Settings', 'silvercover-sms-stock' ),
            'manage_woocommerce',
            'silvercover-sms-stock-settings',
            array( $this, 'render_settings_page' )
        );

        add_submenu_page(
            'silvercover-sms-stock',
            __( 'Statistics', 'silvercover-sms-stock' ),
            __( 'Statistics', 'silvercover-sms-stock' ),
            'manage_woocommerce',
            'silvercover-sms-stock-stats',
            array( $this, 'render_stats_page' )
        );

        add_submenu_page(
            'silvercover-sms-stock',
            __( 'Notification Logs', 'silvercover-sms-stock' ),
            __( 'Notification Logs', 'silvercover-sms-stock' ),
            'manage_woocommerce',
            'silvercover-sms-stock-logs',
            array( $this, 'render_logs_page' )
        );

        add_submenu_page(
            'silvercover-sms-stock',
            __( 'About', 'silvercover-sms-stock' ),
            __( 'About', 'silvercover-sms-stock' ),
            'manage_woocommerce',
            'silvercover-sms-stock-about',
            array( $this, 'render_about_page' )
        );

        // Add screen options to waitlist page
        add_action( 'load-' . $waitlist_hook, array( $this, 'add_screen_options' ) );
    }

    /* =====================================================================
       Page Renderers
       ===================================================================== */

    public function render_waitlist_page(): void {
        $page = new WaitlistPage();
        $page->render();
    }

    public function render_settings_page(): void {
        $page = new SettingsPage();
        $page->render();
    }

    public function render_stats_page(): void {
        $page = new StatsPage();
        $page->render();
    }

    public function render_logs_page(): void {
        $page = new LogsPage();
        $page->render();
    }

    public function render_about_page(): void {
        $page = new AboutPage();
        $page->render();
    }

    /* =====================================================================
       Screen Options
       ===================================================================== */

    public function add_screen_options(): void {
        add_screen_option( 'per_page', array(
            'label'   => __( 'Subscriptions per page', 'silvercover-sms-stock' ),
            'default' => 20,
            'option'  => 'silvercover_sms_stock_waitlist_per_page',
        ) );
    }

    /**
     * Save screen option value.
     *
     * @param mixed  $status Current value (false to save, anything else to skip).
     * @param string $option Option name.
     * @param mixed  $value  Option value.
     * @return mixed
     */
    public function set_screen_option( $status, string $option, $value ) {
        if ( $option === 'silvercover_sms_stock_waitlist_per_page' ) {
            return absint( $value );
        }
        return $status;
    }

    /* =====================================================================
       Assets — No Select2, no wc_enqueue_js
       ===================================================================== */

    public function enqueue_assets( string $hook ): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page slug check.
        $current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

        $our_pages = array(
            'silvercover-sms-stock',
            'silvercover-sms-stock-settings',
            'silvercover-sms-stock-stats',
            'silvercover-sms-stock-logs',
            'silvercover-sms-stock-about',
        );

        if ( ! in_array( $current_page, $our_pages, true ) ) {
            return;
        }

        wp_enqueue_style(
            'silvercover-sms-stock-admin',
            SILVERCOVER_SMS_STOCK_URL . 'assets/css/admin.css',
            array(),
            SILVERCOVER_SMS_STOCK_VERSION
        );

        wp_enqueue_script(
            'silvercover-sms-stock-admin',
            SILVERCOVER_SMS_STOCK_URL . 'assets/js/admin.js',
            array( 'jquery' ),
            SILVERCOVER_SMS_STOCK_VERSION,
            true
        );

        wp_localize_script( 'silvercover-sms-stock-admin', 'silvercover_sms_stock_admin', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'silvercover_sms_stock_admin_nonce' ),
            'i18n'     => array(
                'confirm_delete'       => __( 'Are you sure you want to delete?', 'silvercover-sms-stock' ),
                'confirm_notify'       => __( 'Are you sure you want to send notifications?', 'silvercover-sms-stock' ),
                'testing_connection'   => __( 'Testing connection...', 'silvercover-sms-stock' ),
                'sending_test_sms'     => __( 'Sending test SMS...', 'silvercover-sms-stock' ),
                'sending_notification' => __( 'Sending notification...', 'silvercover-sms-stock' ),
                'success'              => __( 'Success', 'silvercover-sms-stock' ),
                'error'                => __( 'Error', 'silvercover-sms-stock' ),
                'no_results'           => __( 'No items selected.', 'silvercover-sms-stock' ),
            ),
        ) );
    }

    /* =====================================================================
       AJAX: Test Connection
       ===================================================================== */

    public function ajax_test_connection(): void {
        check_ajax_referer( 'silvercover_sms_stock_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'silvercover-sms-stock' ) ) );
        }

        $gateway     = isset( $_POST['gateway'] ) ? sanitize_key( wp_unslash( $_POST['gateway'] ) ) : '';
        $credentials = array();

        if ( isset( $_POST['api_key'] ) ) {
            $credentials['api_key'] = sanitize_text_field( wp_unslash( $_POST['api_key'] ) );
        }
        if ( isset( $_POST['username'] ) ) {
            $credentials['username'] = sanitize_text_field( wp_unslash( $_POST['username'] ) );
        }
        if ( isset( $_POST['password'] ) ) {
            $credentials['password'] = sanitize_text_field( wp_unslash( $_POST['password'] ) );
        }
        if ( isset( $_POST['account_sid'] ) ) {
            $credentials['account_sid'] = sanitize_text_field( wp_unslash( $_POST['account_sid'] ) );
        }
        if ( isset( $_POST['auth_token'] ) ) {
            $credentials['auth_token'] = sanitize_text_field( wp_unslash( $_POST['auth_token'] ) );
        }
        if ( isset( $_POST['api_secret'] ) ) {
            $credentials['api_secret'] = sanitize_text_field( wp_unslash( $_POST['api_secret'] ) );
        }

        $channel = new SmsChannel();
        $result  = $channel->test_connection( $gateway, $credentials );

        if ( $result['success'] ) {
            wp_send_json_success( $result );
        } else {
            wp_send_json_error( $result );
        }
    }

    /* =====================================================================
       AJAX: Send Test SMS
       ===================================================================== */

    public function ajax_send_test_sms(): void {
        check_ajax_referer( 'silvercover_sms_stock_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'silvercover-sms-stock' ) ) );
        }

        $phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
        $gateway = isset( $_POST['gateway'] ) ? sanitize_key( wp_unslash( $_POST['gateway'] ) ) : '';

        if ( empty( $phone ) ) {
            wp_send_json_error( array( 'message' => __( 'Phone number is required.', 'silvercover-sms-stock' ) ) );
        }

        $channel = new SmsChannel();
        $result  = $channel->send_test( $phone, $gateway );

        if ( $result['success'] ) {
            wp_send_json_success( $result );
        } else {
            wp_send_json_error( $result );
        }
    }

    /* =====================================================================
       HPOS Compatibility
       ===================================================================== */

    public function declare_hpos_compatibility(): void {
        if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
            \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
                'custom_order_tables',
                SILVERCOVER_SMS_STOCK_FILE,
                true
            );
        }
    }

    /* =====================================================================
       Product Meta Box — Disable notifications per product
       ===================================================================== */

    public function render_product_meta_box(): void {
        global $post;

        if ( ! $post ) {
            return;
        }

        $disabled = get_post_meta( $post->ID, '_silvercover_sms_stock_disabled', true );

        woocommerce_wp_checkbox( array(
            'id'          => '_silvercover_sms_stock_disabled',
            'label'       => __( 'Disable Silvercover SMS Stock Alerts', 'silvercover-sms-stock' ),
            'description' => __( 'Disable back-in-stock notifications for this product.', 'silvercover-sms-stock' ),
            'value'       => $disabled === 'yes' ? 'yes' : 'no',
        ) );

        // Show subscriber count
        $product_id = $post->ID;
        $count      = $this->get_active_subscriber_count( $product_id );

        if ( $count > 0 ) {
            printf(
                '<p class="form-field"><strong>%s</strong> %s</p>',
                esc_html__( 'Active Waitlist Subscribers:', 'silvercover-sms-stock' ),
                esc_html( number_format_i18n( $count ) )
            );
        }
    }

    public function save_product_meta_box( int $post_id ): void {
        if ( ! current_user_can( 'edit_product', $post_id ) ) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by WooCommerce before woocommerce_process_product_meta.
        $disabled = isset( $_POST['_silvercover_sms_stock_disabled'] ) ? 'yes' : 'no';
        update_post_meta( $post_id, '_silvercover_sms_stock_disabled', $disabled );
    }

    /**
     * Render active waitlist count inside the product publish (submitdiv) box.
     */
    public function render_submitbox_waitlist_count( $post ): void {
        if ( ! $post instanceof \WP_Post || $post->post_type !== 'product' ) {
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $count = $this->get_active_subscriber_count( $post->ID );

        if ( $count <= 0 ) {
            return;
        }

        $waitlist_url = add_query_arg(
            array(
                'page'       => 'silvercover-sms-stock',
                'product_id' => $post->ID,
                'status'     => 'active',
            ),
            admin_url( 'admin.php' )
        );
        ?>
        <div class="misc-pub-section sp-submitbox-waitlist">
            <span class="dashicons dashicons-bell" style="color:#8c8f94;vertical-align:text-bottom;margin-left:4px;"></span>
            <?php esc_html_e( 'منتظران اعلام موجودی:', 'silvercover-sms-stock' ); ?>
            <strong>
                <a href="<?php echo esc_url( $waitlist_url ); ?>">
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: %s: number of active waitlist subscribers */
                            __( '%s نفر', 'silvercover-sms-stock' ),
                            number_format_i18n( $count )
                        )
                    );
                    ?>
                </a>
            </strong>
        </div>
        <?php
    }

    /**
     * Get active subscriber count for a product.
     * Returns 0 instead of null to prevent number_format deprecation.
     */
    private function get_active_subscriber_count( int $product_id ): int {
        global $wpdb;
        $table = \SilvercoverSmsStock\Database::get_subscriptions_table();

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $count = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE product_id = %d AND status = 'active'",
            $product_id
        ) );
        // phpcs:enable

        return (int) ( $count ?? 0 );
    }
}
