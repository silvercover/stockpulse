<?php

namespace SilvercoverSmsStock;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class UnsubscribeHandler {

    private SubscriptionManager $subscription_manager;

    public function __construct() {
        $this->subscription_manager = new SubscriptionManager();
    }

    public function init(): void {
        add_action( 'init', [ $this, 'handle_unsubscribe_request' ] );
    }

    public function handle_unsubscribe_request(): void {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Public token-based unsubscribe endpoint.
        if ( ! isset( $_GET['silvercover_sms_stock_unsubscribe'] ) ) {
            return;
        }

        $token = sanitize_text_field( wp_unslash( $_GET['silvercover_sms_stock_unsubscribe'] ) );
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if ( empty( $token ) ) {
            wp_die(
                esc_html__( 'Invalid unsubscribe link.', 'silvercover-sms-stock' ),
                esc_html__( 'Unsubscribe', 'silvercover-sms-stock' ),
                [ 'response' => 400 ]
            );
        }

        $result = $this->subscription_manager->cancel_by_token( $token );

        if ( $result ) {
            wp_die(
                esc_html__( 'You have been successfully unsubscribed.', 'silvercover-sms-stock' ),
                esc_html__( 'Unsubscribed', 'silvercover-sms-stock' ),
                [ 'response' => 200 ]
            );
        }

        wp_die(
            esc_html__( 'Invalid or expired unsubscribe link.', 'silvercover-sms-stock' ),
            esc_html__( 'Unsubscribe', 'silvercover-sms-stock' ),
            [ 'response' => 400 ]
        );
    }

    public function get_unsubscribe_url( int $subscription_id ): string {
        $token = $this->subscription_manager->generate_unsubscribe_token( $subscription_id );
        return add_query_arg( 'silvercover_sms_stock_unsubscribe', $token, home_url( '/' ) );
    }
}
