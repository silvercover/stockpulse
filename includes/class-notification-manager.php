<?php

namespace SilvercoverSmsStock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value, PluginCheck.Security.DirectDB.UnescapedDBParameter

class NotificationManager {

    /**
     * Notify all active subscribers for a product/variation.
     *
     * @param int $product_id
     * @param int $variation_id
     * @return array [ 'success' => int, 'failed' => int ]
     */
    public function notify_subscribers( int $product_id, int $variation_id = 0, int $after = 0 ): array {
        $manager = new SubscriptionManager();
        $size = max(1,min(20,absint(get_option('silvercover_sms_stock_batch_size',50))));
        $subscriptions = $manager->get_active_subscriptions_for_product($product_id,$variation_id,$size,$after);
        $result = array('success'=>0,'failed'=>0);
        foreach ($subscriptions as $subscription) {
            $after = (int) $subscription['id'];
            if ($this->notify_single($after)) { $result['success']++; }
            else { $result['failed']++; }
        }
        if (count($subscriptions)===$size) {
            $args = array($product_id,$variation_id,$after);
            if (function_exists('as_enqueue_async_action')) {
                as_enqueue_async_action('silvercover_sms_stock_continue_notifications',$args,'silvercover-sms-stock',true);
            } elseif (!wp_next_scheduled('silvercover_sms_stock_continue_notifications',$args)) {
                wp_schedule_single_event(time()+10,'silvercover_sms_stock_continue_notifications',$args);
            }
        }
        do_action('silvercover_sms_stock_batch_notifications_complete',$product_id,$variation_id,$result);
        return $result;
    }

    /**
     * Notify a single subscription by ID.
     *
     * @param int  $subscription_id
     * @param bool $force           Bypass stock/previous-claim guards for manual admin sends.
     * @return bool
     */
    public function notify_single( int $subscription_id, bool $force = false ): bool {
        global $wpdb;
        $table = Database::get_subscriptions_table();
        $claim = bin2hex(random_bytes(32));

        // Atomic compare-and-set. For manual ($force) sends, allow retrying previously failed claims.
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter
        $claimed = $force
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            ? $wpdb->query($wpdb->prepare("UPDATE {$table} SET send_claim=%s, notified_at=NULL WHERE id=%d AND status='active'", $claim, $subscription_id))
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            : $wpdb->query($wpdb->prepare("UPDATE {$table} SET send_claim=%s, notified_at=NULL WHERE id=%d AND status='active' AND send_claim IS NULL", $claim, $subscription_id));

        if (1 !== $claimed) {
            return false;
        }

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $subscription = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id=%d AND send_claim=%s AND status='active'", $subscription_id, $claim), ARRAY_A);
        if (!$subscription) {
            return false;
        }

        $product = wc_get_product((int)($subscription['variation_id'] ?: $subscription['product_id']));
        if (!$product || (!$force && !$product->is_in_stock())) {
            // No external request was made; safe to release.
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query($wpdb->prepare("UPDATE {$table} SET send_claim=NULL WHERE id=%d AND send_claim=%s", $subscription_id, $claim));
            if ($force && !$product) {
                $this->log_notification($subscription, false, __('Product not found.', 'silvercover-sms-stock'));
            }
            return false;
        }

        $sent = $this->send_notification($subscription);
        if ($sent) {
            $this->after_notification_sent($subscription, new SubscriptionManager());
        }
        // A failed/unknown gateway response is not retried automatically: delivery may have occurred.
        return $sent;
    }

    /**
     * Notify multiple subscriptions by IDs (bulk action).
     *
     * @param array $subscription_ids
     * @param bool  $force            Bypass stock/previous-claim guards for manual admin sends.
     * @return array [ 'success' => int, 'failed' => int ]
     */
    public function notify_bulk( array $subscription_ids, bool $force = false ): array {
        $result = array( 'success' => 0, 'failed' => 0 );

        foreach ( $subscription_ids as $id ) {
            $sent = $this->notify_single( absint( $id ), $force );

            if ( $sent ) {
                $result['success']++;
            } else {
                $result['failed']++;
            }
        }

        return $result;
    }

    /**
     * Send notification for a single subscription.
     *
     * @param array $subscription
     * @return bool
     */
    private function send_notification( array $subscription ): bool {
        $phone        = $subscription['phone'] ?? '';
        $product_id   = absint( $subscription['product_id'] ?? 0 );
        $variation_id = absint( $subscription['variation_id'] ?? 0 );

        if ( empty( $phone ) || $product_id <= 0 ) {
            $this->log_notification( $subscription, false, __( 'Invalid phone or product.', 'silvercover-sms-stock' ) );
            return false;
        }

        $product = wc_get_product( $variation_id ?: $product_id );

        if ( ! $product ) {
            $this->log_notification( $subscription, false, __( 'Product not found.', 'silvercover-sms-stock' ) );
            return false;
        }

        // Prepare template variables
        $variables = $this->prepare_variables( $subscription, $product, $product_id, $variation_id );

        // Send via SMS channel
        $channel = new Channels\SmsChannel();
        $result  = $channel->send( $phone, $variables );

        // Log the result
        $this->log_notification(
            $subscription,
            $result['success'],
            $result['message'] ?? ''
        );

        do_action( 'silvercover_sms_stock_notification_sent', $subscription, $result );

        return $result['success'];
    }

    /**
     * Prepare template variables for SMS.
     *
     * @param array       $subscription
     * @param \WC_Product $product
     * @param int         $product_id
     * @param int         $variation_id
     * @return array
     */
    private function prepare_variables( array $subscription, \WC_Product $product, int $product_id, int $variation_id ): array {
        $customer_name  = $this->get_customer_name( $subscription );
        $product_name   = $product->get_name();
        $product_price  = wp_strip_all_tags( wc_price( $product->get_price() ) );
        $product_url    = get_permalink( $product_id );
        $variation_name = '';

        // Get parent product name for variations
        if ( $variation_id > 0 && $product instanceof \WC_Product_Variation ) {
            $parent         = wc_get_product( $product_id );
            $product_name   = $parent ? $parent->get_name() : $product_name;
            $variation_name = $this->get_variation_label( $product );
        }

        $variables = array(
            'customer_name'  => $customer_name,
            'product_name'   => $product_name,
            'product_price'  => $product_price,
            'product_url'    => $product_url,
            'variation_name' => $variation_name,
            'phone'          => $subscription['phone'],
            'product_id'     => $product_id,
            'variation_id'   => $variation_id,
        );

        return apply_filters( 'silvercover_sms_stock_notification_variables', $variables, $subscription, $product );
    }

    /**
     * Get customer name with smart fallback.
     *
     * Priority:
     * 1. User first_name + last_name (logged-in)
     * 2. WooCommerce billing_first_name + billing_last_name
     * 3. User display_name
     * 4. Search by phone number in billing_phone
     * 5. Configurable fallback text
     *
     * @param array $subscription
     * @return string
     */
    private function get_customer_name( array $subscription ): string {
        $user_id = absint( $subscription['user_id'] ?? 0 );

        // 1-3: Try from user_id
        if ( $user_id > 0 ) {
            $name = $this->get_name_from_user( $user_id );
            if ( ! empty( $name ) ) {
                return $name;
            }
        }

        // 4: Try to find user by phone number
        $phone = $subscription['phone'] ?? '';
        if ( ! empty( $phone ) ) {
            $found_user = $this->find_user_by_phone( $phone );
            if ( $found_user ) {
                $name = $this->get_name_from_user( $found_user->ID );
                if ( ! empty( $name ) ) {
                    return $name;
                }
            }
        }

        // 5: Configurable fallback
        $fallback = get_option( 'silvercover_sms_stock_customer_name_fallback', '' );
        if ( empty( $fallback ) ) {
            $fallback = __( 'مشتری گرامی', 'silvercover-sms-stock' );
        }

        return $fallback;
    }

    /**
     * Extract name from a user ID.
     *
     * @param int $user_id
     * @return string
     */
    private function get_name_from_user( int $user_id ): string {
        // WordPress profile name
        $first = get_user_meta( $user_id, 'first_name', true );
        $last  = get_user_meta( $user_id, 'last_name', true );
        $name  = trim( $first . ' ' . $last );

        if ( ! empty( $name ) ) {
            return $name;
        }

        // WooCommerce billing name
        $billing_first = get_user_meta( $user_id, 'billing_first_name', true );
        $billing_last  = get_user_meta( $user_id, 'billing_last_name', true );
        $billing_name  = trim( $billing_first . ' ' . $billing_last );

        if ( ! empty( $billing_name ) ) {
            return $billing_name;
        }

        // Display name
        $user = get_userdata( $user_id );
        if ( $user && ! empty( $user->display_name ) && $user->display_name !== $user->user_login ) {
            return $user->display_name;
        }

        return '';
    }

    /**
     * Find a WordPress user by phone number (billing_phone meta).
     *
     * @param string $phone
     * @return \WP_User|null
     */
    private function find_user_by_phone( string $phone ): ?\WP_User {
        $manager    = new SubscriptionManager();
        $normalized = $manager->normalize_phone( $phone );

        // Search with normalized phone
        $users = get_users( array(
            'meta_key'   => 'billing_phone',
            'meta_value' => $normalized,
            'number'     => 1,
            'fields'     => 'all',
        ) );

        if ( ! empty( $users ) ) {
            return $users[0];
        }

        // Fallback: search with original phone
        if ( $normalized !== $phone ) {
            $users = get_users( array(
                'meta_key'   => 'billing_phone',
                'meta_value' => $phone,
                'number'     => 1,
                'fields'     => 'all',
            ) );

            if ( ! empty( $users ) ) {
                return $users[0];
            }
        }

        return null;
    }

    /**
     * Get variation attributes as a readable label.
     *
     * @param \WC_Product_Variation $variation
     * @return string
     */
    private function get_variation_label( \WC_Product_Variation $variation ): string {
        $attributes = $variation->get_variation_attributes();
        $parts      = array();

        foreach ( $attributes as $attr_key => $attr_value ) {
            $taxonomy = str_replace( 'attribute_', '', $attr_key );
            $term     = get_term_by( 'slug', $attr_value, $taxonomy );
            $parts[]  = $term ? $term->name : $attr_value;
        }

        return implode( ' - ', $parts );
    }

    /**
     * Handle post-notification actions based on settings.
     *
     * @param array               $subscription
     * @param SubscriptionManager $manager
     */
    private function after_notification_sent( array $subscription, SubscriptionManager $manager ): void {
        $subscription_id = absint( $subscription['id'] );
        $action          = get_option( 'silvercover_sms_stock_after_notify_action', 'notified' );

        switch ( $action ) {
            case 'auto_delete':
                $wpdb = $GLOBALS['wpdb'];
                $wpdb->delete(Database::get_subscriptions_table(),array('id'=>$subscription_id,'status'=>'active','send_claim'=>$subscription['send_claim']));
                break;

            case 'persistent':
                // Keep as active — do nothing to status
                // Just update notified_at timestamp
                global $wpdb;
                $table = Database::get_subscriptions_table();
                $wpdb->update(
                    $table,
                    array( 'notified_at' => current_time( 'mysql', true ) ),
                    array( 'id' => $subscription_id, 'status' => 'active', 'send_claim' => $subscription['send_claim'] ),
                    array( '%s' ),
                    array( '%d', '%s', '%s' )
                );
                break;

            case 'notified':
            default:
                global $wpdb;
                $wpdb->update(Database::get_subscriptions_table(),array('status'=>'notified','notified_at'=>current_time('mysql',true)),array('id'=>$subscription_id,'status'=>'active','send_claim'=>$subscription['send_claim']));
                break;
        }

        do_action( 'silvercover_sms_stock_after_notification_action', $subscription_id, $action, $subscription );
    }

    /**
     * Log notification result.
     *
     * @param array  $subscription
     * @param bool   $success
     * @param string $message
     */
    private function log_notification( array $subscription, bool $success, string $message = '' ): void {
        global $wpdb;

        $log_table = Database::get_notifications_log_table();

        // Check if log table exists
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $log_table ) ) !== $log_table ) {
            return;
        }

        $wpdb->insert(
            $log_table,
            array(
                'subscription_id' => absint( $subscription['id'] ?? 0 ),
                'product_id'      => absint( $subscription['product_id'] ?? 0 ),
                'variation_id'    => absint( $subscription['variation_id'] ?? 0 ),
                'phone'           => $subscription['phone'] ?? '',
                'channel'         => 'sms',
                'status'          => $success ? 'sent' : 'failed',
                'message'         => $message,
                'sent_at'         => current_time( 'mysql', true ),
            ),
            array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( $success ) {
            do_action( 'silvercover_sms_stock_notification_logged_success', $subscription );
        } else {
            do_action( 'silvercover_sms_stock_notification_logged_failed', $subscription, $message );
        }
    }
}
