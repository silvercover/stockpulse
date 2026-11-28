<?php
/**
 * Plugin Name: Auto Restock Notifier
 * Plugin URI:  https://silvercover.ir/auto-restock-notifier
 * Description: WooCommerce Back-In-Stock Notifier — notify customers via SMS when out-of-stock products become available.
 * Version:     1.0.4
 * Author:      Hamed Takmil (aka silvercover)
 * Author URI:  https://silvercover.ir
 * License:     GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: auto-restock-notifier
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

define( 'AUTO_RESTOCK_NOTIFIER_VERSION', '1.0.4' );
define( 'AUTO_RESTOCK_NOTIFIER_FILE', __FILE__ );
define( 'AUTO_RESTOCK_NOTIFIER_PATH', plugin_dir_path( __FILE__ ) );
define( 'AUTO_RESTOCK_NOTIFIER_URL', plugin_dir_url( __FILE__ ) );
define( 'AUTO_RESTOCK_NOTIFIER_BASENAME', plugin_basename( __FILE__ ) );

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

function auto_restock_notifier_is_woocommerce_active(): bool {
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

add_action( 'after_plugin_row_' . AUTO_RESTOCK_NOTIFIER_BASENAME, 'auto_restock_notifier_plugin_row_notice', 10, 2 );

function auto_restock_notifier_plugin_row_notice( $plugin_file, $plugin_data ): void {
    if ( auto_restock_notifier_is_woocommerce_active() ) {
        return;
    }

    $all_plugins  = get_plugins();
    $wc_installed = isset( $all_plugins['woocommerce/woocommerce.php'] );

    if ( $wc_installed ) {
        $action_url  = wp_nonce_url(
            admin_url( 'plugins.php?action=activate&plugin=woocommerce/woocommerce.php' ),
            'activate-plugin_woocommerce/woocommerce.php'
        );
        $action_text = __( 'Activate WooCommerce', 'auto-restock-notifier' );
    } else {
        $action_url  = admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
        $action_text = __( 'Install WooCommerce', 'auto-restock-notifier' );
    }

    $wp_list_table = _get_list_table( 'WP_Plugins_List_Table' );
    $columns_count = $wp_list_table->get_column_count();

    echo '<tr class="plugin-update-tr active" id="auto-restock-notifier-wc-notice">';
    echo '<td colspan="' . esc_attr( $columns_count ) . '" class="plugin-update colspanchange">';
    echo '<div class="update-message notice inline notice-error notice-alt" style="padding:8px 12px; margin:0;">';
    echo '<p>';
    echo '<span class="dashicons dashicons-warning" style="color:#d63638;"></span> ';
    echo '<strong>' . esc_html__( 'Auto Restock Notifier requires WooCommerce to be installed and active.', 'auto-restock-notifier' ) . '</strong> ';
    echo '<a href="' . esc_url( $action_url ) . '">' . esc_html( $action_text ) . '</a>';
    echo '</p>';
    echo '</div>';
    echo '</td>';
    echo '</tr>';
}

/**
 * Fallback: ensure row notice hook fires even when plugin is inactive.
 */
add_action( 'admin_init', 'auto_restock_notifier_register_row_notice_fallback' );

function auto_restock_notifier_register_row_notice_fallback(): void {
    if ( auto_restock_notifier_is_woocommerce_active() ) {
        return;
    }

    add_action( 'after_plugin_row_' . AUTO_RESTOCK_NOTIFIER_BASENAME, 'auto_restock_notifier_plugin_row_notice', 10, 2 );
}

/* =========================================================================
   5. Activation Hook
   ========================================================================= */

register_activation_hook( __FILE__, 'auto_restock_notifier_activation_check' );

function auto_restock_notifier_activation_check(): void {
    if ( ! auto_restock_notifier_is_woocommerce_active() ) {
        set_transient( 'auto_restock_notifier_activation_notice', true, 30 );
        return;
    }

    require_once AUTO_RESTOCK_NOTIFIER_PATH . 'autoload.php';

    AutoRestockNotifier\Activator::activate();
}

/**
 * Show activation notice if WooCommerce was missing during activation.
 */
add_action( 'admin_notices', 'auto_restock_notifier_activation_missing_wc_notice' );

function auto_restock_notifier_activation_missing_wc_notice(): void {
    if ( ! get_transient( 'auto_restock_notifier_activation_notice' ) ) {
        return;
    }

    delete_transient( 'auto_restock_notifier_activation_notice' );

    if ( auto_restock_notifier_is_woocommerce_active() ) {
        return;
    }

    $all_plugins  = get_plugins();
    $wc_installed = isset( $all_plugins['woocommerce/woocommerce.php'] );

    if ( $wc_installed ) {
        $action_url  = wp_nonce_url(
            admin_url( 'plugins.php?action=activate&plugin=woocommerce/woocommerce.php' ),
            'activate-plugin_woocommerce/woocommerce.php'
        );
        $action_text = __( 'Activate WooCommerce', 'auto-restock-notifier' );
    } else {
        $action_url  = admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
        $action_text = __( 'Install WooCommerce', 'auto-restock-notifier' );
    }

    ?>
    <div class="notice notice-error">
        <p>
            <strong><?php esc_html_e( 'Auto Restock Notifier:', 'auto-restock-notifier' ); ?></strong>
            <?php esc_html_e( 'This plugin cannot function because WooCommerce is not active. Please install and activate WooCommerce first.', 'auto-restock-notifier' ); ?>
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

register_deactivation_hook( __FILE__, 'auto_restock_notifier_deactivation' );

function auto_restock_notifier_deactivation(): void {
    if ( ! auto_restock_notifier_is_woocommerce_active() ) {
        return;
    }

    require_once AUTO_RESTOCK_NOTIFIER_PATH . 'autoload.php';

    AutoRestockNotifier\Deactivator::deactivate();
}

/* =========================================================================
   7. Initialize Plugin — only if WooCommerce is active
   ========================================================================= */

add_action( 'plugins_loaded', 'auto_restock_notifier_init', 20 );

function auto_restock_notifier_init(): void {
    if ( ! auto_restock_notifier_is_woocommerce_active() ) {
        add_action( 'admin_notices', 'auto_restock_notifier_wc_missing_notice' );
        return;
    }

    require_once AUTO_RESTOCK_NOTIFIER_PATH . 'autoload.php';

    // Run activation if tables don't exist yet
    if ( get_option( 'auto_restock_notifier_db_version' ) !== AUTO_RESTOCK_NOTIFIER_VERSION ) {
        AutoRestockNotifier\Activator::activate();
        if ( get_option( 'auto_restock_notifier_db_version' ) !== AUTO_RESTOCK_NOTIFIER_VERSION ) {
            add_action( 'admin_notices', static function () { echo '<div class="notice notice-error"><p>Auto Restock Notifier: security database upgrade failed. Notifications are disabled.</p></div>'; } );
            return;
        }
    }

    $core = new AutoRestockNotifier\Core();
    $core->run();
}

/* =========================================================================
   8. Persistent admin notice when WooCommerce is not active
   ========================================================================= */

function auto_restock_notifier_wc_missing_notice(): void {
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
        $action_text = __( 'Activate WooCommerce', 'auto-restock-notifier' );
    } else {
        $action_url  = admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' );
        $action_text = __( 'Install WooCommerce', 'auto-restock-notifier' );
    }

    ?>
    <div class="notice notice-error">
        <p>
            <strong><?php esc_html_e( 'Auto Restock Notifier:', 'auto-restock-notifier' ); ?></strong>
            <?php esc_html_e( 'WooCommerce is required but not active. Auto Restock Notifier is currently non-functional.', 'auto-restock-notifier' ); ?>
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
   9. Warning before deactivating WooCommerce (JS confirm on plugins.php)
   ========================================================================= */

add_action( 'admin_footer-plugins.php', 'auto_restock_notifier_wc_deactivation_warning' );

function auto_restock_notifier_wc_deactivation_warning(): void {
    if ( ! auto_restock_notifier_is_woocommerce_active() ) {
        return;
    }

    $wc_plugin = 'woocommerce/woocommerce.php';
    $warning   = __(
        "Warning: Auto Restock Notifier depends on WooCommerce.\n\nIf you deactivate WooCommerce, Auto Restock Notifier will become non-functional.\n\nYour Auto Restock Notifier data (subscriptions, settings) will NOT be deleted and will be available when you reactivate WooCommerce.\n\nContinue?",
        'auto-restock-notifier'
    );

    ?>
    <script>
    (function() {
        'use strict';
        var wcPlugin = '<?php echo esc_js( $wc_plugin ); ?>';
        var warningMsg = '<?php echo esc_js( $warning ); ?>';

        document.addEventListener('click', function(e) {
            var link = e.target.closest('a');
            if (!link) return;
            var href = link.getAttribute('href');
            if (!href) return;
            if (href.indexOf('action=deactivate') !== -1 && href.indexOf(encodeURIComponent(wcPlugin)) !== -1) {
                if (!confirm(warningMsg)) {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                }
            }
        }, true);
    })();
    </script>
    <?php
}

/* =========================================================================
   10. Warning before deleting Auto Restock Notifier (JS confirm on plugins.php)
   ========================================================================= */

add_action( 'admin_footer-plugins.php', 'auto_restock_notifier_uninstall_warning' );

function auto_restock_notifier_uninstall_warning(): void {
    $plugin_file = AUTO_RESTOCK_NOTIFIER_BASENAME;
    $warning     = __(
        "WARNING: Deleting Auto Restock Notifier will permanently remove ALL data including:\n\n- All waitlist subscriptions\n- All notification logs\n- All plugin settings\n- Database tables\n\nThis action CANNOT be undone.\n\nAre you sure you want to delete Auto Restock Notifier?",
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

/* =========================================================================
   11. Screen Options: Waitlist per page
   ========================================================================= */

add_filter( 'set-screen-option', 'auto_restock_notifier_set_screen_option', 10, 3 );

function auto_restock_notifier_set_screen_option( $status, $option, $value ) {
    if ( $option === 'auto_restock_notifier_waitlist_per_page' ) {
        return absint( $value );
    }
    return $status;
}
