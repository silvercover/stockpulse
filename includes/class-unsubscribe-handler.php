<?php

namespace AutoRestockNotifier;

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
        if ( ! isset( $_GET['auto_restock_notifier_unsubscribe'] ) ) {
            return;
        }

        $token = sanitize_text_field( wp_unslash( $_GET['auto_restock_notifier_unsubscribe'] ) );
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if ( empty( $token ) ) {
            wp_die(
                esc_html__( 'Invalid unsubscribe link.', 'auto-restock-notifier' ),
                esc_html__( 'Unsubscribe', 'auto-restock-notifier' ),
                [ 'response' => 400 ]
            );
        }

        $result = $this->subscription_manager->cancel_by_token( $token );

        if ( $result ) {
            wp_die(
                esc_html__( 'You have been successfully unsubscribed.', 'auto-restock-notifier' ),
                esc_html__( 'Unsubscribed', 'auto-restock-notifier' ),
                [ 'response' => 200 ]
            );
        }

        wp_die(
            esc_html__( 'Invalid or expired unsubscribe link.', 'auto-restock-notifier' ),
            esc_html__( 'Unsubscribe', 'auto-restock-notifier' ),
            [ 'response' => 400 ]
        );
    }

    public function get_unsubscribe_url( int $subscription_id ): string {
        $token = $this->subscription_manager->generate_unsubscribe_token( $subscription_id );
        return add_query_arg( 'auto_restock_notifier_unsubscribe', $token, home_url( '/' ) );
    }
}
