<?php

namespace AutoRestockNotifier;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter

class SubscriptionManager {

    private RateLimiter $rate_limiter;

    public function __construct() {
        $this->rate_limiter = new RateLimiter();
    }

    public function subscribe( array $data ): array {
        $phone        = sanitize_text_field( $data['phone'] ?? '' );
        $product_id   = absint( $data['product_id'] ?? 0 );
        $variation_id = absint( $data['variation_id'] ?? 0 );
        $ip_address   = $this->get_client_ip();
        $visibility = get_option( 'auto_restock_notifier_user_visibility', 'both' );
        if ( get_option( 'auto_restock_notifier_enabled', 'yes' ) !== 'yes' || ( $visibility === 'logged_in' && ! is_user_logged_in() ) || ( $visibility === 'guest' && is_user_logged_in() ) ) {
            return array( 'success' => false, 'message' => __( 'Notifications are not available for this product.', 'auto-restock-notifier' ) );
        }

        if ( empty( $phone ) || $product_id <= 0 ) {
            return array( 'success' => false, 'message' => __( 'Phone number and product are required.', 'auto-restock-notifier' ) );
        }

        $phone = $this->normalize_phone( $phone );

        if ( ! $this->validate_phone( $phone ) ) {
            return array( 'success' => false, 'message' => __( 'Invalid phone number format.', 'auto-restock-notifier' ) );
        }

        // Security: verify product is actually out of stock
        $parent = wc_get_product( $product_id );
        $product = wc_get_product( $variation_id ?: $product_id );
        if ( ! $parent || ! $product || $parent->get_status() !== 'publish' || $parent->is_type( 'variation' ) || post_password_required( $product_id ) || $product->get_status() !== 'publish' || ( $variation_id && ( ! $parent->is_type( 'variable' ) || ! $product->is_type( 'variation' ) || $product->get_parent_id() !== $product_id ) ) || ( ! $variation_id && $parent->is_type( 'variable' ) ) ) {
            return array( 'success' => false, 'message' => __( 'Invalid product.', 'auto-restock-notifier' ) );
        }
        if ( $product->is_in_stock() ) {
            return array( 'success' => false, 'message' => __( 'This product is currently in stock.', 'auto-restock-notifier' ) );
        }

        if ( get_post_meta( $product_id, '_auto_restock_notifier_disabled', true ) === 'yes' ) {
            return array( 'success' => false, 'message' => __( 'Notifications are not available for this product.', 'auto-restock-notifier' ) );
        }

        if ( $this->rate_limiter->is_rate_limited( $ip_address ) ) {
            return array( 'success' => false, 'message' => __( 'Too many requests. Please try again later.', 'auto-restock-notifier' ) );
        }

        if ( $this->find_active_subscription_id( $product_id, $variation_id ) || $this->subscription_exists( $phone, $product_id, $variation_id ) ) {
            return array( 'success' => false, 'message' => __( 'You are already subscribed for this product.', 'auto-restock-notifier' ) );
        }

        global $wpdb;
        $table = Database::get_subscriptions_table();

        $user_id = is_user_logged_in() ? get_current_user_id() : null;

        $token = $user_id ? '' : bin2hex( random_bytes( 32 ) );
        $inserted = $wpdb->insert(
            $table,
            array(
                'product_id'   => $product_id,
                'variation_id' => $variation_id ?: null,
                'user_id'      => $user_id,
                'phone'        => $phone,
                'channel'      => 'sms',
                'status'       => 'active',
                'ip_address'   => $ip_address,
                'owner_hash'   => $token ? hash( 'sha256', $token ) : null,
                'created_at'   => current_time( 'mysql', true ),
            ),
            array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( $inserted === false ) {
            return array( 'success' => false, 'message' => __( 'An error occurred. Please try again.', 'auto-restock-notifier' ) );
        }

        $subscription_id = $wpdb->insert_id;

        if ( $token ) { $this->set_subscription_cookie( $product_id, $variation_id, $token ); }

        do_action( 'auto_restock_notifier_subscription_created', $subscription_id, $product_id, $variation_id, $phone );

        $success_message = get_option( 'auto_restock_notifier_success_message', '' );
        if ( empty( $success_message ) ) {
            $success_message = __( 'Your number has been successfully registered.', 'auto-restock-notifier' );
        }

        return array( 'success' => true, 'message' => $success_message );
    }

    /**
     * Check if user has active subscription — cookie verified against DB.
     */
    public function has_active_subscription( int $product_id, int $variation_id = 0 ): array {
        $id = $this->find_active_subscription_id( $product_id, $variation_id );
        $phone = is_user_logged_in() ? $this->find_active_phone_by_user( get_current_user_id(), $product_id, $variation_id ) : '';
        return array( 'subscribed' => (bool) $id, 'phone' => $phone ?: '' );
    }

    /**
     * FIX: Fully parameterized query.
     */
    private function find_active_phone_by_user( int $user_id, int $product_id, int $variation_id ): ?string {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        if ( $variation_id > 0 ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $phone = $wpdb->get_var( $wpdb->prepare(
                "SELECT phone FROM {$table}
                 WHERE user_id = %d AND product_id = %d AND variation_id = %d AND status = 'active'
                 LIMIT 1",
                $user_id,
                $product_id,
                $variation_id
            ) );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $phone = $wpdb->get_var( $wpdb->prepare(
                "SELECT phone FROM {$table}
                 WHERE user_id = %d AND product_id = %d AND (variation_id IS NULL OR variation_id = 0) AND status = 'active'
                 LIMIT 1",
                $user_id,
                $product_id
            ) );
        }

        return $phone ?: null;
    }

    /**
     * FIX: Fully parameterized query.
     */
    public function subscription_exists( string $phone, int $product_id, int $variation_id = 0 ): bool {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        $normalized = $this->normalize_phone( $phone );

        if ( $variation_id > 0 ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table}
                 WHERE phone = %s AND product_id = %d AND variation_id = %d AND status = 'active'",
                $normalized,
                $product_id,
                $variation_id
            ) );
        } else {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table}
                 WHERE phone = %s AND product_id = %d AND (variation_id IS NULL OR variation_id = 0) AND status = 'active'",
                $normalized,
                $product_id
            ) );
        }

        return (int) $count > 0;
    }

    /**
     * FIX: Fully parameterized query.
     */
    public function get_active_subscriptions_for_product( int $product_id, int $variation_id = 0, int $limit = 50, int $after = 0 ): array {
        global $wpdb;
        $table = Database::get_subscriptions_table();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE product_id = %d AND COALESCE(variation_id,0) = %d AND status = 'active' AND id > %d ORDER BY id ASC LIMIT %d", $product_id, $variation_id, $after, max(1,min(100,$limit)) ), ARRAY_A ) ?: array();
    }

    public function update_status( int $subscription_id, string $status ): bool {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        $allowed_statuses = array( 'active', 'notified', 'converted', 'cancelled', 'expired' );
        if ( ! in_array( $status, $allowed_statuses, true ) ) {
            return false;
        }

        $update_data   = array( 'status' => $status );
        $update_format = array( '%s' );

        if ( $status === 'notified' ) {
            $update_data['notified_at'] = current_time( 'mysql', true );
            $update_format[]            = '%s';
        } elseif ( $status === 'converted' ) {
            $update_data['converted_at'] = current_time( 'mysql', true );
            $update_format[]             = '%s';
        }

        return $wpdb->update( $table, $update_data, array( 'id' => $subscription_id ), $update_format, array( '%d' ) ) !== false;
    }

    public function delete_subscription( int $subscription_id ): bool {
        global $wpdb;
        $table = Database::get_subscriptions_table();
        return $wpdb->delete( $table, array( 'id' => $subscription_id ), array( '%d' ) ) !== false;
    }

    public function cancel_by_token( string $token ): bool {
        $decoded = $this->decode_unsubscribe_token( $token );
        if ( ! $decoded ) {
            return false;
        }
        return $this->update_status( $decoded['subscription_id'], 'cancelled' );
    }

    /**
     * FIX: Fully parameterized queries with ownership verification.
     */
    public function find_active_subscription_id( int $product_id, int $variation_id = 0, string $phone = '' ): ?int {
        global $wpdb;
        $table = Database::get_subscriptions_table();
        if ( is_user_logged_in() ) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE user_id = %d AND product_id = %d AND COALESCE(variation_id,0) = %d AND status = 'active' LIMIT 1", get_current_user_id(), $product_id, $variation_id ) );
        } else {
            $token = $this->parse_subscription_cookie()[ $product_id . '_' . $variation_id ] ?? '';
            if ( ! $token ) { return null; }
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE (user_id IS NULL OR user_id = 0) AND owner_hash = %s AND product_id = %d AND COALESCE(variation_id,0) = %d AND status = 'active' LIMIT 1", hash( 'sha256', $token ), $product_id, $variation_id ) );
        }
        return $id ? (int) $id : null;
    }

    public function generate_unsubscribe_token( int $subscription_id ): string {
        $payload = $subscription_id . '|' . wp_salt( 'nonce' );
        return base64_encode( $subscription_id . '|' . wp_hash( $payload ) );
    }

    public function decode_unsubscribe_token( string $token ): ?array {
        $decoded = base64_decode( $token, true );
        if ( $decoded === false ) {
            return null;
        }

        $parts = explode( '|', $decoded, 2 );
        if ( count( $parts ) !== 2 ) {
            return null;
        }

        $subscription_id = absint( $parts[0] );
        $hash            = $parts[1];

        if ( $subscription_id <= 0 ) {
            return null;
        }

        $expected_payload = $subscription_id . '|' . wp_salt( 'nonce' );
        $expected_hash    = wp_hash( $expected_payload );

        if ( ! hash_equals( $expected_hash, $hash ) ) {
            return null;
        }

        return array( 'subscription_id' => $subscription_id );
    }

    public function cleanup_expired(): int {
        $expire_days = absint( get_option( 'auto_restock_notifier_expire_days', 90 ) );
        if ( $expire_days <= 0 ) {
            return 0;
        }

        global $wpdb;
        $table  = Database::get_subscriptions_table();
        $cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $expire_days * DAY_IN_SECONDS ) );

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$table} WHERE status = 'active' AND created_at < %s",
                $cutoff
            )
        );

        return $deleted !== false ? $deleted : 0;
    }

    /**
     * Normalize phone number to 09xxxxxxxxx format.
     */
    public function normalize_phone( string $phone ): string {
        $phone = preg_replace( '/[^0-9+]/', '', $phone );

        if ( strpos( $phone, '+98' ) === 0 ) {
            $phone = '0' . substr( $phone, 3 );
        }

        if ( strpos( $phone, '98' ) === 0 && strlen( $phone ) === 12 ) {
            $phone = '0' . substr( $phone, 2 );
        }

        if ( strpos( $phone, '9' ) === 0 && strlen( $phone ) === 10 ) {
            $phone = '0' . $phone;
        }

        return $phone;
    }

    private function validate_phone( string $phone ): bool {
        return (bool) preg_match( '/^(\+98|0)?9\d{9}$/', $phone );
    }

    /**
     * FIX: Only trust REMOTE_ADDR by default. Configurable trusted proxy headers.
     */
    private function get_client_ip(): string {
        // Only trust proxy headers if explicitly configured
        $trusted_proxy_headers = apply_filters( 'auto_restock_notifier_trusted_proxy_headers', array() );

        foreach ( $trusted_proxy_headers as $key ) {
            $key = strtoupper( str_replace( '-', '_', $key ) );
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) );
                $ip = trim( $ip[0] );
                if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
                    return $ip;
                }
            }
        }

        // Default: only trust REMOTE_ADDR
        if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
            $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
            if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                return $ip;
            }
        }

        return '0.0.0.0';
    }

    /**
     * Set a cookie to remember subscription for guests.
     */
    public function set_subscription_cookie( int $product_id, int $variation_id, string $token ): void {
        $existing = $this->parse_subscription_cookie();
        $existing[ $product_id . '_' . $variation_id ] = $token;
        $this->write_owner_cookie( array_slice( $existing, -30, null, true ) );
    }

    private function write_owner_cookie( array $existing ): void {
        $value = wp_json_encode( $existing );
        if ( ! headers_sent() ) {
            setcookie( 'auto_restock_notifier_owners', $value, array( 'expires' => time() + 90 * DAY_IN_SECONDS, 'path' => COOKIEPATH ?: '/', 'domain' => COOKIE_DOMAIN ?: '', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) );
        }
        $_COOKIE['auto_restock_notifier_owners'] = $value;
    }

    /**
     * Remove a specific product/variation from the subscription cookie.
     */
    public function remove_subscription_cookie( int $product_id, int $variation_id ): void {
        $existing = $this->parse_subscription_cookie();
        unset( $existing[ $product_id . '_' . $variation_id ] );
        $this->write_owner_cookie( $existing );
    }

    /**
     * FIX: Centralized cookie parsing with strict validation.
     * Prevents cookie manipulation from causing issues.
     */
    private function parse_subscription_cookie(): array {
        $raw = isset( $_COOKIE['auto_restock_notifier_owners'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['auto_restock_notifier_owners'] ) ) : '';
        if ( ! is_string( $raw ) || strlen( $raw ) > 4096 ) { return array(); }
        $decoded = json_decode( wp_unslash( $raw ), true );
        $valid = array();
        foreach ( is_array( $decoded ) ? $decoded : array() as $key => $token ) {
            if ( preg_match( '/^\d+_\d+$/D', (string) $key ) && is_string( $token ) && preg_match( '/^[a-f0-9]{64}$/D', $token ) ) { $valid[$key] = $token; }
        }
        return array_slice( $valid, -30, null, true );
    }
}
