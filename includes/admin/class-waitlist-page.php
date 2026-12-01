<?php

namespace SilvercoverSmsStock\Admin;

use SilvercoverSmsStock\NotificationManager;
use SilvercoverSmsStock\SubscriptionManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WaitlistPage {

    public function render(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // Handle actions BEFORE any output
        $this->handle_row_actions();
        $this->handle_bulk_actions();

        $list_table = new WaitlistListTable();
        $list_table->prepare_items();

        $export_args = array(
            'silvercover_sms_stock_export_csv' => '1',
        );

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only export link parameters.
        if ( ! empty( $_GET['product_id'] ) ) {
            $export_args['product_id'] = absint( $_GET['product_id'] );
        }
        if ( ! empty( $_GET['product_cat'] ) ) {
            $export_args['product_cat'] = absint( $_GET['product_cat'] );
        }
        if ( ! empty( $_GET['status'] ) ) {
            $export_args['status'] = sanitize_text_field( wp_unslash( $_GET['status'] ) );
        }
        if ( ! empty( $_GET['s'] ) ) {
            $export_args['s'] = sanitize_text_field( wp_unslash( $_GET['s'] ) );
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $export_url = wp_nonce_url(
            add_query_arg( $export_args, admin_url( 'admin.php' ) ),
            'silvercover_sms_stock_export_csv'
        );
        ?>
        <div class="wrap">
            <h1 class="wp-heading-inline"><?php esc_html_e( 'Silvercover SMS Stock Alerts for WooCommerce Waitlist', 'silvercover-sms-stock' ); ?></h1>
            <a href="<?php echo esc_url( $export_url ); ?>" class="page-title-action">
                <?php esc_html_e( 'Export CSV', 'silvercover-sms-stock' ); ?>
            </a>
            <hr class="wp-header-end">

            <?php settings_errors( 'silvercover_sms_stock_waitlist' ); ?>

            <?php $this->render_search_and_filters( $list_table ); ?>

            <?php $this->render_table( $list_table ); ?>
        </div>
        <?php
    }

    /**
     * Render search box and filters as a separate GET form.
     * This form ONLY handles filtering — no row actions, no bulk actions.
     */
    private function render_search_and_filters( WaitlistListTable $list_table ): void {
        ?>
        <form method="get" id="sp-filter-form">
            <input type="hidden" name="page" value="silvercover-sms-stock">
            <?php $list_table->search_box( __( 'Search', 'silvercover-sms-stock' ), 'silvercover_sms_stock_search' ); ?>
        </form>
        <?php
    }

    /**
     * Render the list table inside a POST form for bulk actions.
     * Row actions use their own nested mini-forms with unique nonces.
     */
    private function render_table( WaitlistListTable $list_table ): void {
        ?>
        <form method="post" id="sp-bulk-form">
            <?php $list_table->display(); ?>
        </form>
        <?php
    }

    /**
     * Handle single row actions via POST.
     * Only processes if sp_row_action is explicitly set.
     */
    private function handle_row_actions(): void {
        // Only handle POST requests
        if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
            return;
        }

        if ( ! isset( $_POST['sp_row_action'] ) || ! isset( $_POST['sp_subscription_id'] ) ) {
            return;
        }

        $action          = sanitize_text_field( wp_unslash( $_POST['sp_row_action'] ) );
        $subscription_id = absint( $_POST['sp_subscription_id'] );

        if ( $subscription_id <= 0 ) {
            return;
        }

        if ( ! in_array( $action, array( 'delete', 'notify' ), true ) ) {
            return;
        }

        $nonce_action = 'silvercover_sms_stock_row_action_' . $action . '_' . $subscription_id;

        if ( ! isset( $_POST['_sp_nonce'] ) ) {
            return;
        }

        $nonce = sanitize_text_field( wp_unslash( $_POST['_sp_nonce'] ) );

        if ( ! wp_verify_nonce( $nonce, $nonce_action ) ) {
            add_settings_error(
                'silvercover_sms_stock_waitlist',
                'nonce_failed',
                __( 'Security check failed. Please try again.', 'silvercover-sms-stock' ),
                'error'
            );
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        if ( $action === 'delete' ) {
            $manager = new SubscriptionManager();
            $result  = $manager->delete_subscription( $subscription_id );

            if ( $result ) {
                add_settings_error(
                    'silvercover_sms_stock_waitlist',
                    'deleted',
                    __( 'Subscription deleted.', 'silvercover-sms-stock' ),
                    'success'
                );
            } else {
                add_settings_error(
                    'silvercover_sms_stock_waitlist',
                    'delete_failed',
                    __( 'Failed to delete subscription.', 'silvercover-sms-stock' ),
                    'error'
                );
            }
        }

        if ( $action === 'notify' ) {
            $notification_manager = new NotificationManager();
            $result               = $notification_manager->notify_single( $subscription_id, true );

            if ( $result ) {
                add_settings_error(
                    'silvercover_sms_stock_waitlist',
                    'notified',
                    __( 'Notification sent successfully.', 'silvercover-sms-stock' ),
                    'success'
                );
            } else {
                add_settings_error(
                    'silvercover_sms_stock_waitlist',
                    'notify_failed',
                    __( 'Failed to send notification.', 'silvercover-sms-stock' ),
                    'error'
                );
            }
        }

        // Redirect to prevent re-submission on refresh (PRG pattern)
        $redirect_args = array(
            'page'   => 'silvercover-sms-stock',
            'status' => isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '',
            's'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
        );
        if ( ! empty( $_GET['product_id'] ) ) {
            $redirect_args['product_id'] = absint( $_GET['product_id'] );
        }
        $redirect_url = add_query_arg( $redirect_args, admin_url( 'admin.php' ) );

        // Store messages in transient for after redirect
        set_transient( 'silvercover_sms_stock_admin_notices_' . get_current_user_id(), get_settings_errors( 'silvercover_sms_stock_waitlist' ), 30 );

        wp_safe_redirect( $redirect_url );
        exit;
    }

    /**
     * Handle bulk actions via POST.
     */
    private function handle_bulk_actions(): void {
        // Only handle POST requests
        if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
            // Check for transient notices from redirect
            $this->restore_notices_from_transient();
            return;
        }

        // Skip if this is a row action
        if ( isset( $_POST['sp_row_action'] ) ) {
            return;
        }

        $bulk_action = '';

        if ( isset( $_POST['action'] ) && $_POST['action'] !== '-1' ) {
            $bulk_action = sanitize_text_field( wp_unslash( $_POST['action'] ) );
        } elseif ( isset( $_POST['action2'] ) && $_POST['action2'] !== '-1' ) {
            $bulk_action = sanitize_text_field( wp_unslash( $_POST['action2'] ) );
        }

        if ( empty( $bulk_action ) ) {
            return;
        }

        if ( ! in_array( $bulk_action, array( 'bulk_delete', 'bulk_notify' ), true ) ) {
            return;
        }

        if ( ! isset( $_POST['_wpnonce'] ) ) {
            return;
        }

        $nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );

        if ( ! wp_verify_nonce( $nonce, 'bulk-subscriptions' ) ) {
            return;
        }

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        $ids = array();
        if ( isset( $_POST['subscription_ids'] ) && is_array( $_POST['subscription_ids'] ) ) {
            $ids = array_map( 'absint', $_POST['subscription_ids'] );
            $ids = array_filter( $ids );
        }

        if ( empty( $ids ) ) {
            add_settings_error(
                'silvercover_sms_stock_waitlist',
                'no_selection',
                __( 'No subscriptions selected.', 'silvercover-sms-stock' ),
                'warning'
            );
            return;
        }

        if ( $bulk_action === 'bulk_delete' ) {
            $manager = new SubscriptionManager();
            $count   = 0;

            foreach ( $ids as $id ) {
                if ( $manager->delete_subscription( $id ) ) {
                    $count++;
                }
            }

            add_settings_error(
                'silvercover_sms_stock_waitlist',
                'bulk_deleted',
                sprintf(
                    /* translators: %d: number of deleted subscriptions */
                    __( '%d subscription(s) deleted.', 'silvercover-sms-stock' ),
                    $count
                ),
                'success'
            );
        }

        if ( $bulk_action === 'bulk_notify' ) {
            $notification_manager = new NotificationManager();
            $result               = $notification_manager->notify_bulk( $ids, true );

            $type = ( $result['failed'] ?? 0 ) > 0 ? 'warning' : 'success';

            add_settings_error(
                'silvercover_sms_stock_waitlist',
                'bulk_notified',
                sprintf(
                    /* translators: 1: number of successful notifications, 2: number of failed notifications */
                    __( 'Notifications sent: %1$d success, %2$d failed.', 'silvercover-sms-stock' ),
                    $result['success'] ?? 0,
                    $result['failed'] ?? 0
                ),
                $type
            );
        }

        // PRG redirect for bulk actions too
        $redirect_url = add_query_arg( array(
            'page'   => 'silvercover-sms-stock',
            'status' => isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '',
            's'      => isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '',
        ), admin_url( 'admin.php' ) );

        set_transient( 'silvercover_sms_stock_admin_notices_' . get_current_user_id(), get_settings_errors( 'silvercover_sms_stock_waitlist' ), 30 );

        wp_safe_redirect( $redirect_url );
        exit;
    }

    /**
     * Restore notices from transient after PRG redirect.
     */
    private function restore_notices_from_transient(): void {
        $user_id   = get_current_user_id();
        $transient = 'silvercover_sms_stock_admin_notices_' . $user_id;
        $notices   = get_transient( $transient );

        if ( ! empty( $notices ) && is_array( $notices ) ) {
            foreach ( $notices as $notice ) {
                add_settings_error(
                    $notice['setting'] ?? 'silvercover_sms_stock_waitlist',
                    $notice['code'] ?? 'notice',
                    $notice['message'] ?? '',
                    $notice['type'] ?? 'info'
                );
            }
            delete_transient( $transient );
        }
    }
}
