<?php

namespace StockPulse\Frontend;

use StockPulse\Database;
use StockPulse\SubscriptionManager;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MyAccount {

    public function init(): void {
        add_filter( 'woocommerce_account_menu_items', array( $this, 'add_menu_item' ) );
        add_action( 'init', array( $this, 'register_endpoint' ) );
        add_action( 'woocommerce_account_stockpulse-waitlist_endpoint', array( $this, 'render_content' ) );
    }

    public function register_endpoint(): void {
        add_rewrite_endpoint( 'stockpulse-waitlist', EP_ROOT | EP_PAGES );
    }

    public function add_menu_item( array $items ): array {
        $logout = false;
        if ( isset( $items['customer-logout'] ) ) {
            $logout = $items['customer-logout'];
            unset( $items['customer-logout'] );
        }

        $items['stockpulse-waitlist'] = __( 'My Waitlist', 'stockpulse' );

        if ( $logout ) {
            $items['customer-logout'] = $logout;
        }

        return $items;
    }

    public function render_content(): void {
        $user_id = get_current_user_id();

        if ( ! $user_id ) {
            echo '<p>' . esc_html__( 'Please log in to view your waitlist.', 'stockpulse' ) . '</p>';
            return;
        }

        $this->handle_cancel_action();

        global $wpdb;
        $table = Database::get_subscriptions_table();

        $billing_phone = get_user_meta( $user_id, 'billing_phone', true );
        $normalized    = '';
        if ( ! empty( $billing_phone ) ) {
            $manager    = new SubscriptionManager();
            $normalized = $manager->normalize_phone( $billing_phone );
        }

        $where  = '( s.user_id = %d';
        $values = array( $user_id );

        if ( ! empty( $normalized ) ) {
            $where   .= ' OR s.phone = %s';
            $values[] = $normalized;
        }

        $where .= ' )';

        $query = "SELECT s.* FROM {$table} AS s WHERE {$where} ORDER BY s.created_at DESC";
        $items = $wpdb->get_results( $wpdb->prepare( $query, ...$values ), ARRAY_A );

        if ( empty( $items ) ) {
            echo '<p>' . esc_html__( 'You have no waitlist subscriptions.', 'stockpulse' ) . '</p>';
            return;
        }

        ?>
        <table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Product', 'stockpulse' ); ?></th>
                    <th><?php esc_html_e( 'Variation', 'stockpulse' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'stockpulse' ); ?></th>
                    <th><?php esc_html_e( 'Date', 'stockpulse' ); ?></th>
                    <th><?php esc_html_e( 'Actions', 'stockpulse' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $items as $item ) : ?>
                    <?php
                    $product      = wc_get_product( $item['product_id'] );
                    $product_name = $product ? $product->get_name() : '#' . $item['product_id'];
                    $product_url  = $product ? get_permalink( $item['product_id'] ) : '#';

                    $variation_label = '—';
                    $var_id = absint( $item['variation_id'] ?? 0 );
                    if ( $var_id > 0 ) {
                        $variation = wc_get_product( $var_id );
                        if ( $variation && $variation instanceof \WC_Product_Variation ) {
                            $attrs = $variation->get_variation_attributes();
                            $parts = array();
                            foreach ( $attrs as $attr_key => $attr_value ) {
                                $taxonomy = str_replace( 'attribute_', '', $attr_key );
                                $term     = get_term_by( 'slug', $attr_value, $taxonomy );
                                $parts[]  = $term ? $term->name : $attr_value;
                            }
                            $variation_label = implode( ' - ', $parts );
                        }
                    }

                    $status_labels = array(
                        'active'    => __( 'Active', 'stockpulse' ),
                        'notified'  => __( 'Notified', 'stockpulse' ),
                        'converted' => __( 'Converted', 'stockpulse' ),
                        'cancelled' => __( 'Cancelled', 'stockpulse' ),
                        'expired'   => __( 'Expired', 'stockpulse' ),
                    );
                    $status_label = $status_labels[ $item['status'] ] ?? $item['status'];
                    ?>
                    <tr>
                        <td data-title="<?php esc_attr_e( 'Product', 'stockpulse' ); ?>">
                            <a href="<?php echo esc_url( $product_url ); ?>">
                                <?php echo esc_html( $product_name ); ?>
                            </a>
                        </td>
                        <td data-title="<?php esc_attr_e( 'Variation', 'stockpulse' ); ?>">
                            <?php echo esc_html( $variation_label ); ?>
                        </td>
                        <td data-title="<?php esc_attr_e( 'Status', 'stockpulse' ); ?>">
                            <span class="sp-myaccount-status sp-myaccount-status-<?php echo esc_attr( $item['status'] ); ?>">
                                <?php echo esc_html( $status_label ); ?>
                            </span>
                        </td>
                        <td data-title="<?php esc_attr_e( 'Date', 'stockpulse' ); ?>">
                            <?php echo esc_html( wp_date( 'Y/m/d', strtotime( $item['created_at'] ) ) ); ?>
                        </td>
                        <td data-title="<?php esc_attr_e( 'Actions', 'stockpulse' ); ?>">
                            <?php if ( $item['status'] === 'active' ) : ?>
                                <?php
                                $cancel_url = wp_nonce_url(
                                    add_query_arg( array(
                                        'sp_cancel_id' => $item['id'],
                                    ), wc_get_account_endpoint_url( 'stockpulse-waitlist' ) ),
                                    'sp_cancel_subscription'
                                );
                                ?>
                                <a href="<?php echo esc_url( $cancel_url ); ?>"
                                   class="woocommerce-button button sp-cancel-btn"
                                   onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to cancel?', 'stockpulse' ) ); ?>')">
                                    <?php esc_html_e( 'Cancel', 'stockpulse' ); ?>
                                </a>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    private function handle_cancel_action(): void {
        if ( ! isset( $_GET['sp_cancel_id'] ) ) {
            return;
        }

        if ( ! isset( $_GET['_wpnonce'] ) ) {
            return;
        }

        $nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
        if ( ! wp_verify_nonce( $nonce, 'sp_cancel_subscription' ) ) {
            wc_add_notice( __( 'Security check failed.', 'stockpulse' ), 'error' );
            return;
        }

        $subscription_id = absint( $_GET['sp_cancel_id'] );
        $user_id         = get_current_user_id();

        if ( ! $subscription_id || ! $user_id ) {
            return;
        }

        // Verify ownership
        global $wpdb;
        $table = Database::get_subscriptions_table();

        $billing_phone = get_user_meta( $user_id, 'billing_phone', true );
        $normalized    = '';
        if ( ! empty( $billing_phone ) ) {
            $manager    = new SubscriptionManager();
            $normalized = $manager->normalize_phone( $billing_phone );
        }

        $where  = "id = %d AND ( user_id = %d";
        $values = array( $subscription_id, $user_id );

        if ( ! empty( $normalized ) ) {
            $where   .= " OR phone = %s";
            $values[] = $normalized;
        }

        $where .= " )";

        $subscription = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM {$table} WHERE {$where} AND status = 'active' LIMIT 1", ...$values ),
            ARRAY_A
        );

        if ( ! $subscription ) {
            wc_add_notice( __( 'Subscription not found or already cancelled.', 'stockpulse' ), 'error' );
            return;
        }

        $manager = new SubscriptionManager();
        $result  = $manager->update_status( $subscription_id, 'cancelled' );

        if ( $result ) {
            $product_id   = (int) $subscription['product_id'];
            $variation_id = (int) ( $subscription['variation_id'] ?? 0 );
            $manager->remove_subscription_cookie( $product_id, $variation_id );

            wc_add_notice( __( 'Your subscription has been cancelled successfully.', 'stockpulse' ), 'success' );
        } else {
            wc_add_notice( __( 'Failed to cancel subscription. Please try again.', 'stockpulse' ), 'error' );
        }
    }
}
