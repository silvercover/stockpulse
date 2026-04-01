<?php

namespace StockPulse;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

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

        if ( empty( $phone ) || $product_id <= 0 ) {
            return array( 'success' => false, 'message' => __( 'Phone number and product are required.', 'stockpulse' ) );
        }

        $phone = $this->normalize_phone( $phone );

        if ( ! $this->validate_phone( $phone ) ) {
            return array( 'success' => false, 'message' => __( 'Invalid phone number format.', 'stockpulse' ) );
        }

        // Security: verify product is actually out of stock
        $product = wc_get_product( $variation_id ?: $product_id );
        if ( $product && $product->is_in_stock() ) {
            return array( 'success' => false, 'message' => __( 'This product is currently in stock.', 'stockpulse' ) );
        }

        if ( get_post_meta( $product_id, '_stockpulse_disabled', true ) === 'yes' ) {
            return array( 'success' => false, 'message' => __( 'Notifications are not available for this product.', 'stockpulse' ) );
        }

        if ( $this->rate_limiter->is_rate_limited( $ip_address ) ) {
            return array( 'success' => false, 'message' => __( 'Too many requests. Please try again later.', 'stockpulse' ) );
        }

        if ( $this->subscription_exists( $phone, $product_id, $variation_id ) ) {
            return array( 'success' => false, 'message' => __( 'You are already subscribed for this product.', 'stockpulse' ) );
        }

        global $wpdb;
        $table = Database::get_subscriptions_table();

        $user_id = is_user_logged_in() ? get_current_user_id() : null;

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
                'created_at'   => current_time( 'mysql', true ),
            ),
            array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s' )
        );

        if ( $inserted === false ) {
            return array( 'success' => false, 'message' => __( 'An error occurred. Please try again.', 'stockpulse' ) );
        }

        $subscription_id = $wpdb->insert_id;

        $this->set_subscription_cookie( $product_id, $variation_id );

        do_action( 'stockpulse_subscription_created', $subscription_id, $product_id, $variation_id, $phone );

        $success_message = get_option( 'stockpulse_success_message', '' );
        if ( empty( $success_message ) ) {
            $success_message = __( 'Your number has been successfully registered.', 'stockpulse' );
        }

        return array( 'success' => true, 'message' => $success_message );
    }

    /**
     * Check if user has active subscription — cookie verified against DB.
     */
    public function has_active_subscription( int $product_id, int $variation_id = 0 ): array {
        if ( is_user_logged_in() ) {
            $user_id = get_current_user_id();
            $phone   = $this->find_active_phone_by_user( $user_id, $product_id, $variation_id );

            if ( $phone ) {
                $this->set_subscription_cookie( $product_id, $variation_id );
                return array( 'subscribed' => true, 'phone' => $phone );
            }

            $billing_phone = get_user_meta( $user_id, 'billing_phone', true );
            if ( ! empty( $billing_phone ) ) {
                $normalized = $this->normalize_phone( $billing_phone );
                if ( $this->subscription_exists( $normalized, $product_id, $variation_id ) ) {
                    $this->set_subscription_cookie( $product_id, $variation_id );
                    return array( 'subscribed' => true, 'phone' => $normalized );
                }
            }
        }

        if ( $this->has_subscription_cookie( $product_id, $variation_id ) ) {
            $db_confirmed = $this->verify_cookie_against_db( $product_id, $variation_id );

            if ( $db_confirmed ) {
                return array( 'subscribed' => true, 'phone' => '' );
            }

            $this->remove_subscription_cookie( $product_id, $variation_id );
        }

        return array( 'subscribed' => false, 'phone' => '' );
    }

    /**
     * FIX: Fully parameterized query — no string concatenation.
     */
    private function verify_cookie_against_db( int $product_id, int $variation_id ): bool {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        if ( is_user_logged_in() ) {
            $user_id = get_current_user_id();

            if ( $variation_id > 0 ) {
                $count = $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table}
                     WHERE user_id = %d AND product_id = %d AND variation_id = %d AND status = 'active'",
                    $user_id,
                    $product_id,
                    $variation_id
                ) );
            } else {
                $count = $wpdb->get_var( $wpdb->prepare(
                    "SELECT COUNT(*) FROM {$table}
                     WHERE user_id = %d AND product_id = %d AND (variation_id IS NULL OR variation_id = 0) AND status = 'active'",
                    $user_id,
                    $product_id
                ) );
            }

            return (int) $count > 0;
        }

        $ip = $this->get_client_ip();

        if ( $variation_id > 0 ) {
            $count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table}
                 WHERE ip_address = %s AND product_id = %d AND variation_id = %d AND status = 'active'",
                $ip,
                $product_id,
                $variation_id
            ) );
        } else {
            $count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table}
                 WHERE ip_address = %s AND product_id = %d AND (variation_id IS NULL OR variation_id = 0) AND status = 'active'",
                $ip,
                $product_id
            ) );
        }

        return (int) $count > 0;
    }

    /**
     * FIX: Fully parameterized query.
     */
    private function find_active_phone_by_user( int $user_id, int $product_id, int $variation_id ): ?string {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        if ( $variation_id > 0 ) {
            $phone = $wpdb->get_var( $wpdb->prepare(
                "SELECT phone FROM {$table}
                 WHERE user_id = %d AND product_id = %d AND variation_id = %d AND status = 'active'
                 LIMIT 1",
                $user_id,
                $product_id,
                $variation_id
            ) );
        } else {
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
            $count = $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table}
                 WHERE phone = %s AND product_id = %d AND variation_id = %d AND status = 'active'",
                $normalized,
                $product_id,
                $variation_id
            ) );
        } else {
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
    public function get_active_subscriptions_for_product( int $product_id, int $variation_id = 0 ): array {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        if ( $variation_id > 0 ) {
            return $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM {$table}
                     WHERE product_id = %d AND variation_id = %d AND status = 'active'
                     ORDER BY created_at ASC",
                    $product_id,
                    $variation_id
                ),
                ARRAY_A
            );
        }

        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$table}
                 WHERE product_id = %d AND status = 'active'
                 ORDER BY created_at ASC",
                $product_id
            ),
            ARRAY_A
        );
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

        // 1. By logged-in user
        if ( is_user_logged_in() ) {
            $user_id = get_current_user_id();

            if ( $variation_id > 0 ) {
                $id = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE user_id = %d AND product_id = %d AND variation_id = %d AND status = 'active'
                     LIMIT 1",
                    $user_id,
                    $product_id,
                    $variation_id
                ) );
            } else {
                $id = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE user_id = %d AND product_id = %d AND (variation_id IS NULL OR variation_id = 0) AND status = 'active'
                     LIMIT 1",
                    $user_id,
                    $product_id
                ) );
            }

            if ( $id ) {
                return (int) $id;
            }

            // Also try billing phone
            $billing_phone = get_user_meta( $user_id, 'billing_phone', true );
            if ( ! empty( $billing_phone ) ) {
                $normalized = $this->normalize_phone( $billing_phone );
                $id = $this->find_subscription_id_by_phone( $normalized, $product_id, $variation_id );
                if ( $id ) {
                    return $id;
                }
            }
        }

        // 2. By provided phone
        if ( ! empty( $phone ) ) {
            $normalized = $this->normalize_phone( $phone );
            $id = $this->find_subscription_id_by_phone( $normalized, $product_id, $variation_id );
            if ( $id ) {
                // Security: verify ownership by IP for guests
                if ( ! is_user_logged_in() ) {
                    $ip = $this->get_client_ip();
                    $verified = $this->verify_subscription_ownership( (int) $id, $ip );
                    if ( ! $verified ) {
                        return null;
                    }
                }
                return $id;
            }
        }

        // 3. By IP address (for guests with cookie)
        if ( ! is_user_logged_in() ) {
            $ip = $this->get_client_ip();

            if ( $variation_id > 0 ) {
                $id = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE ip_address = %s AND product_id = %d AND variation_id = %d AND status = 'active'
                     LIMIT 1",
                    $ip,
                    $product_id,
                    $variation_id
                ) );
            } else {
                $id = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM {$table}
                     WHERE ip_address = %s AND product_id = %d AND (variation_id IS NULL OR variation_id = 0) AND status = 'active'
                     LIMIT 1",
                    $ip,
                    $product_id
                ) );
            }

            return $id ? (int) $id : null;
        }

        return null;
    }

    /**
     * FIX: Fully parameterized query.
     */
    private function find_subscription_id_by_phone( string $phone, int $product_id, int $variation_id ): ?int {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        if ( $variation_id > 0 ) {
            $id = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$table}
                 WHERE phone = %s AND product_id = %d AND variation_id = %d AND status = 'active'
                 LIMIT 1",
                $phone,
                $product_id,
                $variation_id
            ) );
        } else {
            $id = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM {$table}
                 WHERE phone = %s AND product_id = %d AND (variation_id IS NULL OR variation_id = 0) AND status = 'active'
                 LIMIT 1",
                $phone,
                $product_id
            ) );
        }

        return $id ? (int) $id : null;
    }

    /**
     * NEW: Verify that a subscription belongs to the given IP address.
     * Prevents guests from cancelling other guests' subscriptions behind shared IP.
     */
    private function verify_subscription_ownership( int $subscription_id, string $ip ): bool {
        global $wpdb;
        $table = Database::get_subscriptions_table();

        $count = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE id = %d AND ip_address = %s",
            $subscription_id,
            $ip
        ) );

        return (int) $count > 0;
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
        $expire_days = absint( get_option( 'stockpulse_expire_days', 90 ) );
        if ( $expire_days <= 0 ) {
            return 0;
        }

        global $wpdb;
        $table  = Database::get_subscriptions_table();
        $cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $expire_days * DAY_IN_SECONDS ) );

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
        $trusted_proxy_headers = apply_filters( 'stockpulse_trusted_proxy_headers', array() );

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
    public function set_subscription_cookie( int $product_id, int $variation_id ): void {
        $cookie_name = 'stockpulse_subscriptions';
        $existing    = $this->parse_subscription_cookie();

        $key = $product_id . '_' . $variation_id;

        if ( ! in_array( $key, $existing, true ) ) {
            $existing[] = $key;
        }

        if ( count( $existing ) > 50 ) {
            $existing = array_slice( $existing, -50 );
        }

        $expire = time() + ( 90 * DAY_IN_SECONDS );

        setcookie(
            $cookie_name,
            wp_json_encode( $existing ),
            $expire,
            COOKIEPATH,
            COOKIE_DOMAIN,
            is_ssl(),
            true
        );

        $_COOKIE[ $cookie_name ] = wp_json_encode( $existing );
    }

    /**
     * Remove a specific product/variation from the subscription cookie.
     */
    public function remove_subscription_cookie( int $product_id, int $variation_id ): void {
        $cookie_name = 'stockpulse_subscriptions';
        $existing    = $this->parse_subscription_cookie();

        $key      = $product_id . '_' . $variation_id;
        $existing = array_values( array_filter( $existing, function ( $item ) use ( $key ) {
            return $item !== $key;
        } ) );

        $expire = time() + ( 90 * DAY_IN_SECONDS );

        setcookie(
            $cookie_name,
            wp_json_encode( $existing ),
            $expire,
            COOKIEPATH,
            COOKIE_DOMAIN,
            is_ssl(),
            true
        );

        $_COOKIE[ $cookie_name ] = wp_json_encode( $existing );
    }

    /**
     * Check if cookie indicates subscription exists.
     */
    private function has_subscription_cookie( int $product_id, int $variation_id ): bool {
        $existing = $this->parse_subscription_cookie();
        $key      = $product_id . '_' . $variation_id;
        return in_array( $key, $existing, true );
    }

    /**
     * FIX: Centralized cookie parsing with strict validation.
     * Prevents cookie manipulation from causing issues.
     */
    private function parse_subscription_cookie(): array {
        $cookie_name = 'stockpulse_subscriptions';

        if ( ! isset( $_COOKIE[ $cookie_name ] ) ) {
            return array();
        }

        $raw = sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) );

        $decoded = json_decode( $raw, true );

        if ( ! is_array( $decoded ) ) {
            return array();
        }

        // Strict validation: only allow "number_number" format
        $validated = array();
        foreach ( $decoded as $item ) {
            if ( is_string( $item ) && preg_match( '/^\d+_\d+$/', $item ) ) {
                $validated[] = $item;
            }
        }

        // Limit to prevent abuse
        if ( count( $validated ) > 50 ) {
            $validated = array_slice( $validated, -50 );
        }

        return $validated;
    }
}
