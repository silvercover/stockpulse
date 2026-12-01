<?php
/**
 * Plugin Name: Silvercover SMS Stock Alerts for WooCommerce
 * Plugin URI:  https://silvercover.ir/silvercover-sms-stock
 * Description: WooCommerce Back-In-Stock Notifier — notify customers via SMS when out-of-stock products become available.
 * Version:     1.0.4
 * Author:      Hamed Takmil (aka silvercover)
 * Author URI:  https://silvercover.ir
 * License:     GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: silvercover-sms-stock
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 5.0
 * WC tested up to: 9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* =========================================================================
   1. Constants
   ========================================================================= */

define( 'SILVERCOVER_SMS_STOCK_VERSION', '1.0.4' );
define( 'SILVERCOVER_SMS_STOCK_FILE', __FILE__ );
define( 'SILVERCOVER_SMS_STOCK_PATH', plugin_dir_path( __FILE__ ) );
define( 'SILVERCOVER_SMS_STOCK_URL', plugin_dir_url( __FILE__ ) );
define( 'SILVERCOVER_SMS_STOCK_BASENAME', plugin_basename( __FILE__ ) );

/* =========================================================================
   2. WooCommerce Feature Compatibility Declarations
   ========================================================================= */

add_action( 'before_woocommerce_init', function () {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );

        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'cart_checkout_blocks',
            __FILE__,
            true
        );

        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'remote_logging',
            __FILE__,
            true
        );
    }
} );

/* =========================================================================
   3. Helper: Check if WooCommerce is active
   ========================================================================= */

function silvercover_sms_stock_is_woocommerce_active(): bool {
    $active_plugins = (array) get_option( 'active_plugins', array() );

    if ( is_multisite() ) {
        $active_plugins = array_merge(
            $active_plugins,
            array_keys( get_site_option( 'active_sitewide_plugins', array() ) )
        );
    }

    return in_array( 'woocommerce/woocommerce.php', $active_plugins, true )
           || class_exists( 'WooCommerce' );
}

/* =========================================================================
   4. Inline notice under plugin row on plugins.php
   ========================================================================= */

add_action( 'after_plugin_row_' . SILVERCOVER_SMS_STOCK_BASENAME, 'silvercover_sms_stock_plugin_row_notice', 10, 2 );

function silvercover_sms_stock_plugin_row_notice( $plugin_file, $plugin_data ): void {
    if ( silvercover_sms_stock_is_woocommerce_active() ) {
        return;
    }

    $all_plugins  = get_plugins();
    $wc_installed = isset( $all_plugins['woocommerce/woocommerce.php'] );

    if ( $wc_installed ) {
        $action_url  = wp_nonce_url(
            admin_url( 'plugins.php?action=activate&plugin=woocommerce/woocommerce.php' ),
            'activate-plugin_woocommerce/woocommerce.php'
        );
        $action_text = __( 'Activate WooCommerce', 'silvercover-sms-stock' );
    } else {
        $action_url  = admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
        $action_text = __( 'Install WooCommerce', 'silvercover-sms-stock' );
    }

    $wp_list_table = _get_list_table( 'WP_Plugins_List_Table' );
    $columns_count = $wp_list_table->get_column_count();

    echo '<tr class="plugin-update-tr active" id="silvercover-sms-stock-wc-notice">';
    echo '<td colspan="' . esc_attr( $columns_count ) . '" class="plugin-update colspanchange">';
    echo '<div class="update-message notice inline notice-error notice-alt" style="padding:8px 12px; margin:0;">';
    echo '<p>';
    echo '<span class="dashicons dashicons-warning" style="color:#d63638;"></span> ';
    echo '<strong>' . esc_html__( 'Silvercover SMS Stock Alerts for WooCommerce requires WooCommerce to be installed and active.', 'silvercover-sms-stock' ) . '</strong> ';
    echo '<a href="' . esc_url( $action_url ) . '">' . esc_html( $action_text ) . '</a>';
    echo '</p>';
    echo '</div>';
    echo '</td>';
    echo '</tr>';
}

/**
 * Fallback: ensure row notice hook fires even when plugin is inactive.
 */
add_action( 'admin_init', 'silvercover_sms_stock_register_row_notice_fallback' );

function silvercover_sms_stock_register_row_notice_fallback(): void {
    if ( silvercover_sms_stock_is_woocommerce_active() ) {
        return;
    }

    add_action( 'after_plugin_row_' . SILVERCOVER_SMS_STOCK_BASENAME, 'silvercover_sms_stock_plugin_row_notice', 10, 2 );
}

/* =========================================================================
   5. Activation Hook
   ========================================================================= */

register_activation_hook( __FILE__, 'silvercover_sms_stock_activation_check' );

function silvercover_sms_stock_activation_check(): void {
    if ( ! silvercover_sms_stock_is_woocommerce_active() ) {
        set_transient( 'silvercover_sms_stock_activation_notice', true, 30 );
        return;
    }

    require_once SILVERCOVER_SMS_STOCK_PATH . 'autoload.php';

    SilvercoverSmsStock\Activator::activate();
}

/**
 * Show activation notice if WooCommerce was missing during activation.
 */
add_action( 'admin_notices', 'silvercover_sms_stock_activation_missing_wc_notice' );

function silvercover_sms_stock_activation_missing_wc_notice(): void {
    if ( ! get_transient( 'silvercover_sms_stock_activation_notice' ) ) {
        return;
    }

    delete_transient( 'silvercover_sms_stock_activation_notice' );

    if ( silvercover_sms_stock_is_woocommerce_active() ) {
        return;
    }

    $all_plugins  = get_plugins();
    $wc_installed = isset( $all_plugins['woocommerce/woocommerce.php'] );

    if ( $wc_installed ) {
        $action_url  = wp_nonce_url(
            admin_url( 'plugins.php?action=activate&plugin=woocommerce/woocommerce.php' ),
            'activate-plugin_woocommerce/woocommerce.php'
        );
        $action_text = __( 'Activate WooCommerce', 'silvercover-sms-stock' );
    } else {
        $action_url  = admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
        $action_text = __( 'Install WooCommerce', 'silvercover-sms-stock' );
    }

    ?>
    <div class="notice notice-error">
        <p>
            <strong><?php esc_html_e( 'Silvercover SMS Stock Alerts for WooCommerce:', 'silvercover-sms-stock' ); ?></strong>
            <?php esc_html_e( 'This plugin cannot function because WooCommerce is not active. Please install and activate WooCommerce first.', 'silvercover-sms-stock' ); ?>
        </p>
        <p>
            <a href="<?php echo esc_url( $action_url ); ?>" class="button button-primary">
                <?php echo esc_html( $action_text ); ?>
            </a>
        </p>
    </div>
    <?php
}

/* =========================================================================
   6. Deactivation Hook
   ========================================================================= */

register_deactivation_hook( __FILE__, 'silvercover_sms_stock_deactivation' );

function silvercover_sms_stock_deactivation(): void {
    if ( ! silvercover_sms_stock_is_woocommerce_active() ) {
        return;
    }

    require_once SILVERCOVER_SMS_STOCK_PATH . 'autoload.php';

    SilvercoverSmsStock\Deactivator::deactivate();
}

/* =========================================================================
   7. Initialize Plugin — only if WooCommerce is active
   ========================================================================= */

add_action( 'plugins_loaded', 'silvercover_sms_stock_init', 20 );

function silvercover_sms_stock_init(): void {
    if ( ! silvercover_sms_stock_is_woocommerce_active() ) {
        add_action( 'admin_notices', 'silvercover_sms_stock_wc_missing_notice' );
        return;
    }

    require_once SILVERCOVER_SMS_STOCK_PATH . 'autoload.php';

    // Run activation if tables don't exist yet
    if ( get_option( 'silvercover_sms_stock_db_version' ) !== SILVERCOVER_SMS_STOCK_VERSION ) {
        SilvercoverSmsStock\Activator::activate();
        if ( get_option( 'silvercover_sms_stock_db_version' ) !== SILVERCOVER_SMS_STOCK_VERSION ) {
            add_action( 'admin_notices', static function () { echo '<div class="notice notice-error"><p>Silvercover SMS Stock Alerts for WooCommerce: security database upgrade failed. Notifications are disabled.</p></div>'; } );
            return;
        }
    }

    $core = new SilvercoverSmsStock\Core();
    $core->run();
}

/* =========================================================================
   8. Persistent admin notice when WooCommerce is not active
   ========================================================================= */

function silvercover_sms_stock_wc_missing_notice(): void {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }

    $all_plugins  = get_plugins();
    $wc_installed = isset( $all_plugins['woocommerce/woocommerce.php'] );

    if ( $wc_installed ) {
        $action_url  = wp_nonce_url(
            admin_url( 'plugins.php?action=activate&plugin=woocommerce/woocommerce.php' ),
            'activate-plugin_woocommerce/woocommerce.php'
        );
        $action_text = __( 'Activate WooCommerce', 'silvercover-sms-stock' );
    } else {
        $action_url  = admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
        $action_text = __( 'Install WooCommerce', 'silvercover-sms-stock' );
    }

    ?>
    <div class="notice notice-error">
        <p>
            <strong><?php esc_html_e( 'Silvercover SMS Stock Alerts for WooCommerce:', 'silvercover-sms-stock' ); ?></strong>
            <?php esc_html_e( 'WooCommerce is required but not active. Silvercover SMS Stock Alerts for WooCommerce is currently non-functional.', 'silvercover-sms-stock' ); ?>
        </p>
        <p>
            <a href="<?php echo esc_url( $action_url ); ?>" class="button button-primary">
                <?php echo esc_html( $action_text ); ?>
            </a>
        </p>
    </div>
    <?php
}

/* =========================================================================
   9. Enqueue plugins.php warning scripts (WooCommerce deactivation & uninstall)
   ========================================================================= */

add_action( 'admin_enqueue_scripts', 'silvercover_sms_stock_enqueue_plugins_page_script' );

function silvercover_sms_stock_enqueue_plugins_page_script( string $hook_suffix ): void {
    if ( 'plugins.php' !== $hook_suffix ) {
        return;
    }

    wp_enqueue_script(
        'silvercover-sms-stock-plugins-page',
        SILVERCOVER_SMS_STOCK_URL . 'assets/js/plugins-page.js',
        array(),
        SILVERCOVER_SMS_STOCK_VERSION,
        true
    );

    $wc_warning = __(
        "Warning: Silvercover SMS Stock Alerts for WooCommerce depends on WooCommerce.\n\nIf you deactivate WooCommerce, Silvercover SMS Stock Alerts for WooCommerce will become non-functional.\n\nYour Silvercover SMS Stock Alerts for WooCommerce data (subscriptions, settings) will NOT be deleted and will be available when you reactivate WooCommerce.\n\nContinue?",
        'silvercover-sms-stock'
    );

    $uninstall_warning = __(
        "WARNING: Deleting Silvercover SMS Stock Alerts for WooCommerce will permanently remove ALL data including:\n\n- All waitlist subscriptions\n- All notification logs\n- All plugin settings\n- Database tables\n\nThis action CANNOT be undone.\n\nAre you sure you want to delete Silvercover SMS Stock Alerts for WooCommerce?",
        'silvercover-sms-stock'
    );

    wp_localize_script(
        'silvercover-sms-stock-plugins-page',
        'silvercover_sms_stock_plugins_page',
        array(
            'wc_active'         => silvercover_sms_stock_is_woocommerce_active(),
            'wc_plugin'         => 'woocommerce/woocommerce.php',
            'wc_warning'        => $wc_warning,
            'plugin_file'       => SILVERCOVER_SMS_STOCK_BASENAME,
            'uninstall_warning' => $uninstall_warning,
        )
    );
}

/* =========================================================================
   11. Screen Options: Waitlist per page
   ========================================================================= */

add_filter( 'set-screen-option', 'silvercover_sms_stock_set_screen_option', 10, 3 );

function silvercover_sms_stock_set_screen_option( $status, $option, $value ) {
    if ( $option === 'silvercover_sms_stock_waitlist_per_page' ) {
        return absint( $value );
    }
    return $status;
}
